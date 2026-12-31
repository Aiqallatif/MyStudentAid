<?php
session_start();
require_once 'php/db.php';
require_role('student');

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    $messageId = (int)$_POST['mark_read'];
    $statement = $conn->prepare('UPDATE messages SET is_read = 1 WHERE id = ? AND recipient_id = ?');
    $statement->bind_param('ii', $messageId, $userId);
    $statement->execute();
    header('Content-Type: application/json');
    echo json_encode(['unread' => unread_messages($conn, $userId)]);
    exit;
}

$statement = $conn->prepare('SELECT m.*, u.full_name AS sender_name FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.recipient_id = ? ORDER BY m.sent_at DESC, m.id DESC');
$statement->bind_param('i', $userId);
$statement->execute();
$messages = $statement->get_result()->fetch_all(MYSQLI_ASSOC);

require_once 'php/header.php';
?>

<div class="page-heading">
    <div><h2>Inbox</h2><p>Messages from the Student Welfare Unit administrators.</p></div>
    <a class="outline-btn" href="inbox.php">↻ Refresh</a>
</div>

<section class="panel inbox-list">
    <?php if (!$messages): ?>
        <p class="empty-state">You have no messages yet.</p>
    <?php endif; ?>
    <?php foreach ($messages as $message): ?>
        <details class="inbox-item <?= $message['is_read'] ? '' : 'unread' ?>" data-id="<?= (int)$message['id'] ?>">
            <summary>
                <span class="inbox-dot <?= $message['is_read'] ? 'read' : '' ?>"></span>
                <span class="inbox-subject"><strong><?= e($message['subject']) ?></strong><small>From <?= e($message['sender_name']) ?></small></span>
                <span class="inbox-date"><?= e(date('d M Y, H:i', strtotime($message['sent_at']))) ?></span>
            </summary>
            <div class="inbox-body"><?= e($message['body']) ?></div>
        </details>
    <?php endforeach; ?>
</section>

<script>
document.querySelectorAll('.inbox-item.unread').forEach(function (item) {
    item.addEventListener('toggle', function () {
        if (!item.open || !item.classList.contains('unread')) return;
        item.classList.remove('unread');
        item.querySelector('.inbox-dot').classList.add('read');
        var data = new FormData();
        data.append('mark_read', item.dataset.id);
        fetch('inbox.php', { method: 'POST', body: data }).then(function (r) { return r.json(); }).then(function (result) {
            var badge = document.querySelector('.nav-badge');
            if (badge) { if (result.unread > 0) badge.textContent = result.unread; else badge.remove(); }
            if (result.unread === 0) { var dot = document.querySelector('.top-actions .dot'); if (dot) dot.remove(); }
        });
    });
});
</script>

<?php require 'php/footer.php'; ?>
