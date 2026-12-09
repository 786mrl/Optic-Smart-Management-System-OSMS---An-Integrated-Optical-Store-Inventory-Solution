<?php
// lisani_aos/ajax/delete_logistic_document.php
// Logistic List detail fly window > Documents card > Delete button on one
// row. Same cleanup pattern as delete_archived_document.php /
// delete_letterhead.php / delete_signature.php: move the row's file to
// storage/recycle/ (NOT hard-delete), then remove the original folder if it
// ends up empty, walking up and stopping at the first ancestor that still
// has content (never deletes storage/company_activity itself — see note
// below on the stop point used for logistic_documents).
//
// Password-gated the same way as delete_archived_document.php: client calls
// ajax/verify_password.php FIRST (pola (b), PROJECT_NOTES.md §3) and only
// then calls this endpoint with no password.
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['app']) || $_SESSION['app'] !== 'lisani_aos' || !isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Not authorized.']);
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
    echo json_encode(['success' => false, 'message' => 'Invalid document id.']);
    exit;
}

$stmt = $lisani_conn->prepare('SELECT file_path FROM logistic_documents WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Document not found.']);
    exit;
}

$stmt = $lisani_conn->prepare('DELETE FROM logistic_documents WHERE id = ?');
$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    $stmt->close();
    echo json_encode(['success' => false, 'message' => 'Failed to delete document record.']);
    exit;
}
$stmt->close();

$filePath = AOS_STORAGE_BASE . '/' . $row['file_path'];
if (is_file($filePath)) {
    $recycleDir = AOS_STORAGE_BASE . '/recycle/logistic_documents';
    if (!is_dir($recycleDir)) {
        @mkdir($recycleDir, 0755, true);
    }
    $recyclePath = $recycleDir . '/' . time() . '_' . basename($filePath);
    @rename($filePath, $recyclePath);

    // Walk up from the file's original folder (…/import_documents/{type}/),
    // removing each directory as long as it's now empty, stopping at the
    // activity's own folder (AOS_STORAGE_BASE/{activity relative_path} —
    // i.e. one level above "import_documents") so we never touch the
    // activity code's folder itself, only the import_documents tree below
    // it. Mirrors delete_archived_document.php's walk-up-until-non-empty
    // logic, just with a different stop point appropriate to this tree.
    $dir = dirname($filePath); // .../import_documents/{type}
    $importDocsRoot = dirname($dir); // .../import_documents
    $stopAt = dirname($importDocsRoot); // the activity folder itself — never removed
    while ($dir && realpath($dir) !== false && realpath($dir) !== $stopAt && is_dir($dir)) {
        $contents = @scandir($dir);
        if ($contents !== false && count($contents) <= 2) { // only "." and ".."
            @rmdir($dir);
            $dir = dirname($dir);
        } else {
            break;
        }
    }
}

echo json_encode(['success' => true]);
