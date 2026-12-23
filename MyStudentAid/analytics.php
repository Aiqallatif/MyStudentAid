<?php
session_start();
require_once 'php/db.php';
require_role('admin');
require_once 'php/helpers.php';

function count_value($conn, $sql)
{
    $result = $conn->query($sql);
    return $result ? (int)$result->fetch_assoc()['total'] : 0;
}

$programmes = $conn->query('SELECT * FROM programmes ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$selectedProgramme = isset($_GET['programme_id']) && $_GET['programme_id'] !== 'all' ? (int)$_GET['programme_id'] : 'all';
$where = '';
if ($selectedProgramme !== 'all') {
    $where = ' WHERE programme_id = ' . (int)$selectedProgramme;
}
$total = count_value($conn, 'SELECT COUNT(*) AS total FROM applications' . $where);
$approved = count_value($conn, "SELECT COUNT(*) AS total FROM applications" . $where . ($where ? " AND status = 'Approved'" : " WHERE status = 'Approved'"));
$pending = count_value($conn, "SELECT COUNT(*) AS total FROM applications" . $where . ($where ? " AND status = 'Pending'" : " WHERE status = 'Pending'"));
$rejected = count_value($conn, "SELECT COUNT(*) AS total FROM applications" . $where . ($where ? " AND status = 'Rejected'" : " WHERE status = 'Rejected'"));
$withdrawn = count_value($conn, "SELECT COUNT(*) AS total FROM applications" . $where . ($where ? " AND status = 'Withdrawn'" : " WHERE status = 'Withdrawn'"));
$requests = count_value($conn, "SELECT COUNT(*) AS total FROM applications" . $where . ($where ? " AND request_review_status = 'Requested'" : " WHERE request_review_status = 'Requested'"));
$verified = count_value($conn, "SELECT COUNT(*) AS total FROM applications" . $where . ($where ? " AND agency_verification_status = 'Verified'" : " WHERE agency_verification_status = 'Verified'"));
$approvalRate = $total > 0 ? round(($approved / $total) * 100, 1) : 0;
$statusRows = $conn->query('SELECT status, COUNT(*) AS total FROM applications' . $where . ' GROUP BY status ORDER BY FIELD(status, \'Pending\', \'Approved\', \'Rejected\', \'Withdrawn\')')->fetch_all(MYSQLI_ASSOC);
$categoryRows = $conn->query('SELECT p.category, COUNT(a.id) AS total FROM programmes p LEFT JOIN applications a ON a.programme_id = p.id' . ($selectedProgramme !== 'all' ? ' WHERE p.id = ' . (int)$selectedProgramme : '') . ' GROUP BY p.category ORDER BY total DESC')->fetch_all(MYSQLI_ASSOC);
$monthlyRows = $conn->query("SELECT DATE_FORMAT(submitted_at, '%b %Y') AS month_label, COUNT(*) AS total FROM applications" . ($selectedProgramme !== 'all' ? ' WHERE programme_id = ' . (int)$selectedProgramme . ' AND ' : ' WHERE ') . "submitted_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY YEAR(submitted_at), MONTH(submitted_at) ORDER BY YEAR(submitted_at), MONTH(submitted_at)")->fetch_all(MYSQLI_ASSOC);
$maxStatus = 1;
foreach ($statusRows as $row) { $maxStatus = max($maxStatus, (int)$row['total']); }
$filterQuery = '?programme_id=' . urlencode((string)$selectedProgramme);

require_once 'php/header.php';
?>

<div class="page-heading">
    <div><h2>Analytics and reports</h2><p>Review application outcomes, status requests and agency verification by programme.</p></div>
    <a class="primary-btn" href="report.php<?= e($filterQuery) ?>">Open printable report</a>
</div>

<section class="panel analytics-filter-panel">
    <form method="get" class="chart-filter-form">
        <label class="field-label" for="programme_id">Report scope</label>
        <select class="search-input" id="programme_id" name="programme_id">
            <option value="all" <?= $selectedProgramme === 'all' ? 'selected' : '' ?>>All programmes</option>
            <?php foreach ($programmes as $programme): ?><option value="<?= (int)$programme['id'] ?>" <?= (string)$selectedProgramme === (string)$programme['id'] ? 'selected' : '' ?>><?= e($programme['name']) ?></option><?php endforeach; ?>
        </select>
        <button class="primary-btn" type="submit">Apply filter</button>
        <a class="text-link" href="analytics.php">Clear filter</a>
    </form>
</section>

<div class="grid stats analytics-stats">
    <?= stat_card('Total applications', $total, 'For selected report scope', '▤') ?>
    <?= stat_card('Approval rate', $approvalRate . '%', 'Approved divided by all applications', '✓', 'green') ?>
    <?= stat_card('Pending applications', $pending, 'Awaiting review', '◉', 'violet') ?>
    <?= stat_card('Requests awaiting review', $requests, 'Student status update requests', '!', 'amber') ?>
</div>

<div class="grid two-col analytics-grid">
    <section class="panel"><p class="eyebrow">Application outcomes</p><h3>Status breakdown</h3>
        <?php foreach ($statusRows as $row): ?><div class="bar-row"><div class="bar-label"><span><?= e($row['status']) ?></span><b><?= (int)$row['total'] ?></b></div><div class="bar-track"><span style="width: <?= round(((int)$row['total'] / $maxStatus) * 100, 1) ?>%"></span></div></div><?php endforeach; ?>
        <?php if (!$statusRows): ?><p class="muted">No application data is available for this selection.</p><?php endif; ?>
    </section>
    <section class="panel"><p class="eyebrow">Verification activity</p><h3>Agency checks</h3>
        <div class="info-row"><span>Verified with provider</span><b><?= $verified ?></b></div>
        <div class="info-row"><span>Awaiting agency response</span><b><?= count_value($conn, "SELECT COUNT(*) AS total FROM applications" . $where . ($where ? " AND agency_verification_status = 'Contacted - awaiting response'" : " WHERE agency_verification_status = 'Contacted - awaiting response'")) ?></b></div>
        <div class="info-row"><span>Unable to verify</span><b><?= count_value($conn, "SELECT COUNT(*) AS total FROM applications" . $where . ($where ? " AND agency_verification_status = 'Unable to verify'" : " WHERE agency_verification_status = 'Unable to verify'")) ?></b></div>
        <div class="info-row"><span>Student requests awaiting review</span><b><?= $requests ?></b></div>
    </section>
    <section class="panel"><p class="eyebrow">Programme categories</p><h3>Applications by category</h3>
        <?php foreach ($categoryRows as $row): ?><div class="info-row"><span><?= e($row['category']) ?></span><b><?= (int)$row['total'] ?></b></div><?php endforeach; ?>
        <?php if (!$categoryRows): ?><p class="muted">No programme data is available.</p><?php endif; ?>
    </section>
    <section class="panel"><p class="eyebrow">Recent activity</p><h3>Applications recorded by month</h3>
        <?php if (!$monthlyRows): ?><p class="muted">No applications were recorded in the last six months.</p>
        <?php else: $maxMonth = max(1, max(array_map(fn($row) => (int)$row['total'], $monthlyRows))); foreach ($monthlyRows as $row): ?>
            <div class="bar-row"><div class="bar-label"><span><?= e($row['month_label']) ?></span><b><?= (int)$row['total'] ?></b></div><div class="bar-track"><span style="width: <?= round(((int)$row['total'] / $maxMonth) * 100, 1) ?>%"></span></div></div>
        <?php endforeach; endif; ?>
    </section>
</div>

<div class="panel analytics-footer"><h3>All application records</h3><p class="muted">Approved: <?= $approved ?> · Pending: <?= $pending ?> · Rejected: <?= $rejected ?> · Withdrawn: <?= $withdrawn ?></p><a class="outline-btn" href="manageapplications.php">Review applications</a></div>

<?php require 'php/footer.php'; ?>
