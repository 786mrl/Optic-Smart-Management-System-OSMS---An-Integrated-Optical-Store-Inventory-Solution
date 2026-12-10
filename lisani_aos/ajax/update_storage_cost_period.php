<?php
// lisani_aos/ajax/update_storage_cost_period.php
// POST logistic_id, batch_type ('initial'|'defective'), batch_ref_id (0 for
// initial), period_index, start_date -> saves/overwrites ONE period's start
// date override. Every later period in that same batch shifts forward
// automatically because the period builder (storage_cost_helper.php,
// sc_build_periods()) always derives period N+1's start from period N's
// (possibly overridden) end -- nothing else needs to be written here.
// No password gate: this only edits a display calendar, not money already
// recorded against a real transaction (see PROJECT_NOTES.md point #6).

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Invalid session.']);
    exit;
}

require_once __DIR__ . '/../db_config.php'; // -> $lisani_conn

$logisticId  = (int) ($_POST['logistic_id'] ?? 0);
$batchType   = trim($_POST['batch_type'] ?? '');
$batchRefId  = (int) ($_POST['batch_ref_id'] ?? 0);
$periodIndex = (int) ($_POST['period_index'] ?? 0);
$startDate   = trim($_POST['start_date'] ?? '');

if ($logisticId <= 0 || $periodIndex <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid request.']);
    exit;
}
if (!in_array($batchType, ['initial', 'defective'], true)) {
    echo json_encode(['ok' => false, 'message' => 'Invalid batch.']);
    exit;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    echo json_encode(['ok' => false, 'message' => 'Invalid date.']);
    exit;
}

$st = $lisani_conn->prepare('SELECT cost_type FROM storage_cost_configs WHERE logistic_id = ? LIMIT 1');
$st->bind_param('i', $logisticId);
$st->execute();
$cfg = $st->get_result()->fetch_assoc();
$st->close();
if (!$cfg || $cfg['cost_type'] !== 'variable') {
    echo json_encode(['ok' => false, 'message' => 'This product is not set to Variable storage cost.']);
    exit;
}

$st = $lisani_conn->prepare(
    'INSERT INTO storage_cost_period_overrides (logistic_id, batch_type, batch_ref_id, period_index, start_date, updated_by)
     VALUES (?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE start_date = VALUES(start_date), updated_by = VALUES(updated_by)'
);
$userId = (int) $_SESSION['user_id'];
$st->bind_param('isiisi', $logisticId, $batchType, $batchRefId, $periodIndex, $startDate, $userId);

if (!$st->execute()) {
    echo json_encode(['ok' => false, 'message' => 'Failed to save the period date.']);
    exit;
}
$st->close();

echo json_encode(['ok' => true]);
