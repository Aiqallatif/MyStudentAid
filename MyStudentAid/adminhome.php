<?php
session_start();
require_once 'php/db.php';
require_role('admin');
require_once 'php/helpers.php';

$students = (int)$conn->query("SELECT COUNT(*) AS total FROM users WHERE role = 'student'")->fetch_assoc()['total'];
$programmesCount = (int)$conn->query('SELECT COUNT(*) AS total FROM programmes WHERE is_active = 1')->fetch_assoc()['total'];
$applications = (int)$conn->query('SELECT COUNT(*) AS total FROM applications')->fetch_assoc()['total'];
$pendingRequests = (int)$conn->query("SELECT COUNT(*) AS total FROM applications WHERE request_review_status = 'Requested'")->fetch_assoc()['total'];
$recent = $conn->query('SELECT u.full_name, p.name, a.status FROM applications a JOIN users u ON u.id = a.user_id JOIN programmes p ON p.id = a.programme_id ORDER BY a.id DESC LIMIT 5');
$activeProgrammes = $conn->query('SELECT * FROM programmes WHERE is_archived = 0 ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$programmeRows = get_programme_status_rows($conn);
$selectedProgramme = isset($_GET['programme_id']) && $_GET['programme_id'] !== 'all' ? (int)$_GET['programme_id'] : 'all';
$chartData = get_application_status_data($conn, null, $selectedProgramme);

require_once 'php/header.php';
?>

<div class="page-heading"><div><p class="eyebrow">Operational overview</p><h2>Student welfare at a glance.</h2></div></div>

<div class="grid stats" style="grid-template-columns:repeat(4,1fr)">
    <?= stat_card('Registered students', $students, 'Student accounts', '♧') ?>
    <?= stat_card('Aid programmes', $programmesCount, 'Currently active', '▣', 'violet') ?>
    <?= stat_card('Recorded applications', $applications, 'All application records', '▤', 'green') ?>
    <?= stat_card('Status requests', $pendingRequests, 'Waiting for review', '!', 'amber') ?>
</div>

<div class="grid graph-table-grid dashboard-lower">
    <section class="panel">
        <div class="section-title"><div><p class="eyebrow">Application outcomes</p><h3>Application status graph</h3></div></div>
        <form method="get" class="chart-filter-form">
            <label class="field-label" for="programme_id">Choose programme</label>
            <select class="search-input" id="programme_id" name="programme_id" onchange="this.form.submit()">
                <option value="all" <?= $selectedProgramme === 'all' ? 'selected' : '' ?>>All programmes</option>
                <?php foreach ($activeProgrammes as $programme): ?>
                    <option value="<?= (int)$programme['id'] ?>" <?= (string)$selectedProgramme === (string)$programme['id'] ? 'selected' : '' ?>><?= e($programme['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php render_application_status_graph($chartData); ?>
    </section>

    <section class="panel">
        <div class="section-title"><div><p class="eyebrow">All programmes</p><h3>Approved and rejected table</h3></div><a class="text-link" href="analytics.php">Full report</a></div>
        <?php render_programme_status_table($programmeRows, $selectedProgramme); ?>
    </section>
</div>

<section class="panel" style="margin-top:12px">
    <p class="eyebrow">Recent applications</p><h3>Latest records</h3>
    <?php if (!$recent->num_rows): ?><p class="muted">No applications have been recorded.</p><?php endif; ?>
    <?php while ($application = $recent->fetch_assoc()): ?>
        <div class="feed-item"><span class="feed-dot"></span><div><strong><?= e($application['full_name']) ?></strong><small><?= e($application['name']) ?> · <?= e($application['status']) ?></small></div></div>
    <?php endwhile; ?>
</section>

<?php require 'php/footer.php'; ?>
