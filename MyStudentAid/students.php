<?php
session_start();
require_once 'php/db.php';
require_role('admin');

$rows = $conn->query("SELECT u.*, (SELECT COUNT(*) FROM applications a WHERE a.user_id = u.id) AS app_count FROM users u WHERE u.role = 'student' ORDER BY u.id DESC");
require_once 'php/header.php';
?>

<div class="page-heading">
    <div>
        <h2>Manage students</h2>
        <p>Review registered student profiles and their application activity.</p>
    </div>
</div>

<div class="search-row">
    <input class="search-input" id="tableSearch" placeholder="Search student name, ID or email...">
</div>

<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr><th>Student</th><th>Student ID</th><th>Email</th><th>Programme</th><th>Applications</th></tr>
        </thead>
        <tbody>
            <?php if (!$rows->num_rows): ?>
                <tr><td colspan="5">No student accounts have been registered.</td></tr>
            <?php endif; ?>
            <?php while ($student = $rows->fetch_assoc()): ?>
                <tr>
                    <td><b><?= e($student['full_name']) ?></b></td>
                    <td><?= e($student['student_id']) ?></td>
                    <td><?= e($student['email']) ?></td>
                    <td><?= e($student['programme_of_study']) ?></td>
                    <td><?= (int)$student['app_count'] ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require 'php/footer.php'; ?>
