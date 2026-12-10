<?php
// lisani_aos/ajax/storage_cost_helper.php
// Shared logic for the Storage Cost feature (Logistic List > per-product
// detail > "Storage Cost" card). Not an endpoint itself -- required by
// get_storage_cost.php / save_storage_cost_config.php / update_storage_cost_period.php.
//
// Batches are derived live, never stored:
//   - ONE "initial" batch, anchored at logistics.incoming_date, starting
//     qty = logistics.primary_qty (primary units) -- the normal bucket.
//   - ONE "defective" batch per logistic_movements row that is
//     movement_type='in' AND stock_source='defective' (a customer return
//     restocked into the defective bucket). Per user decision: a defective
//     return is treated as a brand-new, separate batch -- NOT folded back
//     into the initial batch's remaining qty -- but costed with the exact
//     same rate/period rules.
// Everything is tracked internally in KG (qty_primary_package * primary_unit_weight_kg),
// then converted to the configured rate_unit (kg/primary/secondary) only at
// the final cost step.
//
// Consumption (what reduces a batch's remaining qty over time) is FIFO
// across batches of the SAME bucket, oldest batch first:
//   - normal bucket: only the initial batch exists, so "FIFO" is trivial --
//     reduced by stock_source='normal' net out (out - in) movements.
//   - defective bucket: every defective-return batch competes for the same
//     consumption pool (stock_source='defective' net out movements, PLUS
//     "Repair to Normal Stock" events in defective_stock_events, which also
//     drains defective_qty). Oldest batch (by start_date) is drained first.
//
// All of this is replayed as ONE forward pass over the full event timeline
// (not re-queried per period), so looking up "qty remaining in batch X at
// date D" is just a lookup into a precomputed step array.

function sc_clean_number($raw)
{
    if ($raw === null) return null;
    $raw = str_replace(',', '', trim((string) $raw));
    if ($raw === '' || !is_numeric($raw)) return null;
    return (float) $raw;
}

function sc_round3($n)
{
    return round((float) $n, 3);
}

// Builds the full derived picture for one logistic_id: the product's
// packaging info, the initial batch, every defective-return batch, and a
// day-indexed step timeline for each batch's remaining qty (in KG).
// Returns null if the logistic row doesn't exist.
function sc_load_batches(mysqli $conn, int $logisticId): ?array
{
    $st = $conn->prepare(
        'SELECT product_name, incoming_date, primary_qty, primary_unit_label,
                primary_unit_weight_kg, secondary_unit_label, secondary_unit_weight_kg
         FROM logistics WHERE id = ? LIMIT 1'
    );
    $st->bind_param('i', $logisticId);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$row) return null;

    $primaryWeightKg   = $row['primary_unit_weight_kg']   !== null ? (float) $row['primary_unit_weight_kg']   : null;
    $secondaryWeightKg = $row['secondary_unit_weight_kg'] !== null ? (float) $row['secondary_unit_weight_kg'] : null;
    $primaryQty        = $row['primary_qty'] !== null ? (float) $row['primary_qty'] : 0.0;

    $product = [
        'product_name'            => $row['product_name'],
        'incoming_date'           => $row['incoming_date'],
        'primary_unit_label'      => $row['primary_unit_label'],
        'primary_unit_weight_kg'  => $primaryWeightKg,
        'secondary_unit_label'    => $row['secondary_unit_label'],
        'secondary_unit_weight_kg'=> $secondaryWeightKg,
    ];

    $batches = [];
    if ($row['incoming_date'] !== null && $primaryWeightKg !== null) {
        $batches[] = [
            'batch_type'     => 'initial',
            'batch_ref_id'   => 0,
            'label'          => 'Initial Stock',
            'start_date'     => $row['incoming_date'],
            'initial_qty_kg' => sc_round3($primaryQty * $primaryWeightKg),
            'bucket'         => 'normal',
        ];
    }

    // Defective-return batches: one per qualifying 'in' movement.
    if ($primaryWeightKg !== null) {
        $st = $conn->prepare(
            "SELECT id, movement_date, qty_primary_package
             FROM logistic_movements
             WHERE logistic_id = ? AND movement_type = 'in' AND stock_source = 'defective'
             ORDER BY movement_date ASC, created_at ASC, id ASC"
        );
        $st->bind_param('i', $logisticId);
        $st->execute();
        $res = $st->get_result();
        while ($r = $res->fetch_assoc()) {
            $batches[] = [
                'batch_type'     => 'defective',
                'batch_ref_id'   => (int) $r['id'],
                'label'          => 'Defective Return — ' . $r['movement_date'],
                'start_date'     => $r['movement_date'],
                'initial_qty_kg' => sc_round3((float) $r['qty_primary_package'] * $primaryWeightKg),
                'bucket'         => 'defective',
            ];
        }
        $st->close();
    }

    // ---- Build the consumption event timeline per bucket ----
    // 'normal' bucket consumption = net (out - in) of stock_source='normal'
    // movements. 'defective' bucket consumption = net (out - in) of
    // stock_source='defective' movements PLUS repaired_to_normal events.
    $events = ['normal' => [], 'defective' => []];

    $st = $conn->prepare(
        "SELECT movement_date, movement_type, stock_source, qty_primary_package
         FROM logistic_movements
         WHERE logistic_id = ? AND movement_type IN ('out','in') AND stock_source IN ('normal','defective')
         ORDER BY movement_date ASC, created_at ASC, id ASC"
    );
    $st->bind_param('i', $logisticId);
    $st->execute();
    $res = $st->get_result();
    while ($r = $res->fetch_assoc()) {
        $bucket = $r['stock_source'];
        $qtyKg  = (float) $r['qty_primary_package'] * $primaryWeightKg;
        $signed = $r['movement_type'] === 'out' ? $qtyKg : -$qtyKg; // out = +consumption, in (good return) = -consumption
        $events[$bucket][] = ['date' => $r['movement_date'], 'delta_kg' => $signed];
    }
    $st->close();

    $st = $conn->prepare(
        "SELECT qty, DATE(created_at) AS ev_date FROM defective_stock_events
         WHERE logistic_id = ? AND event_type = 'repaired_to_normal'
         ORDER BY created_at ASC, id ASC"
    );
    $st->bind_param('i', $logisticId);
    $st->execute();
    $res = $st->get_result();
    while ($r = $res->fetch_assoc()) {
        $events['defective'][] = ['date' => $r['ev_date'], 'delta_kg' => (float) $r['qty'] * $primaryWeightKg];
    }
    $st->close();

    foreach ($events as $bucket => $list) {
        usort($list, function ($a, $b) { return strcmp($a['date'], $b['date']); });
        $events[$bucket] = $list;
    }

    return ['product' => $product, 'batches' => $batches, 'events' => $events];
}

// Remaining qty (KG) of ONE batch at a given date, via FIFO consumption
// across all batches sharing its bucket (oldest start_date drained first).
// $allBatches must be pre-sorted by start_date ASC (sc_load_batches already
// returns them in that order: initial first since incoming_date predates
// any return, then defective batches by movement_date).
function sc_remaining_at(array $allBatches, array $events, string $bucket, int $targetBatchIndex, string $date): float
{
    $bucketBatchIdx = [];
    foreach ($allBatches as $i => $b) {
        if ($b['bucket'] === $bucket) $bucketBatchIdx[] = $i;
    }

    // Total consumption in this bucket up to and including $date.
    $totalConsumed = 0.0;
    foreach (($events[$bucket] ?? []) as $ev) {
        if ($ev['date'] <= $date) $totalConsumed += $ev['delta_kg'];
    }
    if ($totalConsumed < 0) $totalConsumed = 0.0; // net restock shouldn't "add" beyond 0 consumed

    // Allocate consumption FIFO across batches in this bucket that have
    // already started by $date (a batch not yet started has nothing to
    // drain from and remains at its full initial qty for display purposes
    // upstream, but sc_remaining_at is only ever called for dates >= the
    // batch's own start_date by the period builder).
    $remaining = 0.0;
    foreach ($bucketBatchIdx as $i) {
        $b = $allBatches[$i];
        if ($b['start_date'] > $date) continue; // hasn't started yet, no draw against it
        $full = $b['initial_qty_kg'];
        $drawn = min($full, $totalConsumed);
        $totalConsumed -= $drawn;
        $rem = $full - $drawn;
        if ($i === $targetBatchIndex) {
            $remaining = $rem;
            break;
        }
    }
    return max(0.0, sc_round3($remaining));
}

function sc_convert_kg(float $kg, ?string $rateUnit, ?float $primaryWeightKg, ?float $secondaryWeightKg): ?float
{
    if ($rateUnit === 'primary') {
        if (!$primaryWeightKg) return null;
        return $kg / $primaryWeightKg;
    }
    if ($rateUnit === 'secondary') {
        if (!$secondaryWeightKg) return null;
        return $kg / $secondaryWeightKg;
    }
    return $kg; // 'kg' or unset
}

// Builds the period list for ONE batch, applying any saved start-date
// overrides. Stops once remaining qty hits 0. $overrides is
// [period_index => 'YYYY-MM-DD'].
function sc_build_periods(
    array $allBatches,
    array $events,
    int $batchIndex,
    int $periodDays,
    array $overrides,
    ?float $rateAmount,
    ?string $rateUnit,
    ?float $primaryWeightKg,
    ?float $secondaryWeightKg
): array {
    $batch = $allBatches[$batchIndex];
    $periods = [];
    $idx = 1;
    $cursorStart = new DateTime($batch['start_date']);
    $safety = 0;

    while ($safety < 2000) {
        $safety++;
        if (isset($overrides[$idx])) {
            $cursorStart = new DateTime($overrides[$idx]);
        }
        $startStr = $cursorStart->format('Y-m-d');
        $qtyKg = sc_remaining_at($allBatches, $events, $batch['bucket'], $batchIndex, $startStr);
        if ($qtyKg <= 0.0001) break;

        $cursorEnd = (clone $cursorStart)->modify('+' . ($periodDays - 1) . ' days');
        $qtyForRate = sc_convert_kg($qtyKg, $rateUnit, $primaryWeightKg, $secondaryWeightKg);
        $cost = ($qtyForRate !== null && $rateAmount !== null) ? round($qtyForRate * $rateAmount, 2) : null;

        $periods[] = [
            'index'       => $idx,
            'start_date'  => $startStr,
            'end_date'    => $cursorEnd->format('Y-m-d'),
            'month_label' => $cursorStart->format('F Y'),
            'qty_kg'      => $qtyKg,
            'qty_for_rate'=> $qtyForRate,
            'cost'        => $cost,
        ];

        $idx++;
        $cursorStart = (clone $cursorEnd)->modify('+1 day');
    }

    return $periods;
}
