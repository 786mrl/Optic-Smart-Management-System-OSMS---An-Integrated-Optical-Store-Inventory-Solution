<?php
// lisani_aos/ajax/list_storage_cost_payable.php
// GET activity_id -> every Storage Cost period/bill, across ALL products
// (logistics rows) under that activity code, that still has an unpaid
// remainder -- i.e. total_cost (same computation as get_storage_cost.php)
// minus SUM(storage_cost_disbursements.amount_paid) for that exact period,
// > 0.01. Feeds the "Storage Cost" picker fly window in the Disbursement
// wizard (transaction_content.php), opened when Disbursement Category =
// STORAGE COST. Mirrors get_storage_cost.php's computation 1:1 (same
// storage_cost_helper.php functions, same field names per batch/period) so
// the numbers the user sees here always match the Logistic List card --
// just scoped to one activity code and filtered to "still owed".
//
// Response shape:
// { ok:true, data: { activity_id, items: [
//     { logistic_id, product_name, batch_type, batch_ref_id, period_index,
//       label, date_range, total_cost, paid_so_far, remaining, is_one_time }
// ] } }
// `label`/`date_range` are display-only strings built here so the picker
// doesn't need to know the Variable vs Fixed/recurring vs Fixed/one_time
// field-name differences (month_label vs start_date/depleted_on, etc.).

ini_set('display_errors', '0');
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function aos_json(array $payload): void
{
    $noise = ob_get_clean();
    if ($noise !== false && trim($noise) !== '') {
        error_log('list_storage_cost_payable.php stray output: ' . $noise);
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    $json = json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) $json = '{"ok":false,"message":"Failed to encode the response."}';
    echo $json;
    exit;
}
function aos_fail(string $message): void { aos_json(['ok' => false, 'message' => $message]); }

if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    aos_fail('Session expired. Please log in again.');
}

require_once dirname(__DIR__) . '/db_config.php'; // -> $lisani_conn
require_once __DIR__ . '/storage_cost_helper.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$activityId = (int) ($_GET['activity_id'] ?? 0);
if ($activityId <= 0) {
    aos_fail('Activity Code is missing.');
}

try {
    // Every product (logistics row) under this activity code that actually
    // has a Storage Cost configured (variable, or fixed with a mode) --
    // 'none'/unconfigured rows never produce anything payable.
    $st = $lisani_conn->prepare(
        'SELECT l.id AS logistic_id, l.product_name,
                c.cost_type, c.fixed_mode, c.rate_amount, c.rate_unit, c.period_days, c.fixed_amount
         FROM logistics l
         JOIN storage_cost_configs c ON c.logistic_id = l.id
         WHERE l.activity_id = ? AND c.cost_type IN (\'variable\', \'fixed\')'
    );
    $st->bind_param('i', $activityId);
    $st->execute();
    $products = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();

    $items = [];

    foreach ($products as $prod) {
        $logisticId = (int) $prod['logistic_id'];
        $derived = sc_load_batches($lisani_conn, $logisticId);
        if ($derived === null) {
            continue; // product vanished between the two queries, skip it
        }
        $product     = $derived['product'];
        if ($product['incoming_date'] === null) {
            continue; // Storage Cost card itself is hidden without an incoming date
        }
        $periodDays  = (int) ($prod['period_days'] ?: 30);

        // Already-paid sums for THIS product, keyed the same way the
        // overrides are keyed in get_storage_cost.php: "batch_type:batch_ref_id" -> [period_index => paid_so_far]
        $paidByKey = [];
        $pd = $lisani_conn->prepare(
            'SELECT batch_type, batch_ref_id, period_index, SUM(amount_paid) AS paid
             FROM storage_cost_disbursements
             WHERE logistic_id = ?
             GROUP BY batch_type, batch_ref_id, period_index'
        );
        $pd->bind_param('i', $logisticId);
        $pd->execute();
        $pdRes = $pd->get_result();
        while ($r = $pdRes->fetch_assoc()) {
            $key = $r['batch_type'] . ':' . $r['batch_ref_id'];
            $paidByKey[$key][(int) $r['period_index']] = (float) $r['paid'];
        }
        $pd->close();

        // Saved period-start-date overrides (same table/shape get_storage_cost.php reads).
        $overridesByBatch = [];
        $ov = $lisani_conn->prepare(
            'SELECT batch_type, batch_ref_id, period_index, start_date, amount_override
             FROM storage_cost_period_overrides WHERE logistic_id = ?'
        );
        $ov->bind_param('i', $logisticId);
        $ov->execute();
        $ovRes = $ov->get_result();
        while ($r = $ovRes->fetch_assoc()) {
            $key = $r['batch_type'] . ':' . $r['batch_ref_id'];
            $overridesByBatch[$key][(int) $r['period_index']] = [
                'start_date' => $r['start_date'],
                'amount'     => $r['amount_override'] !== null ? (float) $r['amount_override'] : null,
            ];
        }
        $ov->close();

        if ($prod['cost_type'] === 'variable' && $prod['rate_amount'] !== null && $prod['rate_unit'] !== null) {
            foreach ($derived['batches'] as $i => $batch) {
                $key = $batch['batch_type'] . ':' . $batch['batch_ref_id'];
                $periods = sc_build_periods(
                    $derived['batches'], $derived['events'], $i, $periodDays,
                    $overridesByBatch[$key] ?? [],
                    (float) $prod['rate_amount'], $prod['rate_unit'],
                    $product['primary_unit_weight_kg'], $product['secondary_unit_weight_kg']
                );
                foreach ($periods as $p) {
                    $cost = (float) ($p['cost'] ?? 0);
                    if ($cost <= 0) continue;
                    $paid = (float) ($paidByKey[$key][(int) $p['index']] ?? 0);
                    $remaining = round($cost - $paid, 2);
                    if ($remaining <= 0.01) continue;
                    $items[] = [
                        'logistic_id'   => $logisticId,
                        'product_name'  => $product['product_name'],
                        'batch_type'    => $batch['batch_type'],
                        'batch_ref_id'  => (int) $batch['batch_ref_id'],
                        'period_index'  => (int) $p['index'],
                        'label'         => $batch['label'] . ' — ' . ($p['month_label'] ?? ('Period ' . ((int) $p['index'] + 1))),
                        'date_range'    => ($p['start_date'] ?? '') . ' → ' . ($p['end_date'] ?? ''),
                        'total_cost'    => round($cost, 2),
                        'paid_so_far'   => round($paid, 2),
                        'remaining'     => $remaining,
                        'is_one_time'   => false,
                    ];
                }
            }
        } elseif ($prod['cost_type'] === 'fixed' && $prod['fixed_mode'] === 'recurring' && $prod['fixed_amount'] !== null) {
            foreach ($derived['batches'] as $i => $batch) {
                $key = $batch['batch_type'] . ':' . $batch['batch_ref_id'];
                $periods = sc_build_fixed_recurring_periods(
                    $derived['batches'], $derived['events'], $i, $periodDays,
                    $overridesByBatch[$key] ?? [], (float) $prod['fixed_amount']
                );
                foreach ($periods as $p) {
                    $cost = (float) ($p['cost'] ?? 0);
                    if ($cost <= 0) continue;
                    $paid = (float) ($paidByKey[$key][(int) $p['index']] ?? 0);
                    $remaining = round($cost - $paid, 2);
                    if ($remaining <= 0.01) continue;
                    $items[] = [
                        'logistic_id'   => $logisticId,
                        'product_name'  => $product['product_name'],
                        'batch_type'    => $batch['batch_type'],
                        'batch_ref_id'  => (int) $batch['batch_ref_id'],
                        'period_index'  => (int) $p['index'],
                        'label'         => $batch['label'] . ' — ' . ($p['month_label'] ?? ('Period ' . ((int) $p['index'] + 1))),
                        'date_range'    => ($p['start_date'] ?? '') . ' → ' . ($p['end_date'] ?? ''),
                        'total_cost'    => round($cost, 2),
                        'paid_so_far'   => round($paid, 2),
                        'remaining'     => $remaining,
                        'is_one_time'   => false,
                    ];
                }
            }
        } elseif ($prod['cost_type'] === 'fixed' && $prod['fixed_mode'] === 'one_time' && $prod['fixed_amount'] !== null) {
            $today = (new DateTime('today'))->format('Y-m-d');
            foreach ($derived['batches'] as $i => $batch) {
                $key = $batch['batch_type'] . ':' . $batch['batch_ref_id'];
                $cost = round((float) $prod['fixed_amount'], 2);
                if ($cost <= 0) continue;
                $paid = (float) ($paidByKey[$key][0] ?? 0); // one_time bills always use the pseudo period_index 0
                $remaining = round($cost - $paid, 2);
                if ($remaining <= 0.01) continue;
                $depletedOn = sc_find_depletion_date($derived['batches'], $derived['events'], $batch['bucket'], $i, $today);
                $items[] = [
                    'logistic_id'   => $logisticId,
                    'product_name'  => $product['product_name'],
                    'batch_type'    => $batch['batch_type'],
                    'batch_ref_id'  => (int) $batch['batch_ref_id'],
                    'period_index'  => 0,
                    'label'         => $batch['label'] . ' — One-Time Storage Cost',
                    'date_range'    => $batch['start_date'] . ' → ' . ($depletedOn ?: 'Ongoing'),
                    'total_cost'    => $cost,
                    'paid_so_far'   => round($paid, 2),
                    'remaining'     => $remaining,
                    'is_one_time'   => true,
                ];
            }
        }
    }

    aos_json(['ok' => true, 'data' => ['activity_id' => $activityId, 'items' => $items]]);
} catch (Throwable $e) {
    error_log('list_storage_cost_payable.php: ' . $e->getMessage());
    aos_fail('Failed to load payable storage cost.');
}