<?php
// lisani_aos/ajax/download_logistic_document.php
// Logistic List detail fly window > Documents card > "Open" (new tab) and
// also used for the single-file case of "Send via WhatsApp" (just a normal
// download — no reverify, same as download_archived_document.php: this is
// read-only).
//
// ?id=123            -> stream that one document inline (used by "Open")
// ?id=123&download=1 -> same file but forced as attachment (used by the
//                        WhatsApp flow so the browser always saves it to
//                        disk instead of possibly navigating to it)
session_start();

if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo 'Not authorized.';
    exit;
}

require_once __DIR__ . '/../db_config.php';

if (!defined('AOS_STORAGE_BASE')) {
    define('AOS_STORAGE_BASE', dirname(__DIR__) . '/storage');
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    echo 'Invalid document id.';
    exit;
}

$stmt = $lisani_conn->prepare('SELECT document_name, file_path FROM logistic_documents WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    http_response_code(404);
    echo 'Document not found.';
    exit;
}

$fullPath = AOS_STORAGE_BASE . '/' . $row['file_path'];
if (!is_file($fullPath)) {
    http_response_code(404);
    echo 'File is missing from storage.';
    exit;
}

$storedExt = strtolower(pathinfo($row['file_path'], PATHINFO_EXTENSION));
$mimeMap = [
    'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
    'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
];
$mime = $mimeMap[$storedExt] ?? 'application/octet-stream';

// Downloaded/displayed filename follows document_name (what the user
// actually typed/sees in the UI), not the timestamp-prefixed stored
// filename — same spirit as download_archived_document.php using
// original_filename.
$niceName = $row['document_name'] !== '' ? $row['document_name'] : basename($fullPath);
if ($storedExt !== '' && strtolower(pathinfo($niceName, PATHINFO_EXTENSION)) !== $storedExt) {
    $niceName .= '.' . $storedExt;
}

$asAttachment = isset($_GET['download']) && $_GET['download'] == '1';
$disposition  = $asAttachment ? 'attachment' : 'inline';

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . $disposition . '; filename="' . basename($niceName) . '"');
header('Content-Length: ' . filesize($fullPath));
readfile($fullPath);
