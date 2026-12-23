<?php
session_start();
require_once 'php/db.php';
require_role('student');
require_once 'php/helpers.php';

$user = get_user($conn, $_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $course = trim($_POST['programme_of_study'] ?? '');
    $year = (int)($_POST['year_of_study'] ?? 1);
    $incomeValue = trim($_POST['household_income'] ?? '');
    $cgpaValue = trim($_POST['cgpa'] ?? '');
    $state = trim($_POST['state'] ?? '');

    if ($name === '' || $year < 1 || $year > 8 || ($incomeValue !== '' && (!is_numeric($incomeValue) || (float)$incomeValue < 0)) || ($cgpaValue !== '' && (!is_numeric($cgpaValue) || (float)$cgpaValue < 0 || (float)$cgpaValue > 4))) {
        flash('Please check your name, year, household income and CGPA.');
        go('profile.php');
    }

    $income = $incomeValue === '' ? null : (float)$incomeValue;
    $cgpa = $cgpaValue === '' ? null : (float)$cgpaValue;
    $statement = $conn->prepare('UPDATE users SET full_name = ?, programme_of_study = ?, year_of_study = ?, household_income = ?, cgpa = ?, state = ? WHERE id = ?');
    $statement->bind_param('ssiddsi', $name, $course, $year, $income, $cgpa, $state, $_SESSION['user_id']);
    $statement->execute();

    $_SESSION['full_name'] = $name;
    flash('Profile updated successfully.');
    go('profile.php');
}

require_once 'php/header.php';
?>

<div class="grid profile-grid">
    <section class="panel profile-card">
        <div class="profile-avatar"><?= e(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
        <h2><?= e($user['full_name']) ?></h2>
        <p class="muted"><?= e($user['student_id']) ?></p>
        <span class="complete">Student profile</span>
        <div class="why">
            <b>Why this matters</b><br>
            Your profile details are used for initial eligibility checks against programme requirements.
        </div>
    </section>

    <section class="panel">
        <div class="section-title">
            <div><p class="eyebrow">Student record</p><h3>Personal and academic information</h3></div>
        </div>
        <form method="post" class="grid form-grid">
            <div class="field"><label>Full name</label><input name="full_name" value="<?= e($user['full_name']) ?>" required></div>
            <div class="field"><label>Student ID</label><input value="<?= e($user['student_id']) ?>" disabled></div>
            <div class="field"><label>Email address</label><input value="<?= e($user['email']) ?>" disabled></div>
            <div class="field"><label>Programme</label><input name="programme_of_study" value="<?= e($user['programme_of_study']) ?>"></div>
            <div class="field"><label>Household income (monthly)</label><input type="number" min="0" step="0.01" name="household_income" value="<?= e($user['household_income']) ?>"></div>
            <div class="field"><label>Current CGPA</label><input type="number" min="0" max="4" step="0.01" name="cgpa" value="<?= e($user['cgpa']) ?>"></div>
            <div class="field"><label>State of residence</label><input name="state" value="<?= e($user['state']) ?>"></div>
            <div class="field">
                <label>Year of study</label>
                <select name="year_of_study" class="search-input">
                    <?php for ($year = 1; $year <= 8; $year++): ?>
                        <option value="<?= $year ?>" <?= (int)$user['year_of_study'] === $year ? 'selected' : '' ?>>Year <?= $year ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="panel-actions field-wide"><button class="primary-btn" type="submit">Save changes</button></div>
        </form>
    </section>
</div>

<?php require 'php/footer.php'; ?>
