
<?php
require_permission('assets.view');

$mode = $_GET['mode'] ?? (isset($_GET['edit']) ? 'edit' : 'list');

if (!in_array($mode, ['list', 'create', 'edit'], true)) {
    $mode = 'list';
}

if ($mode === 'create') {
    require_permission('assets.create');
}

if ($mode === 'edit') {
    require_permission('assets.update');
}

$editId = (int) ($_GET['edit'] ?? 0);
$edit = null;

if ($editId) {
    $st = db()->prepare('SELECT * FROM assets WHERE asset_id = ?');
    $st->execute([$editId]);
    $edit = $st->fetch();

    if (!$edit) {
        $mode = 'list';
    }
}

$filter = trim($_GET['q'] ?? '');
$where = [];
$params = [];

if ($campusId) {
    $where[] = 'a.campus_id = ?';
    $params[] = $campusId;
}

if ($filter !== '') {
    $where[] = '(a.asset_code LIKE ? OR a.asset_name LIKE ?)';
    array_push($params, "%$filter%", "%$filter%");
}

$sql = "SELECT a.*, c.campus_name, cat.category_name,
        d.department_name, l.building_name, l.room_code
        FROM assets a
        JOIN campuses c ON c.campus_id = a.campus_id
        JOIN categories cat ON cat.category_id = a.category_id
        LEFT JOIN departments d ON d.department_id = a.department_id
        LEFT JOIN locations l ON l.location_id = a.location_id"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . " ORDER BY a.created_at DESC LIMIT 150";

$assets = rows($sql, $params);

$campuses = rows("SELECT campus_id, campus_name FROM campuses WHERE status = 'active'");
$cats = rows("SELECT category_id, category_name FROM categories WHERE status = 'active'");
$deps = rows("SELECT department_id, department_name, campus_id FROM departments WHERE status = 'active'");
$locs = rows("SELECT location_id, building_name, room_code, campus_id FROM locations WHERE status = 'active'");
$suppliers = rows("SELECT supplier_id, supplier_name FROM suppliers WHERE status = 'active'");
?>

<?php if ($mode === 'list'): ?>

<div class="toolbar">
    <form method="get" class="filter-form">
        <input type="hidden" name="page" value="assets">
        <input name="q" value="<?= e($filter) ?>" placeholder="Search asset tag or name">
        <button class="btn btn-light">Search</button>
    </form>

    <?php if (can('assets.create')): ?>
        <a class="btn btn-primary" href="index.php?page=assets&mode=create">
            ＋ Register asset
        </a>
    <?php endif; ?>
</div>

<?php endif; ?>


<?php if ($mode === 'create' || $mode === 'edit'): ?>

<section class="panel form-panel" id="asset-form">

    <div class="panel-head">
        <div>
            <div class="eyebrow">ASSET MANAGEMENT</div>
            <h2><?= $edit ? 'Update asset' : 'Register a university asset' ?></h2>
            <p>Capture the asset identity, classification and university location.</p>
        </div>

        <a href="index.php?page=assets" class="text-link">
            ← Back to asset list
        </a>
    </div>

    <form method="post" action="includes/actions.php" class="form-grid">

        <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_asset">
        <input type="hidden" name="return" value="../index.php?page=assets">
        <input type="hidden" name="asset_id" value="<?= e($edit['asset_id'] ?? '') ?>">

        <label>
            Campus *
            <select name="campus_id" required>
                <option value="">Select campus</option>

                <?php foreach ($campuses as $x): ?>
                    <option value="<?= $x['campus_id'] ?>"
                        <?= ($edit['campus_id'] ?? $campusId) == $x['campus_id'] ? 'selected' : '' ?>>
                        <?= e($x['campus_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Department
            <select name="department_id">
                <option value="">Not specified</option>

                <?php foreach ($deps as $x): ?>
                    <option value="<?= $x['department_id'] ?>"
                        <?= ($edit['department_id'] ?? '') == $x['department_id'] ? 'selected' : '' ?>>
                        <?= e($x['department_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Asset Tag
            <input
                type="text"
                value="<?= e($edit['asset_code'] ?? 'Generated automatically when saved') ?>"
                readonly
                class="readonly-field">
            <small>System-generated unique identification code.</small>
        </label>

        <label>
            Asset name *
            <input
                name="asset_name"
                required
                value="<?= e($edit['asset_name'] ?? '') ?>"
                placeholder="e.g. Desktop computer">
        </label>

        <label>
            Category *
            <select name="category_id" required>
                <option value="">Select category</option>

                <?php foreach ($cats as $x): ?>
                    <option value="<?= $x['category_id'] ?>"
                        <?= ($edit['category_id'] ?? '') == $x['category_id'] ? 'selected' : '' ?>>
                        <?= e($x['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Location
            <select name="location_id">
                <option value="">Not specified</option>

                <?php foreach ($locs as $x): ?>
                    <option value="<?= $x['location_id'] ?>"
                        <?= ($edit['location_id'] ?? '') == $x['location_id'] ? 'selected' : '' ?>>
                        <?= e($x['building_name'] . ' ' . $x['room_code']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Supplier
            <select name="supplier_id">
                <option value="">Not specified</option>

                <?php foreach ($suppliers as $x): ?>
                    <option value="<?= $x['supplier_id'] ?>"
                        <?= ($edit['supplier_id'] ?? '') == $x['supplier_id'] ? 'selected' : '' ?>>
                        <?= e($x['supplier_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Condition
            <select name="asset_condition">
                <?php foreach (['new', 'good', 'fair', 'poor', 'damaged'] as $v): ?>
                    <option value="<?= e($v) ?>"
                        <?= ($edit['asset_condition'] ?? 'good') === $v ? 'selected' : '' ?>>
                        <?= e(ucfirst($v)) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Status
            <select name="asset_status">
                <?php foreach (['available', 'assigned', 'under_maintenance', 'retired', 'lost', 'disposed'] as $v): ?>
                    <option value="<?= e($v) ?>"
                        <?= ($edit['asset_status'] ?? 'available') === $v ? 'selected' : '' ?>>
                        <?= e(ucwords(str_replace('_', ' ', $v))) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            Warranty until
            <input type="date" name="warranty_until"
                value="<?= e($edit['warranty_until'] ?? '') ?>">
        </label>

        <div class="form-actions span-2">
            <button class="btn btn-primary">
                <?= $edit ? 'Save changes' : 'Register asset' ?>
            </button>

            <a class="btn btn-light" href="index.php?page=assets">
                Cancel
            </a>
        </div>

    </form>
</section>

<?php endif; ?>


<?php if ($mode === 'list'): ?>

<section class="panel">

    <div class="panel-head">
        <div>
            <h2>Asset register</h2>
            <p><?= count($assets) ?> records shown · Maximum 150 per view</p>
        </div>
    </div>

    <div class="table-wrap">
        <table data-searchable>
            <thead>
                <tr>
                    <th>Asset Tag</th>
                    <th>Asset</th>
                    <th>Category</th>
                    <th>Campus / Department</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($assets as $a): ?>
                    <tr>
                        <td>
                            <b><?= e($a['asset_code']) ?></b>
                        </td>

                        <td>
                            <?= e($a['asset_name']) ?>
                        </td>

                        <td>
                            <?= e($a['category_name']) ?>
                        </td>

                        <td>
                            <?= e($a['campus_name']) ?>
                            <small class="table-sub">
                                <?= e($a['department_name'] ?? 'Unassigned') ?>
                            </small>
                        </td>

                        <td>
                            <?= e(trim(($a['building_name'] ?? '') . ' ' . ($a['room_code'] ?? '')) ?: '—') ?>
                        </td>

                        <td>
                            <span class="badge <?= e($a['asset_status']) ?>">
                                <?= e(str_replace('_', ' ', $a['asset_status'])) ?>
                            </span>
                        </td>

                        <td class="actions">
                            <?php if (can('assets.update')): ?>
                                <a class="btn-icon"
                                   href="index.php?page=assets&mode=edit&edit=<?= $a['asset_id'] ?>"
                                   title="Edit">✎</a>
                            <?php endif; ?>

                            <?php if (can('assets.delete')): ?>
                                <form method="post" action="includes/actions.php"
                                      onsubmit="return confirm('Mark this asset as retired?')">

                                    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete_asset">
                                    <input type="hidden" name="asset_id" value="<?= $a['asset_id'] ?>">
                                    <input type="hidden" name="return" value="../index.php?page=assets">

                                    <button class="btn-icon danger" title="Retire">⌫</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if (!$assets): ?>
            <div class="empty-state">
                <b>No assets found</b>
                <span>Register an asset or change your search filters.</span>
            </div>
        <?php endif; ?>
    </div>

</section>

<?php endif; ?>
