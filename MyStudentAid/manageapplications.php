<?php
session_start();
require_once 'php/db.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_review'])) {
    $applicationId = (int)($_POST['application_id'] ?? 0);
    $status = $_POST['status'] ?? 'Pending';
    $reviewNote = trim($_POST['admin_review_note'] ?? '');
    $verificationStatus = $_POST['agency_verification_status'] ?? 'Not contacted';
    $contactName = trim($_POST['agency_contact_name'] ?? '');
    $contactEmail = trim($_POST['agency_contact_email'] ?? '');
    $contactPhone = trim($_POST['agency_contact_phone'] ?? '');
    $verificationNotes = trim($_POST['agency_verification_notes'] ?? '');

    $validStatuses = ['Pending', 'Approved', 'Rejected', 'Withdrawn'];
    $validVerification = ['Not contacted', 'Contacted - awaiting response', 'Verified', 'Unable to verify'];

    if (!in_array($status, $validStatuses, true) || !in_array($verificationStatus, $validVerification, true)) {
        flash('Please select valid review and verification statuses.');
        go('manageapplications.php');
    }

    if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        flash('Please enter a valid agency contact email address.');
        go('manageapplications.php');
    }

    if (in_array($status, ['Approved', 'Rejected'], true) && !in_array($verificationStatus, ['Verified', 'Unable to verify'], true)) {
        flash('Before finalising an application, contact the agency and record whether the information was verified or could not be verified.');
        go('manageapplications.php');
    }

    $update = $conn->prepare("UPDATE applications SET status = ?, admin_review_note = ?, reviewed_at = NOW(), agency_contact_name = ?, agency_contact_email = ?, agency_contact_phone = ?, agency_verification_status = ?, agency_verification_notes = ?, agency_contacted_at = CASE WHEN ? = 'Not contacted' THEN NULL ELSE COALESCE(agency_contacted_at, NOW()) END WHERE id = ?");
    $update->bind_param('ssssssssi', $status, $reviewNote, $contactName, $contactEmail, $contactPhone, $verificationStatus, $verificationNotes, $verificationStatus, $applicationId);
    $update->execute();

    // Resolve a student's request when the administrator makes a decision.
    if (isset($_POST['resolve_request']) && $_POST['resolve_request'] === 'yes') {
        $requested = $_POST['requested_status_for_review'] ?? '';
        $decision = ($status === $requested && in_array($requested, ['Approved', 'Rejected'], true)) ? 'Accepted' : 'Declined';
        $resolve = $conn->prepare("UPDATE applications SET request_review_status = ? WHERE id = ? AND request_review_status = 'Requested'");
        $resolve->bind_param('si', $decision, $applicationId);
        $resolve->execute();
    }

    flash('Application review saved successfully.');
    go('manageapplications.php');
}

$rows = $conn->query('SELECT a.*, u.full_name, u.student_id, u.email AS student_email, p.name AS programme_name, p.provider, p.source_url FROM applications a JOIN users u ON a.user_id = u.id JOIN programmes p ON a.programme_id = p.id ORDER BY (a.request_review_status = \'Requested\') DESC, a.submitted_at DESC')->fetch_all(MYSQLI_ASSOC);

require_once 'php/header.php';
?>

<div class="page-heading">
    <div>
        <h2>Manage applications</h2>
        <p>Review supporting proof, respond to student status requests and record verification with the aid provider.</p>
    </div>
</div>

<div class="application-list admin-application-list">
    <?php if (!$rows): ?>
        <div class="panel empty-state">No applications have been recorded.</div>
    <?php endif; ?>

    <?php foreach ($rows as $application): ?>
        <section class="panel admin-review-card">
            <div class="application-card-heading">
                <div>
                    <p class="eyebrow">Application #<?= (int)$application['id'] ?> · <?= e($application['provider']) ?></p>
                    <h3><?= e($application['programme_name']) ?></h3>
                    <p class="muted"><?= e($application['full_name']) ?> · <?= e($application['student_id']) ?> · <?= e($application['student_email']) ?></p>
                    <p class="muted">Submitted <?= date('d M Y', strtotime($application['submitted_at'])) ?></p>
                </div>
                <span class="status <?= strtolower(e($application['status'])) ?>"><?= e($application['status']) ?></span>
            </div>

            <div class="proof-links">
                <div><b>Original application proof:</b>
                    <?php if ($application['evidence_file']): ?>
                        <a href="view_evidence.php?id=<?= (int)$application['id'] ?>&type=application" target="_blank" rel="noopener">Open proof</a>
                    <?php else: ?>
                        <span>Not supplied (older record)</span>
                    <?php endif; ?>
                </div>
                <?php if ($application['request_evidence']): ?>
                    <div><b>Student's status request proof:</b> <a href="view_evidence.php?id=<?= (int)$application['id'] ?>&type=request" target="_blank" rel="noopener">Open requested proof</a></div>
                    <div><b>Requested status:</b> <?= e($application['requested_status']) ?> · <b>Request:</b> <?= e($application['request_review_status']) ?></div>
                    <p><?= nl2br(e($application['request_note'])) ?></p>
                <?php endif; ?>
            </div>

            <form method="post" class="admin-review-form">
                <input type="hidden" name="application_id" value="<?= (int)$application['id'] ?>">
                <input type="hidden" name="requested_status_for_review" value="<?= e($application['requested_status']) ?>">
                <div class="grid form-grid">
                    <div class="field">
                        <label>Application status</label>
                        <select class="search-input" name="status" required>
                            <?php foreach (['Pending', 'Approved', 'Rejected', 'Withdrawn'] as $status): ?>
                                <option value="<?= e($status) ?>" <?= $application['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Agency verification</label>
                        <select class="search-input" name="agency_verification_status" required>
                            <?php foreach (['Not contacted', 'Contacted - awaiting response', 'Verified', 'Unable to verify'] as $verification): ?>
                                <option value="<?= e($verification) ?>" <?= $application['agency_verification_status'] === $verification ? 'selected' : '' ?>><?= e($verification) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label>Agency / scholarship manager name</label>
                        <input name="agency_contact_name" value="<?= e($application['agency_contact_name']) ?>" placeholder="Contact person">
                    </div>
                    <div class="field">
                        <label>Agency email</label>
                        <input type="email" name="agency_contact_email" value="<?= e($application['agency_contact_email']) ?>" placeholder="manager@agency.org">
                    </div>
                    <div class="field">
                        <label>Agency phone</label>
                        <input name="agency_contact_phone" value="<?= e($application['agency_contact_phone']) ?>" placeholder="Contact number">
                    </div>
                    <div class="field">
                        <label>Official programme source</label>
                        <div class="field-readonly">
                            <?php if ($application['source_url']): ?>
                                <a href="<?= e($application['source_url']) ?>" target="_blank" rel="noopener">Open provider website</a>
                            <?php else: ?>
                                Add an official source under Manage Aid Programmes.
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="field field-wide">
                        <label>Administrator review note</label>
                        <textarea name="admin_review_note" rows="2" placeholder="Explain the decision or what evidence is still needed."><?= e($application['admin_review_note']) ?></textarea>
                    </div>
                    <div class="field field-wide">
                        <label>Agency verification notes</label>
                        <textarea name="agency_verification_notes" rows="2" placeholder="Record who was contacted, date, response and reference details."><?= e($application['agency_verification_notes']) ?></textarea>
                    </div>
                </div>

                <div class="agency-actions">
                    <?php if ($application['agency_contact_email']): ?>
                        <a class="outline-btn small-action" href="mailto:<?= e($application['agency_contact_email']) ?>?subject=<?= rawurlencode('Application verification - ' . $application['programme_name']) ?>&body=<?= rawurlencode('Hello, please help verify application #' . $application['id'] . ' for ' . $application['programme_name'] . '. Student: ' . $application['full_name'] . ' (' . $application['student_id'] . '). Please confirm the application status or supporting information. Thank you.') ?>">Email agency</a>
                    <?php endif; ?>
                    <?php if ($application['agency_contact_phone']): ?>
                        <a class="outline-btn small-action" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $application['agency_contact_phone'])) ?>">Call agency</a>
                    <?php endif; ?>
                    <?php if ($application['request_review_status'] === 'Requested'): ?>
                        <label class="resolve-request"><input type="checkbox" name="resolve_request" value="yes"> Mark student's status request as reviewed</label>
                    <?php endif; ?>
                    <button class="primary-btn" type="submit" name="save_review">Save review</button>
                </div>
                <p class="small-note">The system does not contact agencies automatically. Use the official email, phone or website to verify the information, then record the response here.</p>
            </form>
        </section>
    <?php endforeach; ?>
</div>

<?php require 'php/footer.php'; ?>
