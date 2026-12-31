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

    $counts = [
        'Approved' => 0,
        'Pending' => 0,
        'Rejected' => 0,
        'Withdrawn' => 0
    ];

    while ($row = $result->fetch_assoc()) {
        $counts[$row['status']] = (int)$row['total'];
    }

    $total = array_sum($counts);

    $approvalRate = $total > 0
        ? round(($counts['Approved'] / $total) * 100, 1)
        : 0;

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

        $width = $data['total'] > 0
            ? round(($count / $data['total']) * 100, 1)
            : 0;

        echo '<div class="status-graph-item">';

        echo '<div class="status-graph-heading"><span>'
            . e($item['label'])
            . '</span><strong>' . $count . '</strong></div>';

        echo '<div class="status-graph-track"><span class="'
            . e($item['class'])
            . '" style="width:' . $width . '%"></span></div>';

        echo '<small>' . $width . '% of applications</small>';

        echo '</div>';
    }

    echo '</div>';

    echo '<div class="approval-rate"><span>Approval rate</span><strong>'
        . e($data['approval_rate'])
        . '%</strong></div>';

    echo '<p class="small-note">Approval rate = approved applications divided by all applications in this view. Withdrawn applications are included in the total.</p>';
}

// Approved / rejected / pending counts for every programme.
function get_programme_status_rows($conn, $includeArchived = false)
{
    $sql = "SELECT p.id, p.name, p.capacity, p.is_active,
            SUM(a.status = 'Approved') AS approved,
            SUM(a.status = 'Rejected') AS rejected,
            SUM(a.status = 'Pending') AS pending,
            COUNT(a.id) AS total
        FROM programmes p
        LEFT JOIN applications a ON a.programme_id = p.id"
        . ($includeArchived ? '' : ' WHERE p.is_archived = 0')
        . ' GROUP BY p.id ORDER BY p.name';

    return $conn->query($sql)->fetch_all(MYSQLI_ASSOC);
}

function render_programme_status_table($rows, $selectedId = 'all', $showCapacity = true)
{
    $sum = [
        'approved' => 0,
        'rejected' => 0,
        'pending' => 0,
        'total' => 0
    ];

    echo '<div class="table-scroll"><table class="compact-table">';

    echo '<thead><tr>
        <th>Programme</th>
        <th class="num">Approved</th>
        <th class="num">Rejected</th>
        <th class="num">Pending</th>
        <th class="num">Total</th>';

    if ($showCapacity) {
        echo '<th class="num">Places</th>';
    }

    echo '</tr></thead><tbody>';

    if (!$rows) {
        echo '<tr><td colspan="6">No programmes yet.</td></tr>';
    }

    foreach ($rows as $row) {
        foreach ($sum as $key => $value) {
            $sum[$key] += (int)$row[$key];
        }

        $highlight = (string)$selectedId === (string)$row['id']
            ? ' style="background:#eff6ff"'
            : '';

        echo '<tr' . $highlight . '><td>'
            . e($row['name']) . '</td>'
            . '<td class="num n-approved">' . (int)$row['approved'] . '</td>'
            . '<td class="num n-rejected">' . (int)$row['rejected'] . '</td>'
            . '<td class="num n-pending">' . (int)$row['pending'] . '</td>'
            . '<td class="num">' . (int)$row['total'] . '</td>';

        if ($showCapacity) {
            $taken = (int)$row['approved'] + (int)$row['pending'];

            if ($row['capacity'] === null) {
                $places = 'No limit';
            } elseif ($taken >= (int)$row['capacity']) {
                $places = '<span class="full-badge">FULL</span> '
                    . $taken . '/' . (int)$row['capacity'];
            } else {
                $places = $taken . '/' . (int)$row['capacity'];
            }

            echo '<td class="num">' . $places . '</td>';
        }

        echo '</tr>';
    }

    echo '</tbody><tfoot><tr><td>All programmes</td>'
        . '<td class="num n-approved">' . $sum['approved'] . '</td>'
        . '<td class="num n-rejected">' . $sum['rejected'] . '</td>'
        . '<td class="num n-pending">' . $sum['pending'] . '</td>'
        . '<td class="num">' . $sum['total'] . '</td>'
        . ($showCapacity ? '<td></td>' : '')
        . '</tr></tfoot>';

    echo '</table></div>';
}
?>
