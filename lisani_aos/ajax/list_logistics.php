<?php
// lisani_aos/ajax/list_logistics.php
// Returns existing logistics rows for the "Logistic List" tab. Only the
// rate columns are stored (primary_qty, unit weights, secondary ratio) —
// totals (primary_total_weight_kg, secondary_qty, secondary_total_weight_kg)
// are calculated here, never stored in the DB.
ini_set('display_errors', '0'); // any stray PHP warning/notice would print
ob_start();                     // before the JSON below and break res.json()
                                 // on the frontend — same guard as
                                 // list_customer_orders.php.
session_start();
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function logListOut(array $payload): void
{
    $noise = ob_get_clean();
    if ($noise !== false && trim($noise) !== '') {
        error_log('list_logistics.php stray output: ' . $noise);
    }
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    logListOut(['ok' => false, 'message' => 'Session tidak valid.']);
}

require_once __DIR__ . '/../db_config.php'; // -> $lisani_conn

// Defective-stock columns are from a migration that may not have run yet on
// this DB (migration_defective_and_price_adjustment.sql) — checked ONCE
// here via SHOW COLUMNS, rather than just try/catching the query that uses
// them. A failed query still gets sent to MySQL and can leave the mysqli
// connection object in a state that trips up the NEXT query on the same
// connection under PHP 8.1+'s default exception-throwing mode — so the
// only fully safe fix is to never issue the query at all when the column
// isn't there yet.
function aosColumnExists(mysqli $conn, string $table, string $column): bool
{
    $t = str_replace('`', '', $table);
    $res = $conn->query("SHOW COLUMNS FROM `$t` LIKE '" . $conn->real_escape_string($column) . "'");
    return $res instanceof mysqli_result && $res->num_rows > 0;
}
$hasDefectiveQty   = aosColumnExists($lisani_conn, 'logistics', 'defective_qty');
// Booking feature tables (migration_bookings.sql) may not have run yet on
// this DB — same defensive reasoning as $hasDefectiveQty above: check once,
// never issue the query at all when the table isn't there.
function aosTableExists(mysqli $conn, string $table): bool
{
    $t = str_replace('`', '', $table);
    $res = $conn->query("SHOW TABLES LIKE '" . $conn->real_escape_string($t) . "'");
    return $res instanceof mysqli_result && $res->num_rows > 0;
}
$hasBookings = aosTableExists($lisani_conn, 'bookings') && aosTableExists($lisani_conn, 'booking_items');
// migration_booking_item_releases.sql may not have run yet on this DB —
// same defensive reasoning as $hasBookings above. Needed to net returns
// off "Taken" (see booking summary block below); without it "Taken" falls
// back to the old gross qty_released.
$hasBookingReleases = aosTableExists($lisani_conn, 'booking_item_releases');
// NOTE: there is no separate `restock_bucket` column — create_return.php
// writes the destination bucket for 'in' rows into the SAME `stock_source`
// column used by 'out' rows for the source bucket (see create_return.php,
// "The stock_source column on the inserted 'in' row records restock_bucket").
$hasStockSource    = aosColumnExists($lisani_conn, 'logistic_movements', 'stock_source');
// Quarantine Stock feature (migration_quarantine.sql) may not have run yet
// on this DB -- same defensive reasoning as $hasBookings above.
$hasQuarantine     = aosTableExists($lisani_conn, 'logistic_quarantine_entries');

$departmentsFile = __DIR__ . '/../departments.json';
$departmentsData = json_decode(file_get_contents($departmentsFile), true) ?: ['departments' => []];
$deptLabelByKey  = [];
foreach ($departmentsData['departments'] as $d) {
    $deptLabelByKey[$d['key']] = $d['label'];
}

$result = $lisani_conn->query(
    "SELECT l.*, a.activity_name, a.relative_path
     FROM logistics l
     JOIN activities a ON a.id = l.activity_id
     ORDER BY l.id DESC"
);

if ($result === false) {
    logListOut(['ok' => false, 'message' => 'Query error: ' . $lisani_conn->error]);
}

// Document counts per activity_id + type, fetched once and grouped in PHP
// rather than N+1 queries per logistic row.
$docCounts = [];
$docResult = $lisani_conn->query(
    "SELECT activity_id, document_type, COUNT(*) AS total FROM logistic_documents GROUP BY activity_id, document_type"
);
if ($docResult !== false) {
    while ($d = $docResult->fetch_assoc()) {
        $docCounts[(int) $d['activity_id']][$d['document_type']] = (int) $d['total'];
    }
}

// Normal-bucket movements (both 'out' — taken from normal stock — and
// 'in' — returned to normal stock), chronological per logistic_id, used to
// build the "Remaining Primary Qty" ledger below. NULL stock_source is
// treated as normal too: those are legacy rows written before the
// defective-stock column existed, back when everything WAS normal stock.
$normalMovementsByLogistic = [];
$normSql = "SELECT m.logistic_id, m.movement_type, m.movement_date, m.created_at, m.qty_primary_package, c.customer_name
            FROM logistic_movements m
            LEFT JOIN customers c ON c.id = m.customer_id
            WHERE m.movement_type IN ('out','in')"
            . ($hasStockSource ? " AND (m.stock_source = 'normal' OR m.stock_source IS NULL)" : '') . "
            ORDER BY m.logistic_id ASC, m.movement_date ASC, m.created_at ASC, m.id ASC";
$normResult = $lisani_conn->query($normSql);
if ($normResult instanceof mysqli_result) {
    while ($n = $normResult->fetch_assoc()) {
        $normalMovementsByLogistic[(int) $n['logistic_id']][] = $n;
    }
}

// Defective stock return history, per logistic_id: every 'in' movement that
// landed in the defective bucket (stock_source='defective' on the 'in' row
// itself — see note above), newest first, so the "push to expand" row in
// the Logistic List can show who returned the goods and when without a
// second round-trip per row. Only queried at all when the column exists
// (see $hasStockSource above).
$defectiveHistory = [];
if ($hasStockSource) {
    $histResult = $lisani_conn->query(
        "SELECT m.logistic_id, m.movement_date, m.created_at, m.qty_primary_package, c.customer_name
         FROM logistic_movements m
         LEFT JOIN customers c ON c.id = m.customer_id
         WHERE m.movement_type = 'in' AND m.stock_source = 'defective'
         ORDER BY m.movement_date DESC, m.created_at DESC, m.id DESC"
    );
    if ($histResult instanceof mysqli_result) {
        while ($h = $histResult->fetch_assoc()) {
            $defectiveHistory[(int) $h['logistic_id']][] = [
                'customer_name' => $h['customer_name'], // null if the return had no customer attached (legacy rows)
                'movement_date' => $h['movement_date'],
                'created_at'    => $h['created_at'],
                'qty'           => $h['qty_primary_package'],
            ];
        }
    }
}

// Quarantine Stock entries per logistic_id — qty pulled out of
// remaining_primary_qty right after arrival, kept segregated from what's
// available for sale (see manage_quarantine.php). Oldest first, so they
// read naturally when merged into the normal-stock ledger below.
// remaining_primary_qty already has every entry's qty subtracted directly
// (manage_quarantine.php does this in the same transaction as the row
// write), so these are only needed here for DISPLAY (the total + each
// entry's own detail) and for "Actual Remaining Qty on Storage" below --
// and for THAT total, only status='in_storage' entries count, because a
// 'taken_out' entry (seized by customs/karantina, added 22 Des 2026 — see
// migration_quarantine.sql) never actually sits in the warehouse at all.
// Hence two running totals below: $quarantineTotalByLogistic (every status,
// for the "Quarantine Stock" row's own display) and
// $quarantineInStorageTotalByLogistic (in_storage only, folded into
// total_all_stock / actual_remaining_qty_on_storage further down).
$quarantineByLogistic = [];
$quarantineTotalByLogistic = [];
$quarantineInStorageTotalByLogistic = [];
if ($hasQuarantine) {
    $qzResult = $lisani_conn->query(
        'SELECT id, logistic_id, qty_primary_package, quarantine_date, status, notes, created_at
         FROM logistic_quarantine_entries
         ORDER BY logistic_id ASC, quarantine_date ASC, created_at ASC, id ASC'
    );
    if ($qzResult instanceof mysqli_result) {
        while ($q = $qzResult->fetch_assoc()) {
            $lid = (int) $q['logistic_id'];
            $qty = (float) $q['qty_primary_package'];
            $quarantineByLogistic[$lid][] = [
                'id'              => (int) $q['id'],
                'qty'             => $qty,
                'quarantine_date' => $q['quarantine_date'],
                'status'          => $q['status'],
                'created_at'      => $q['created_at'],
                'notes'           => $q['notes'],
            ];
            $quarantineTotalByLogistic[$lid] = ($quarantineTotalByLogistic[$lid] ?? 0.0) + $qty;
            if ($q['status'] === 'in_storage') {
                $quarantineInStorageTotalByLogistic[$lid] = ($quarantineInStorageTotalByLogistic[$lid] ?? 0.0) + $qty;
            }
        }
    }
}

// Booking summary per logistic_id — ONLY from 'active' bookings (a
// completed/cancelled booking has nothing reserved any more). total_booked
// = still-reserved qty_booked sum (gross); taken = NET qty_released
// (qty_released minus any returns against those specific releases, via
// booking_item_releases — see migration_booking_item_releases.sql and the
// header comment in list_customer_bookings.php); remaining = total_booked -
// GROSS qty_released (still-reserved-but-not-yet-released qty — this one
// stays gross on purpose: a return does not reopen a release slot, it just
// means less of what was released is still physically with the customer).
// So "taken" and "remaining" together do NOT sum back to total_booked once
// a return has happened — that's expected, "taken" alone answers "how much
// is actually still out with a customer right now" while "remaining"
// answers "how much is still waiting to be released". A product with no
// active booking at all simply has no key here — the frontend shows this
// row only when one exists.
$bookingByLogistic = [];
if ($hasBookings) {
    $bkResult = $lisani_conn->query(
        "SELECT bi.logistic_id,
                SUM(bi.qty_booked) AS total_booked,
                SUM(bi.qty_released) AS total_released_gross"
         . ($hasBookingReleases ? ",
                (SELECT COALESCE(SUM(m.qty_primary_package), 0)
                 FROM booking_item_releases bir
                 JOIN logistic_movements m
                   ON m.source_movement_id = bir.movement_id AND m.movement_type = 'in'
                 JOIN booking_items bi2 ON bi2.id = bir.booking_item_id
                 WHERE bi2.logistic_id = bi.logistic_id
                   AND bi2.booking_id IN (SELECT b2.id FROM bookings b2 WHERE b2.status = 'active')
                ) AS total_returned" : '') . "
         FROM booking_items bi
         JOIN bookings b ON b.id = bi.booking_id
         WHERE b.status = 'active'
         GROUP BY bi.logistic_id"
    );
    if ($bkResult instanceof mysqli_result) {
        while ($bk = $bkResult->fetch_assoc()) {
            $totalBooked  = (float) $bk['total_booked'];
            $totalRelGross = (float) $bk['total_released_gross'];
            $totalReturned = $hasBookingReleases ? (float) $bk['total_returned'] : 0.0;
            $totalTakenNet = round($totalRelGross - $totalReturned, 2);
            $bookingByLogistic[(int) $bk['logistic_id']] = [
                'total_booked' => $totalBooked,
                'taken'        => $totalTakenNet,
                'remaining'    => round($totalBooked - $totalRelGross, 2),
            ];
        }
    }
}

// Selling totals per logistic_id — ALL customers, ALL invoice statuses,
// no filtering by status (user decision, see PROJECT_NOTES.md). Unlike
// list_customer_orders.php (which is scoped to one customer), this is
// scoped to one product across every customer. Feeds the Selling line in
// the "Transaction Details" card of the Logistic List detail fly window;
// the per-transaction breakdown behind it is loaded on demand from
// ajax/list_logistic_sales.php when that line is clicked.
$sellingByLogistic = [];
$sellResult = $lisani_conn->query(
    "SELECT logistic_id,
            SUM(qty_primary_package) AS total_qty,
            SUM(total_price) AS total_value
     FROM logistic_movements
     WHERE movement_type = 'out'
     GROUP BY logistic_id"
);
if ($sellResult instanceof mysqli_result) {
    while ($s = $sellResult->fetch_assoc()) {
        $sellingByLogistic[(int) $s['logistic_id']] = [
            'total_qty'   => $s['total_qty'],
            'total_value' => $s['total_value'],
        ];
    }
}

// Purchase totals per activity_id — disbursement transactions tagged to
// that activity (shipment-level cost: freight, customs, etc. — this is
// NOT split per product, unlike Selling above, because purchase cost is
// recorded per shipment in transaction_disbursements.activity_id, not per
// logistic_id). Same underlying data as the dashboard's Finance Report
// ledger (get_finance_report.php), aggregated here by activity_id instead
// of exposed as a flat ledger. Bank fees are summed INTO this same total
// (user decision, 10 Des 2026: "bank fee dimasukkan") — the per-transaction
// breakdown (which still shows each bank fee as its own line, same as the
// dashboard ledger) is loaded on demand from ajax/list_activity_purchases.php.
$purchaseByActivity = [];
$purchResult = $lisani_conn->query(
    "SELECT d.activity_id, SUM(t.final_amount_idr) AS total_value
     FROM transactions t
     JOIN transaction_disbursements d ON d.transaction_id = t.id
     WHERE t.category = 'disbursement'
     GROUP BY d.activity_id"
);
if ($purchResult instanceof mysqli_result) {
    while ($p = $purchResult->fetch_assoc()) {
        $purchaseByActivity[(int) $p['activity_id']] = (float) $p['total_value'];
    }
}
// disbursement_bank_fees may not exist yet on this DB — guarded the same
// way $hasDefectiveQty/$hasBookings are above. fee_currency likewise may
// not exist yet even once the table itself does (see get_finance_report.php
// for the same two-step guard) — foreign fees are converted to IDR before
// being added in, same as that file does.
if (aosTableExists($lisani_conn, 'disbursement_bank_fees')) {
    $hasFeeCurrency = aosColumnExists($lisani_conn, 'disbursement_bank_fees', 'fee_currency');
    $feeCols = $hasFeeCurrency
        ? 'bf.fee_amount, bf.fee_currency, bf.fee_exchange_rate'
        : 'bf.fee_amount, NULL AS fee_currency, NULL AS fee_exchange_rate';
    $feeResult = $lisani_conn->query(
        "SELECT d.activity_id, $feeCols
         FROM disbursement_bank_fees bf
         JOIN transactions t ON t.id = bf.transaction_id
         JOIN transaction_disbursements d ON d.transaction_id = t.id
         WHERE t.category = 'disbursement'"
    );
    if ($feeResult instanceof mysqli_result) {
        while ($f = $feeResult->fetch_assoc()) {
            $feeAmount = (float) $f['fee_amount'];
            if ($f['fee_currency'] !== null && $f['fee_currency'] !== 'IDR' && $f['fee_exchange_rate'] !== null) {
                $feeAmount *= (float) $f['fee_exchange_rate'];
            }
            $faid = (int) $f['activity_id'];
            $purchaseByActivity[$faid] = ($purchaseByActivity[$faid] ?? 0.0) + $feeAmount;
        }
    }
}

$rows = [];
while ($r = $result->fetch_assoc()) {
    $deptKey = null;
    $code    = null;
    if (preg_match('#^input/\d{4}/([^/]+)/(\d+)/$#', $r['relative_path'], $m)) {
        $deptKey = $m[1];
        $code    = $m[2];
    }
    $aid = (int) $r['activity_id'];

    // --- Calculated on the fly, never stored ---
    $primaryQty    = $r['primary_qty']              !== null ? (float) $r['primary_qty']              : null;
    $primaryUnitKg = $r['primary_unit_weight_kg']    !== null ? (float) $r['primary_unit_weight_kg']    : null;
    $secondaryKg   = $r['secondary_unit_weight_kg']  !== null ? (float) $r['secondary_unit_weight_kg']  : null;
    $secondaryRatio= $r['secondary_ratio_per_primary'] !== null ? (float) $r['secondary_ratio_per_primary'] : null;

    $primaryTotalWeightKg = ($primaryQty !== null && $primaryUnitKg !== null) ? $primaryQty * $primaryUnitKg : null;
    $secondaryQty         = ($primaryQty !== null && $secondaryRatio !== null) ? $primaryQty * $secondaryRatio : null;
    $secondaryTotalWeightKg = ($secondaryQty !== null && $secondaryKg !== null) ? $secondaryQty * $secondaryKg : null;

    // Defective stock is an independent bucket from remaining_primary_qty
    // (see PROJECT_NOTES.md, "Kolom stok terpisah untuk barang defective")
    // — sums with it here only for display, "how much is sitting in the
    // warehouse right now regardless of bucket". Gated on $hasDefectiveQty
    // (checked once via SHOW COLUMNS above) rather than touching
    // $r['defective_qty'] directly, so a DB that hasn't run the migration
    // yet never even tries to read a column that isn't there.
    $defectiveQtyRaw = $hasDefectiveQty ? $r['defective_qty'] : null;
    $defectiveQty     = $defectiveQtyRaw !== null ? (float) $defectiveQtyRaw : 0.0;
    $remainingQty     = $r['remaining_primary_qty'] !== null ? (float) $r['remaining_primary_qty'] : null;
    // Quarantine Stock (added 22 Des 2026): qty already subtracted OUT of
    // remaining_primary_qty directly by manage_quarantine.php (so
    // remaining_primary_qty = "available for sale" on its own, no further
    // math needed anywhere that already reads that column). $quarantineQty
    // (every status) is only for the "Quarantine Stock" row's own display.
    // Only the status='in_storage' portion ($quarantineInStorage) is
    // PHYSICALLY sitting in the warehouse, same as defective stock, so only
    // THAT part goes back into totals that mean "everything on the shelf"
    // (total_all_stock / actual_remaining_qty_on_storage) — a 'taken_out'
    // entry (seized by customs/karantina) never sat in storage at all.
    $quarantineQty         = $quarantineTotalByLogistic[(int) $r['id']] ?? 0.0;
    $quarantineInStorage   = $quarantineInStorageTotalByLogistic[(int) $r['id']] ?? 0.0;
    $totalAllStock    = $remainingQty !== null ? $remainingQty + $defectiveQty + $quarantineInStorage : null;

    // "Remaining Secondary Packaging" (added 23 Des 2026, user request) —
    // same treatment as "Remaining Primary Qty" just converted through
    // secondary_ratio_per_primary: remaining_secondary_qty is
    // remaining_primary_qty's own secondary-unit equivalent (NOT a
    // separately tracked column — secondary packaging is always derived
    // from the primary figures, same as $secondaryQty above), and the
    // denominator below (primary_qty MINUS every quarantine entry,
    // regardless of status — the frontend shows that subtraction as a
    // "(+N QS)" note) is likewise converted to secondary units.
    $remainingSecondaryQty = ($remainingQty !== null && $secondaryRatio !== null) ? $remainingQty * $secondaryRatio : null;
    $primaryQtyExclQuarantine   = $primaryQty !== null ? $primaryQty - $quarantineQty : null;
    $secondaryQtyExclQuarantine = ($primaryQtyExclQuarantine !== null && $secondaryRatio !== null) ? $primaryQtyExclQuarantine * $secondaryRatio : null;

    // Actual Remaining Qty on Storage: physically still in the warehouse
    // right now, in EITHER bucket, PLUS whatever is still reserved by an
    // active booking but not yet released (that stock has not left the
    // building — create_booking.php reserves it by subtracting it from
    // remaining_primary_qty/defective_qty, but it still physically sits on
    // the shelf until release_booking.php actually dispatches it). This is
    // NOT the same as total_all_stock above: total_all_stock is "stock free
    // of any booking reservation", this is "stock physically on hand"
    // (total_all_stock + still-reserved-not-yet-released booking qty, the
    // bookingByLogistic 'remaining' computed above — gross, on purpose, see
    // that block's comment).
    $bookingStillOnSite = isset($bookingByLogistic[(int) $r['id']]) ? $bookingByLogistic[(int) $r['id']]['remaining'] : 0.0;
    $actualRemainingOnStorage = $totalAllStock !== null ? round($totalAllStock + $bookingStillOnSite, 2) : null;

    // ---- Normal-stock ledger for the "Remaining Primary Qty" fly window ----
    // Steps, in order:
    //   1. 'initial'      — primary_qty as received, dated incoming_date.
    //   2/3. repeating pair, one per normal return, oldest first:
    //        'taken_so_far' — how much is still out with customers right
    //                         before this return comes back (net of any
    //                         earlier returns already subtracted), dated at
    //                         the most recent take before this return.
    //        'return'       — the return itself: qty, who, date + time.
    //   'quarantine'      — (added 22 Des 2026) one per quarantine entry,
    //                        merged in chronologically with the take/return
    //                        pairs below (by date, then created_at) since it
    //                        also pulls straight out of remaining_primary_qty
    //                        — qty taken + the entry's own date/notes.
    //   4. 'final'         — remaining_primary_qty (authoritative DB value),
    //                        dated at whichever event (take, return, or
    //                        quarantine) happened last. If there were never
    //                        any such events at all, this repeats the
    //                        initial date with no time.
    $normalLedger = [
        ['type' => 'initial', 'qty' => $r['primary_qty'], 'date' => $r['incoming_date'], 'time' => null],
    ];
    // Movements (out/in, normal bucket) and quarantine entries are two
    // separate queries/shapes — merged into one chronological timeline here
    // (sorted by date, then by created_at as the tiebreaker) so the ledger
    // reads as a single running story instead of movements-then-quarantine.
    $movs = $normalMovementsByLogistic[(int) $r['id']] ?? [];
    $quarantineForLedger = $quarantineByLogistic[(int) $r['id']] ?? [];
    $ledgerEvents = [];
    foreach ($movs as $mv) {
        $ledgerEvents[] = ['kind' => 'movement', 'date' => $mv['movement_date'], 'created_at' => $mv['created_at'], 'data' => $mv];
    }
    foreach ($quarantineForLedger as $q) {
        $ledgerEvents[] = ['kind' => 'quarantine', 'date' => $q['quarantine_date'], 'created_at' => $q['created_at'], 'data' => $q];
    }
    usort($ledgerEvents, function ($a, $b) {
        return [$a['date'], $a['created_at']] <=> [$b['date'], $b['created_at']];
    });

    $runningOut  = 0.0;
    $lastOutDate = null;
    $lastOutTime = null;
    $lastAnyDate = $r['incoming_date'];
    $lastAnyTime = null;
    foreach ($ledgerEvents as $ev) {
        if ($ev['kind'] === 'quarantine') {
            $q = $ev['data'];
            $normalLedger[] = [
                'type'   => 'quarantine',
                'qty'    => $q['qty'],
                'status' => $q['status'],
                'notes'  => $q['notes'],
                'date'   => $q['quarantine_date'],
                'time'   => $q['created_at'],
            ];
            $lastAnyDate = $q['quarantine_date'];
            $lastAnyTime = $q['created_at'];
            continue;
        }
        $mv = $ev['data'];
        $mvQty = (float) $mv['qty_primary_package'];
        if ($mv['movement_type'] === 'out') {
            $runningOut += $mvQty;
            $lastOutDate = $mv['movement_date'];
            $lastOutTime = $mv['created_at'];
            $lastAnyDate = $mv['movement_date'];
            $lastAnyTime = $mv['created_at'];
        } else { // 'in' = normal return
            $normalLedger[] = [
                'type' => 'taken_so_far',
                'qty'  => $runningOut,
                'date' => $lastOutDate,
                'time' => $lastOutTime,
            ];
            $normalLedger[] = [
                'type'          => 'return',
                'qty'           => $mvQty,
                'customer_name' => $mv['customer_name'],
                'date'          => $mv['movement_date'],
                'time'          => $mv['created_at'],
            ];
            $runningOut -= $mvQty;
            $lastAnyDate = $mv['movement_date'];
            $lastAnyTime = $mv['created_at'];
        }
    }
    $normalLedger[] = [
        'type' => 'final',
        'qty'  => $r['remaining_primary_qty'],
        'date' => $lastAnyDate,
        'time' => $lastAnyTime,
    ];

    $rows[] = [
        'id'                         => (int) $r['id'],
        'activity_id'                => $aid,
        'activity_code'              => $code ?? '-',
        'activity_name'              => $r['product_name'],
        'department'                 => $deptLabelByKey[$deptKey] ?? ($deptKey ?? '-'),
        'incoming_date'              => $r['incoming_date'],
        'primary_qty'                => $r['primary_qty'],
        // Denominator for the "X / Y (+N QS)" display (added 23 Des 2026) —
        // primary_qty with every quarantine entry (any status) subtracted
        // out, since quarantine is no longer part of what CAN ever become
        // available for sale again as a normal unit. Y above; N = quarantine_qty.
        'primary_qty_excl_quarantine' => $primaryQtyExclQuarantine !== null ? round($primaryQtyExclQuarantine, 2) : null,
        'primary_unit_label'         => $r['primary_unit_label'],
        'primary_unit_weight_kg'     => $primaryUnitKg,
        'primary_total_weight_kg'    => $primaryTotalWeightKg,
        'remaining_primary_qty'      => $r['remaining_primary_qty'],
        'quarantine_qty'             => round($quarantineQty, 2),
        // Split by status (added 23 Des 2026) so the frontend can show
        // "X STILL IN STORAGE + Y TAKEN OUT" next to the Quarantine Stock
        // total — quarantine_qty_taken_out isn't sent separately, the
        // frontend derives it as quarantine_qty - quarantine_qty_in_storage.
        'quarantine_qty_in_storage'  => round($quarantineInStorage, 2),
        'normal_stock_ledger'        => $normalLedger,
        'defective_qty'              => $defectiveQtyRaw,
        'total_all_stock'            => $totalAllStock,
        'actual_remaining_qty_on_storage' => $actualRemainingOnStorage,
        'defective_history'          => $defectiveHistory[(int) $r['id']] ?? [],
        // null when this product has no active booking at all (see
        // $bookingByLogistic above) — the frontend uses that to decide
        // whether to show the Booking row at all.
        'booking'                    => $bookingByLogistic[(int) $r['id']] ?? null,
        'secondary_qty'              => $secondaryQty,
        // Added 23 Des 2026 for the new "Remaining Secondary Packaging" row
        // — same shape as remaining_primary_qty / primary_qty_excl_quarantine
        // above, just in secondary units. Null whenever secondary_ratio isn't
        // set (same condition $secondaryQty itself already depends on).
        'remaining_secondary_qty'          => $remainingSecondaryQty !== null ? round($remainingSecondaryQty, 2) : null,
        'secondary_qty_excl_quarantine'    => $secondaryQtyExclQuarantine !== null ? round($secondaryQtyExclQuarantine, 2) : null,
        'secondary_unit_label'       => $r['secondary_unit_label'],
        'secondary_unit_weight_kg'   => $secondaryKg,
        'secondary_ratio_per_primary' => $secondaryRatio,
        'secondary_total_weight_kg'  => $secondaryTotalWeightKg,
        'documents' => [
            'shipper'   => $docCounts[$aid]['shipper']   ?? 0,
            'custom'    => $docCounts[$aid]['custom']    ?? 0,
            'consignee' => $docCounts[$aid]['consignee'] ?? 0,
        ],
        // null-safe default: a product that has never been sold at all has
        // no entry in $sellingByLogistic.
        'selling' => $sellingByLogistic[(int) $r['id']] ?? ['total_qty' => 0, 'total_value' => 0],
        // Keyed by activity_id, NOT this row's own id — every product
        // (logistic_id) under the same activity shows the SAME purchase
        // total, since it's a shipment-level cost (see comment above).
        'purchase' => ['total_value' => $purchaseByActivity[$aid] ?? 0.0],
        // Profit = Selling total_value (this product) - Purchase total_value
        // (this product's whole activity/shipment cost). Simple subtraction,
        // not its own ledger — NOT split further if an activity has several
        // products, so summing "profit" across every product under one
        // activity will double-count that shipment's purchase cost; this is
        // a per-card figure, not meant to be aggregated (user request,
        // 10 Des 2026).
        'profit' => (float) ($sellingByLogistic[(int) $r['id']]['total_value'] ?? 0)
                  - (float) ($purchaseByActivity[$aid] ?? 0.0),
    ];
}

logListOut(['ok' => true, 'data' => $rows]);