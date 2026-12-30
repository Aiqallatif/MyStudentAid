<?php
$host = '127.0.0.1';
$user = 'root';
$password = '123456';
$database = 'mystudentaid';

$conn = new mysqli($host, $user, $password, $database, 3307);

if ($conn->connect_error) {
    die('Cannot connect to MyStudentAid. Start MySQL in XAMPP and check the database in phpMyAdmin. Details: ' . $conn->connect_error);
}

$conn->set_charset('utf8mb4');

// Add only missing fields to the existing applications table.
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
    $conn->query('ALTER TABLE applications ' . implode(', ', $missingColumns));
}

// Extra fields for users and programmes.
$extraColumns = [
    'users' => [
        'gender' => 'VARCHAR(10) NULL',
        'expected_graduation' => 'DATE NULL',
        'profile_photo' => 'VARCHAR(255) NULL'
    ],
    'programmes' => [
        'capacity' => 'INT NULL',
        'is_archived' => 'TINYINT NOT NULL DEFAULT 0'
    ]
];

foreach ($extraColumns as $tableName => $columns) {
    $have = [];

    $result = $conn->query("SHOW COLUMNS FROM `$tableName`");

    while ($result && ($column = $result->fetch_assoc())) {
        $have[$column['Field']] = true;
    }

    $add = [];

    foreach ($columns as $columnName => $definition) {
        if (!isset($have[$columnName])) {
            $add[] = "ADD COLUMN `$columnName` $definition";
        }
    }

    if ($add) {
        $conn->query("ALTER TABLE `$tableName` " . implode(', ', $add));
    }
}

// Create new tables if they do not exist.
$conn->query("CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    recipient_id INT NOT NULL,
    subject VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    is_read TINYINT NOT NULL DEFAULT 0,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (recipient_id) REFERENCES users(id)
)");

$conn->query("CREATE TABLE IF NOT EXISTS programme_archive (
    id INT AUTO_INCREMENT PRIMARY KEY,
    programme_id INT NOT NULL,
    archived_by INT NULL,
    reason VARCHAR(255) NULL,
    applications_at_archive INT NOT NULL DEFAULT 0,
    archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    restored_at DATETIME NULL,
    FOREIGN KEY (programme_id) REFERENCES programmes(id),
    FOREIGN KEY (archived_by) REFERENCES users(id)
)");

$conn->query("CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    action VARCHAR(60) NOT NULL,
    details VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
)");

function log_activity($conn, $action, $details = '')
{
    $userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    $statement = $conn->prepare(
        'INSERT INTO activity_log (user_id, action, details) VALUES (?, ?, ?)'
    );

    $statement->bind_param('iss', $userId, $action, $details);
    $statement->execute();
}

// Number of places taken in a programme.
function places_taken($conn, $programmeId)
{
    $statement = $conn->prepare(
        "SELECT COUNT(*) AS total
         FROM applications
         WHERE programme_id = ?
         AND status IN ('Pending', 'Approved')"
    );

    $statement->bind_param('i', $programmeId);
    $statement->execute();

    return (int)$statement->get_result()->fetch_assoc()['total'];
}

function unread_messages($conn, $userId)
{
    $statement = $conn->prepare(
        'SELECT COUNT(*) AS total
         FROM messages
         WHERE recipient_id = ? AND is_read = 0'
    );

    $statement->bind_param('i', $userId);
    $statement->execute();

    return (int)$statement->get_result()->fetch_assoc()['total'];
}

// Display profile picture or initials.
function avatar_html($user, $class = 'avatar')
{
    if (!empty($user['profile_photo'])) {
        return '<div class="' . e($class) . '">
            <img src="avatar.php?id=' . (int)$user['id'] .
            '&v=' . e(substr(md5($user['profile_photo']), 0, 8)) .
            '" alt="">
        </div>';
    }

    $parts = preg_split('/\s+/', trim((string)$user['full_name']));

    $initials = strtoupper(
        substr($parts[0] ?? '', 0, 1) .
        substr($parts[1] ?? '', 0, 1)
    );

    return '<div class="' . e($class) . '">' . e($initials ?: '?') . '</div>';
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
        echo '<div class="notice" data-autohide>' .
            e($_SESSION['flash']) .
            '<button type="button" class="notice-close" aria-label="Close">✕</button></div>';

        unset($_SESSION['flash']);
    }
}
?>
