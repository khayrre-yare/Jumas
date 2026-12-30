
<?php
require_permission('dashboard.view');

$tab = $_GET['tab'] ?? 'campuses';

$types = [
    'campuses',
    'departments',
    'locations',
    'employees',
    'categories',
    'suppliers'
];

if (!in_array($tab, $types, true)) {
    $tab = 'campuses';
}

$config = [
    'campuses' => [
        'Campus',
        'campus_id',
        [
            'campus_code' => 'Campus code',
            'campus_name' => 'Campus name',
            'address' => 'Address',
            'city' => 'City',
            'phone' => 'Phone',
            'email' => 'Email'
        ]
    ],

    'departments' => [
        'Department',
        'department_id',
        [
            'campus_id' => 'Campus',
            'department_code' => 'Department code',
            'department_name' => 'Department name',
            'description' => 'Description'
        ]
    ],

    'locations' => [
        'Location',
        'location_id',
        [
            'campus_id' => 'Campus',
            'department_id' => 'Department',
            'building_name' => 'Building',
            'floor_name' => 'Floor',
            'room_code' => 'Room',
            'location_name' => 'Location name',
            'description' => 'Description'
        ]
    ],

    'employees' => [
        'Employee',
        'employee_id',
        [
            'campus_id' => 'Campus',
            'department_id' => 'Department',
            'employee_number' => 'Employee number',
            'first_name' => 'First name',
            'last_name' => 'Last name',
            'sex' => 'Gender',
            'phone' => 'Phone',
            'email' => 'Email',
            'hire_date' => 'Hire date'
        ]
    ],

    'categories' => [
        'Category',
        'category_id',
        [
            'parent_category_id' => 'Parent category',
            'category_code' => 'Category code',
            'category_name' => 'Category name',
            'description' => 'Description'
        ]
    ],

    'suppliers' => [
        'Supplier',
        'supplier_id',
        [
            'supplier_name' => 'Supplier name',
            'contact_person' => 'Contact person',
            'phone' => 'Phone',
            'email' => 'Email',
            'address' => 'Address',
            'notes' => 'Notes'
        ]
    ]
];

[$singular, $pk, $fields] = $config[$tab];

$managePermission = [
    'campuses' => 'campuses.manage',
    'departments' => 'departments.manage',
    'locations' => 'locations.manage',
    'employees' => 'employees.manage',
    'categories' => 'categories.manage',
    'suppliers' => 'suppliers.manage'
][$tab];

$editId = (int) ($_GET['edit'] ?? 0);

$mode = (
    $editId > 0 ||
    ($_GET['mode'] ?? '') === 'create'
) ? 'form' : 'list';

$edit = null;

if ($editId) {
    $st = db()->prepare("SELECT * FROM $tab WHERE $pk = ?");
    $st->execute([$editId]);
    $edit = $st->fetch();

    if (!$edit) {
        $mode = 'list';
    }
}

$listSql = match ($tab) {
    'departments' => "
        SELECT d.*, c.campus_name
        FROM departments d
        JOIN campuses c ON c.campus_id = d.campus_id
        ORDER BY d.department_id DESC
        LIMIT 200
    ",

    'locations' => "
        SELECT l.*, c.campus_name, d.department_name
        FROM locations l
        JOIN campuses c ON c.campus_id = l.campus_id
        LEFT JOIN departments d ON d.department_id = l.department_id
        ORDER BY l.location_id DESC
        LIMIT 200
    ",

    'employees' => "
        SELECT e.*, c.campus_name, d.department_name
        FROM employees e
        JOIN campuses c ON c.campus_id = e.campus_id
        LEFT JOIN departments d ON d.department_id = e.department_id
        ORDER BY e.employee_id DESC
        LIMIT 200
    ",

    'categories' => "
        SELECT c.*, p.category_name AS parent_name
        FROM categories c
        LEFT JOIN categories p ON p.category_id = c.parent_category_id
        ORDER BY c.category_id DESC
        LIMIT 200
    ",

    default => "
        SELECT *
        FROM $tab
        ORDER BY $pk DESC
        LIMIT 200
    "
};

$data = rows($listSql);

if (
    (isset($_GET['mode']) && $_GET['mode'] === 'create') ||
    isset($_GET['edit'])
) {
    require_permission($managePermission);
}

$campuses = rows("
    SELECT campus_id, campus_name
    FROM campuses
    ORDER BY campus_name
");

$departments = rows("
    SELECT department_id, department_name
    FROM departments
    ORDER BY department_name
");

$categories = rows("
    SELECT category_id, category_name
    FROM categories
    ORDER BY category_name
");

function structure_field(
    string $name,
    string $label,
    array $edit,
    array $campuses,
    array $departments,
    array $categories
): string {

    $v = $edit[$name] ?? '';

    $html = '<label>' . e($label);

    if (in_array(
        $name,
        ['campus_id', 'department_id', 'parent_category_id'],
        true
    )) {

        $opts = $name === 'campus_id'
            ? $campuses
            : ($name === 'department_id' ? $departments : $categories);

        $id = $name === 'campus_id'
            ? 'campus_id'
            : ($name === 'department_id' ? 'department_id' : 'category_id');

        $txt = $name === 'campus_id'
            ? 'campus_name'
            : ($name === 'department_id' ? 'department_name' : 'category_name');

        $html .= '<select name="' . e($name) . '"' .
            ($name === 'campus_id' ? ' required' : '') . '>';

        $html .= '<option value="">Select</option>';

        foreach ($opts as $o) {
            $html .= '<option value="' . $o[$id] . '" ' .
                ((string) $v === (string) $o[$id] ? 'selected' : '') .
                '>' . e($o[$txt]) . '</option>';
        }

        $html .= '</select>';

    } elseif ($name === 'sex') {

        $opts = [
            'male' => 'Male',
            'female' => 'Female'
        ];

        $html .= '<select name="' . e($name) . '" required>';
        $html .= '<option value="">Select Gender</option>';

        foreach ($opts as $k => $t) {
            $html .= '<option value="' . e($k) . '" ' .
                ((string) $v === (string) $k ? 'selected' : '') .
                '>' . e($t) . '</option>';
        }

        $html .= '</select>';

    } elseif (in_array($name, ['description', 'notes', 'address'], true)) {

        $html .= '<textarea name="' . e($name) .
            '" rows="3">' . e($v) . '</textarea>';

    } else {

        $type = $name === 'email'
            ? 'email'
            : (str_contains($name, 'date') ? 'date' : 'text');

        $required = in_array(
            $name,
            [
                'campus_name',
                'campus_code',
                'department_code',
                'department_name',
                'building_name',
                'employee_number',
                'first_name',
                'last_name',
                'category_code',
                'category_name',
                'supplier_name'
            ],
            true
        ) ? ' required' : '';

        $html .= '<input type="' . $type .
            '" name="' . e($name) .
            '" value="' . e($v) . '"' .
            $required . '>';
    }

    return $html . '</label>';
}
?>

<div class="module-toolbar">
    <div>
        <div class="eyebrow">UNIVERSITY STRUCTURE</div>
        <h2><?= e($singular) ?> management</h2>
        <p>
            Maintain <?= strtolower(e($singular)) ?>
            records used throughout the asset management system.
        </p>
    </div>

    <?php if ($mode === 'list' && can($managePermission)): ?>
        <a class="btn btn-primary"
           href="index.php?page=structure&tab=<?= e($tab) ?>&mode=create">
            ＋ Add <?= e($singular) ?>
        </a>
    <?php endif; ?>
</div>

<?php if ($mode === 'form'): ?>

    <section class="panel structure-form-panel">

        <div class="panel-head">
            <div>
                <h2><?= $edit ? 'Edit' : 'Register' ?> <?= e($singular) ?></h2>
                <p>
                    Enter the information below.
                    Fields marked required must be completed.
                </p>
            </div>

            <a class="text-link"
               href="index.php?page=structure&tab=<?= e($tab) ?>">
                ← Back to list
            </a>
        </div>

        <form method="post"
              action="includes/actions.php"
              class="form-grid">

            <input type="hidden" name="_csrf"
                   value="<?= e(csrf_token()) ?>">

            <input type="hidden" name="action"
                   value="save_reference">

            <input type="hidden" name="ref_type"
                   value="<?= e($tab) ?>">

            <input type="hidden" name="ref_id"
                   value="<?= $edit[$pk] ?? '' ?>">

            <input type="hidden" name="return"
                   value="../index.php?page=structure&tab=<?= e($tab) ?>">

            <?php
            foreach ($fields as $name => $label) {
                echo structure_field(
                    $name,
                    $label,
                    $edit ?? [],
                    $campuses,
                    $departments,
                    $categories
                );
            }
            ?>

            <div class="form-actions span-2">
                <button class="btn btn-primary">
                    <?= $edit ? 'Save changes' : 'Register ' . e($singular) ?>
                </button>

                <a class="btn btn-light"
                   href="index.php?page=structure&tab=<?= e($tab) ?>">
                    Cancel
                </a>
            </div>

        </form>
    </section>

<?php else: ?>

    <section class="panel">

        <div class="panel-head">
            <div>
                <h2><?= e($singular) ?> register</h2>
                <p>
                    <?= count($data) ?> records ·
                    Select a record to update its details.
                </p>
            </div>
        </div>

        <div class="table-wrap">

            <table data-searchable>
                <thead>
                    <tr>
                        <?php foreach (array_keys($fields) as $f): ?>
                            <th><?= e($fields[$f]) ?></th>
                        <?php endforeach; ?>

                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!$data): ?>

                        <tr>
                            <td colspan="<?= count($fields) + 1 ?>"
                                class="structure-empty-cell">
                                No <?= e(strtolower($tab)) ?> registered yet.
                                Use the Add button above to create the first record.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($data as $r): ?>
                            <tr>

                                <?php foreach (array_keys($fields) as $f): ?>

                                    <?php
                                    $display = $r[$f] ?? '—';

                                    if ($f === 'campus_id' && !empty($r['campus_name'])) {
                                        $display = $r['campus_name'];
                                    }

                                    if ($f === 'department_id' && !empty($r['department_name'])) {
                                        $display = $r['department_name'];
                                    }

                                    if ($f === 'parent_category_id' && !empty($r['parent_name'])) {
                                        $display = $r['parent_name'];
                                    }
                                    ?>

                                    <td><?= e($display) ?></td>

                                <?php endforeach; ?>

                                <td>
                                    <?php if (can($managePermission)): ?>
                                        <a class="btn-icon"
                                           href="index.php?page=structure&tab=<?= e($tab) ?>&edit=<?= (int) $r[$pk] ?>"
                                           title="Edit record">
                                            ✎
                                        </a>
                                    <?php else: ?>
                                        View only
                                    <?php endif; ?>
                                </td>

                            </tr>
                        <?php endforeach; ?>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>
    </section>

<?php endif; ?>
