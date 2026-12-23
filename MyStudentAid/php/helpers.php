<?php
function get_programmes($conn)
{
    $result = $conn->query('SELECT * FROM programmes WHERE is_active = 1 ORDER BY id DESC');
    return $result->fetch_all(MYSQLI_ASSOC);
}

function get_user($conn, $id)
{
    $statement = $conn->prepare('SELECT * FROM users WHERE id = ?');
    $statement->bind_param('i', $id);
    $statement->execute();
    return $statement->get_result()->fetch_assoc();
}

function stat_card($label, $value, $note, $icon, $color = '')
{
    return '<div class="stat-card">'
        . '<div class="stat-top"><div>'
        . '<div class="stat-label">' . e($label) . '</div>'
        . '<div class="stat-value">' . e($value) . '</div>'
        . '</div><div class="stat-icon ' . e($color) . '">' . e($icon) . '</div></div>'
        . '<div class="stat-note">' . e($note) . '</div></div>';
}

function get_application_status_data($conn, $userId = null, $programmeId = 'all')
{
    $where = [];
    $types = '';
    $params = [];

    if ($userId !== null) {
        $where[] = 'a.user_id = ?';
        $types .= 'i';
        $params[] = (int)$userId;
    }

    if ($programmeId !== 'all' && (int)$programmeId > 0) {
        $where[] = 'a.programme_id = ?';
        $types .= 'i';
        $params[] = (int)$programmeId;
    }

    $sql = 'SELECT a.status, COUNT(*) AS total FROM applications a';
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' GROUP BY a.status';

    if ($types !== '') {
        $statement = $conn->prepare($sql);
        $statement->bind_param($types, ...$params);
        $statement->execute();
        $result = $statement->get_result();
    } else {
        $result = $conn->query($sql);
    }

    $counts = ['Approved' => 0, 'Pending' => 0, 'Rejected' => 0, 'Withdrawn' => 0];
    while ($row = $result->fetch_assoc()) {
        $counts[$row['status']] = (int)$row['total'];
    }

    $total = array_sum($counts);
    $approvalRate = $total > 0 ? round(($counts['Approved'] / $total) * 100, 1) : 0;

    return [
        'counts' => $counts,
        'total' => $total,
        'approval_rate' => $approvalRate
    ];
}

function render_application_status_graph($data)
{
    $items = [
        'Approved' => ['class' => 'graph-approved', 'label' => 'Approved'],
        'Pending' => ['class' => 'graph-pending', 'label' => 'Pending'],
        'Rejected' => ['class' => 'graph-rejected', 'label' => 'Rejected']
    ];

    echo '<div class="status-graph">';
    foreach ($items as $status => $item) {
        $count = (int)$data['counts'][$status];
        $width = $data['total'] > 0 ? round(($count / $data['total']) * 100, 1) : 0;
        echo '<div class="status-graph-item">';
        echo '<div class="status-graph-heading"><span>' . e($item['label']) . '</span><strong>' . $count . '</strong></div>';
        echo '<div class="status-graph-track"><span class="' . e($item['class']) . '" style="width:' . $width . '%"></span></div>';
        echo '<small>' . $width . '% of applications</small>';
        echo '</div>';
    }
    echo '</div>';
    echo '<div class="approval-rate"><span>Approval rate</span><strong>' . e($data['approval_rate']) . '%</strong></div>';
    echo '<p class="small-note">Approval rate = approved applications divided by all applications in this view. Withdrawn applications are included in the total.</p>';
}

?>
