<?php
// lisani_aos/ajax/list_storage_cost_status.php
// GET (no params) -> { ok, data: { "<logistic_id>": "unconfigured"|"none"|"variable"|"fixed" } }
// for every logistic row that HAS an incoming_date set (rows without one
// never show the Storage Cost card at all, so they're left out here too).
// Fetched once when Logistic List loads and merged client-side onto the
// rendered push-cards, so the "needs configuring" glow can show up without
// opening every product's detail fly window. Kept as its own tiny endpoint
// instead of touching list_logistics.php, which this change doesn't need to
// modify otherwise.

ini_set('display_errors', '0');
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function aos_json(array $payload): void
{
    $noise = ob_get_clean();
    if ($noise !== false && trim($noise) !== '') {
        error_log('list_storage_cost_status.php stray output: ' . $noise);
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function aos_fail(string $message): void { aos_json(['ok' => false, 'message' => $message]); }

if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    aos_fail('Session expired. Please log in again.');
}

require_once dirname(__DIR__) . '/db_config.php'; // -> $lisani_conn
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $data = [];
    $res = $lisani_conn->query(
        "SELECT l.id, c.cost_type
         FROM logistics l
         LEFT JOIN storage_cost_configs c ON c.logistic_id = l.id
         WHERE l.incoming_date IS NOT NULL"
    );
    while ($r = $res->fetch_assoc()) {
        $data[(string) $r['id']] = $r['cost_type'] !== null ? $r['cost_type'] : 'unconfigured';
    }
    aos_json(['ok' => true, 'data' => $data]);
} catch (Throwable $e) {
    error_log('list_storage_cost_status.php: ' . $e->getMessage());
    aos_fail('Failed to load storage cost status.');
}
