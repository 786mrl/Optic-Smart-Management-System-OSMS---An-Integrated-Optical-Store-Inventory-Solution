<?php
// lisani_aos/ajax/save_storage_cost_config.php
// POST logistic_id, cost_type ('none'|'variable'|'fixed'),
//      storage_name, rate_amount, rate_unit ('kg'|'primary'|'secondary'),
//      period_days, fixed_amount
//
// First-time choice (no existing config row, or existing cost_type IS NULL)
// -> saved directly, no password. Editing fields WITHOUT changing cost_type
// (e.g. tweaking the rate on an existing 'variable' config) -> saved
// directly too; period overrides are kept (editing the rate doesn't
// invalidate period boundaries). Only an actual CATEGORY SWITCH away from an
// existing 'variable'/'fixed' config requires the shared re-verify guard
// (same pattern as update_logistic.php / delete_logistic.php), and wipes
// every storage_cost_period_overrides row for this logistic -- per user
// decision, switching categories discards all period data.

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Invalid session.']);
    exit;
}

require_once __DIR__ . '/../db_config.php'; // -> $lisani_conn

$logisticId = (int) ($_POST['id'] ?? ($_POST['logistic_id'] ?? 0));
$costType   = trim($_POST['cost_type'] ?? '');
$fixedMode  = trim($_POST['fixed_mode'] ?? '');
$storageName= strtoupper(trim($_POST['storage_name'] ?? ''));
$rateUnit   = trim($_POST['rate_unit'] ?? '');
$periodDays = (int) ($_POST['period_days'] ?? 30);

function scs_clean($raw) {
    if ($raw === null) return null;
    $raw = str_replace(',', '', trim((string) $raw));
    if ($raw === '' || !is_numeric($raw)) return null;
    return (float) $raw;
}
$rateAmount  = scs_clean($_POST['rate_amount'] ?? null);
$fixedAmount = scs_clean($_POST['fixed_amount'] ?? null);

if ($logisticId <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Product is missing.']);
    exit;
}
if (!in_array($costType, ['none', 'variable', 'fixed'], true)) {
    echo json_encode(['ok' => false, 'message' => 'Invalid storage cost type.']);
    exit;
}
if ($periodDays <= 0) $periodDays = 30;

if ($costType === 'variable') {
    if ($storageName === '') {
        echo json_encode(['ok' => false, 'message' => 'Storage name is required.']);
        exit;
    }
    if (!in_array($rateUnit, ['kg', 'primary', 'secondary'], true)) {
        echo json_encode(['ok' => false, 'message' => 'Select a valid rate unit.']);
        exit;
    }
    if ($rateAmount === null || $rateAmount <= 0) {
        echo json_encode(['ok' => false, 'message' => 'Enter a valid storage cost rate.']);
        exit;
    }
}
if ($costType === 'fixed') {
    if (!in_array($fixedMode, ['one_time', 'recurring'], true)) {
        echo json_encode(['ok' => false, 'message' => 'Select how the fixed cost repeats.']);
        exit;
    }
    if ($fixedMode === 'recurring' && $periodDays <= 0) $periodDays = 30;
    if ($fixedAmount === null || $fixedAmount < 0) {
        echo json_encode(['ok' => false, 'message' => 'Enter a valid fixed cost amount.']);
        exit;
    }
}

$st = $lisani_conn->prepare('SELECT cost_type, fixed_mode FROM storage_cost_configs WHERE logistic_id = ? LIMIT 1');
$st->bind_param('i', $logisticId);
$st->execute();
$existing = $st->get_result()->fetch_assoc();
$st->close();

$existingType = $existing['cost_type'] ?? null;
$existingFixedMode = $existing['fixed_mode'] ?? null;
// A switch = either a different cost_type entirely, or (new 21 Dec 2026)
// staying on 'fixed' but changing its sub-mode (one_time <-> recurring) --
// that changes how the whole batch is billed just as much as a category
// switch would, so it gets the same reverify + wipe treatment.
$isSwitch = $existingType !== null && in_array($existingType, ['variable', 'fixed'], true) && (
    $existingType !== $costType
    || ($existingType === 'fixed' && $costType === 'fixed' && $existingFixedMode !== null && $existingFixedMode !== $fixedMode)
);

if ($isSwitch) {
    require_once __DIR__ . '/_require_reverify.php';
    aos_require_recent_reverify(); // exits with ['success' => false, ...] if the 120s window expired
}

$lisani_conn->begin_transaction();
try {
    if ($isSwitch) {
        $del = $lisani_conn->prepare('DELETE FROM storage_cost_period_overrides WHERE logistic_id = ?');
        $del->bind_param('i', $logisticId);
        $del->execute();
        $del->close();
    }

    $storageNameOrNull = $costType === 'variable' && $storageName !== '' ? $storageName : null;
    $rateUnitOrNull     = $costType === 'variable' ? $rateUnit : null;
    $rateAmountOrNull   = $costType === 'variable' ? $rateAmount : null;
    $fixedAmountOrNull  = $costType === 'fixed' ? $fixedAmount : null;
    $fixedModeOrNull    = $costType === 'fixed' ? $fixedMode : null;
    $userId = (int) $_SESSION['user_id'];

    if ($existing) {
        $u = $lisani_conn->prepare(
            'UPDATE storage_cost_configs
             SET cost_type = ?, fixed_mode = ?, storage_name = ?, rate_amount = ?, rate_unit = ?, period_days = ?, fixed_amount = ?
             WHERE logistic_id = ?'
        );
        $u->bind_param('sssdsidi', $costType, $fixedModeOrNull, $storageNameOrNull, $rateAmountOrNull, $rateUnitOrNull, $periodDays, $fixedAmountOrNull, $logisticId);
        $u->execute();
        $u->close();
    } else {
        $i = $lisani_conn->prepare(
            'INSERT INTO storage_cost_configs (logistic_id, cost_type, fixed_mode, storage_name, rate_amount, rate_unit, period_days, fixed_amount, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $i->bind_param('isssdsidi', $logisticId, $costType, $fixedModeOrNull, $storageNameOrNull, $rateAmountOrNull, $rateUnitOrNull, $periodDays, $fixedAmountOrNull, $userId);
        $i->execute();
        $i->close();
    }

    $lisani_conn->commit();
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    $lisani_conn->rollback();
    error_log('save_storage_cost_config.php: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'message' => 'Failed to save storage cost settings.']);
}