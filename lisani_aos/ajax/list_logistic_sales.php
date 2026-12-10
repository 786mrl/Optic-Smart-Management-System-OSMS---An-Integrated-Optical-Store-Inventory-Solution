<?php
// lisani_aos/ajax/list_logistic_sales.php
// Selling detail for ONE product (logistic_id), across ALL customers and
// ALL invoice statuses (user decision, see PROJECT_NOTES.md — status is
// shown per row instead of filtered). Opened from the "Transaction
// Details" card (Selling section) in the Logistic List detail fly window
// (logDetailOverlay -> logSellingDetailOverlay).
// Read-only. Only movement_type = 'out' is listed (same convention as
// list_customer_orders.php, which is the same underlying data scoped to
// one CUSTOMER instead of one PRODUCT).
//
// GET: logistic_id
// Response contract: { ok, message?, data: { product, total_qty, total_value, rows[] } }

ini_set('display_errors', '0');
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Every exit goes through here so the browser always receives clean JSON.
function aos_json(array $payload): void
{
    $noise = ob_get_clean();
    if ($noise !== false && trim($noise) !== '') {
        error_log('list_logistic_sales.php stray output: ' . $noise);
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    $json = json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        $json = '{"ok":false,"message":"Failed to encode the response."}';
    }
    echo $json;
    exit;
}

function aos_fail(string $message): void
{
    aos_json(['ok' => false, 'message' => $message]);
}

if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    aos_fail('Session expired. Please log in again.');
}

require_once dirname(__DIR__) . '/db_config.php'; // provides $lisani_conn (mysqli)

$logisticId = (int) ($_GET['logistic_id'] ?? 0);
if ($logisticId <= 0) {
    aos_fail('Product is missing.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $st = $lisani_conn->prepare(
        'SELECT product_name, primary_unit_label FROM logistics WHERE id = ?'
    );
    $st->bind_param('i', $logisticId);
    $st->execute();
    $product = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$product) {
        aos_fail('Product was not found.');
    }

    // invoice_number/status are NULL when a movement was never attached to
    // an invoice (older rows) — frontend shows "(No invoice)" for those,
    // same convention as list_customer_orders.php's own "(No invoice)"
    // group. Sorting is left to the frontend (user can re-sort the list
    // directly in the fly window), so this is ordered newest-first only as
    // a sane default.
    $st = $lisani_conn->prepare(
        "SELECT m.id, m.movement_date, m.created_at, m.qty_primary_package AS qty, m.price, m.total_price,
                c.customer_name, i.invoice_number, i.status
         FROM logistic_movements m
         JOIN customers c ON c.id = m.customer_id
         LEFT JOIN invoices i ON i.id = m.invoice_id
         WHERE m.logistic_id = ? AND m.movement_type = 'out'
         ORDER BY m.movement_date DESC, m.created_at DESC, m.id DESC"
    );
    $st->bind_param('i', $logisticId);
    $st->execute();
    $rows = [];
    $totalQty = 0.0;
    $totalValue = 0.0;
    $res = $st->get_result();
    while ($row = $res->fetch_assoc()) {
        $rows[] = [
            'id'             => (int) $row['id'],
            'movement_date'  => $row['movement_date'],
            'created_at'     => $row['created_at'],
            'customer_name'  => $row['customer_name'],
            'qty'            => $row['qty'],
            'price'          => $row['price'],
            'total_price'    => $row['total_price'],
            'invoice_number' => $row['invoice_number'], // null = never attached to an invoice
            'status'         => $row['status'],         // null likewise
        ];
        $totalQty   += (float) $row['qty'];
        $totalValue += (float) $row['total_price'];
    }
    $st->close();

    aos_json([
        'ok'   => true,
        'data' => [
            'product' => [
                'product_name' => $product['product_name'],
                'unit_label'   => $product['primary_unit_label'],
            ],
            'total_qty'   => $totalQty,
            'total_value' => $totalValue,
            'rows'        => $rows,
        ],
    ]);
} catch (Throwable $e) {
    error_log('list_logistic_sales.php: ' . $e->getMessage());
    aos_fail('Failed to load the selling detail.');
}
