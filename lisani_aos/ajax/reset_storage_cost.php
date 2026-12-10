<?php
// lisani_aos/ajax/reset_storage_cost.php
// POST logistic_id -> wipes storage cost back to "not configured yet"
// (cost_type NULL) for this product: deletes the storage_cost_configs row
// entirely (not just cost_type -> NULL, since storage_name/rate_amount/etc.
// would otherwise sit around stale) and every
// storage_cost_period_overrides row for it. Always reverify-gated (unlike
// save_storage_cost_config.php, which only gates an actual category
// SWITCH) -- Reset is explicitly "make it like new again" regardless of
// which category it's currently in, per user request 10 Dec 2026.

session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Invalid session.']);
    exit;
}

require_once __DIR__ . '/../db_config.php'; // -> $lisani_conn

$logisticId = (int) ($_POST['id'] ?? ($_POST['logistic_id'] ?? 0));
if ($logisticId <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Product is missing.']);
    exit;
}

require_once __DIR__ . '/_require_reverify.php';
aos_require_recent_reverify(); // exits with ['success' => false, ...] on failure — NOT ['ok' => false]

$lisani_conn->begin_transaction();
try {
    $del1 = $lisani_conn->prepare('DELETE FROM storage_cost_period_overrides WHERE logistic_id = ?');
    $del1->bind_param('i', $logisticId);
    $del1->execute();
    $del1->close();

    $del2 = $lisani_conn->prepare('DELETE FROM storage_cost_configs WHERE logistic_id = ?');
    $del2->bind_param('i', $logisticId);
    $del2->execute();
    $del2->close();

    $lisani_conn->commit();
    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    $lisani_conn->rollback();
    error_log('reset_storage_cost.php: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'message' => 'Failed to reset storage cost.']);
}
