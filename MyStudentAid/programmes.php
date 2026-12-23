<?php
session_start();
require_once 'php/db.php';
require_login();
require_once 'php/helpers.php';

$programmes = get_programmes($conn);
require_once 'php/header.php';
?>

<div class="soft-banner">
    <div>
        <p class="eyebrow"><?= count($programmes) ?> listed programmes</p>
        <h2>Find support that fits your journey.</h2>
    </div>
    <div class="banner-symbol">＄</div>
</div>

<div class="search-row">
    <input class="search-input" id="programmeSearch" placeholder="Search by programme or provider...">
    <div class="filters">
        <button class="filter active" type="button" data-category="All">All</button>
        <?php foreach (['Scholarship', 'University Aid', 'Zakat', 'Education Loan'] as $category): ?>
            <button class="filter" type="button" data-category="<?= e($category) ?>"><?= e($category) ?></button>
        <?php endforeach; ?>
    </div>
</div>

<div class="grid programme-grid" id="programmeList">
    <?php foreach ($programmes as $programme): ?>
        <article class="programme-card" id="programme-<?= (int)$programme['id'] ?>" data-category="<?= e($programme['category']) ?>">
            <span class="tag"><?= e($programme['category']) ?></span>
            <h3><?= e($programme['name']) ?></h3>
            <div class="provider"><?= e($programme['provider']) ?></div>
            <div class="amount-box">
                <div><small>Aid amount</small><b><?= e($programme['amount_text']) ?></b></div>
                <div><small>Deadline</small><b><?= $programme['deadline'] ? date('d M Y', strtotime($programme['deadline'])) : 'Rolling basis' ?></b></div>
            </div>
            <p class="description"><?= e($programme['eligibility_text']) ?></p>
            <?php if (!empty($programme['source_url'])): ?>
                <p><a class="text-link" href="<?= e($programme['source_url']) ?>" target="_blank" rel="noopener">Official programme information</a></p>
            <?php endif; ?>
            <form method="post" action="apply.php" enctype="multipart/form-data">
                <input type="hidden" name="programme_id" value="<?= (int)$programme['id'] ?>">
                <label class="small-note" for="evidence-<?= (int)$programme['id'] ?>">Required supporting proof (PDF, JPG or PNG, max 5MB)</label>
                <input class="file-input" id="evidence-<?= (int)$programme['id'] ?>" type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png" required>
                <button class="secondary-btn full-width-btn" type="submit">Apply / Record application</button>
            </form>
        </article>
    <?php endforeach; ?>
    <?php if (!$programmes): ?>
        <div class="panel empty-state">No financial aid programmes are currently available.</div>
    <?php endif; ?>
</div>

<?php require 'php/footer.php'; ?>
