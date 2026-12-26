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
//   - ONE "quarantine" batch per logistic_quarantine_entries row whose
//     status = 'in_storage' (added 22 Des 2026, see PROJECT_NOTES.md
//     "Quarantine Stock"). A 'taken_out' entry (qty seized by customs/
//     karantina, never actually sat in storage -- see
//     migration_quarantine.sql) gets NO batch at all, same as if it
//     didn't exist for Storage Cost purposes. Anchored at the entry's own
//     quarantine_date, qty = its qty_primary_package. Lives in its OWN
//     bucket ('quarantine', not 'normal') because it has NO consumption
//     events of its own -- it isn't sold to customers via
//     logistic_movements, so it never competes for FIFO draw-down against
//     the initial batch's normal-bucket consumption. Per user decision, a
//     quarantine batch is costed with the exact same rate/period rules as
//     everything else -- it just never depletes until the entry itself is
//     edited (e.g. switched to 'taken_out') or deleted (either one makes
//     the batch vanish entirely, since batches are derived live, never
//     stored -- see sc_load_batches below).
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

    // Quarantine batches: one per logistic_quarantine_entries row whose
    // status = 'in_storage' -- a 'taken_out' entry never sat in storage at
    // all (e.g. seized by customs/karantina), so it's excluded here
    // entirely and gets no batch. No consumption events are added for the
    // 'quarantine' bucket below (see header comment) -- the batch simply
    // holds its full qty forever, for storage-cost purposes, until the
    // entry is edited (status changed away from 'in_storage') or deleted.
    if ($primaryWeightKg !== null) {
        $st = $conn->prepare(
            "SELECT id, quarantine_date, qty_primary_package
             FROM logistic_quarantine_entries
             WHERE logistic_id = ? AND status = 'in_storage'
             ORDER BY quarantine_date ASC, created_at ASC, id ASC"
        );
        $st->bind_param('i', $logisticId);
        $st->execute();
        $res = $st->get_result();
        while ($r = $res->fetch_assoc()) {
            $batches[] = [
                'batch_type'     => 'quarantine',
                'batch_ref_id'   => (int) $r['id'],
                'label'          => 'Quarantine — ' . $r['quarantine_date'],
                'start_date'     => $r['quarantine_date'],
                'initial_qty_kg' => sc_round3((float) $r['qty_primary_package'] * $primaryWeightKg),
                'bucket'         => 'quarantine',
            ];
        }
        $st->close();
    }

    // ---- Build the consumption event timeline per bucket ----
    // 'normal' bucket consumption = net (out - in) of stock_source='normal'
    // movements. 'defective' bucket consumption = net (out - in) of
    // stock_source='defective' movements PLUS repaired_to_normal events.
    // 'quarantine' has no event list of its own (see header comment) --
    // sc_remaining_at() falls back to an empty array for any bucket not
    // present here, but it's listed explicitly so the bucket names in use
    // are easy to find in one place.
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
    // 'same_day_counts' (added 24 Des 2026, user decision) controls whether
    // sc_remaining_at()'s period-start check (see its own doc comment,
    // $strictBefore=true) lets an event dated EXACTLY a period's start date
    // reduce that same period, or defers it to the next one:
    //   false (default, set below for customer movements) -- a genuine
    //     pickup/return by a customer defers to the NEXT period: goods that
    //     arrive and get picked up the very same day still bill as having
    //     occupied storage for that whole first period.
    //   true  -- an internal reclassification that itself starts billing
    //     under a DIFFERENT batch from that exact same date (quarantine
    //     withdrawal below, moving into its own 'quarantine' batch; repair
    //     below, moving back into the normal bucket) must reduce THIS
    //     batch immediately, same-day -- otherwise the two sides of the
    //     transfer would double-bill (both batches billing the same qty
    //     for that period) rather than handing off cleanly.
    while ($r = $res->fetch_assoc()) {
        $bucket = $r['stock_source'];
        $qtyKg  = (float) $r['qty_primary_package'] * $primaryWeightKg;
        $signed = $r['movement_type'] === 'out' ? $qtyKg : -$qtyKg; // out = +consumption, in (good return) = -consumption
        $events[$bucket][] = ['date' => $r['movement_date'], 'delta_kg' => $signed, 'same_day_counts' => false];
    }
    $st->close();

    // Quarantine withdrawal (added 23 Des 2026, BUG FIX): every quarantine
    // entry -- regardless of status -- pulls its qty OUT of the 'normal'
    // bucket's own ongoing count from quarantine_date onward, exactly like
    // a customer 'out' movement would. Without this, the Initial Stock
    // batch kept being billed for that qty forever (it only ever reads
    // logistic_movements, which an Add Quarantine never writes to):
    //   - status='in_storage' -> billed TWICE (once here under Initial
    //     Stock, once more under its own 'quarantine' batch above).
    //   - status='taken_out'  -> billed under Initial Stock even though
    //     that qty is physically gone and gets no batch of its own at all.
    // Pulling it out here (always) and re-adding it as its own batch (only
    // for 'in_storage', see the batch loop above) makes the two numbers
    // add up to exactly what they should: billed once while in_storage,
    // billed zero times once taken_out -- same qty, same accounting either
    // way, it just moves from one line to the other. 'same_day_counts' =>
    // true (24 Des 2026) because the 'quarantine' batch itself also starts
    // billing from this SAME date -- this must reduce Initial Stock right
    // away, not deferred, or that first period would double-bill the qty.
    $st = $conn->prepare(
        'SELECT quarantine_date, qty_primary_package FROM logistic_quarantine_entries WHERE logistic_id = ?'
    );
    $st->bind_param('i', $logisticId);
    $st->execute();
    $res = $st->get_result();
    while ($r = $res->fetch_assoc()) {
        $events['normal'][] = [
            'date'            => $r['quarantine_date'],
            'delta_kg'        => (float) $r['qty_primary_package'] * $primaryWeightKg,
            'same_day_counts' => true,
        ];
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
        // 'same_day_counts' => true, same reasoning as quarantine above --
        // a repair moves qty OUT of the defective bucket and back into the
        // normal bucket from this exact date, so it must reduce the
        // defective batch right away rather than deferred.
        $events['defective'][] = ['date' => $r['ev_date'], 'delta_kg' => (float) $r['qty'] * $primaryWeightKg, 'same_day_counts' => true];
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
// $strictBefore (added 24 Des 2026, user decision) controls whether an
// event dated EXACTLY $date counts yet, UNLESS that event's own
// 'same_day_counts' flag (see sc_load_batches above) overrides it:
//   $strictBefore=true (default) -- used when $date is a PERIOD'S OWN START
//         DATE (the only way sc_build_periods/sc_build_fixed_recurring
//         _periods below call this).
//       - an event with same_day_counts=false (customer pickups/returns,
//         the default) is deferred: dated the same day a period starts, it
//         does NOT reduce that period yet -- goods that arrive and get
//         picked up the very same day still bill as having occupied
//         storage for that whole first period. Only reduces from the NEXT
//         period onward.
//       - an event with same_day_counts=true (quarantine withdrawal,
//         defective repair -- internal reclassifications that themselves
//         start billing a DIFFERENT batch from this same date) reduces
//         THIS batch immediately, same-day, so the handoff is clean
//         instead of double- or zero-billing that first period.
//   $strictBefore=false -- used by sc_find_depletion_date() below, which
//         needs every event (regardless of same_day_counts) to already
//         count ON $date, or a batch that empties out on, say, its own
//         last withdrawal date would never be detected as depleted as of
//         that date (its one-time Fixed cost would then look "ongoing"
//         forever instead of settling on the date it actually ran out).
function sc_remaining_at(array $allBatches, array $events, string $bucket, int $targetBatchIndex, string $date, bool $strictBefore = true): float
{
    $bucketBatchIdx = [];
    foreach ($allBatches as $i => $b) {
        if ($b['bucket'] === $bucket) $bucketBatchIdx[] = $i;
    }

    $totalConsumed = 0.0;
    foreach (($events[$bucket] ?? []) as $ev) {
        if ($strictBefore && empty($ev['same_day_counts'])) {
            $counts = $ev['date'] < $date;
        } else {
            $counts = $ev['date'] <= $date;
        }
        if ($counts) $totalConsumed += $ev['delta_kg'];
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

// Reads a period-index override entry that may be either the old plain
// string shape (just a start_date, from before 21 Dec 2026) or the current
// array shape ['start_date' => ..., 'amount' => ...|null] (amount only
// meaningful for Fixed/recurring). Centralized here so both period builders
// below read overrides the same way.
function sc_override_start_date($overrides, int $idx): ?string
{
    if (!isset($overrides[$idx])) return null;
    $o = $overrides[$idx];
    return is_array($o) ? ($o['start_date'] ?? null) : $o;
}
function sc_override_amount($overrides, int $idx): ?float
{
    if (!isset($overrides[$idx]) || !is_array($overrides[$idx])) return null;
    return $overrides[$idx]['amount'] ?? null;
}

// Builds the period list for ONE batch, applying any saved start-date
// overrides. Stops once remaining qty hits 0, OR once a period's start date
// would be in the future (no stock movement can have happened there yet,
// so there is nothing real to bill) -- that last generated period is the
// "ongoing" / still-open one. Without this second stop condition, a batch
// whose stock never fully empties out (no more outgoing movements recorded)
// would make sc_remaining_at() return the same positive qty forever and the
// loop would run all the way to the $safety cap, producing ~164 years
// (2000 * 30 days) worth of future periods out to the year ~2191 -- this is
// the bug reported 21 Dec 2026 ("buat costnya sampai tahun 2191").
// $overrides is [period_index => {start_date, amount}|'YYYY-MM-DD'] -- see
// sc_override_start_date() above.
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
    $today = (new DateTime('today'))->format('Y-m-d');
    $safety = 0;

    while ($safety < 2000) {
        $safety++;
        $ov = sc_override_start_date($overrides, $idx);
        if ($ov !== null) {
            $cursorStart = new DateTime($ov);
        }
        $startStr = $cursorStart->format('Y-m-d');
        if ($startStr > $today) break; // nothing can have happened here yet -- stop; previous period is the current open one

        $qtyKg = sc_remaining_at($allBatches, $events, $batch['bucket'], $batchIndex, $startStr);
        if ($qtyKg <= 0.0001) break;

        $cursorEnd = (clone $cursorStart)->modify('+' . ($periodDays - 1) . ' days');
        $qtyForRate = sc_convert_kg($qtyKg, $rateUnit, $primaryWeightKg, $secondaryWeightKg);
        $cost = ($qtyForRate !== null && $rateAmount !== null) ? round($qtyForRate * $rateAmount, 2) : null;
        $isOngoing = $cursorEnd->format('Y-m-d') > $today; // period's own end hasn't arrived yet -- still accruing

        $periods[] = [
            'index'       => $idx,
            'start_date'  => $startStr,
            'end_date'    => $cursorEnd->format('Y-m-d'),
            'month_label' => $cursorStart->format('F Y'),
            'qty_kg'      => $qtyKg,
            'qty_for_rate'=> $qtyForRate,
            'cost'        => $cost,
            'is_ongoing'  => $isOngoing,
        ];

        $idx++;
        $cursorStart = (clone $cursorEnd)->modify('+1 day');
    }

    return $periods;
}

// Fixed/"recurring" sub-mode: same batch/period machinery as Variable
// (sc_build_periods above) -- same anchor date, same period_days, same
// stop conditions (qty depleted, or period would start in the future) --
// but the cost of each period is a FLAT amount instead of qty * rate:
// $overrides[$idx]['amount'] if the user edited that one period, else
// $baseAmount (storage_cost_configs.fixed_amount). qty_for_rate/qty_kg are
// still reported (for the "X kg remaining" display) even though they don't
// drive the cost here.
function sc_build_fixed_recurring_periods(
    array $allBatches,
    array $events,
    int $batchIndex,
    int $periodDays,
    array $overrides,
    ?float $baseAmount
): array {
    $batch = $allBatches[$batchIndex];
    $periods = [];
    $idx = 1;
    $cursorStart = new DateTime($batch['start_date']);
    $today = (new DateTime('today'))->format('Y-m-d');
    $safety = 0;

    while ($safety < 2000) {
        $safety++;
        $ovDate = sc_override_start_date($overrides, $idx);
        if ($ovDate !== null) {
            $cursorStart = new DateTime($ovDate);
        }
        $startStr = $cursorStart->format('Y-m-d');
        if ($startStr > $today) break;

        $qtyKg = sc_remaining_at($allBatches, $events, $batch['bucket'], $batchIndex, $startStr);
        if ($qtyKg <= 0.0001) break;

        $cursorEnd = (clone $cursorStart)->modify('+' . ($periodDays - 1) . ' days');
        $ovAmount = sc_override_amount($overrides, $idx);
        $cost = $ovAmount !== null ? $ovAmount : $baseAmount;
        $isOngoing = $cursorEnd->format('Y-m-d') > $today;

        $periods[] = [
            'index'           => $idx,
            'start_date'      => $startStr,
            'end_date'        => $cursorEnd->format('Y-m-d'),
            'month_label'     => $cursorStart->format('F Y'),
            'qty_kg'          => $qtyKg,
            'qty_for_rate'    => $qtyKg,
            'cost'            => $cost !== null ? round($cost, 2) : null,
            'is_overridden'   => $ovAmount !== null,
            'is_ongoing'      => $isOngoing,
        ];

        $idx++;
        $cursorStart = (clone $cursorEnd)->modify('+1 day');
    }

    return $periods;
}

// Fixed/"one_time" sub-mode: ONE flat total for the whole batch, no
// periods at all -- charged once regardless of how long the batch sits in
// storage, but still "ends" (for display) once the batch's remaining qty
// hits 0, same depletion logic as the recurring/variable batches use.
// Returns null end_date (still "ongoing") if the batch hasn't fully
// depleted as of today.
function sc_find_depletion_date(array $allBatches, array $events, string $bucket, int $batchIndex, string $today): ?string
{
    $batch = $allBatches[$batchIndex];
    $candidateDates = [];
    foreach (($events[$bucket] ?? []) as $ev) {
        if ($ev['date'] >= $batch['start_date'] && $ev['date'] <= $today) {
            $candidateDates[] = $ev['date'];
        }
    }
    sort($candidateDates);
    foreach ($candidateDates as $d) {
        // $strictBefore: false -- see sc_remaining_at()'s own doc comment.
        // This needs an event dated $d to already count ON $d, otherwise a
        // batch whose very last withdrawal empties it on date $d would
        // never register as depleted as of $d.
        if (sc_remaining_at($allBatches, $events, $bucket, $batchIndex, $d, false) <= 0.0001) {
            return $d;
        }
    }
    return null; // not depleted as of today yet -- still ongoing
}