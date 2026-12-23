<?php
require_once 'php/db.php';

$sql = file_get_contents('database/mystudentaid.sql');
if (!$conn->multi_query($sql)) {
    die('Database setup failed: ' . $conn->error);
}

do {
    if ($result = $conn->store_result()) {
        $result->free();
    }
} while ($conn->more_results() && $conn->next_result());

$adminPassword = password_hash('Admin@12345', PASSWORD_DEFAULT);
$statement = $conn->prepare("INSERT INTO users (student_id, full_name, email, password_hash, role, is_active) VALUES (NULL, 'Welfare Administrator', 'admin@utem.edu.my', ?, 'admin', 1) ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), password_hash = VALUES(password_hash), role = 'admin', is_active = 1");
$statement->bind_param('s', $adminPassword);
$statement->execute();

$studentId = 'B022310145';
$studentName = 'Nur Aina Binti Rahman';
$studentEmail = 'aina.rahman@student.utem.edu.my';
$studentPassword = password_hash('Student@12345', PASSWORD_DEFAULT);

$statement = $conn->prepare("INSERT INTO users (student_id, full_name, email, password_hash, role, programme_of_study, year_of_study, household_income, cgpa, state, is_active) VALUES (?, ?, ?, ?, 'student', 'Bachelor of Computer Engineering', 2, 3200, 3.48, 'Melaka', 1) ON DUPLICATE KEY UPDATE student_id = VALUES(student_id), full_name = VALUES(full_name), password_hash = VALUES(password_hash), role = 'student', programme_of_study = VALUES(programme_of_study), year_of_study = VALUES(year_of_study), household_income = VALUES(household_income), cgpa = VALUES(cgpa), state = VALUES(state), is_active = 1");
$statement->bind_param('ssss', $studentId, $studentName, $studentEmail, $studentPassword);
$statement->execute();

$programmeCount = (int)$conn->query('SELECT COUNT(*) AS total FROM programmes')->fetch_assoc()['total'];
if ($programmeCount === 0) {
    $sampleProgrammes = [
        ['Bantuan Kewangan Asasi UTeM', 'Unit Kebajikan Pelajar, UTeM', 'University Aid', 'Up to RM1,500', 'B40 students with household income below RM4,850', '2027-09-30'],
        ['Biasiswa Yayasan Melaka', 'Yayasan Melaka', 'Scholarship', 'RM3,000 / year', 'Melaka resident, CGPA 3.00 and above', '2027-10-18'],
        ['Zakat Pendidikan MAIM', 'Majlis Agama Islam Melaka', 'Zakat', 'Up to RM2,000', 'Eligible asnaf households', null],
        ['PTPTN WPP', 'Perbadanan Tabung Pendidikan Tinggi Nasional', 'Education Loan', 'RM1,500 advance', 'New IPTA students receiving STR', '2027-11-15']
    ];

    $statement = $conn->prepare('INSERT INTO programmes (name, provider, category, amount_text, eligibility_text, deadline) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($sampleProgrammes as $programme) {
        $statement->bind_param('ssssss', $programme[0], $programme[1], $programme[2], $programme[3], $programme[4], $programme[5]);
        $statement->execute();
    }
}

$ruleCount = (int)$conn->query('SELECT COUNT(*) AS total FROM eligibility_rules')->fetch_assoc()['total'];
if ($ruleCount === 0) {
    $defaultRules = [
        [1, 'MAX_INCOME', '4850', 'Household income must be RM4,850 or below'],
        [2, 'MIN_CGPA', '3.00', 'Minimum CGPA of 3.00'],
        [2, 'STATE', 'Melaka', 'Must be a Melaka resident']
    ];

    $statement = $conn->prepare('INSERT INTO eligibility_rules (programme_id, rule_type, rule_value, label) VALUES (?, ?, ?, ?)');
    foreach ($defaultRules as $rule) {
        $statement->bind_param('isss', $rule[0], $rule[1], $rule[2], $rule[3]);
        $statement->execute();
    }
}
// Add the larger demonstration dataset. This is safe to run more than once.
require_once 'php/seed_demo_data.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup complete</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/extra.css">
</head>
<body class="setup-page">
    <section class="panel">
        <h2>MyStudentAid setup complete</h2>
        <p>Database tables and sample accounts are ready.</p>
        <p><b>Student:</b> aina.rahman@student.utem.edu.my / Student@12345</p>
        <p><b>Admin:</b> admin@utem.edu.my / Admin@12345</p>
        <p><a class="primary-btn" href="index.php">Open MyStudentAid</a></p>
        <p class="small-note">For safety, delete setup.php after running it once.</p>
    </section>
</body>
</html>
