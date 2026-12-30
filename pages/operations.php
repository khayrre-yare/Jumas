
<?php
require_permission('dashboard.view');

$tab = $_GET['tab'] ?? 'assignments';
$mode = $_GET['mode'] ?? 'list';

if (!in_array($tab, ['assignments', 'transfers', 'maintenance'], true)) {
    $tab = 'assignments';
}

if (!in_array($mode, ['list', 'create'], true)) {
    $mode = 'list';
}

$operationPermission = [
    'assignments' => 'assignments.manage',
    'transfers' => 'transfers.manage',
    'maintenance' => 'maintenance.manage'
][$tab];

if ($mode === 'create') {
    require_permission($operationPermission);
}

$assets = rows("
    SELECT asset_id, asset_code, asset_name
    FROM assets
    WHERE asset_status NOT IN ('retired','disposed','lost')
    ORDER BY asset_name
");

$available = rows("
    SELECT asset_id, asset_code, asset_name
    FROM assets
    WHERE asset_status = 'available'
    ORDER BY asset_name
");

$employees = rows("
    SELECT employee_id, employee_number, first_name, last_name
    FROM employees
    WHERE employment_status = 'active'
    ORDER BY first_name
");

$campuses = rows("
    SELECT campus_id, campus_name
    FROM campuses
    WHERE status = 'active'
    ORDER BY campus_name
");

$departments = rows("
    SELECT department_id, department_name, campus_id
    FROM departments
    WHERE status = 'active'
    ORDER BY department_name
");

$locations = rows("
    SELECT location_id, building_name, room_code, campus_id
    FROM locations
    WHERE status = 'active'
    ORDER BY building_name
");

$assignments = rows("
    SELECT aa.*, a.asset_code, a.asset_name,
           e.first_name, e.last_name, d.department_name
    FROM asset_assignments aa
    JOIN assets a ON a.asset_id = aa.asset_id
    JOIN employees e ON e.employee_id = aa.employee_id
    LEFT JOIN departments d ON d.department_id = e.department_id
    ORDER BY aa.assigned_at DESC
    LIMIT 200
");

$transfers = rows("
    SELECT t.*, a.asset_code, a.asset_name,
           fc.campus_name from_campus,
           tc.campus_name to_campus,
           CONCAT(u.first_name, ' ', u.last_name) requester
    FROM asset_transfers t
    JOIN assets a ON a.asset_id = t.asset_id
    JOIN campuses fc ON fc.campus_id = t.from_campus_id
    JOIN campuses tc ON tc.campus_id = t.to_campus_id
    JOIN users u ON u.user_id = t.requested_by
    ORDER BY t.created_at DESC
    LIMIT 200
");

$maintenance = rows("
    SELECT m.*, a.asset_code, a.asset_name
    FROM maintenance_records m
    JOIN assets a ON a.asset_id = m.asset_id
    ORDER BY m.reported_at DESC
    LIMIT 200
");
?>

<div class="tabs">
    <a class="<?=$tab === 'assignments' ? 'selected' : ''?>"
       href="index.php?page=operations&tab=assignments">Assignments</a>

    <a class="<?=$tab === 'transfers' ? 'selected' : ''?>"
       href="index.php?page=operations&tab=transfers">Transfers</a>

    <a class="<?=$tab === 'maintenance' ? 'selected' : ''?>"
       href="index.php?page=operations&tab=maintenance">Maintenance</a>
</div>

<div class="module-toolbar">
    <div>
        <div class="eyebrow">ASSET OPERATIONS</div>
        <h2><?=ucfirst($tab)?></h2>
        <p>
            <?= [
                'assignments' => 'Track asset custody, issue and return.',
                'transfers' => 'Control asset movement between campuses and locations.',
                'maintenance' => 'Record inspections, repairs and maintenance progress.'
            ][$tab] ?>
        </p>
    </div>

    <?php if ($mode === 'list'): ?>
        <a class="btn btn-primary"
           href="index.php?page=operations&tab=<?=$tab?>&mode=create">
            ＋ New
            <?= [
                'assignments' => 'Assignment',
                'transfers' => 'Transfer',
                'maintenance' => 'Maintenance request'
            ][$tab] ?>
        </a>
    <?php else: ?>
        <a class="btn btn-light"
           href="index.php?page=operations&tab=<?=$tab?>">
            ← Back to list
        </a>
    <?php endif; ?>
</div>

<?php if ($mode === 'create'): ?>

<section class="panel form-panel">

    <div class="panel-head">
        <div>
            <h2>
                <?= [
                    'assignments' => 'Create assignment',
                    'transfers' => 'Request asset transfer',
                    'maintenance' => 'Report maintenance issue'
                ][$tab] ?>
            </h2>
            <p>Complete the required information and save the record.</p>
        </div>
    </div>

    <?php if ($tab === 'assignments'): ?>

        <form method="post"
              action="includes/actions.php"
              class="form-grid">

            <input type="hidden" name="_csrf"
                   value="<?=e(csrf_token())?>">

            <input type="hidden" name="action"
                   value="assign_asset">

            <input type="hidden" name="return"
                   value="../index.php?page=operations&tab=assignments">

            <label>
                Available asset *
                <select name="asset_id" required>
                    <option value="">Select asset</option>
                    <?php foreach ($available as $a): ?>
                        <option value="<?=$a['asset_id']?>">
                            <?=e($a['asset_code'].' · '.$a['asset_name'])?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Employee *
                <select name="employee_id" required>
                    <option value="">Select employee</option>
                    <?php foreach ($employees as $e1): ?>
                        <option value="<?=$e1['employee_id']?>">
                            <?=e($e1['employee_number'].' · '.$e1['first_name'].' '.$e1['last_name'])?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Expected return date
                <input type="date" name="expected_return_date">
            </label>

            <div class="form-actions span-2">
                <button class="btn btn-primary">Save assignment</button>
                <a class="btn btn-light"
                   href="index.php?page=operations&tab=assignments">
                    Cancel
                </a>
            </div>

        </form>

    <?php elseif ($tab === 'transfers'): ?>

        <form method="post"
              action="includes/actions.php"
              class="form-grid">

            <input type="hidden" name="_csrf"
                   value="<?=e(csrf_token())?>">

            <input type="hidden" name="action"
                   value="create_transfer">

            <input type="hidden" name="return"
                   value="../index.php?page=operations&tab=transfers">

            <label>
                Asset *
                <select name="asset_id" required>
                    <option value="">Select asset</option>
                    <?php foreach ($assets as $a): ?>
                        <option value="<?=$a['asset_id']?>">
                            <?=e($a['asset_code'].' · '.$a['asset_name'])?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Destination campus *
                <select name="to_campus_id" required>
                    <option value="">Select campus</option>
                    <?php foreach ($campuses as $c): ?>
                        <option value="<?=$c['campus_id']?>">
                            <?=e($c['campus_name'])?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Destination department
                <select name="to_department_id">
                    <option value="">Not specified</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?=$d['department_id']?>">
                            <?=e($d['department_name'])?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Destination location
                <select name="to_location_id">
                    <option value="">Not specified</option>
                    <?php foreach ($locations as $l): ?>
                        <option value="<?=$l['location_id']?>">
                            <?=e($l['building_name'].' · '.$l['room_code'])?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="span-2">
                Reason *
                <textarea name="reason" rows="3" required></textarea>
            </label>

            <div class="form-actions span-2">
                <button class="btn btn-primary">Submit transfer</button>
                <a class="btn btn-light"
                   href="index.php?page=operations&tab=transfers">
                    Cancel
                </a>
            </div>

        </form>

    <?php else: ?>

        <form method="post"
              action="includes/actions.php"
              class="form-grid">

            <input type="hidden" name="_csrf"
                   value="<?=e(csrf_token())?>">

            <input type="hidden" name="action"
                   value="maintenance_create">

            <input type="hidden" name="return"
                   value="../index.php?page=operations&tab=maintenance">

            <label>
                Asset *
                <select name="asset_id" required>
                    <option value="">Select asset</option>
                    <?php foreach ($assets as $a): ?>
                        <option value="<?=$a['asset_id']?>">
                            <?=e($a['asset_code'].' · '.$a['asset_name'])?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                Maintenance type
                <select name="maintenance_type">
                    <option value="corrective">Corrective</option>
                    <option value="preventive">Preventive</option>
                    <option value="inspection">Inspection</option>
                    <option value="other">Other</option>
                </select>
            </label>

            <label>
                Priority
                <select name="priority">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                </select>
            </label>

            <label>
                Scheduled date
                <input type="date" name="scheduled_date">
            </label>

            <label>
                Estimated cost
                <input type="number" min="0" step="0.01" name="cost">
            </label>

            <label class="span-2">
                Problem description *
                <textarea name="problem_description" rows="4" required></textarea>
            </label>

            <label class="span-2">
                Notes
                <textarea name="notes" rows="2"></textarea>
            </label>

            <div class="form-actions span-2">
                <button class="btn btn-primary">Create maintenance record</button>
                <a class="btn btn-light"
                   href="index.php?page=operations&tab=maintenance">
                    Cancel
                </a>
            </div>

        </form>

    <?php endif; ?>

</section>

<?php else: ?>

<section class="panel">

    <div class="panel-head">
        <div>
            <h2><?=ucfirst($tab)?> register</h2>
            <p>Records currently stored in JUMAS.</p>
        </div>
    </div>

    <div class="table-wrap">

        <?php if ($tab === 'assignments'): ?>

            <table data-searchable>
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Assigned to</th>
                        <th>Department</th>
                        <th>Assigned date</th>
                        <th>Expected return</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($assignments as $a): ?>
                        <tr>
                            <td>
                                <b><?=e($a['asset_code'])?></b>
                                <small class="table-sub"><?=e($a['asset_name'])?></small>
                            </td>

                            <td><?=e($a['first_name'].' '.$a['last_name'])?></td>
                            <td><?=e($a['department_name'] ?? '—')?></td>
                            <td><?=e(date('Y-m-d', strtotime($a['assigned_at'])))?></td>
                            <td><?=e($a['expected_return_date'] ?? '—')?></td>

                            <td>
                                <span class="badge <?=e($a['assignment_status'])?>">
                                    <?=e($a['assignment_status'])?>
                                </span>
                            </td>

                            <td>
                                <?php if ($a['assignment_status'] === 'active' && can('assignments.manage')): ?>
                                    <form method="post"
                                          action="includes/actions.php"
                                          class="inline-form"
                                          onsubmit="return confirm('Confirm asset return?')">

                                        <input type="hidden" name="_csrf"
                                               value="<?=e(csrf_token())?>">

                                        <input type="hidden" name="action"
                                               value="return_asset">

                                        <input type="hidden" name="assignment_id"
                                               value="<?=$a['assignment_id']?>">

                                        <input type="hidden" name="return_condition"
                                               value="good">

                                        <input type="hidden" name="return"
                                               value="../index.php?page=operations&tab=assignments">

                                        <button class="btn btn-small btn-light">
                                            Record return
                                        </button>
                                    </form>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if (!$assignments): ?>
                <div class="empty-state">
                    <b>No assignments yet</b>
                    <span>Create an assignment to record asset custody.</span>
                </div>
            <?php endif; ?>

        <?php elseif ($tab === 'transfers'): ?>

            <table data-searchable>
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>From campus</th>
                        <th>To campus</th>
                        <th>Requested by</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Workflow</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($transfers as $t): ?>
                        <tr>
                            <td>
                                <b><?=e($t['asset_code'])?></b>
                                <small class="table-sub"><?=e($t['asset_name'])?></small>
                            </td>

                            <td><?=e($t['from_campus'])?></td>
                            <td><?=e($t['to_campus'])?></td>
                            <td><?=e($t['requester'])?></td>
                            <td><?=e(date('Y-m-d', strtotime($t['created_at'])))?></td>

                            <td>
                                <span class="badge <?=e($t['transfer_status'])?>">
                                    <?=e($t['transfer_status'])?>
                                </span>
                            </td>

                            <td>
                                <?php if (in_array($t['transfer_status'], ['pending', 'approved'], true) && can('transfers.manage')): ?>
                                    <form method="post"
                                          action="includes/actions.php"
                                          class="inline-form">

                                        <input type="hidden" name="_csrf"
                                               value="<?=e(csrf_token())?>">

                                        <input type="hidden" name="action"
                                               value="transfer_status">

                                        <input type="hidden" name="transfer_id"
                                               value="<?=$t['transfer_id']?>">

                                        <input type="hidden" name="return"
                                               value="../index.php?page=operations&tab=transfers">

                                        <select name="transfer_status" class="compact-select">
                                            <?php if ($t['transfer_status'] === 'pending'): ?>
                                                <option value="approved">Approve</option>
                                                <option value="rejected">Reject</option>
                                            <?php else: ?>
                                                <option value="completed">Complete</option>
                                            <?php endif; ?>
                                        </select>

                                        <button class="btn btn-small btn-light">Update</button>
                                    </form>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if (!$transfers): ?>
                <div class="empty-state">
                    <b>No transfers yet</b>
                    <span>Submit a transfer request to track asset movement.</span>
                </div>
            <?php endif; ?>

        <?php else: ?>

            <table data-searchable>
                <thead>
                    <tr>
                        <th>Asset</th>
                        <th>Issue</th>
                        <th>Priority</th>
                        <th>Reported</th>
                        <th>Status</th>
                        <th>Update</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($maintenance as $m): ?>
                        <tr>
                            <td>
                                <b><?=e($m['asset_code'])?></b>
                                <small class="table-sub"><?=e($m['asset_name'])?></small>
                            </td>

                            <td><?=e($m['problem_description'])?></td>

                            <td>
                                <span class="badge <?=e($m['priority'])?>">
                                    <?=e($m['priority'])?>
                                </span>
                            </td>

                            <td><?=e(date('Y-m-d', strtotime($m['reported_at'])))?></td>

                            <td>
                                <span class="badge <?=e($m['maintenance_status'])?>">
                                    <?=e(str_replace('_', ' ', $m['maintenance_status']))?>
                                </span>
                            </td>

                            <td>
                                <?php if (!in_array($m['maintenance_status'], ['completed', 'cancelled'], true) && can('maintenance.manage')): ?>
                                    <form method="post"
                                          action="includes/actions.php"
                                          class="inline-form">

                                        <input type="hidden" name="_csrf"
                                               value="<?=e(csrf_token())?>">

                                        <input type="hidden" name="action"
                                               value="maintenance_update">

                                        <input type="hidden" name="maintenance_id"
                                               value="<?=$m['maintenance_id']?>">

                                        <input type="hidden" name="return"
                                               value="../index.php?page=operations&tab=maintenance">

                                        <select name="maintenance_status" class="compact-select">
                                            <option value="scheduled">Scheduled</option>
                                            <option value="in_progress">In progress</option>
                                            <option value="completed">Completed</option>
                                        </select>

                                        <button class="btn btn-small btn-light">Save</button>
                                    </form>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if (!$maintenance): ?>
                <div class="empty-state">
                    <b>No maintenance records yet</b>
                    <span>Register a maintenance issue to begin tracking it.</span>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>
</section>

<?php endif; ?>
