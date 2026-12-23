<?php
session_start();
require_once 'php/db.php';
require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    go('programmes.php');
}

$programmeId = (int)($_POST['programme_id'] ?? 0);
$programmeCheck = $conn->prepare('SELECT id FROM programmes WHERE id = ? AND is_active = 1');
$programmeCheck->bind_param('i', $programmeId);
$programmeCheck->execute();

if (!$programmeCheck->get_result()->fetch_assoc()) {
    flash('The selected programme is not available.');
    go('programmes.php');
}

$duplicate = $conn->prepare("SELECT id FROM applications WHERE user_id = ? AND programme_id = ? AND status <> 'Withdrawn'");
$duplicate->bind_param('ii', $_SESSION['user_id'], $programmeId);
$duplicate->execute();

if ($duplicate->get_result()->num_rows > 0) {
    flash('You have already recorded an application for this programme.');
    go('applications.php');
}

if (!isset($_FILES['evidence']) || $_FILES['evidence']['error'] === UPLOAD_ERR_NO_FILE) {
    flash('Supporting proof is required before you can record an application.');
    go('programmes.php');
}

$file = $_FILES['evidence'];
if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
    flash('The evidence file could not be uploaded. Maximum size is 5MB.');
    go('programmes.php');
}

$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowed = ['pdf', 'jpg', 'jpeg', 'png'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
$allowedMime = ['application/pdf', 'image/jpeg', 'image/png'];

if (!in_array($extension, $allowed, true) || !in_array($mime, $allowedMime, true)) {
    flash('Only valid PDF, JPG and PNG evidence files are accepted.');
    go('programmes.php');
}

$uploadDirectory = __DIR__ . '/uploads/';
if (!is_dir($uploadDirectory)) {
    mkdir($uploadDirectory, 0755, true);
}

$fileName = bin2hex(random_bytes(20)) . '.' . $extension;
if (!move_uploaded_file($file['tmp_name'], $uploadDirectory . $fileName)) {
    flash('Unable to save the evidence file. Please try again.');
    go('programmes.php');
}

$insert = $conn->prepare('INSERT INTO applications (user_id, programme_id, evidence_file) VALUES (?, ?, ?)');
$insert->bind_param('iis', $_SESSION['user_id'], $programmeId, $fileName);

if (!$insert->execute()) {
    @unlink($uploadDirectory . $fileName);
    flash('The application could not be saved. Please try again.');
    go('programmes.php');
}

flash('Application recorded successfully. Your supporting proof has been sent for review.');
go('applications.php');
?>
