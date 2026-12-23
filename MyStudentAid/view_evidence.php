<?php
session_start();
require_once 'php/db.php';
require_login();

$applicationId = (int)($_GET['id'] ?? 0);
$type = $_GET['type'] ?? 'application';
$column = $type === 'request' ? 'request_evidence' : 'evidence_file';

$statement = $conn->prepare("SELECT user_id, `$column` AS evidence_file FROM applications WHERE id = ?");
$statement->bind_param('i', $applicationId);
$statement->execute();
$record = $statement->get_result()->fetch_assoc();

if (!$record || (!$record['evidence_file']) || ($_SESSION['role'] !== 'admin' && (int)$record['user_id'] !== (int)$_SESSION['user_id'])) {
    http_response_code(404);
    exit('Evidence file not found.');
}

$filePath = __DIR__ . '/uploads/' . basename($record['evidence_file']);
if (!is_file($filePath)) {
    http_response_code(404);
    exit('Evidence file is unavailable.');
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($filePath);
$allowed = ['application/pdf', 'image/jpeg', 'image/png'];
if (!in_array($mime, $allowed, true)) {
    http_response_code(415);
    exit('Unsupported evidence file.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: inline; filename="application-evidence"');
header('X-Content-Type-Options: nosniff');
readfile($filePath);
exit;
?>
