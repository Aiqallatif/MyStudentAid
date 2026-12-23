<?php
session_start();
require_once 'php/db.php';
require_login();
require_once 'php/helpers.php';

$isAdmin = $_SESSION['role'] === 'admin';
$heading = $isAdmin ? 'MyStudentAid Application Summary' : 'My Application Summary';
$selectedProgramme = $isAdmin && isset($_GET['programme_id']) && $_GET['programme_id'] !== 'all' ? (int)$_GET['programme_id'] : 'all';
$programmes = $isAdmin ? $conn->query('SELECT * FROM programmes ORDER BY name')->fetch_all(MYSQLI_ASSOC) : [];
$sql = 'SELECT a.id, u.full_name, u.student_id, p.name AS programme, p.provider, a.status, a.submitted_at, a.request_review_status, a.requested_status, a.agency_verification_status, a.admin_review_note FROM applications a JOIN users u ON u.id = a.user_id JOIN programmes p ON p.id = a.programme_id';
$conditions = [];
$params = [];
$types = '';
if (!$isAdmin) { $conditions[] = 'a.user_id = ?'; $types .= 'i'; $params[] = (int)$_SESSION['user_id']; }
if ($isAdmin && $selectedProgramme !== 'all') { $conditions[] = 'a.programme_id = ?'; $types .= 'i'; $params[] = (int)$selectedProgramme; }
if ($conditions) { $sql .= ' WHERE ' . implode(' AND ', $conditions); }
$sql .= ' ORDER BY a.submitted_at DESC';
if ($types !== '') { $statement = $conn->prepare($sql); $statement->bind_param($types, ...$params); $statement->execute(); $statement = $statement->get_result(); }
else { $statement = $conn->query($sql); }
$rows = $statement->fetch_all(MYSQLI_ASSOC);
$total = count($rows);
$approved = count(array_filter($rows, fn($row) => $row['status'] === 'Approved'));
$pending = count(array_filter($rows, fn($row) => $row['status'] === 'Pending'));
$rejected = count(array_filter($rows, fn($row) => $row['status'] === 'Rejected'));
$approvalRate = $total > 0 ? round(($approved / $total) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($heading) ?></title><link rel="stylesheet" href="css/styles.css"><link rel="stylesheet" href="css/extra.css">
    <style>
        .report-wrap { max-width: 1100px; margin: 35px auto; padding: 32px; background: #fff; border-radius: 14px; }
        .report-summary { display: grid; grid-template-columns: repeat(5, 1fr); gap: 12px; margin: 24px 0; }
        .report-summary div { padding: 16px; background: #f4f8fb; border-radius: 10px; }
        .report-summary b { display: block; font-size: 22px; margin-top: 5px; }
        .report-wrap table { width: 100%; border-collapse: collapse; }
        .report-wrap th, .report-wrap td { padding: 12px; border-bottom: 1px solid #e4eaf0; text-align: left; vertical-align: top; }
        .report-wrap th { background: #f7f9fb; }
        .report-filter { display:flex; gap:10px; align-items:end; flex-wrap:wrap; margin:20px 0; }
        .report-filter .field { min-width:240px; }
        @media (max-width:700px) { .report-wrap { margin:12px; padding:18px; overflow-x:auto; } .report-summary { grid-template-columns:repeat(2,1fr); } }
        @media print { .no-print { display:none !important; } body { background:#fff; } .report-wrap { margin:0; max-width:none; box-shadow:none; } }
    </style>
</head>
<body>
<main class="report-wrap">
    <div class="no-print report-actions"><button class="primary-btn" type="button" onclick="window.print()">Print / Save as PDF</button><a class="outline-btn" href="<?= $isAdmin ? 'analytics.php' : 'studenthome.php' ?>">Back</a></div>
    <?php if ($isAdmin): ?>
        <form method="get" class="no-print report-filter"><div class="field"><label for="programme_id">Report scope</label><select class="search-input" id="programme_id" name="programme_id"><option value="all" <?= $selectedProgramme === 'all' ? 'selected' : '' ?>>All programmes</option><?php foreach ($programmes as $programme): ?><option value="<?= (int)$programme['id'] ?>" <?= (string)$selectedProgramme === (string)$programme['id'] ? 'selected' : '' ?>><?= e($programme['name']) ?></option><?php endforeach; ?></select></div><button class="primary-btn" type="submit">Generate report</button></form>
    <?php endif; ?>
    <p class="eyebrow">UTeM Student Welfare Unit</p><h1><?= e($heading) ?></h1>
    <p>Report scope: <?= $isAdmin && $selectedProgramme !== 'all' ? e(array_values(array_filter($programmes, fn($p) => (int)$p['id'] === (int)$selectedProgramme))[0]['name'] ?? 'Selected programme') : 'All programmes / your applications' ?></p>
    <p>Generated on <?= date('d M Y, h:i A') ?></p>
    <div class="report-summary"><div><span>Total records</span><b><?= $total ?></b></div><div><span>Pending</span><b><?= $pending ?></b></div><div><span>Approved</span><b><?= $approved ?></b></div><div><span>Rejected</span><b><?= $rejected ?></b></div><div><span>Approval rate</span><b><?= $approvalRate ?>%</b></div></div>
    <div class="table-wrap"><table><thead><tr><th>Reference</th><?php if ($isAdmin): ?><th>Student</th><th>Student ID</th><?php endif; ?><th>Programme / Provider</th><th>Date recorded</th><th>Application status</th><th>Student request</th><?php if ($isAdmin): ?><th>Agency verification</th><?php endif; ?></tr></thead><tbody>
        <?php if (!$rows): ?><tr><td colspan="<?= $isAdmin ? '8' : '6' ?>">No application records found.</td></tr><?php endif; ?>
        <?php foreach ($rows as $row): ?><tr><td>#<?= (int)$row['id'] ?></td><?php if ($isAdmin): ?><td><?= e($row['full_name']) ?></td><td><?= e($row['student_id']) ?></td><?php endif; ?><td><?= e($row['programme']) ?><br><small><?= e($row['provider']) ?></small></td><td><?= date('d M Y', strtotime($row['submitted_at'])) ?></td><td><?= e($row['status']) ?></td><td><?= $row['request_review_status'] === 'None' ? '—' : e($row['request_review_status'] . ($row['requested_status'] ? ' (' . $row['requested_status'] . ')' : '')) ?></td><?php if ($isAdmin): ?><td><?= e($row['agency_verification_status']) ?></td><?php endif; ?></tr><?php endforeach; ?>
    </tbody></table></div>
    <p class="small-note report-disclaimer">This report reflects records stored in MyStudentAid. Final eligibility and financial aid decisions remain with the relevant provider.</p>
</main>
</body>
</html>
