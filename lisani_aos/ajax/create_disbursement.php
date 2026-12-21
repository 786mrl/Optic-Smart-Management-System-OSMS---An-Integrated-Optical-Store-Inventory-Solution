<?php
// lisani_aos/ajax/create_disbursement.php
// Saves one Disbursement transaction: slip file + row in `transactions`
// + row in `transaction_disbursements` (incl. category_id -> disbursement_categories).
// Called from transaction_content.php (btnCapSave) with multipart FormData.
//
// Bank Fee (16 Nov 2026, user request, same pattern as Refund's
// refund_bank_fees — see PROJECT_NOTES.md): `amount` is always NET (the
// slip's gross total minus any bank fee picked in the UI — 0 / 2,500 /
// 6,500 / custom). The fee itself arrives separately as POST field
// `bank_fee` (optional, default 0) and, when > 0, is stored in its own
// table `disbursement_bank_fees` keyed by transaction_id — never as a
// column on `transactions`, so Report can isolate/sum it independently
// later without touching the amount this file has always validated/saved.
//
// Bank Fee currency (16 Nov 2026, user request): a fee isn't always IDR, so
// `disbursement_bank_fees` now also carries `fee_currency`/`fee_exchange_rate`
// (migration_disbursement_bank_fee_currency.sql — run it first). These are
// NOT a separate UI selection: the fee always follows the SAME
// Currency/Exchange Rate the user picked for the Transaction Amount, so this
// file just mirrors the already-validated $currency/$exchangeRate below —
// no new POST fields needed for this.
//
// Had a "Refund & Settlement" feature (activity code "00-A") from 31 Okt
// 2026 — a disbursement could settle pending customer_refund_queue rows via
// POST field refund_queue_ids. Removed 4 Nov 2026 (user decision, see
// create_return.php's header comment for the rationale): customer_refund_queue,
// the "00-A" activity code and its "Refund & Settlement" department are all
// gone. This file is back to a plain disbursement saver.
//
// Additional Documents (24 Nov 2026, user request): besides the ONE bank
// transfer slip (`$_FILES['document']`, stored as transactions.document_path
// — unchanged), the form can now attach ZERO OR MORE supporting documents
// (invoice, PO, receipt, etc.) via `$_FILES['additional_documents']`
// (multipart array field, optional). These are a 1-to-many relationship so
// they live in their own table, `disbursement_additional_documents`
// (migration_disbursement_additional_documents.sql — run it first), one row
// per file: transaction_id, document_path, original_name, created_at.
// Storage: a NEW subfolder is generated under .../disbursement/, named
// after the transfer slip's own stored filename WITHOUT its extension
// (same $baseName already used below for the slip, e.g. slip
// "pembelian_kardus_20260920.pdf" -> folder
// ".../disbursement/pembelian_kardus_20260920/"), so every additional
// document for a given disbursement sits together under that one folder.
// Each additional file gets the same MIME/size validation as the slip
// (PDF/JPG/PNG/WEBP, 1 byte–20 MB) and is named
// "<slug>_<n>.<ext>" (n = 1, 2, 3, ... in upload order) inside that folder
// — no collision handling needed since the folder is new per transaction.
// No cap on how many files can be attached (user decision).
//
// Storage Cost link (21 Dec 2026, user request): when the Disbursement
// Category is STORAGE COST, the client (transaction_content.php's Storage
// Cost picker, opened from the Details step) sends an extra POST field
// `storage_cost_payments` — a JSON array of {logistic_id, batch_type,
// batch_ref_id, period_index, amount}, one entry per period/bill the user
// chose to pay (partial payments allowed; several products under the same
// Activity Code allowed in one disbursement). Every entry is re-verified
// against storage_cost_helper.php's own computation (never trusted from the
// client) before being written, one row per entry, into the new ledger
// table `storage_cost_disbursements` (migration_storage_cost_disbursements.sql
// — run it first) in the SAME DB transaction as the rest of this save. See
// PROJECT_NOTES.md, "Storage Cost -> Disbursement link".
//
// Response contract: { ok: true|false, message: "...", ... }

ini_set('display_errors', '0');
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('AOS_STORAGE_BASE')) {
    define('AOS_STORAGE_BASE', dirname(__DIR__) . '/storage');
}

// Every exit goes through here: drop anything PHP printed by accident
// (notices/warnings) so the browser always receives clean JSON.
function aos_json(array $payload): void
{
    $noise = ob_get_clean();
    if ($noise !== false && trim($noise) !== '') {
        error_log('create_disbursement.php stray output: ' . $noise);
    }
    header('Content-Type: application/json; charset=utf-8');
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

// ---------- Guard ----------
if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    aos_fail('Session expired. Please log in again.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    aos_fail('Invalid request.');
}

require_once dirname(__DIR__) . '/db_config.php'; // provides $lisani_conn (mysqli)

// ---------- Helpers ----------
function post_str(string $key): string
{
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : '';
}

// Accepts "1,234.50" or "1234.5"; returns a plain decimal string or null.
function clean_decimal(string $raw): ?string
{
    $raw = str_replace(',', '', trim($raw));
    if ($raw === '' || !is_numeric($raw)) {
        return null;
    }
    return (string)$raw;
}

// ---------- Read + validate input ----------
$activityId = (int)post_str('activity_id');
$categoryId = (int)post_str('category_id');
$cashflow   = post_str('cashflow_type');
$purpose    = mb_strtoupper(post_str('transaction_purpose'));
$txnDate    = post_str('transaction_date');

if ($activityId <= 0) {
    aos_fail('Activity Code is missing.');
}
if ($categoryId <= 0) {
    aos_fail('Disbursement Category is required.');
}
if (!in_array($cashflow, ['inflow', 'outflow', 'in-out'], true)) {
    aos_fail('Cashflow Type is not valid.');
}
if ($purpose === '') {
    aos_fail('Transaction Purpose is required.');
}
if (mb_strlen($purpose) > 255) {
    aos_fail('Transaction Purpose is too long (max 255 characters).');
}

$dateObj = DateTime::createFromFormat('Y-m-d', $txnDate);
if (!$dateObj || $dateObj->format('Y-m-d') !== $txnDate) {
    aos_fail('Date is not valid.');
}

// Free-text bank/account fields are always stored uppercase (project convention).
$sourceBank      = mb_strtoupper(post_str('source_bank'));
$destBank        = mb_strtoupper(post_str('destination_bank'));
$sourceAccNumber = mb_strtoupper(post_str('source_account_number'));
$sourceAccName   = mb_strtoupper(post_str('source_account_name'));
$destAccNumber   = mb_strtoupper(post_str('destination_account_number'));
$destAccName     = mb_strtoupper(post_str('destination_account_name'));
$notes           = mb_strtoupper(post_str('notes'));

$maxLens = [
    'Source Bank' => [$sourceBank, 100], 'Destination Bank' => [$destBank, 100],
    'Source Account Number' => [$sourceAccNumber, 60], 'Destination Account Number' => [$destAccNumber, 60],
    'Source Account Name' => [$sourceAccName, 150], 'Destination Account Name' => [$destAccName, 150],
    'Notes' => [$notes, 500],
];
foreach ($maxLens as $label => $pair) {
    if (mb_strlen($pair[0]) > $pair[1]) {
        aos_fail($label . ' is too long (max ' . $pair[1] . ' characters).');
    }
}

// Slips print local symbols; always store the ISO 4217 code (RM -> MYR, Rp -> IDR).
function normalize_currency(string $raw): string
{
    $aliases = [
        'RM' => 'MYR', 'RINGGIT' => 'MYR', 'MYR' => 'MYR',
        'RP' => 'IDR', 'RUPIAH' => 'IDR', 'IDR' => 'IDR',
        'US$' => 'USD', 'USD' => 'USD',
    ];
    $key = strtoupper(preg_replace('/[\s.]/', '', $raw));
    if (isset($aliases[$key])) {
        return $aliases[$key];
    }
    return substr(preg_replace('/[^A-Z]/', '', $key), 0, 10);
}

$currency = normalize_currency(post_str('currency'));
if ($currency === '') {
    $currency = 'IDR';
}
if (strlen($currency) > 10) {
    aos_fail('Currency is not valid.');
}

$amount = clean_decimal(post_str('amount'));
if ($amount === null || (float)$amount <= 0) {
    aos_fail('Transaction Amount is not valid.');
}

// ---------- Storage Cost payment allocation (optional) ----------
// Sent only when Disbursement Category = STORAGE COST (transaction_content.php's
// Storage Cost picker, opened from the Details step). JSON array of
// {logistic_id, batch_type, batch_ref_id, period_index, amount} — one entry
// per period/bill the user chose to pay (possibly partial, possibly across
// several products under the same Activity Code; see PROJECT_NOTES.md,
// "Storage Cost -> Disbursement link"). Recomputed server-side against the
// SAME storage_cost_helper.php functions get_storage_cost.php uses — never
// trust the client's own total_cost/remaining numbers.
$storageCostPaymentsRaw = post_str('storage_cost_payments');
$storageCostPayments = [];
if ($storageCostPaymentsRaw !== '') {
    $decoded = json_decode($storageCostPaymentsRaw, true);
    if (!is_array($decoded)) {
        aos_fail('Storage Cost allocation is not valid.');
    }
    foreach ($decoded as $row) {
        $logisticId = (int) ($row['logistic_id'] ?? 0);
        $batchType  = (string) ($row['batch_type'] ?? '');
        $batchRefId = (int) ($row['batch_ref_id'] ?? 0);
        $periodIdx  = (int) ($row['period_index'] ?? 0);
        $amtClean   = clean_decimal((string) ($row['amount'] ?? ''));
        if ($logisticId <= 0 || !in_array($batchType, ['initial', 'defective'], true) || $amtClean === null || (float) $amtClean <= 0) {
            aos_fail('Storage Cost allocation is not valid.');
        }
        $storageCostPayments[] = [
            'logistic_id'  => $logisticId,
            'batch_type'   => $batchType,
            'batch_ref_id' => $batchRefId,
            'period_index' => $periodIdx,
            'amount'       => (float) $amtClean,
        ];
    }

    if (!empty($storageCostPayments)) {
        require_once __DIR__ . '/storage_cost_helper.php';

        $allocatedTotal = 0.0;
        foreach ($storageCostPayments as $p) { $allocatedTotal += $p['amount']; }
        // The money actually paid out (NET amount, same figure that goes
        // into `transactions.amount`) must equal what's being allocated to
        // Storage Cost periods — this IS a Storage Cost disbursement, not a
        // mixed one. 1 rupiah tolerance for float rounding.
        if (abs($allocatedTotal - (float) $amount) > 1.0) {
            aos_fail('The Storage Cost amounts selected (' . number_format($allocatedTotal, 2) . ') must add up to the Transaction Amount (' . number_format((float) $amount, 2) . ').');
        }

        // Re-derive each period's true remaining balance right now, exactly
        // like get_storage_cost.php / list_storage_cost_payable.php do, and
        // reject anything that overpays a period (stale picker, concurrent
        // payment from another tab, etc.).
        $loadedProducts = []; // logistic_id -> derived batches/config (cached per request)
        foreach ($storageCostPayments as $p) {
            $logisticId = $p['logistic_id'];
            if (!array_key_exists($logisticId, $loadedProducts)) {
                $cfgSt = $lisani_conn->prepare(
                    'SELECT cost_type, fixed_mode, rate_amount, rate_unit, period_days, fixed_amount
                     FROM storage_cost_configs WHERE logistic_id = ? LIMIT 1'
                );
                $cfgSt->bind_param('i', $logisticId);
                $cfgSt->execute();
                $cfg = $cfgSt->get_result()->fetch_assoc();
                $cfgSt->close();
                $derived = $cfg ? sc_load_batches($lisani_conn, $logisticId) : null;

                $overridesByBatch = [];
                if ($derived !== null) {
                    $ovSt = $lisani_conn->prepare(
                        'SELECT batch_type, batch_ref_id, period_index, start_date, amount_override
                         FROM storage_cost_period_overrides WHERE logistic_id = ?'
                    );
                    $ovSt->bind_param('i', $logisticId);
                    $ovSt->execute();
                    $ovRes = $ovSt->get_result();
                    while ($r = $ovRes->fetch_assoc()) {
                        $k = $r['batch_type'] . ':' . $r['batch_ref_id'];
                        $overridesByBatch[$k][(int) $r['period_index']] = [
                            'start_date' => $r['start_date'],
                            'amount'     => $r['amount_override'] !== null ? (float) $r['amount_override'] : null,
                        ];
                    }
                    $ovSt->close();
                }

                $paidByKey = [];
                $pdSt = $lisani_conn->prepare(
                    'SELECT batch_type, batch_ref_id, period_index, SUM(amount_paid) AS paid
                     FROM storage_cost_disbursements WHERE logistic_id = ?
                     GROUP BY batch_type, batch_ref_id, period_index'
                );
                $pdSt->bind_param('i', $logisticId);
                $pdSt->execute();
                $pdRes = $pdSt->get_result();
                while ($r = $pdRes->fetch_assoc()) {
                    $k = $r['batch_type'] . ':' . $r['batch_ref_id'];
                    $paidByKey[$k][(int) $r['period_index']] = (float) $r['paid'];
                }
                $pdSt->close();

                $loadedProducts[$logisticId] = [
                    'cfg' => $cfg, 'derived' => $derived,
                    'overrides' => $overridesByBatch, 'paid' => $paidByKey,
                ];
            }

            $entry = $loadedProducts[$logisticId];
            $cfg = $entry['cfg'];
            $derived = $entry['derived'];
            if ($cfg === null || $derived === null) {
                aos_fail('One of the selected Storage Cost periods was not found.');
            }

            $batchIndex = null;
            foreach ($derived['batches'] as $i => $b) {
                if ($b['batch_type'] === $p['batch_type'] && (int) $b['batch_ref_id'] === $p['batch_ref_id']) {
                    $batchIndex = $i;
                    break;
                }
            }
            if ($batchIndex === null) {
                aos_fail('One of the selected Storage Cost batches was not found.');
            }

            $key = $p['batch_type'] . ':' . $p['batch_ref_id'];
            $periodDays = (int) ($cfg['period_days'] ?: 30);
            $cost = null;

            if ($cfg['cost_type'] === 'variable' && $cfg['rate_amount'] !== null && $cfg['rate_unit'] !== null) {
                $periods = sc_build_periods(
                    $derived['batches'], $derived['events'], $batchIndex, $periodDays,
                    $entry['overrides'][$key] ?? [], (float) $cfg['rate_amount'], $cfg['rate_unit'],
                    $derived['product']['primary_unit_weight_kg'], $derived['product']['secondary_unit_weight_kg']
                );
                foreach ($periods as $per) {
                    if ((int) $per['index'] === $p['period_index']) { $cost = (float) ($per['cost'] ?? 0); break; }
                }
            } elseif ($cfg['cost_type'] === 'fixed' && $cfg['fixed_mode'] === 'recurring' && $cfg['fixed_amount'] !== null) {
                $periods = sc_build_fixed_recurring_periods(
                    $derived['batches'], $derived['events'], $batchIndex, $periodDays,
                    $entry['overrides'][$key] ?? [], (float) $cfg['fixed_amount']
                );
                foreach ($periods as $per) {
                    if ((int) $per['index'] === $p['period_index']) { $cost = (float) ($per['cost'] ?? 0); break; }
                }
            } elseif ($cfg['cost_type'] === 'fixed' && $cfg['fixed_mode'] === 'one_time' && $cfg['fixed_amount'] !== null && $p['period_index'] === 0) {
                $cost = round((float) $cfg['fixed_amount'], 2);
            }

            if ($cost === null) {
                aos_fail('One of the selected Storage Cost periods could not be re-verified.');
            }

            $paidSoFar = (float) ($entry['paid'][$key][$p['period_index']] ?? 0);
            $remaining = round($cost - $paidSoFar, 2);
            if ($p['amount'] > $remaining + 1.0) {
                aos_fail('One of the selected Storage Cost periods has already been paid or changed — please reopen the Storage Cost picker.');
            }
        }
    }
}

$exchangeRate = null;
if ($currency !== 'IDR') {
    $exchangeRate = clean_decimal(post_str('exchange_rate'));
    if ($exchangeRate === null || (float)$exchangeRate <= 0) {
        aos_fail('Exchange Rate is required when Currency is not IDR.');
    }
}

$finalAmount = clean_decimal(post_str('final_amount_idr'));
if ($finalAmount === null || (float)$finalAmount <= 0) {
    aos_fail('Final Amount (IDR) is not valid.');
}

// Bank Fee — optional, defaults to 0 (same validation as the other decimal
// fields). `amount`/`final_amount_idr` above are already NET (the client
// sends gross minus fee); this is only the fee itself, stored separately.
$bankFeeRaw = post_str('bank_fee');
$bankFee = 0.0;
if ($bankFeeRaw !== '') {
    $bankFeeClean = clean_decimal($bankFeeRaw);
    if ($bankFeeClean === null || (float)$bankFeeClean < 0) {
        aos_fail('Bank Fee is not valid.');
    }
    $bankFee = (float)$bankFeeClean;
}

// ---------- Activity must exist (also gives us the storage folder) ----------
$stmt = $lisani_conn->prepare('SELECT id, relative_path FROM activities WHERE id = ?');
$stmt->bind_param('i', $activityId);
$stmt->execute();
$activity = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$activity) {
    aos_fail('Activity Code was not found.');
}

// Category must exist (list comes from disbursement_categories).
$stmt = $lisani_conn->prepare('SELECT id FROM disbursement_categories WHERE id = ?');
$stmt->bind_param('i', $categoryId);
$stmt->execute();
$categoryRow = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$categoryRow) {
    aos_fail('Disbursement Category was not found.');
}

// relative_path looks like "input/2026/dates/001/" — normalise and refuse
// anything that could climb out of the storage root.
$relPath = trim(str_replace('\\', '/', (string)$activity['relative_path']), '/');
if ($relPath === '' || strpos($relPath, '..') !== false) {
    aos_fail('This Activity Code has an invalid storage path.');
}

// ---------- Uploaded slip ----------
if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
    $code = isset($_FILES['document']) ? $_FILES['document']['error'] : -1;
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        aos_fail('The file is larger than the server upload limit.');
    }
    aos_fail('The bank slip was not uploaded.');
}

$file = $_FILES['document'];
$maxBytes = 20 * 1024 * 1024;
if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
    aos_fail('The bank slip must be between 1 byte and 20 MB.');
}

$allowedMimeToExt = [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'image/webp'      => 'webp',
];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$realMime = $finfo->file($file['tmp_name']);
if (!isset($allowedMimeToExt[$realMime])) {
    aos_fail('Only PDF, JPG, PNG, or WEBP files are allowed.');
}
$ext = $allowedMimeToExt[$realMime];

// ---------- Additional documents (optional, 0+) ----------
// Validated UP FRONT (before anything is moved/inserted) so a bad file in
// the batch fails the whole request cleanly, same as the slip above.
// Field is a multipart array: additional_documents[] — PHP delivers it as
// parallel arrays under $_FILES['additional_documents']['name'][i'] etc.
$additionalFiles = [];
if (isset($_FILES['additional_documents']) && is_array($_FILES['additional_documents']['name'] ?? null)) {
    $rawCount = count($_FILES['additional_documents']['name']);
    for ($i = 0; $i < $rawCount; $i++) {
        $errCode = $_FILES['additional_documents']['error'][$i];
        if ($errCode === UPLOAD_ERR_NO_FILE) {
            continue; // empty slot, skip silently
        }
        if ($errCode !== UPLOAD_ERR_OK) {
            if ($errCode === UPLOAD_ERR_INI_SIZE || $errCode === UPLOAD_ERR_FORM_SIZE) {
                aos_fail('One of the additional documents is larger than the server upload limit.');
            }
            aos_fail('One of the additional documents failed to upload.');
        }

        $aSize = $_FILES['additional_documents']['size'][$i];
        if ($aSize <= 0 || $aSize > $maxBytes) {
            aos_fail('Each additional document must be between 1 byte and 20 MB.');
        }

        $aTmpName = $_FILES['additional_documents']['tmp_name'][$i];
        $aRealMime = $finfo->file($aTmpName);
        if (!isset($allowedMimeToExt[$aRealMime])) {
            aos_fail('Additional documents must be PDF, JPG, PNG, or WEBP files.');
        }

        $additionalFiles[] = [
            'tmp_name'      => $aTmpName,
            'ext'           => $allowedMimeToExt[$aRealMime],
            'original_name' => mb_substr(basename((string)$_FILES['additional_documents']['name'][$i]), 0, 255),
        ];
    }
}

$targetDir = AOS_STORAGE_BASE . '/' . $relPath . '/disbursement';
if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
    aos_fail('Could not create the storage folder for this slip.');
}

// File name follows the Transaction Purpose (lowercase, safe characters),
// e.g. "PEMBELIAN KARDUS" on 2026-09-20 -> pembelian_kardus_20260920.pdf.
// Same purpose + same date twice gets _2, _3, ... instead of overwriting.
$slug = trim(strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', $purpose)), '_');
$slug = rtrim(substr($slug, 0, 80), '_');
if ($slug === '') {
    $slug = 'disbursement';
}
$baseName = $slug . '_' . date('Ymd', strtotime($txnDate));
$storedName = $baseName . '.' . $ext;
for ($n = 2; file_exists($targetDir . '/' . $storedName); $n++) {
    $storedName = $baseName . '_' . $n . '.' . $ext;
}
$targetFull = $targetDir . '/' . $storedName;
$documentPath = $relPath . '/disbursement/' . $storedName; // relative to AOS_STORAGE_BASE

if (!move_uploaded_file($file['tmp_name'], $targetFull)) {
    aos_fail('Could not save the bank slip file.');
}

$originalName = mb_substr(basename((string)$file['name']), 0, 255);
$userId = (int)$_SESSION['user_id'];

// ---------- Move additional documents into a NEW subfolder named after
// the slip's own stored filename (without extension) — e.g. slip
// "pembelian_kardus_20260920.pdf" -> ".../disbursement/pembelian_kardus_20260920/" ----------
$additionalSavedPaths = []; // for rollback cleanup if the DB part fails below
$additionalInserts = [];    // [document_path, original_name] ready for the INSERT loop
if (!empty($additionalFiles)) {
    $additionalDir = $targetDir . '/' . $baseName;
    if (!is_dir($additionalDir) && !mkdir($additionalDir, 0775, true) && !is_dir($additionalDir)) {
        @unlink($targetFull);
        aos_fail('Could not create the storage folder for the additional documents.');
    }

    $n = 1;
    foreach ($additionalFiles as $af) {
        $aStoredName = $slug . '_' . $n . '.' . $af['ext'];
        $aTargetFull = $additionalDir . '/' . $aStoredName;
        if (!move_uploaded_file($af['tmp_name'], $aTargetFull)) {
            foreach ($additionalSavedPaths as $p) {
                @unlink(AOS_STORAGE_BASE . '/' . $p);
            }
            @unlink($targetFull);
            aos_fail('Could not save one of the additional documents.');
        }
        $aDocumentPath = $relPath . '/disbursement/' . $baseName . '/' . $aStoredName; // relative to AOS_STORAGE_BASE
        $additionalSavedPaths[] = $aDocumentPath;
        $additionalInserts[] = [$aDocumentPath, $af['original_name']];
        $n++;
    }
}

// ---------- Two inserts, one DB transaction ----------
// Make mysqli throw on failure (default only from PHP 8.1) so the catch below always fires.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $lisani_conn->begin_transaction();

    $ins = $lisani_conn->prepare(
        'INSERT INTO transactions
           (category, transaction_date, source_bank, destination_bank,
            source_account_number, source_account_name,
            destination_account_number, destination_account_name,
            notes, currency, amount, exchange_rate, final_amount_idr,
            document_path, document_original_name, created_by)
         VALUES (\'disbursement\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->bind_param(
        'ssssssssssssssi',
        $txnDate, $sourceBank, $destBank,
        $sourceAccNumber, $sourceAccName,
        $destAccNumber, $destAccName,
        $notes, $currency, $amount, $exchangeRate, $finalAmount,
        $documentPath, $originalName, $userId
    );
    $ins->execute();
    $transactionId = $lisani_conn->insert_id;
    $ins->close();

    $ins2 = $lisani_conn->prepare(
        'INSERT INTO transaction_disbursements
           (transaction_id, activity_id, category_id, cashflow_type, transaction_purpose)
         VALUES (?, ?, ?, ?, ?)'
    );
    $ins2->bind_param('iiiss', $transactionId, $activityId, $categoryId, $cashflow, $purpose);
    $ins2->execute();
    $ins2->close();

    if ($bankFee > 0) {
        // Same Currency/Exchange Rate as the Transaction Amount above —
        // $currency/$exchangeRate are already validated (exchange rate is
        // NULL whenever currency is IDR, same convention as `transactions`).
        $ins3 = $lisani_conn->prepare(
            'INSERT INTO disbursement_bank_fees (transaction_id, fee_amount, fee_currency, fee_exchange_rate)
             VALUES (?, ?, ?, ?)'
        );
        $ins3->bind_param('idsd', $transactionId, $bankFee, $currency, $exchangeRate);
        $ins3->execute();
        $ins3->close();
    }

    if (!empty($additionalInserts)) {
        $ins4 = $lisani_conn->prepare(
            'INSERT INTO disbursement_additional_documents (transaction_id, document_path, original_name)
             VALUES (?, ?, ?)'
        );
        foreach ($additionalInserts as $pair) {
            [$aDocPath, $aOrigName] = $pair;
            $ins4->bind_param('iss', $transactionId, $aDocPath, $aOrigName);
            $ins4->execute();
        }
        $ins4->close();
    }

    if (!empty($storageCostPayments)) {
        $ins5 = $lisani_conn->prepare(
            'INSERT INTO storage_cost_disbursements
               (transaction_id, logistic_id, batch_type, batch_ref_id, period_index, amount_paid, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($storageCostPayments as $p) {
            $ins5->bind_param(
                'iisiidi',
                $transactionId, $p['logistic_id'], $p['batch_type'], $p['batch_ref_id'],
                $p['period_index'], $p['amount'], $userId
            );
            $ins5->execute();
        }
        $ins5->close();
    }

    $lisani_conn->commit();
} catch (Throwable $e) {
    $lisani_conn->rollback();
    @unlink($targetFull); // don't leave an orphan file behind
    foreach ($additionalSavedPaths as $p) {
        @unlink(AOS_STORAGE_BASE . '/' . $p);
    }
    error_log('create_disbursement.php: ' . $e->getMessage());
    aos_fail('Failed to save the transaction.');
}

aos_json([
    'ok'                      => true,
    'message'                 => 'Disbursement saved.',
    'id'                      => $transactionId,
    'document_path'           => $documentPath,
    'bank_fee'                => $bankFee,
    'additional_documents'    => $additionalSavedPaths,
]);