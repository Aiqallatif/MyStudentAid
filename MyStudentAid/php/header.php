<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_login();

$isAdmin = $_SESSION['role'] === 'admin';
$currentPage = basename($_SERVER['PHP_SELF']);

$adminNavigation = [
    ['adminhome.php', '▦', 'Dashboard'],
    ['students.php', '♧', 'Manage Students'],
    ['manageapplications.php', '▤', 'Manage Applications'],
    ['adminprogrammes.php', '▣', 'Manage Aid Programmes'],
    ['rules.php', '⚙', 'Eligibility Rules'],
    ['analytics.php', '▥', 'Analytics & Reports'],
    ['report.php', '▧', 'Print Report']
];

$studentNavigation = [
    ['studenthome.php', '▦', 'Dashboard'],
    ['profile.php', '♙', 'My Profile'],
    ['programmes.php', '⌕', 'Find Financial Aid'],
    ['eligibility.php', '☑', 'Eligibility Checker'],
    ['applications.php', '▤', 'My Applications'],
    ['report.php', '▧', 'My Report']
];

$navigation = $isAdmin ? $adminNavigation : $studentNavigation;
$pageTitle = 'MyStudentAid';

foreach ($navigation as $item) {
    if ($item[0] === $currentPage) {
        $pageTitle = $item[2];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | MyStudentAid</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Libre+Franklin:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/extra.css">
</head>
<body>
<div class="overlay" id="overlay"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-top">
        <div class="logo inverse">
            <div class="logo-mark">♧</div>
            <div>
                <div class="logo-name">MyStudent<span>Aid</span></div>
                <div class="logo-sub">UTeM Student Welfare</div>
            </div>
        </div>
        <button class="link-button close-menu" id="closeMenu" type="button">✕</button>
    </div>

    <div class="userbox">
        <div class="avatar"><?= $isAdmin ? 'AD' : 'ST' ?></div>
        <div>
            <strong class="sidebar-user-name"><?= e($_SESSION['full_name']) ?></strong>
            <small><?= e($isAdmin ? 'UTeM UKP' : ($_SESSION['student_id'] ?? '')) ?></small>
        </div>
    </div>

    <p class="nav-label"><?= $isAdmin ? 'Administration' : 'Student Portal' ?></p>
    <nav class="nav-list">
        <?php foreach ($navigation as $item): ?>
            <a class="nav-item <?= $currentPage === $item[0] ? 'active' : '' ?>" href="<?= e($item[0]) ?>">
                <span class="nav-icon"><?= e($item[1]) ?></span>
                <?= e($item[2]) ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php">↪ &nbsp; Logout</a>
    </div>
</aside>

<div class="main-area">
    <header class="topbar">
        <div class="topbar-heading">
            <button class="mobile-menu" id="openMenu" type="button">☰</button>
            <div>
                <p class="eyebrow"><?= $isAdmin ? 'Administration' : 'Student Portal' ?></p>
                <h1><?= e($pageTitle) ?></h1>
            </div>
        </div>
        <div class="top-actions"><span class="language">EN</span></div>
    </header>

    <main class="content">
        <?php show_flash(); ?>
