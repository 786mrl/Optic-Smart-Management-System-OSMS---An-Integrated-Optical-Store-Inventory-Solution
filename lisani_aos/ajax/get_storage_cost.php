<?php
// lisani_aos/ajax/get_storage_cost.php
// GET logistic_id -> everything the "Storage Cost" card in logDetailOverlay
// needs: whether incoming_date exists (card is hidden entirely if not),
// whether a cost_type has been chosen yet (drives the "glow" state), the
// config fields, and -- only when cost_type='variable' -- every derived
// batch with its computed period list. See storage_cost_helper.php for how
// batches/periods are derived (nothing here is stored except config +
// per-period start-date overrides).

ini_set('display_errors', '0');
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function aos_json(array $payload): void
{
    $noise = ob_get_clean();
    if ($noise !== false && trim($noise) !== '') {
        error_log('get_storage_cost.php stray output: ' . $noise);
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

$logisticId = (int) ($_GET['logistic_id'] ?? 0);
if ($logisticId <= 0) {
    aos_fail('Product is missing.');
}

try {
    $derived = sc_load_batches($lisani_conn, $logisticId);
    if ($derived === null) {
        aos_fail('Product was not found.');
    }
    $product = $derived['product'];
    $hasIncomingDate = $product['incoming_date'] !== null;

    $st = $lisani_conn->prepare(
        'SELECT cost_type, fixed_mode, storage_name, rate_amount, rate_unit, period_days, fixed_amount
         FROM storage_cost_configs WHERE logistic_id = ? LIMIT 1'
    );
    $st->bind_param('i', $logisticId);
    $st->execute();
    $cfg = $st->get_result()->fetch_assoc();
    $st->close();

    $costType   = $cfg['cost_type']   ?? null;
    $fixedMode  = $cfg['fixed_mode']  ?? null;
    $periodDays = $cfg ? (int) $cfg['period_days'] : 30;

    $data = [
        'logistic_id'              => $logisticId,
        'product_name'             => $product['product_name'],
        'primary_unit_label'       => $product['primary_unit_label'],
        'secondary_unit_label'     => $product['secondary_unit_label'],
        'has_incoming_date'        => $hasIncomingDate,
        'configured'               => $costType !== null,
        'cost_type'                => $costType,
        'fixed_mode'               => $fixedMode,
        'storage_name'             => $cfg['storage_name'] ?? null,
        'rate_amount'              => $cfg && $cfg['rate_amount'] !== null ? (float) $cfg['rate_amount'] : null,
        'rate_unit'                => $cfg['rate_unit'] ?? null,
        'period_days'              => $periodDays,
        'fixed_amount'             => $cfg && $cfg['fixed_amount'] !== null ? (float) $cfg['fixed_amount'] : null,
        'batches'                  => [],
        'grand_total_cost'         => 0.0,
    ];

    // Load all saved period overrides for this logistic (start_date, and --
    // Fixed/recurring only -- a per-period amount override), keyed by
    // "batch_type:batch_ref_id" -> [period_index => {start_date, amount}].
    // Built once and reused by both the Variable and Fixed/recurring
    // builders below.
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

    if ($hasIncomingDate && $costType === 'variable' && $cfg['rate_amount'] !== null && $cfg['rate_unit'] !== null) {
        $grandTotal = 0.0;
        foreach ($derived['batches'] as $i => $batch) {
            $key = $batch['batch_type'] . ':' . $batch['batch_ref_id'];
            $periods = sc_build_periods(
                $derived['batches'],
                $derived['events'],
                $i,
                $periodDays,
                $overridesByBatch[$key] ?? [],
                (float) $cfg['rate_amount'],
                $cfg['rate_unit'],
                $product['primary_unit_weight_kg'],
                $product['secondary_unit_weight_kg']
            );
            $batchTotal = 0.0;
            foreach ($periods as $p) { $batchTotal += (float) ($p['cost'] ?? 0); }
            $grandTotal += $batchTotal;

            $data['batches'][] = [
                'batch_type'   => $batch['batch_type'],
                'batch_ref_id' => $batch['batch_ref_id'],
                'label'        => $batch['label'],
                'start_date'   => $batch['start_date'],
                'periods'      => $periods,
                'total_cost'   => round($batchTotal, 2),
            ];
        }
        $data['grand_total_cost'] = round($grandTotal, 2);
    } elseif ($hasIncomingDate && $costType === 'fixed' && $fixedMode === 'recurring' && $cfg['fixed_amount'] !== null) {
        $grandTotal = 0.0;
        foreach ($derived['batches'] as $i => $batch) {
            $key = $batch['batch_type'] . ':' . $batch['batch_ref_id'];
            $periods = sc_build_fixed_recurring_periods(
                $derived['batches'],
                $derived['events'],
                $i,
                $periodDays,
                $overridesByBatch[$key] ?? [],
                (float) $cfg['fixed_amount']
            );
            $batchTotal = 0.0;
            foreach ($periods as $p) { $batchTotal += (float) ($p['cost'] ?? 0); }
            $grandTotal += $batchTotal;

            $data['batches'][] = [
                'batch_type'   => $batch['batch_type'],
                'batch_ref_id' => $batch['batch_ref_id'],
                'label'        => $batch['label'],
                'start_date'   => $batch['start_date'],
                'periods'      => $periods,
                'total_cost'   => round($batchTotal, 2),
            ];
        }
        $data['grand_total_cost'] = round($grandTotal, 2);
    } elseif ($hasIncomingDate && $costType === 'fixed' && $fixedMode === 'one_time' && $cfg['fixed_amount'] !== null) {
        $today = (new DateTime('today'))->format('Y-m-d');
        $grandTotal = 0.0;
        foreach ($derived['batches'] as $i => $batch) {
            $depletedOn = sc_find_depletion_date($derived['batches'], $derived['events'], $batch['bucket'], $i, $today);
            $cost = round((float) $cfg['fixed_amount'], 2);
            $grandTotal += $cost;

            $data['batches'][] = [
                'batch_type'   => $batch['batch_type'],
                'batch_ref_id' => $batch['batch_ref_id'],
                'label'        => $batch['label'],
                'start_date'   => $batch['start_date'],
                'one_time'     => [
                    'start_date'   => $batch['start_date'],
                    'depleted_on'  => $depletedOn,
                    'is_ongoing'   => $depletedOn === null,
                    'cost'         => $cost,
                ],
                'periods'      => [],
                'total_cost'   => $cost,
            ];
        }
        $data['grand_total_cost'] = round($grandTotal, 2);
    }

    aos_json(['ok' => true, 'data' => $data]);
} catch (Throwable $e) {
    error_log('get_storage_cost.php: ' . $e->getMessage());
    aos_fail('Failed to load storage cost.');
}