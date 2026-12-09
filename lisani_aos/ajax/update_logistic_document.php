<?php
// lisani_aos/ajax/update_logistic_document.php
// Logistic List detail fly window > Documents card > Update button on one
// row: swaps the stored file for a new upload, keeping the existing DB row
// (document_type/document_name/document_date untouched) — only file_path
// changes. Reverify-gated the same way as delete_logistic_document.php
// (client calls ajax/verify_password.php FIRST, pola (b)).
//
// Old file is moved to storage/recycle/ (not hard-deleted), same as the
// delete endpoint, before the new one is written — keeps a trail instead of
// silently overwriting.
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

if (!defined('AOS_STORAGE_BASE')) {
    define('AOS_STORAGE_BASE', dirname(__DIR__) . '/storage');
}

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['ok' => false, 'message' => 'Invalid document id.']);
    exit;
}
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['ok' => false, 'message' => 'File tidak ditemukan atau gagal diupload.']);
    exit;
}

$stmt = $lisani_conn->prepare(
    'SELECT activity_id, document_type, document_name, file_path FROM logistic_documents WHERE id = ?'
);
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    echo json_encode(['ok' => false, 'message' => 'Document not found.']);
    exit;
}

// New file lives in the same folder the old one was in — just a fresh
// timestamped filename built the same way upload_logistic_document.php
// does it, so re-uploads never collide with the old (soon-to-be-recycled)
// file or any other document sharing this name.
$folderFull   = dirname(AOS_STORAGE_BASE . '/' . $row['file_path']) . '/';
$folderRelative = dirname($row['file_path']) . '/';
if ($folderRelative === './') $folderRelative = '';

if (!is_dir($folderFull)) {
    if (!mkdir($folderFull, 0755, true) && !is_dir($folderFull)) {
        echo json_encode(['ok' => false, 'message' => 'Gagal membuat folder di server.']);
        exit;
    }
}

$originalName = $_FILES['file']['name'];
$ext          = pathinfo($originalName, PATHINFO_EXTENSION);
$safeBase     = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $row['document_name']);
$safeBase     = trim($safeBase, '_');
$safeBase     = strtolower($safeBase);
if ($safeBase === '') $safeBase = 'document';
$safeExt      = strtolower(preg_replace('/[^A-Za-z0-9]+/', '', $ext));
$storedName   = date('YmdHis') . '_' . $safeBase . ($safeExt !== '' ? '.' . $safeExt : '');

$destFull     = $folderFull . $storedName;
$destRelative = $folderRelative . $storedName;

if (!move_uploaded_file($_FILES['file']['tmp_name'], $destFull)) {
    echo json_encode(['ok' => false, 'message' => 'Gagal menyimpan file ke server.']);
    exit;
}

$stmt = $lisani_conn->prepare('UPDATE logistic_documents SET file_path = ? WHERE id = ?');
$stmt->bind_param('si', $destRelative, $id);
if (!$stmt->execute()) {
    $stmt->close();
    // Roll back the just-written file so we don't leave an orphan if the
    // DB write failed.
    @unlink($destFull);
    echo json_encode(['ok' => false, 'message' => 'Gagal menyimpan data dokumen ke database.']);
    exit;
}
$stmt->close();

// Old file moved to recycle only after the DB row points at the new one,
// so a failed move here never loses the only copy of the previous file.
$oldFull = AOS_STORAGE_BASE . '/' . $row['file_path'];
if (is_file($oldFull)) {
    $recycleDir = AOS_STORAGE_BASE . '/recycle/logistic_documents';
    if (!is_dir($recycleDir)) {
        @mkdir($recycleDir, 0755, true);
    }
    $recyclePath = $recycleDir . '/' . time() . '_' . basename($oldFull);
    @rename($oldFull, $recyclePath);
}

echo json_encode([
    'ok'   => true,
    'data' => [
        'id'        => $id,
        'file_path' => $destRelative,
    ],
]);
