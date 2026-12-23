<?php
session_start();
require_once 'php/db.php';
require_role('student');
require_once 'php/helpers.php';

$userId = (int)$_SESSION['user_id'];
$user = get_user($conn, $userId);
$firstName = preg_split('/\s+/', trim($user['full_name']))[0] ?? 'Student';
$total = (int)$conn->query('SELECT COUNT(*) AS total FROM programmes WHERE is_active = 1')->fetch_assoc()['total'];
$statement = $conn->prepare("SELECT COUNT(*) AS total FROM applications WHERE user_id = ? AND status = 'Pending'");
$statement->bind_param('i', $userId); $statement->execute();
$pending = (int)$statement->get_result()->fetch_assoc()['total'];
$statement = $conn->prepare("SELECT COUNT(*) AS total FROM applications WHERE user_id = ? AND status = 'Approved'");
$statement->bind_param('i', $userId); $statement->execute();
$approved = (int)$statement->get_result()->fetch_assoc()['total'];
$statement = $conn->prepare("SELECT COUNT(*) AS total FROM applications WHERE user_id = ? AND request_review_status = 'Requested'");
$statement->bind_param('i', $userId); $statement->execute();
$requests = (int)$statement->get_result()->fetch_assoc()['total'];
$latest = get_programmes($conn);
$chartProgrammes = $conn->query('SELECT * FROM programmes ORDER BY name')->fetch_all(MYSQLI_ASSOC);
$selectedProgramme = isset($_GET['programme_id']) && $_GET['programme_id'] !== 'all' ? (int)$_GET['programme_id'] : 'all';
$chartData = get_application_status_data($conn, $userId, $selectedProgramme);

require_once 'php/header.php';
?>

<div class="hero">
    <p class="eyebrow">Student welfare portal</p>
    <h2>Welcome back, <span class="welcome-name"><?= e($firstName) ?></span>.</h2>
    <p>Discover financial aid, check your initial eligibility and keep your application records up to date.</p>
    <a href="programmes.php">Explore aid programmes</a>
</div>

<div class="grid stats">
    <?= stat_card('Available programmes', $total, 'Currently listed programmes', '▤') ?>
    <?= stat_card('Eligibility checker', 'Check all', 'Find programmes that match your profile', '✓', 'green') ?>
    <?= stat_card('In progress', $pending, 'Pending applications', '◷', 'amber') ?>
    <?= stat_card('Approved', $approved, 'Approved applications', '▣', 'violet') ?>
</div>

<div class="grid two-col dashboard-lower">
    <section class="panel">
        <div class="section-title"><div><p class="eyebrow">Application tracker</p><h3>Application status graph</h3></div></div>
        <form method="get" class="chart-filter-form">
            <label class="field-label" for="programme_id">Choose programme</label>
            <select class="search-input" id="programme_id" name="programme_id" onchange="this.form.submit()">
                <option value="all" <?= $selectedProgramme === 'all' ? 'selected' : '' ?>>All programmes</option>
                <?php foreach ($chartProgrammes as $programme): ?>
                    <option value="<?= (int)$programme['id'] ?>" <?= (string)$selectedProgramme === (string)$programme['id'] ? 'selected' : '' ?>><?= e($programme['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php render_application_status_graph($chartData); ?>
        <a class="outline-btn" href="applications.php">View my applications</a>
    </section>

    <section class="panel">
        <div class="section-title"><div><p class="eyebrow">Latest opportunities</p><h3>Recently added programmes</h3></div><a class="text-link" href="programmes.php">View directory</a></div>
        <?php foreach (array_slice($latest, 0, 3) as $index => $programme): ?>
            <a class="opportunity" href="programmes.php#programme-<?= (int)$programme['id'] ?>"><span class="number">0<?= $index + 1 ?></span><span class="opportunity-name"><strong><?= e($programme['name']) ?></strong><small><?= e($programme['provider']) ?></small></span><span>→</span></a>
        <?php endforeach; ?>
        <?php if (!$latest): ?><p class="muted">No programmes are currently listed.</p><?php endif; ?>
        <p class="description">Status update requests waiting for review: <b><?= $requests ?></b></p>
    </section>
</div>

<?php require 'php/footer.php'; ?>
