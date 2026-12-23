<?php
session_start();
require_once 'php/db.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add']) || isset($_POST['update']))) {
    $isUpdate = isset($_POST['update']);
    $ruleId = (int)($_POST['rule_id'] ?? 0);
    $programmeId = (int)($_POST['programme_id'] ?? 0);
    $type = strtoupper(trim($_POST['rule_type'] ?? ''));
    $value = trim($_POST['rule_value'] ?? '');
    $label = trim($_POST['label'] ?? '');

    $validProgramme = $conn->prepare('SELECT id FROM programmes WHERE id = ? AND is_active = 1');
    $validProgramme->bind_param('i', $programmeId);
    $validProgramme->execute();
    $programmeExists = (bool)$validProgramme->get_result()->fetch_assoc();

    if (!$programmeExists || !in_array($type, ['MAX_INCOME', 'MIN_CGPA', 'STATE'], true) || $value === '' || $label === '') {
        flash('Please complete all fields and select an active programme.');
        go('rules.php');
    }
    if (($type === 'MAX_INCOME' && (!is_numeric($value) || (float)$value < 0)) || ($type === 'MIN_CGPA' && (!is_numeric($value) || (float)$value < 0 || (float)$value > 4))) {
        flash('Enter a valid number. Income cannot be negative and CGPA must be between 0 and 4.');
        go('rules.php');
    }

    if ($isUpdate) {
        $statement = $conn->prepare('UPDATE eligibility_rules SET programme_id = ?, rule_type = ?, rule_value = ?, label = ? WHERE id = ?');
        $statement->bind_param('isssi', $programmeId, $type, $value, $label, $ruleId);
        $statement->execute();
        flash('Eligibility rule updated successfully.');
    } else {
        $statement = $conn->prepare('INSERT INTO eligibility_rules (programme_id, rule_type, rule_value, label) VALUES (?, ?, ?, ?)');
        $statement->bind_param('isss', $programmeId, $type, $value, $label);
        $statement->execute();
        flash('Eligibility rule added.');
    }
    go('rules.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $ruleId = (int)$_POST['delete'];
    $statement = $conn->prepare('DELETE FROM eligibility_rules WHERE id = ?');
    $statement->bind_param('i', $ruleId);
    $statement->execute();
    flash('Rule deleted.');
    go('rules.php');
}

$programmes = $conn->query('SELECT id, name FROM programmes WHERE is_active = 1 ORDER BY name');
$rules = $conn->query('SELECT r.*, p.name FROM eligibility_rules r JOIN programmes p ON p.id = r.programme_id ORDER BY r.id DESC');
require_once 'php/header.php';
?>

<div class="page-heading">
    <div><h2>Eligibility rules</h2><p>Set the simple conditions used by the student eligibility checker.</p></div>
</div>

<section class="panel">
    <h3>Add eligibility rule</h3>
    <p class="small-note">Admins can add, edit, move between programmes, or delete rules. Changes are saved in MySQL and used by the next student eligibility check.</p>
    <form method="post" class="grid form-grid">
        <div class="field">
            <label>Programme</label>
            <select class="search-input" name="programme_id" required>
                <?php while ($programme = $programmes->fetch_assoc()): ?>
                    <option value="<?= (int)$programme['id'] ?>"><?= e($programme['name']) ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="field">
            <label>Condition type</label>
            <select class="search-input" name="rule_type" required>
                <option value="MAX_INCOME">Maximum household income (RM)</option>
                <option value="MIN_CGPA">Minimum CGPA</option>
                <option value="STATE">Required state</option>
            </select>
        </div>
        <div class="field"><label>Condition value</label><input name="rule_value" placeholder="Example: 4850, 3.00 or Melaka" required></div>
        <div class="field"><label>Condition description</label><input name="label" placeholder="Describe the requirement" required></div>
        <div class="panel-actions field-wide"><button class="primary-btn" type="submit" name="add">Add rule</button></div>
    </form>
</section>

<div class="table-wrap" style="margin-top:20px">
    <table class="data-table">
        <thead><tr><th>Rule description</th><th>Programme</th><th>Condition type</th><th>Value</th><th>Actions</th></tr></thead>
        <tbody>
            <?php if (!$rules->num_rows): ?><tr><td colspan="5">No eligibility rules have been added.</td></tr><?php endif; ?>
            <?php while ($rule = $rules->fetch_assoc()): ?>
                <tr>
                    <td><b><?= e($rule['label']) ?></b></td>
                    <td><?= e($rule['name']) ?></td>
                    <td><?= e($rule['rule_type']) ?></td>
                    <td><?= e($rule['rule_value']) ?></td>
                    <td>
                        <details class="rule-edit">
                            <summary class="text-button">Edit</summary>
                            <form method="post" class="grid form-grid" style="min-width:280px;margin-top:12px">
                                <input type="hidden" name="rule_id" value="<?= (int)$rule['id'] ?>">
                                <div class="field field-wide"><label>Programme</label>
                                    <select class="search-input" name="programme_id" required>
                                        <?php $programmeOptions = $conn->query('SELECT id, name FROM programmes WHERE is_active = 1 ORDER BY name'); ?>
                                        <?php while ($option = $programmeOptions->fetch_assoc()): ?>
                                            <option value="<?= (int)$option['id'] ?>" <?= (int)$option['id'] === (int)$rule['programme_id'] ? 'selected' : '' ?>><?= e($option['name']) ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="field field-wide"><label>Condition type</label>
                                    <select class="search-input" name="rule_type" required>
                                        <option value="MAX_INCOME" <?= $rule['rule_type'] === 'MAX_INCOME' ? 'selected' : '' ?>>Maximum household income (RM)</option>
                                        <option value="MIN_CGPA" <?= $rule['rule_type'] === 'MIN_CGPA' ? 'selected' : '' ?>>Minimum CGPA</option>
                                        <option value="STATE" <?= $rule['rule_type'] === 'STATE' ? 'selected' : '' ?>>Required state (comma-separated states allowed)</option>
                                    </select>
                                </div>
                                <div class="field field-wide"><label>Condition value</label><input name="rule_value" value="<?= e($rule['rule_value']) ?>" required></div>
                                <div class="field field-wide"><label>Condition description</label><input name="label" value="<?= e($rule['label']) ?>" required></div>
                                <div class="panel-actions field-wide"><button class="primary-btn" type="submit" name="update">Save changes</button></div>
                            </form>
                        </details>
                        <form method="post" style="display:inline" onsubmit="return confirm('Delete this rule?')">
                            <button class="text-button" type="submit" name="delete" value="<?= (int)$rule['id'] ?>">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require 'php/footer.php'; ?>
