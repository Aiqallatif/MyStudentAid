<?php
session_start();
require_once 'php/db.php';
require_role('student');
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_update'])) {
    $applicationId = (int)($_POST['application_id'] ?? 0);
    $requestedStatus = $_POST['requested_status'] ?? '';
    $requestNote = trim($_POST['request_note'] ?? '');

    if (!in_array($requestedStatus, ['Approved', 'Rejected'], true) || $requestNote === '') {
        flash('Choose the status you are requesting and explain the reason.');
        go('applications.php');
    }

    if (!isset($_FILES['request_evidence']) || $_FILES['request_evidence']['error'] === UPLOAD_ERR_NO_FILE) {
        flash('Please attach proof to support your status update request.');
        go('applications.php');
    }

    $file = $_FILES['request_evidence'];
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
        flash('The proof file could not be uploaded. Maximum size is 5MB.');
        go('applications.php');
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

    if (!isset($allowed[$extension]) || $allowed[$extension] !== $mime) {
        flash('Only valid PDF, JPG and PNG proof files are accepted.');
        go('applications.php');
    }

    $check = $conn->prepare('SELECT id, request_review_status FROM applications WHERE id = ? AND user_id = ?');
    $check->bind_param('ii', $applicationId, $userId);
    $check->execute();
    $application = $check->get_result()->fetch_assoc();

    if (!$application) {
        flash('Application record not found.');
        go('applications.php');
    }

    if ($application['request_review_status'] === 'Requested') {
        flash('You already have a status update request waiting for admin review.');
        go('applications.php');
    }

    $fileName = bin2hex(random_bytes(20)) . '.' . $extension;
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/uploads/' . $fileName)) {
        flash('Unable to save your proof file. Please try again.');
        go('applications.php');
    }

    $update = $conn->prepare("UPDATE applications SET requested_status = ?, request_review_status = 'Requested', request_note = ?, request_evidence = ?, request_submitted_at = NOW() WHERE id = ? AND user_id = ?");
    $update->bind_param('sssii', $requestedStatus, $requestNote, $fileName, $applicationId, $userId);
    $update->execute();

    flash('Your status update request and proof have been submitted to the administrator.');
    go('applications.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['withdraw'])) {
    $applicationId = (int)$_POST['withdraw'];
    $withdraw = $conn->prepare("UPDATE applications SET status = 'Withdrawn' WHERE id = ? AND user_id = ? AND status = 'Pending'");
    $withdraw->bind_param('ii', $applicationId, $userId);
    $withdraw->execute();
    flash('Application withdrawn.');
    go('applications.php');
}

$statement = $conn->prepare('SELECT a.*, p.name, p.deadline FROM applications a JOIN programmes p ON a.programme_id = p.id WHERE a.user_id = ? ORDER BY a.submitted_at DESC');
$statement->bind_param('i', $userId);
$statement->execute();
$applications = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
$historyStatement = $conn->prepare(
    'SELECT h.*, u.full_name AS admin_name
     FROM application_status_history h
     JOIN users u ON h.changed_by = u.id
     JOIN applications a ON h.application_id = a.id
     WHERE a.user_id = ?
     ORDER BY h.changed_at DESC'
);

$historyStatement->bind_param('i', $userId);
$historyStatement->execute();

$historyRows = $historyStatement->get_result()->fetch_all(MYSQLI_ASSOC);

$applicationHistory = [];

foreach ($historyRows as $history) {
    $applicationHistory[$history['application_id']][] = $history;
}

require_once 'php/header.php';
?>

<div class="page-heading">
    <div>
        <h2>Your applications</h2>
        <p>Track applications submitted through official external channels and attach proof for any status update request.</p>
    </div>
    <a class="primary-btn add-btn" href="programmes.php">Record an application</a>
</div>

<div class="application-list">
    <?php if (!$applications): ?>
        <div class="panel empty-state">You have not recorded any applications yet. Browse the financial aid directory to get started.</div>
    <?php endif; ?>

    <?php foreach ($applications as $application): ?>
        <section class="panel application-card">
            <div class="application-card-heading">
                <div>
                    <p class="eyebrow">Application #<?= (int)$application['id'] ?></p>
                    <h3><?= e($application['name']) ?></h3>
                    <p class="muted">Recorded <?= date('d M Y', strtotime($application['submitted_at'])) ?> · Deadline <?= $application['deadline'] ? date('d M Y', strtotime($application['deadline'])) : 'Rolling basis' ?></p>
                </div>
                <span class="status <?= strtolower(e($application['status'])) ?>"><?= e($application['status']) ?></span>
            </div>

            <div class="application-proof-row">
                <span>Original proof:</span>
                <?php if ($application['evidence_file']): ?>
                    <a href="view_evidence.php?id=<?= (int)$application['id'] ?>&type=application" target="_blank" rel="noopener">View submitted proof</a>
                <?php else: ?>
                    <span>Not available (older record)</span>
                <?php endif; ?>
            </div>

            <?php if (!empty($application['request_review_status']) && $application['request_review_status'] !== 'None'): ?>
                <div class="request-summary">
                    <strong>Status update request: <?= e($application['request_review_status']) ?></strong>
                    <p>Requested status: <?= e($application['requested_status']) ?></p>
                    <p><?= e($application['request_note']) ?></p>
                    <?php if ($application['request_evidence']): ?>
                        <a href="view_evidence.php?id=<?= (int)$application['id'] ?>&type=request" target="_blank" rel="noopener">View attached proof</a>
                    <?php endif; ?>
                    <?php if (!empty($application['admin_review_note'])): ?>
                        <p class="review-note"><b>Administrator's note:</b> <?= e($application['admin_review_note']) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($applicationHistory[$application['id']])): ?>
    <details class="status-history">
        <summary>View application status history</summary>

        <?php foreach ($applicationHistory[$application['id']] as $history): ?>
            <div class="history-item">
                <strong>
                    <?= e($history['old_status'] ?? 'New application') ?>
                    →
                    <?= e($history['new_status']) ?>
                </strong>

                <p>
                    Updated by: <?= e($history['admin_name']) ?>
                </p>

                <small>
                    <?= date('d M Y, h:i A', strtotime($history['changed_at'])) ?>
                </small>

                <?php if (!empty($history['note'])): ?>
                    <p><?= e($history['note']) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </details>
<?php endif; ?>

            <?php if ($application['status'] !== 'Withdrawn' && $application['request_review_status'] !== 'Requested'): ?>
                <details class="request-details">
                    <summary>Request an application status update</summary>
                    <form method="post" enctype="multipart/form-data" class="grid form-grid request-form">
                        <input type="hidden" name="application_id" value="<?= (int)$application['id'] ?>">
                        <div class="field">
                            <label>Requested status</label>
                            <select class="search-input" name="requested_status" required>
                                <option value="">Choose a status</option>
                                <option value="Approved">Approved</option>
                                <option value="Rejected">Rejected</option>
                            </select>
                        </div>
                        <div class="field field-wide">
                            <label>Reason and details</label>
                            <textarea name="request_note" rows="3" required placeholder="Explain why the application status should be updated."></textarea>
                        </div>
                        <div class="field field-wide">
                            <label>Proof of status (PDF, JPG or PNG, max 5MB)</label>
                            <input type="file" name="request_evidence" accept=".pdf,.jpg,.jpeg,.png" required>
                        </div>
                        <div class="panel-actions field-wide">
                            <button class="primary-btn" type="submit" name="request_update">Submit status update request</button>
                        </div>
                    </form>
                </details>
            <?php elseif ($application['request_review_status'] === 'Requested'): ?>
                <p class="small-note">Your status update request is waiting for administrator review.</p>
            <?php endif; ?>

            <?php if ($application['status'] === 'Pending'): ?>
                <form method="post" class="withdraw-form" onsubmit="return confirm('Withdraw this application record?')">
                    <button class="text-button" type="submit" name="withdraw" value="<?= (int)$application['id'] ?>">Withdraw application record</button>
                </form>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>

<?php require 'php/footer.php'; ?>
