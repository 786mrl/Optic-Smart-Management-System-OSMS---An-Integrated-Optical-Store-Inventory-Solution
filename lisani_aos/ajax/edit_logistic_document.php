<?php
// lisani_aos/ajax/edit_logistic_document.php
// Logistic List detail fly window > Documents card > Document Detail fly
// window (logDocDetailOverlay) > double-click to edit Name/Type/Date, Save.
// Only metadata changes here — file_path is untouched (that's what Update
// / update_logistic_document.php is for). Reverify-gated the same way as
// delete_logistic_document.php / update_logistic_document.php (client calls
// ajax/verify_password.php FIRST, pola (b)).
//
// Document name uniqueness-per-activity is re-checked here the same way
// upload_logistic_document.php does it, excluding this row's own id.
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Session tidak valid.']);
    exit;
}

require_once __DIR__ . '/../db_config.php';
require_once __DIR__ . '/_require_reverify.php';
aos_require_recent_reverify();

$id           = (int) ($_POST['id'] ?? 0);
$documentType = trim($_POST['document_type'] ?? '');
$documentName = trim($_POST['document_name'] ?? '');
$documentName = strtoupper($documentName); // same server-side safety net as upload_logistic_document.php
$documentDate = trim($_POST['document_date'] ?? '');

$validTypes = ['shipper', 'custom', 'consignee'];

if ($id <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid document id.']);
    exit;
}
if (!in_array($documentType, $validTypes, true)) {
    echo json_encode(['ok' => false, 'message' => 'Jenis dokumen tidak valid.']);
    exit;
}
if ($documentName === '' || mb_strlen($documentName) > 150) {
    echo json_encode(['ok' => false, 'message' => 'Nama dokumen tidak valid.']);
    exit;
}
if ($documentDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $documentDate)) {
    echo json_encode(['ok' => false, 'message' => 'Tanggal dokumen tidak valid.']);
    exit;
}

$stmt = $lisani_conn->prepare('SELECT activity_id FROM logistic_documents WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    echo json_encode(['ok' => false, 'message' => 'Document not found.']);
    exit;
}
$activityId = (int) $row['activity_id'];

// Uniqueness within the same activity code, case-insensitive, excluding
// this row itself.
$dupStmt = $lisani_conn->prepare(
    'SELECT id FROM logistic_documents WHERE activity_id = ? AND LOWER(document_name) = LOWER(?) AND id != ? LIMIT 1'
);
$dupStmt->bind_param('isi', $activityId, $documentName, $id);
$dupStmt->execute();
$dupStmt->store_result();
if ($dupStmt->num_rows > 0) {
    $dupStmt->close();
    echo json_encode(['ok' => false, 'message' => 'Nama dokumen sudah pernah dipakai untuk activity code ini, gunakan nama lain.']);
    exit;
}
$dupStmt->close();

$docDateOrNull = $documentDate !== '' ? $documentDate : null;
$stmt = $lisani_conn->prepare(
    'UPDATE logistic_documents SET document_type = ?, document_name = ?, document_date = ? WHERE id = ?'
);
$stmt->bind_param('sssi', $documentType, $documentName, $docDateOrNull, $id);
if (!$stmt->execute()) {
    $stmt->close();
    echo json_encode(['ok' => false, 'message' => 'Gagal menyimpan perubahan ke database.']);
    exit;
}
$stmt->close();

echo json_encode([
    'ok'   => true,
    'data' => [
        'id'            => $id,
        'document_type' => $documentType,
        'document_name' => $documentName,
        'document_date' => $documentDate,
    ],
]);
