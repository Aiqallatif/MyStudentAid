<?php
session_start();
require_once 'php/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $studentId = trim($_POST['student_id'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($name === '' || $studentId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter valid student details and email.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } else {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $statement = $conn->prepare("INSERT INTO users (student_id, full_name, email, password_hash, role) VALUES (?, ?, ?, ?, 'student')");
        $statement->bind_param('ssss', $studentId, $name, $email, $passwordHash);

        if ($statement->execute()) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $statement->insert_id;
            $_SESSION['full_name'] = $name;
            $_SESSION['student_id'] = $studentId;
            $_SESSION['role'] = 'student';
            go('studenthome.php');
        }

        $error = 'Email or student ID is already registered.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | MyStudentAid</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/extra.css">
</head>
<body>
<div class="auth">
    <section class="auth-side">
        <div class="logo inverse">
            <div class="logo-mark">♧</div>
            <div><div class="logo-name">MyStudent<span>Aid</span></div><div class="logo-sub">UTeM Student Welfare</div></div>
        </div>
        <div class="auth-copy">
            <div class="pill-outline">✧ &nbsp; Your aid journey, organised</div>
            <h1>Start your aid journey.</h1>
            <p>Create an account to explore financial aid and track your applications.</p>
        </div>
        <div class="auth-footer">Universiti Teknikal Malaysia Melaka · Student Welfare Unit</div>
    </section>

    <section class="auth-main">
        <form class="auth-form" method="post">
            <p class="eyebrow">Create student account</p>
            <h2>Register account.</h2>
            <p class="muted">Use your official student details.</p>
            <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
            <div class="auth-fields">
                <div class="field"><label>Full name</label><input name="full_name" required></div>
                <div class="field"><label>Student ID</label><input name="student_id" required></div>
                <div class="field"><label>Email address</label><input type="email" name="email" required></div>
                <div class="field"><label>Password</label><input type="password" name="password" minlength="8" required></div>
                <div class="field"><label>Confirm password</label><input type="password" name="confirm_password" minlength="8" required></div>
            </div>
            <button class="primary-btn auth-submit" type="submit">Register account</button>
            <p class="auth-switch">Already have an account? <a class="link-button" href="index.php">Sign in</a></p>
        </form>
    </section>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="js/script.js"></script>
</body>
</html>
