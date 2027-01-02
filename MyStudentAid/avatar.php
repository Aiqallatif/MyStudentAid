<?php
session_start();
require_once 'php/db.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$statement = $conn->prepare('SELECT profile_photo FROM users WHERE id = ?');
$statement->bind_param('i', $id);
$statement->execute();
$row = $statement->get_result()->fetch_assoc();

$file = $row && $row['profile_photo'] ? __DIR__ . '/uploads/avatars/' . basename($row['profile_photo']) : '';
if (!$file || !is_file($file)) {
    http_response_code(404);
    exit;
}

$types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
header('Content-Type: ' . ($types[$extension] ?? 'application/octet-stream'));
header('Cache-Control: private, max-age=86400');
readfile($file);
