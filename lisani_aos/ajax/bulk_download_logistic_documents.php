<?php
// lisani_aos/ajax/bulk_download_logistic_documents.php
// Logistic List detail fly window > Documents card > "Send via WhatsApp"
// (selection mode). No reverify — read-only, same as
// download_logistic_document.php.
//
// ?ids=12,15,19
//   - exactly 1 id  -> streams that document directly as an attachment
//     (so the "1 file selected" case never pays for a zip it doesn't need)
//   - 2+ ids        -> streams a single .zip containing all of them,
//     built on the fly with ZipArchive. Original filenames (document_name +
//     real extension) are used inside the zip, de-duplicated if two
//     selected documents happen to share a name.
//
// "Merge into one document" (PDF/Word/image combined) was considered and
// intentionally left out for now — see PROJECT_NOTES.md: it would need
// LibreOffice (docx -> pdf) + a PDF merge library, neither confirmed
// available on the production server. Zip is the supported path.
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

$idsParam = trim($_GET['ids'] ?? '');
if ($idsParam === '') {
    http_response_code(400);
    echo 'No documents selected.';
    exit;
}

$ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $idsParam)), function ($v) {
    return $v > 0;
})));

if (!$ids) {
    http_response_code(400);
    echo 'No valid document ids.';
    exit;
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types        = str_repeat('i', count($ids));

$stmt = $lisani_conn->prepare(
    "SELECT id, document_name, file_path FROM logistic_documents WHERE id IN ($placeholders)"
);
$stmt->bind_param($types, ...$ids);
$stmt->execute();
$result = $stmt->get_result();

$docs = [];
while ($r = $result->fetch_assoc()) {
    $docs[] = $r;
}
$stmt->close();

if (!$docs) {
    http_response_code(404);
    echo 'No documents found.';
    exit;
}

function logdoc_display_name($row) {
    $ext = strtolower(pathinfo($row['file_path'], PATHINFO_EXTENSION));
    $name = $row['document_name'] !== '' ? $row['document_name'] : ('document_' . $row['id']);
    if ($ext !== '' && strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== $ext) {
        $name .= '.' . $ext;
    }
    return basename($name);
}

// ---------- Single file: no zip needed ----------
if (count($docs) === 1) {
    $row = $docs[0];
    $fullPath = AOS_STORAGE_BASE . '/' . $row['file_path'];
    if (!is_file($fullPath)) {
        http_response_code(404);
        echo 'File is missing from storage.';
        exit;
    }
    $ext = strtolower(pathinfo($row['file_path'], PATHINFO_EXTENSION));
    $mimeMap = [
        'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];
    $mime = $mimeMap[$ext] ?? 'application/octet-stream';
    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . logdoc_display_name($row) . '"');
    header('Content-Length: ' . filesize($fullPath));
    readfile($fullPath);
    exit;
}

// ---------- Multiple files: zip on the fly ----------
if (!class_exists('ZipArchive')) {
    http_response_code(500);
    echo 'Server does not have the zip extension (ZipArchive) enabled. Ask the admin to enable php-zip, or download documents one at a time.';
    exit;
}

$tmpZip = tempnam(sys_get_temp_dir(), 'logdocs_');
if ($tmpZip === false) {
    http_response_code(500);
    echo 'Failed to create a temporary file on the server.';
    exit;
}

$zip = new ZipArchive();
if ($zip->open($tmpZip, ZipArchive::OVERWRITE) !== true) {
    @unlink($tmpZip);
    http_response_code(500);
    echo 'Failed to create zip archive.';
    exit;
}

$usedNames = [];
$addedAny  = false;
foreach ($docs as $row) {
    $fullPath = AOS_STORAGE_BASE . '/' . $row['file_path'];
    if (!is_file($fullPath)) continue;

    $name = logdoc_display_name($row);
    // De-duplicate in case two selected documents end up with the same
    // display name (e.g. same document_name, different document_type).
    if (isset($usedNames[$name])) {
        $usedNames[$name]++;
        $ext  = pathinfo($name, PATHINFO_EXTENSION);
        $base = $ext !== '' ? substr($name, 0, -(strlen($ext) + 1)) : $name;
        $name = $base . '_' . $usedNames[$name] . ($ext !== '' ? '.' . $ext : '');
    } else {
        $usedNames[$name] = 1;
    }

    $zip->addFile($fullPath, $name);
    $addedAny = true;
}
$zip->close();

if (!$addedAny) {
    @unlink($tmpZip);
    http_response_code(404);
    echo 'None of the selected files could be found in storage.';
    exit;
}

$zipName = 'logistic_documents_' . date('YmdHis') . '.zip';
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $zipName . '"');
header('Content-Length: ' . filesize($tmpZip));
readfile($tmpZip);
@unlink($tmpZip);
