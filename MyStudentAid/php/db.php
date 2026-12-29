<?php
// Database connection and small, safe updates to the existing MyStudentAid database.
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'mystudentaid';

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die('Cannot connect to MyStudentAid. Start MySQL in XAMPP and check the database in phpMyAdmin. Details: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

// Add only missing fields to the existing applications table.
// The existing records and all other tables remain unchanged.
$requiredColumns = [
    'requested_status' => 'VARCHAR(20) NULL',
    'request_review_status' => "VARCHAR(20) NOT NULL DEFAULT 'None'",
    'request_note' => 'TEXT NULL',
    'request_evidence' => 'VARCHAR(255) NULL',
    'request_submitted_at' => 'DATETIME NULL',
    'admin_review_note' => 'TEXT NULL',
    'reviewed_at' => 'DATETIME NULL',
    'agency_contact_name' => 'VARCHAR(150) NULL',
    'agency_contact_email' => 'VARCHAR(150) NULL',
    'agency_contact_phone' => 'VARCHAR(50) NULL',
    'agency_verification_status' => "VARCHAR(40) NOT NULL DEFAULT 'Not contacted'",
    'agency_verification_notes' => 'TEXT NULL',
    'agency_contacted_at' => 'DATETIME NULL'
];

$existingColumns = [];
$columnResult = $conn->query('SHOW COLUMNS FROM applications');
while ($column = $columnResult->fetch_assoc()) {
    $existingColumns[$column['Field']] = true;
}

$missingColumns = [];
foreach ($requiredColumns as $columnName => $definition) {
    if (!isset($existingColumns[$columnName])) {
        $missingColumns[] = "ADD COLUMN `$columnName` $definition";
    }
}

if ($missingColumns) {
    if (!$conn->query('ALTER TABLE applications ' . implode(', ', $missingColumns))) {
        die('Database update failed: ' . $conn->error);
    }
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function go($url)
{
    header('Location: ' . $url);
    exit;
}

function require_login()
{
    if (empty($_SESSION['user_id'])) {
        go('index.php');
    }
}

function require_role($role)
{
    require_login();

    if ($_SESSION['role'] !== $role) {
        go($_SESSION['role'] === 'admin' ? 'adminhome.php' : 'studenthome.php');
    }
}

function flash($message)
{
    $_SESSION['flash'] = $message;
}

function show_flash()
{
    if (!empty($_SESSION['flash'])) {
        echo '<div class="notice">' . e($_SESSION['flash']) . '</div>';
        unset($_SESSION['flash']);
    }
}
?>
