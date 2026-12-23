<?php
session_start();
require_once 'php/db.php';

if (!empty($_SESSION['user_id'])) {
    go($_SESSION['role'] === 'admin' ? 'adminhome.php' : 'studenthome.php');
}

// Display live programme/provider totals instead of fixed demonstration numbers.
$programmeStats = $conn->query("SELECT COUNT(*) AS programmes, COUNT(DISTINCT provider) AS providers FROM programmes WHERE is_active = 1")->fetch_assoc();
$programmeTotal = (int)($programmeStats['programmes'] ?? 0);
$providerTotal = (int)($programmeStats['providers'] ?? 0);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? '')); 
    $password = $_POST['password'] ?? '';

    $statement = $conn->prepare('SELECT id, full_name, student_id, email, password_hash, role FROM users WHERE email = ? AND is_active = 1');
    $statement->bind_param('s', $email);
    $statement->execute();
    $user = $statement->get_result()->fetch_assoc();

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['student_id'] = $user['student_id'];
        $_SESSION['role'] = $user['role'];
        go($user['role'] === 'admin' ? 'adminhome.php' : 'studenthome.php');
    }

    $error = 'Incorrect email or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MyStudentAid Portal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Libre+Franklin:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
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
            <h1>Support for your studies, made clearer.</h1>
            <p>Discover suitable financial aid, run an initial eligibility check, and keep every external application in one place.</p>
            <div class="auth-stats">
                <div><b><?= $programmeTotal ?></b><span>Active aid programmes</span></div>
                <div><b><?= $providerTotal ?></b><span>Aid providers</span></div>
                <div><b>1</b><span>Simple tracker</span></div>
            </div>
        </div>
        <div class="auth-footer">Universiti Teknikal Malaysia Melaka · Student Welfare Unit</div>
    </section>

    <section class="auth-main">
        <form class="auth-form" method="post">
            <p class="eyebrow">MyStudentAid account</p>
            <h2>Welcome back.</h2>
            <p class="muted">Sign in with your registered email and password. Your dashboard will open according to your account role.</p>
            <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
            <div class="auth-fields">
                <div class="field"><label>Email address</label><input type="email" name="email" placeholder="student@utem.edu.my" required></div>
                <div class="field"><label>Password</label><input type="password" name="password" placeholder="Enter your password" required></div>
            </div>
            <button class="primary-btn auth-submit" type="submit">Sign in to MyStudentAid</button>
            <p class="auth-switch">New to MyStudentAid? <a class="link-button" href="register.php">Register account</a></p>
            <p class="small-note">Administrator? Sign in using your administrator email and password.</p>
        </form>
    </section>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="js/script.js"></script>
</body>
</html>
