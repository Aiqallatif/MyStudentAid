<?php
session_start();
require_once 'php/db.php';
require_role('student');
require_once 'php/helpers.php';

$user = get_user($conn, $_SESSION['user_id']);
$programmes = get_programmes($conn);
$results = [];
$eligibleCount = 0;
$incompleteCount = 0;

foreach ($programmes as $programme) {
    $statement = $conn->prepare('SELECT * FROM eligibility_rules WHERE programme_id = ? ORDER BY id');
    $statement->bind_param('i', $programme['id']);
    $statement->execute();
    $rules = $statement->get_result()->fetch_all(MYSQLI_ASSOC);

    $checks = [];
    $failed = 0;
    $incomplete = 0;

    foreach ($rules as $rule) {
        $type = strtoupper(trim($rule['rule_type']));
        $value = trim($rule['rule_value']);
        $passed = null;
        $message = '';

        if ($type === 'MAX_INCOME') {
            if ($user['household_income'] === null || $user['household_income'] === '') {
                $message = 'Add your household income in your profile.';
            } elseif (!is_numeric($value)) {
                $message = 'The programme has an invalid income rule. Please contact the administrator.';
            } else {
                $passed = (float)$user['household_income'] <= (float)$value;
                $message = $passed ? 'Your household income meets this condition.' : 'Your household income is above the stated limit.';
            }
        } elseif ($type === 'MIN_CGPA') {
            if ($user['cgpa'] === null || $user['cgpa'] === '') {
                $message = 'Add your current CGPA in your profile.';
            } elseif (!is_numeric($value)) {
                $message = 'The programme has an invalid CGPA rule. Please contact the administrator.';
            } else {
                $passed = (float)$user['cgpa'] >= (float)$value;
                $message = $passed ? 'Your CGPA meets this condition.' : 'Your CGPA is below the stated minimum.';
            }
        } elseif ($type === 'STATE') {
            if (trim((string)$user['state']) === '') {
                $message = 'Add your state of residence in your profile.';
            } else {
                $states = array_map('trim', explode(',', $value));
                $passed = in_array(strtolower(trim($user['state'])), array_map('strtolower', $states), true);
                $message = $passed ? 'Your state meets this condition.' : 'Your state does not match the stated requirement.';
            }
        } else {
            $message = 'This rule cannot be checked automatically. Ask the administrator to review it.';
        }

        if ($passed === false) {
            $failed++;
        } elseif ($passed === null) {
            $incomplete++;
        }

        $checks[] = ['label' => $rule['label'], 'passed' => $passed, 'message' => $message];
    }

    if (!$rules) {
        $status = 'unavailable';
        $statusLabel = 'Cannot assess yet';
        $summary = 'No automatic eligibility rules have been configured for this programme.';
    } elseif ($failed > 0) {
        $status = 'not-eligible';
        $statusLabel = 'Not eligible based on recorded rules';
        $summary = $failed . ' condition(s) not met.';
    } elseif ($incomplete > 0) {
        $status = 'incomplete';
        $statusLabel = 'Complete your profile';
        $summary = $incomplete . ' condition(s) need more information or administrator review.';
        $incompleteCount++;
    } else {
        $status = 'eligible';
        $statusLabel = 'Eligible to apply';
        $summary = 'You meet all ' . count($rules) . ' recorded condition(s).';
        $eligibleCount++;
    }

    $results[] = [
        'programme' => $programme,
        'checks' => $checks,
        'status' => $status,
        'status_label' => $statusLabel,
        'summary' => $summary
    ];
}

require_once 'php/header.php';
?>

<div class="page-heading">
    <div>
        <h2>Eligibility checker</h2>
        <p>Check all active financial aid programmes at once using the information in your profile.</p>
    </div>
</div>

<div class="grid stats">
    <?= stat_card('Eligible to apply', $eligibleCount, 'Programmes matching your profile', '✓', 'green') ?>
    <?= stat_card('Need more information', $incompleteCount, 'Complete your profile or ask for a rule review', '!', 'amber') ?>
    <?= stat_card('Programmes checked', count($programmes), 'All active programmes', '▤') ?>
</div>

<section class="panel eligibility-profile">
    <div class="section-title"><div><p class="eyebrow">Your saved details</p><h3>Information used for this check</h3></div><a class="text-link" href="profile.php">Update profile</a></div>
    <div class="info-row"><span>Household income</span><b><?= $user['household_income'] !== null ? 'RM ' . e(number_format((float)$user['household_income'], 2)) : 'Not set' ?></b></div>
    <div class="info-row"><span>CGPA</span><b><?= $user['cgpa'] !== null ? e(number_format((float)$user['cgpa'], 2)) : 'Not set' ?></b></div>
    <div class="info-row"><span>State</span><b><?= e($user['state'] ?: 'Not set') ?></b></div>
</section>

<div class="eligibility-results">
    <?php if (!$results): ?>
        <section class="panel"><p>No active financial aid programmes are currently available.</p></section>
    <?php endif; ?>
    <?php foreach ($results as $result): ?>
        <section class="panel eligibility-result-card">
            <div class="eligibility-result-top">
                <div><span class="tag"><?= e($result['programme']['category']) ?></span><h3><?= e($result['programme']['name']) ?></h3><p class="provider"><?= e($result['programme']['provider']) ?></p></div>
                <span class="eligibility-status status-<?= e($result['status']) ?>"><?= e($result['status_label']) ?></span>
            </div>
            <p><?= e($result['summary']) ?></p>
            <?php if ($result['checks']): ?>
                <details class="eligibility-details"><summary>View condition details</summary>
                    <?php foreach ($result['checks'] as $check): ?>
                        <div class="condition condition-detail"><span class="check <?= $check['passed'] === true ? 'check-good' : ($check['passed'] === false ? 'check-bad' : 'check-wait') ?>"><?= $check['passed'] === true ? '✓' : ($check['passed'] === false ? '✕' : '!') ?></span><div><strong><?= e($check['label']) ?></strong><small><?= e($check['message']) ?></small></div></div>
                    <?php endforeach; ?>
                </details>
            <?php endif; ?>
            <div class="panel-actions">
                <a class="outline-btn" href="programmes.php#programme-<?= (int)$result['programme']['id'] ?>">View programme and application</a>
                <?php if ($result['status'] === 'eligible'): ?><span class="small-note">You appear to meet the configured rules. The provider makes the final decision.</span><?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>
</div>

<p class="small-note">This is an initial assessment based only on the rules entered by the administrator. It is not an official decision and does not guarantee approval. Programmes with no configured rules cannot be assessed automatically.</p>

<?php require 'php/footer.php'; ?>
