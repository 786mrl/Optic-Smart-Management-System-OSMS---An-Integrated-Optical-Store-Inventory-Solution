<?php
// lisani_aos/ajax/list_activity_purchases.php
// Purchase detail for ONE activity (shipment) — disbursement transactions
// (transaction_disbursements) tagged to this activity_id, PLUS their bank
// fee rows (disbursement_bank_fees). Same underlying data as the Ledger in
// the dashboard's Finance Report (get_finance_report.php), just scoped to
// one activity instead of a date range, and with no other ledger sources
// mixed in (disbursement = purchase/shipment cost only).
//
// Opened from the "Transaction Details" card (Purchase section) in the
// Logistic List detail fly window — the SAME result is shown for every
// product (logistic_id) under this activity_id, since purchase cost
// (freight, customs, etc.) is recorded per shipment, not per product (see
// PROJECT_NOTES.md). Bank fees are included in total_value (user decision,
// 10 Des 2026) and also listed as their own rows (is_bank_fee: true), same
// as the dashboard ledger shows them as separate adjacent rows.
// Read-only.
//
// GET: activity_id
// Response contract: { ok, message?, data: { activity_name, total_value, rows[] } }

ini_set('display_errors', '0');
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function aos_json(array $payload): void
{
    $noise = ob_get_clean();
    if ($noise !== false && trim($noise) !== '') {
        error_log('list_activity_purchases.php stray output: ' . $noise);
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

$activityId = (int) ($_GET['activity_id'] ?? 0);
if ($activityId <= 0) {
    aos_fail('Activity is missing.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// disbursement_bank_fees / its fee_currency column may not exist yet on
// this DB — same guard pattern as get_finance_report.php and
// list_logistics.php (checked once via information_schema, never just
// try/caught mid-query).
function aosTableExists(mysqli $conn, string $table): bool
{
    $res = $conn->query(
        "SELECT COUNT(*) c FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = '" . $conn->real_escape_string($table) . "'"
    );
    return $res && (int) ($res->fetch_assoc()['c'] ?? 0) > 0;
}
function aosColumnExists(mysqli $conn, string $table, string $column): bool
{
    $res = $conn->query(
        "SELECT COUNT(*) c FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = '" . $conn->real_escape_string($table) . "'
           AND column_name = '" . $conn->real_escape_string($column) . "'"
    );
    return $res && (int) ($res->fetch_assoc()['c'] ?? 0) > 0;
}
$hasDisbursementBankFees = aosTableExists($lisani_conn, 'disbursement_bank_fees');
$hasFeeCurrency = $hasDisbursementBankFees && aosColumnExists($lisani_conn, 'disbursement_bank_fees', 'fee_currency');

try {
    $st = $lisani_conn->prepare('SELECT activity_name FROM activities WHERE id = ?');
    $st->bind_param('i', $activityId);
    $st->execute();
    $activity = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$activity) {
        aos_fail('Activity was not found.');
    }

    // Bank fees by transaction_id, looked up while looping below — same
    // pattern as get_finance_report.php's $bankFeesByDisbursement.
    $bankFeesByTransaction = [];
    if ($hasDisbursementBankFees) {
        $feeCols = $hasFeeCurrency ? 'bf.fee_amount, bf.fee_currency, bf.fee_exchange_rate' : 'bf.fee_amount';
        $st = $lisani_conn->prepare(
            "SELECT bf.transaction_id, $feeCols
             FROM disbursement_bank_fees bf
             JOIN transactions t ON t.id = bf.transaction_id
             JOIN transaction_disbursements d ON d.transaction_id = t.id
             WHERE t.category = 'disbursement' AND d.activity_id = ?"
        );
        $st->bind_param('i', $activityId);
        $st->execute();
        $res = $st->get_result();
        while ($row = $res->fetch_assoc()) {
            $feeAmount = (float) $row['fee_amount'];
            $feeIsForeign = $hasFeeCurrency
                && $row['fee_currency'] !== null
                && $row['fee_currency'] !== 'IDR'
                && $row['fee_exchange_rate'] !== null;
            $feeOriginal = $feeIsForeign
                ? ($row['fee_currency'] . ' ' . number_format($feeAmount, 2))
                : null;
            $feeRate = $feeIsForeign ? (float) $row['fee_exchange_rate'] : null;
            if ($feeIsForeign) {
                $feeAmount *= $feeRate;
            }
            $bankFeesByTransaction[(int) $row['transaction_id']] = [
                'idr'      => $feeAmount,
                'original' => $feeOriginal,
            ];
        }
        $st->close();
    }

    $st = $lisani_conn->prepare(
        "SELECT t.id, t.transaction_date, t.source_bank, t.source_account_number,
                t.final_amount_idr, t.currency, t.amount, t.notes, t.document_path,
                d.transaction_purpose, dc.category_name
         FROM transactions t
         JOIN transaction_disbursements d ON d.transaction_id = t.id
         LEFT JOIN disbursement_categories dc ON dc.id = d.category_id
         WHERE t.category = 'disbursement' AND d.activity_id = ?
         ORDER BY t.transaction_date ASC, t.id ASC"
    );
    $st->bind_param('i', $activityId);
    $st->execute();
    $rows = [];
    $totalValue = 0.0;
    $res = $st->get_result();
    while ($row = $res->fetch_assoc()) {
        $amt = (float) $row['final_amount_idr'];
        $totalValue += $amt;
        $rows[] = [
            'id'          => (int) $row['id'],
            'date'        => $row['transaction_date'],
            'category'    => $row['category_name'],
            'label'       => $row['transaction_purpose'],
            'bank'        => $row['source_bank'],
            'account_no'  => $row['source_account_number'],
            'amount'      => $amt,
            'original'    => $row['currency'] !== 'IDR' ? ($row['currency'] . ' ' . number_format((float) $row['amount'], 2)) : null,
            'notes'       => $row['notes'],
            'is_bank_fee' => false,
            'has_proof'   => trim((string) $row['document_path']) !== '',
        ];

        // ---------- Its bank fee (if any), directly below ----------
        // Same account/date as the disbursement above (part of the same
        // transfer) — pushed right after it, same adjacency convention as
        // get_finance_report.php's ledger.
        $feeInfo = $bankFeesByTransaction[(int) $row['id']] ?? null;
        $feeAmt = $feeInfo['idr'] ?? 0.0;
        if ($feeAmt > 0.0001) {
            $totalValue += $feeAmt;
            $rows[] = [
                'id'          => (int) $row['id'] . '_fee',
                'date'        => $row['transaction_date'],
                'category'    => $row['category_name'],
                'label'       => 'Bank Fee \u2014 ' . $row['transaction_purpose'],
                'bank'        => $row['source_bank'],
                'account_no'  => $row['source_account_number'],
                'amount'      => $feeAmt,
                'original'    => $feeInfo['original'] ?? null,
                'notes'       => null,
                'is_bank_fee' => true,
                'has_proof'   => false,
            ];
        }
    }
    $st->close();

    aos_json([
        'ok'   => true,
        'data' => [
            'activity_name' => $activity['activity_name'],
            'total_value'   => $totalValue,
            'rows'          => $rows,
        ],
    ]);
} catch (Throwable $e) {
    error_log('list_activity_purchases.php: ' . $e->getMessage());
    aos_fail('Failed to load the purchase detail.');
}
