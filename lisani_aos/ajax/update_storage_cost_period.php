<?php
// lisani_aos/ajax/update_storage_cost_period.php
// POST logistic_id, batch_type ('initial'|'defective'|'quarantine'), batch_ref_id (0 for
// initial), period_index, start_date, amount (optional) -> saves/overwrites
// ONE period's start date and/or (Fixed/recurring only, added 21 Dec 2026)
// its flat cost amount. Every later period in that same batch shifts
// forward automatically because the period builders (storage_cost_helper.php,
// sc_build_periods() / sc_build_fixed_recurring_periods()) always derive
// period N+1's start from period N's (possibly overridden) end -- nothing
// else needs to be written here.
// No password gate: this only edits a display calendar / a not-yet-billed
// period's flat amount, not money already recorded against a real
// transaction (see PROJECT_NOTES.md point #6, Disbursement is not wired up
// yet).
//
// `start_date` is ALWAYS required and always written -- both the "edit
// date" and "edit amount" dialogs on the client resend the period's
// CURRENT start_date even when only the other field changed, so this
// endpoint never has to guess which field the user actually meant to edit.
// `amount` is optional: when omitted (or blank), any existing amount
// override for this period is left untouched (COALESCE below), not cleared
// -- so editing just the date never wipes out a previously-entered amount.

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
$amountRaw   = $_POST['amount'] ?? null;

if ($logisticId <= 0 || $periodIndex <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid request.']);
    exit;
}
if (!in_array($batchType, ['initial', 'defective', 'quarantine'], true)) {
    echo json_encode(['ok' => false, 'message' => 'Invalid batch.']);
    exit;
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    echo json_encode(['ok' => false, 'message' => 'Invalid date.']);
    exit;
}

$amount = null;
$amountProvided = $amountRaw !== null && trim((string) $amountRaw) !== '';
if ($amountProvided) {
    $cleaned = str_replace(',', '', trim((string) $amountRaw));
    if (!is_numeric($cleaned) || (float) $cleaned < 0) {
        echo json_encode(['ok' => false, 'message' => 'Invalid amount.']);
        exit;
    }
    $amount = (float) $cleaned;
}

$st = $lisani_conn->prepare('SELECT cost_type, fixed_mode FROM storage_cost_configs WHERE logistic_id = ? LIMIT 1');
$st->bind_param('i', $logisticId);
$st->execute();
$cfg = $st->get_result()->fetch_assoc();
$st->close();
if (!$cfg || !in_array($cfg['cost_type'], ['variable', 'fixed'], true)) {
    echo json_encode(['ok' => false, 'message' => 'This product is not set to a per-period storage cost.']);
    exit;
}
if ($amountProvided && !($cfg['cost_type'] === 'fixed' && $cfg['fixed_mode'] === 'recurring')) {
    echo json_encode(['ok' => false, 'message' => 'Only Fixed (per-period) storage cost supports editing a period\'s amount.']);
    exit;
}

$userId = (int) $_SESSION['user_id'];
$amountParam = $amountProvided ? $amount : null; // NULL here on purpose: ON DUPLICATE below keeps the existing value instead of wiping it

$st = $lisani_conn->prepare(
    'INSERT INTO storage_cost_period_overrides (logistic_id, batch_type, batch_ref_id, period_index, start_date, amount_override, updated_by)
     VALUES (?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
       start_date = VALUES(start_date),
       amount_override = COALESCE(VALUES(amount_override), amount_override),
       updated_by = VALUES(updated_by)'
);
$st->bind_param('isiisdi', $logisticId, $batchType, $batchRefId, $periodIndex, $startDate, $amountParam, $userId);

if (!$st->execute()) {
    echo json_encode(['ok' => false, 'message' => 'Failed to save the period.']);
    exit;
}
$st->close();

echo json_encode(['ok' => true]);