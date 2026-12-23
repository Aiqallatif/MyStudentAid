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

    if ($name === '' || $provider === '' || $category === '' || $amount === '' || $eligibility === '') {
        flash('Please complete all required programme information.');
        go('adminprogrammes.php' . ($isUpdate ? '#edit-' . $programmeId : ''));
    }
    if ($sourceUrl !== '' && !filter_var($sourceUrl, FILTER_VALIDATE_URL)) {
        flash('Enter a valid official information URL.');
        go('adminprogrammes.php' . ($isUpdate ? '#edit-' . $programmeId : ''));
    }

    if ($isUpdate) {
        $statement = $conn->prepare('UPDATE programmes SET name = ?, provider = ?, category = ?, amount_text = ?, eligibility_text = ?, deadline = ?, source_url = ?, source_updated = ?, is_active = ? WHERE id = ?');
        $statement->bind_param('ssssssssii', $name, $provider, $category, $amount, $eligibility, $deadline, $sourceUrl, $sourceUpdated, $isActive, $programmeId);
        $statement->execute();
        flash('Programme details updated.');
    } else {
        $statement = $conn->prepare('INSERT INTO programmes (name, provider, category, amount_text, eligibility_text, deadline, source_url, source_updated) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $statement->bind_param('ssssssss', $name, $provider, $category, $amount, $eligibility, $deadline, $sourceUrl, $sourceUpdated);
        $statement->execute();
        flash('Programme added.');
    }
    go('adminprogrammes.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $programmeId = (int)$_POST['delete'];
    $statement = $conn->prepare('UPDATE programmes SET is_active = 0 WHERE id = ?');
    $statement->bind_param('i', $programmeId);
    $statement->execute();
    flash('Programme removed from the active directory. Existing application records are kept.');
    go('adminprogrammes.php');
}

$programmes = $conn->query('SELECT * FROM programmes ORDER BY is_active DESC, id DESC')->fetch_all(MYSQLI_ASSOC);
require_once 'php/header.php';
?>

<div class="page-heading"><div><h2>Financial aid programmes</h2><p>Add, edit or remove programmes and maintain their official source information.</p></div></div>

<section class="panel">
    <h3>Add new programme</h3>
    <form method="post" class="grid form-grid">
        <div class="field"><label>Programme name</label><input name="name" required></div>
        <div class="field"><label>Provider</label><input name="provider" required></div>
        <div class="field"><label>Category</label><select name="category" class="search-input"><option>Scholarship</option><option>University Aid</option><option>Zakat</option><option>Education Loan</option></select></div>
        <div class="field"><label>Aid amount</label><input name="amount" required></div>
        <div class="field"><label>Eligibility description</label><input name="eligibility" required></div>
        <div class="field"><label>Deadline</label><input type="date" name="deadline"></div>
        <div class="field"><label>Official information URL</label><input type="url" name="source_url" placeholder="https://..."></div>
        <div class="field"><label>Source last updated</label><input type="date" name="source_updated"></div>
        <div class="panel-actions field-wide"><button class="primary-btn" type="submit" name="add">Add programme</button></div>
    </form>
</section>

<div class="programme-admin-list">
<?php foreach ($programmes as $programme): ?>
    <section class="panel admin-programme-card" id="edit-<?= (int)$programme['id'] ?>">
        <div class="section-title"><div><h3><?= e($programme['name']) ?></h3><p class="provider"><?= e($programme['provider']) ?> · <?= $programme['is_active'] ? 'Active' : 'Removed from directory' ?></p></div><span class="tag"><?= e($programme['category']) ?></span></div>
        <details><summary>Edit programme details</summary>
            <form method="post" class="grid form-grid edit-programme-form">
                <input type="hidden" name="programme_id" value="<?= (int)$programme['id'] ?>">
                <div class="field"><label>Programme name</label><input name="name" value="<?= e($programme['name']) ?>" required></div>
                <div class="field"><label>Provider</label><input name="provider" value="<?= e($programme['provider']) ?>" required></div>
                <div class="field"><label>Category</label><select name="category" class="search-input"><?php foreach (['Scholarship', 'University Aid', 'Zakat', 'Education Loan'] as $category): ?><option value="<?= e($category) ?>" <?= $programme['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label>Aid amount</label><input name="amount" value="<?= e($programme['amount_text']) ?>" required></div>
                <div class="field"><label>Eligibility description</label><input name="eligibility" value="<?= e($programme['eligibility_text']) ?>" required></div>
                <div class="field"><label>Deadline</label><input type="date" name="deadline" value="<?= e($programme['deadline']) ?>"></div>
                <div class="field"><label>Official information URL</label><input type="url" name="source_url" value="<?= e($programme['source_url']) ?>"></div>
                <div class="field"><label>Source last updated</label><input type="date" name="source_updated" value="<?= e($programme['source_updated']) ?>"></div>
                <div class="field"><label>Directory status</label><select name="is_active" class="search-input"><option value="1" <?= (int)$programme['is_active'] === 1 ? 'selected' : '' ?>>Active</option><option value="0" <?= (int)$programme['is_active'] === 0 ? 'selected' : '' ?>>Inactive</option></select></div>
                <div class="panel-actions field-wide"><button class="primary-btn" type="submit" name="update">Save changes</button></div>
            </form>
        </details>
        <?php if ($programme['is_active']): ?><form method="post" class="programme-remove-form" onsubmit="return confirm('Remove this programme from the active directory? Existing applications will be kept.')"><button class="text-button" type="submit" name="delete" value="<?= (int)$programme['id'] ?>">Remove from active directory</button></form><?php endif; ?>
    </section>
<?php endforeach; ?>
<?php if (!$programmes): ?><section class="panel"><p>No programmes have been added yet.</p></section><?php endif; ?>
</div>

<?php require 'php/footer.php'; ?>
