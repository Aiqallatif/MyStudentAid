<?php
session_start();
require_once 'php/db.php';
require_role('admin');
require_once 'php/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add']) || isset($_POST['update']))) {
    $isUpdate = isset($_POST['update']);
    $programmeId = (int)($_POST['programme_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $provider = trim($_POST['provider'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $eligibility = trim($_POST['eligibility'] ?? '');
    $deadline = ($_POST['deadline'] ?? '') !== '' ? $_POST['deadline'] : null;
    $sourceUrl = trim($_POST['source_url'] ?? '');
    $sourceUpdated = ($_POST['source_updated'] ?? '') !== '' ? $_POST['source_updated'] : null;
    $isActive = isset($_POST['is_active']) ? (int)$_POST['is_active'] : 1;
    $capacityValue = trim($_POST['capacity'] ?? '');
    $capacity = $capacityValue === '' ? null : (int)$capacityValue;
    if ($capacity !== null && $capacity < 1) {
        flash('The limit must be 1 or more, or left empty for no limit.');
        go('adminprogrammes.php');
    }

    if ($name === '' || $provider === '' || $category === '' || $amount === '' || $eligibility === '') {
        flash('Please complete all required programme information.');
        go('adminprogrammes.php' . ($isUpdate ? '#edit-' . $programmeId : ''));
    }
    if ($sourceUrl !== '' && !filter_var($sourceUrl, FILTER_VALIDATE_URL)) {
        flash('Enter a valid official information URL.');
        go('adminprogrammes.php' . ($isUpdate ? '#edit-' . $programmeId : ''));
    }

    if ($isUpdate) {
        $statement = $conn->prepare('UPDATE programmes SET name = ?, provider = ?, category = ?, amount_text = ?, eligibility_text = ?, deadline = ?, source_url = ?, source_updated = ?, is_active = ?, capacity = ? WHERE id = ? AND is_archived = 0');
        $statement->bind_param('ssssssssiii', $name, $provider, $category, $amount, $eligibility, $deadline, $sourceUrl, $sourceUpdated, $isActive, $capacity, $programmeId);
        $statement->execute();
        flash('Programme details updated.');
    } else {
        $statement = $conn->prepare('INSERT INTO programmes (name, provider, category, amount_text, eligibility_text, deadline, source_url, source_updated, capacity) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $statement->bind_param('ssssssssi', $name, $provider, $category, $amount, $eligibility, $deadline, $sourceUrl, $sourceUpdated, $capacity);
        $statement->execute();
        flash('Programme added.');
    }
    go('adminprogrammes.php');
}

// "Delete" moves the programme to the archive: hidden from students, record kept for admins.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $programmeId = (int)$_POST['delete'];
    $reason = trim($_POST['reason'] ?? '');
    $applicationCount = (int)$conn->query('SELECT COUNT(*) AS total FROM applications WHERE programme_id = ' . $programmeId)->fetch_assoc()['total'];
    $statement = $conn->prepare('UPDATE programmes SET is_active = 0, is_archived = 1 WHERE id = ? AND is_archived = 0');
    $statement->bind_param('i', $programmeId);
    $statement->execute();
    if ($statement->affected_rows > 0) {
        $adminId = (int)$_SESSION['user_id'];
        $archive = $conn->prepare('INSERT INTO programme_archive (programme_id, archived_by, reason, applications_at_archive) VALUES (?, ?, ?, ?)');
        $archive->bind_param('iisi', $programmeId, $adminId, $reason, $applicationCount);
        $archive->execute();
        log_activity($conn, 'programme_archived', 'Programme #' . $programmeId);
        flash('Programme deleted and moved to the Programme Archive. Students can no longer see it. Its records are kept.');
    }
    go('adminprogrammes.php');
}

$programmes = $conn->query("SELECT p.*,
    (SELECT COUNT(*) FROM applications a WHERE a.programme_id = p.id AND a.status IN ('Pending','Approved')) AS taken,
    (SELECT COUNT(*) FROM applications a WHERE a.programme_id = p.id AND a.status = 'Approved') AS approved,
    (SELECT COUNT(*) FROM applications a WHERE a.programme_id = p.id AND a.status = 'Rejected') AS rejected
    FROM programmes p WHERE p.is_archived = 0 ORDER BY p.is_active DESC, p.id DESC")->fetch_all(MYSQLI_ASSOC);
$archivedCount = (int)$conn->query('SELECT COUNT(*) AS total FROM programmes WHERE is_archived = 1')->fetch_assoc()['total'];
require_once 'php/header.php';
?>

<div class="page-heading"><div><h2>Financial aid programmes</h2><p>Add, edit or delete programmes, set a limit on places and keep the official source information.</p></div><a class="outline-btn" href="archive.php">Programme Archive (<?= $archivedCount ?>)</a></div>

<section class="panel">
    <details>
        <summary><b>＋ Add new programme</b></summary>
        <form method="post" class="grid form-grid" style="margin-top:12px">
            <div class="field"><label>Programme name</label><input name="name" required></div>
            <div class="field"><label>Provider</label><input name="provider" required></div>
            <div class="field"><label>Category</label><select name="category" class="search-input"><option>Scholarship</option><option>University Aid</option><option>Zakat</option><option>Education Loan</option></select></div>
            <div class="field"><label>Aid amount</label><input name="amount" required></div>
            <div class="field"><label>Eligibility description</label><input name="eligibility" required></div>
            <div class="field"><label>Deadline</label><input type="date" name="deadline"></div>
            <div class="field"><label>Limit (number of places)</label><input type="number" min="1" name="capacity" placeholder="Leave empty for no limit"></div>
            <div class="field"><label>Official information URL</label><input type="url" name="source_url" placeholder="https://..."></div>
            <div class="field"><label>Source last updated</label><input type="date" name="source_updated"></div>
            <div class="panel-actions field-wide"><button class="primary-btn" type="submit" name="add">Add programme</button></div>
        </form>
    </details>
</section>

<div class="programme-admin-list">
<?php foreach ($programmes as $programme):
    $capacity = $programme['capacity'] !== null ? (int)$programme['capacity'] : null;
    $taken = (int)$programme['taken'];
    $isFull = $capacity !== null && $taken >= $capacity;
?>
    <section class="panel admin-programme-card" id="edit-<?= (int)$programme['id'] ?>">
        <div class="section-title">
            <div>
                <h3><?= e($programme['name']) ?> <?php if ($isFull): ?><span class="full-badge">FULL</span><?php endif; ?></h3>
                <p class="provider"><?= e($programme['provider']) ?> · <?= $programme['is_active'] ? 'Active' : 'Inactive' ?> ·
                    Places: <b><?= $taken ?><?= $capacity !== null ? ' / ' . $capacity : '' ?></b><?= $capacity === null ? ' (no limit)' : '' ?> ·
                    <span class="n-approved"><?= (int)$programme['approved'] ?> approved</span> ·
                    <span class="n-rejected"><?= (int)$programme['rejected'] ?> rejected</span></p>
            </div>
            <span class="tag"><?= e($programme['category']) ?></span>
        </div>
        <details><summary>Edit programme details</summary>
            <form method="post" class="grid form-grid edit-programme-form">
                <input type="hidden" name="programme_id" value="<?= (int)$programme['id'] ?>">
                <div class="field"><label>Programme name</label><input name="name" value="<?= e($programme['name']) ?>" required></div>
                <div class="field"><label>Provider</label><input name="provider" value="<?= e($programme['provider']) ?>" required></div>
                <div class="field"><label>Category</label><select name="category" class="search-input"><?php foreach (['Scholarship', 'University Aid', 'Zakat', 'Education Loan'] as $category): ?><option value="<?= e($category) ?>" <?= $programme['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label>Aid amount</label><input name="amount" value="<?= e($programme['amount_text']) ?>" required></div>
                <div class="field"><label>Eligibility description</label><input name="eligibility" value="<?= e($programme['eligibility_text']) ?>" required></div>
                <div class="field"><label>Deadline</label><input type="date" name="deadline" value="<?= e($programme['deadline']) ?>"></div>
                <div class="field"><label>Limit (number of places)</label><input type="number" min="1" name="capacity" value="<?= e($programme['capacity']) ?>" placeholder="Leave empty for no limit"></div>
                <div class="field"><label>Official information URL</label><input type="url" name="source_url" value="<?= e($programme['source_url']) ?>"></div>
                <div class="field"><label>Source last updated</label><input type="date" name="source_updated" value="<?= e($programme['source_updated']) ?>"></div>
                <div class="field"><label>Directory status</label><select name="is_active" class="search-input"><option value="1" <?= (int)$programme['is_active'] === 1 ? 'selected' : '' ?>>Active</option><option value="0" <?= (int)$programme['is_active'] === 0 ? 'selected' : '' ?>>Inactive</option></select></div>
                <div class="panel-actions field-wide"><button class="primary-btn" type="submit" name="update">Save changes</button></div>
            </form>
        </details>
        <form method="post" class="programme-remove-form" data-confirm="Delete this programme? Students will no longer see it. Its record and applications are kept in the Programme Archive."><button class="text-button" type="submit" name="delete" value="<?= (int)$programme['id'] ?>">Delete programme (move to archive)</button></form>
    </section>
<?php endforeach; ?>
<?php if (!$programmes): ?><section class="panel"><p>No programmes have been added yet.</p></section><?php endif; ?>
</div>

<?php require 'php/footer.php'; ?>
