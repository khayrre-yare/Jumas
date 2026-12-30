<?php

require_once __DIR__ . '/bootstrap.php';

if (!is_logged_in()) {
    redirect('../login.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../index.php');
}

$action = post('action');

function done(string $msg = 'Changes saved successfully.'): never
{
    flash($msg);
    redirect($_POST['return'] ?? '../index.php');
}

function fail(string $msg): never
{
    flash($msg, 'error');
    redirect($_POST['return'] ?? '../index.php');
}

function idval(string $key): int
{
    return max(0, (int) ($_POST[$key] ?? 0));
}

try {

    /*
    |--------------------------------------------------------------------------
    | SAVE ASSET
    |--------------------------------------------------------------------------
    */

    if ($action === 'save_asset') {

        $id = idval('asset_id');

        require_permission($id ? 'assets.update' : 'assets.create');

        $campusId = idval('campus_id');
        $departmentId = idval('department_id') ?: null;
        $locationId = idval('location_id') ?: null;
        $categoryId = idval('category_id');
        $supplierId = idval('supplier_id') ?: null;

        $assetName = post('asset_name');
        $description = post('description');
        $brand = post('brand');
        $model = post('model');
        $purchaseDate = post('purchase_date') ?: null;
        $purchaseCost = post('purchase_cost') ?: null;
        $warrantyUntil = post('warranty_until') ?: null;
        $condition = post('asset_condition', 'good');
        $status = post('asset_status', 'available');

        if (!$campusId || !$categoryId || $assetName === '') {
            fail('Campus, category and asset name are required.');
        }

        /*
         * Validate department belongs to selected campus.
         */

        if ($departmentId) {

            $stmt = db()->prepare(
                'SELECT campus_id FROM departments WHERE department_id = ?'
            );

            $stmt->execute([$departmentId]);

            if ((int) $stmt->fetchColumn() !== $campusId) {
                fail('The selected department does not belong to the selected campus.');
            }
        }

        /*
         * Validate location belongs to selected campus and department.
         */

        if ($locationId) {

            $stmt = db()->prepare(
                'SELECT campus_id, department_id
                 FROM locations
                 WHERE location_id = ?'
            );

            $stmt->execute([$locationId]);

            $location = $stmt->fetch();

            if (
                !$location ||
                (int) $location['campus_id'] !== $campusId ||
                (
                    $departmentId &&
                    (int) $location['department_id'] &&
                    (int) $location['department_id'] !== $departmentId
                )
            ) {
                fail('The selected location is not consistent with the selected campus and department.');
            }
        }

        /*
         * Validate asset condition and status.
         */

        $allowedConditions = ['new', 'good', 'fair', 'poor', 'damaged'];

        $allowedStatuses = [
            'available',
            'assigned',
            'under_maintenance',
            'retired',
            'lost',
            'disposed'
        ];

        if (!in_array($condition, $allowedConditions, true)) {
            fail('Invalid asset condition.');
        }

        if (!in_array($status, $allowedStatuses, true)) {
            fail('Invalid asset status.');
        }

        /*
         * UPDATE EXISTING ASSET
         */

        if ($id > 0) {

            $stmt = db()->prepare(
                'SELECT asset_id FROM assets WHERE asset_id = ?'
            );

            $stmt->execute([$id]);

            if (!$stmt->fetchColumn()) {
                fail('Asset not found.');
            }

            $sql = "
                UPDATE assets SET
                    campus_id = ?,
                    department_id = ?,
                    location_id = ?,
                    category_id = ?,
                    supplier_id = ?,
                    asset_name = ?,
                    description = ?,
                    brand = ?,
                    model = ?,
                    purchase_date = ?,
                    purchase_cost = ?,
                    warranty_until = ?,
                    asset_condition = ?,
                    asset_status = ?,
                    updated_by = ?
                WHERE asset_id = ?
            ";

            $stmt = db()->prepare($sql);

            $stmt->execute([
                $campusId,
                $departmentId,
                $locationId,
                $categoryId,
                $supplierId,
                $assetName,
                $description,
                $brand,
                $model,
                $purchaseDate,
                $purchaseCost,
                $warrantyUntil,
                $condition,
                $status,
                $_SESSION['user_id'],
                $id
            ]);

            log_activity(
                'update',
                'assets',
                'asset',
                $id,
                'Asset updated'
            );

        } else {

            /*
             * CREATE NEW ASSET
             *
             * Asset Tag is generated automatically after insertion.
             */

            db()->beginTransaction();

            try {

                $temporaryCode = 'TEMP-' . bin2hex(random_bytes(12));

                $sql = "
                    INSERT INTO assets (
                        campus_id,
                        department_id,
                        location_id,
                        category_id,
                        supplier_id,
                        asset_code,
                        asset_name,
                        description,
                        brand,
                        model,
                        serial_number,
                        purchase_date,
                        purchase_cost,
                        currency_code,
                        warranty_until,
                        asset_condition,
                        asset_status,
                        created_by
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, 'USD', ?, ?, ?, ?
                    )
                ";

                $stmt = db()->prepare($sql);

                $stmt->execute([
                    $campusId,
                    $departmentId,
                    $locationId,
                    $categoryId,
                    $supplierId,
                    $temporaryCode,
                    $assetName,
                    $description,
                    $brand,
                    $model,
                    $purchaseDate,
                    $purchaseCost,
                    $warrantyUntil,
                    $condition,
                    $status,
                    $_SESSION['user_id']
                ]);

                $id = (int) db()->lastInsertId();

                /*
                 * Generate permanent unique Asset Tag.
                 */

                $assetTag = 'JUMAS-AST-' .
                    str_pad((string) $id, 5, '0', STR_PAD_LEFT);

                $stmt = db()->prepare(
                    'UPDATE assets SET asset_code = ? WHERE asset_id = ?'
                );

                $stmt->execute([$assetTag, $id]);

                db()->commit();

                log_activity(
                    'create',
                    'assets',
                    'asset',
                    $id,
                    'Asset registered with tag ' . $assetTag
                );

            } catch (Throwable $ex) {

                if (db()->inTransaction()) {
                    db()->rollBack();
                }

                throw $ex;
            }
        }

        done('Asset saved successfully.');
    }


    /*
    |--------------------------------------------------------------------------
    | RETIRE ASSET
    |--------------------------------------------------------------------------
    */

    if ($action === 'delete_asset') {

        require_permission('assets.delete');

        $id = idval('asset_id');

        $stmt = db()->prepare(
            'SELECT COUNT(*) FROM asset_assignments WHERE asset_id = ?'
        );

        $stmt->execute([$id]);

        if ((int) $stmt->fetchColumn() > 0) {
            fail('This asset has assignment history and cannot be deleted. Mark it retired instead.');
        }

        db()->prepare(
            "UPDATE assets
             SET asset_status = 'retired', updated_by = ?
             WHERE asset_id = ?"
        )->execute([$_SESSION['user_id'], $id]);

        log_activity('retire', 'assets', 'asset', $id, 'Asset retired');

        done('Asset marked as retired.');
    }


    /*
    |--------------------------------------------------------------------------
    | ASSIGN ASSET
    |--------------------------------------------------------------------------
    */

    if ($action === 'assign_asset') {

        require_permission('assignments.manage');

        $asset = idval('asset_id');
        $employee = idval('employee_id');

        db()->beginTransaction();

        $stmt = db()->prepare(
            'SELECT asset_status FROM assets WHERE asset_id = ? FOR UPDATE'
        );

        $stmt->execute([$asset]);

        $status = $stmt->fetchColumn();

        if ($status !== 'available') {
            db()->rollBack();
            fail('Only available assets can be assigned.');
        }

        $stmt = db()->prepare(
            "SELECT COUNT(*)
             FROM asset_assignments
             WHERE asset_id = ? AND assignment_status = 'active'"
        );

        $stmt->execute([$asset]);

        if ((int) $stmt->fetchColumn() > 0) {
            db()->rollBack();
            fail('This asset already has an active assignment.');
        }

        db()->prepare(
            'INSERT INTO asset_assignments (
                asset_id,
                employee_id,
                assigned_by,
                expected_return_date,
                assignment_notes
            ) VALUES (?, ?, ?, ?, ?)'
        )->execute([
            $asset,
            $employee,
            $_SESSION['user_id'],
            post('expected_return_date') ?: null,
            post('assignment_notes')
        ]);

        db()->prepare(
            "UPDATE assets SET asset_status = 'assigned' WHERE asset_id = ?"
        )->execute([$asset]);

        db()->commit();

        log_activity('assign', 'assignments', 'asset', $asset, 'Asset assigned');

        done('Asset assigned successfully.');
    }


    /*
    |--------------------------------------------------------------------------
    | RETURN ASSET
    |--------------------------------------------------------------------------
    */

    if ($action === 'return_asset') {

        require_permission('assignments.manage');

        $id = idval('assignment_id');

        $stmt = db()->prepare(
            "SELECT asset_id
             FROM asset_assignments
             WHERE assignment_id = ? AND assignment_status = 'active'"
        );

        $stmt->execute([$id]);

        $asset = $stmt->fetchColumn();

        if (!$asset) {
            fail('Active assignment was not found.');
        }

        db()->beginTransaction();

        $returnCondition = post('return_condition', 'good');

        db()->prepare(
            "UPDATE asset_assignments
             SET returned_at = NOW(),
                 return_condition = ?,
                 assignment_status = 'returned'
             WHERE assignment_id = ?"
        )->execute([$returnCondition, $id]);

        db()->prepare(
            "UPDATE assets
             SET asset_status = 'available',
                 asset_condition = ?
             WHERE asset_id = ?"
        )->execute([$returnCondition, $asset]);

        db()->commit();

        log_activity('return', 'assignments', 'assignment', $id, 'Asset returned');

        done('Asset return recorded.');
    }


    /*
    |--------------------------------------------------------------------------
    | CREATE TRANSFER
    |--------------------------------------------------------------------------
    */

    if ($action === 'create_transfer') {

        require_permission('transfers.manage');

        $asset = idval('asset_id');
        $toCampus = idval('to_campus_id');

        $stmt = db()->prepare(
            'SELECT campus_id, department_id, location_id
             FROM assets WHERE asset_id = ?'
        );

        $stmt->execute([$asset]);

        $a = $stmt->fetch();

        if (!$a) {
            fail('Asset not found.');
        }

        if (!$toCampus) {
            fail('Destination campus is required.');
        }

        if (
            (int) $a['campus_id'] === $toCampus &&
            (int) ($a['department_id'] ?? 0) === idval('to_department_id') &&
            (int) ($a['location_id'] ?? 0) === idval('to_location_id')
        ) {
            fail('Choose a different destination.');
        }

        if (idval('to_department_id')) {

            $stmt = db()->prepare(
                'SELECT campus_id FROM departments WHERE department_id = ?'
            );

            $stmt->execute([idval('to_department_id')]);

            if ((int) $stmt->fetchColumn() !== $toCampus) {
                fail('Destination department must belong to the destination campus.');
            }
        }

        if (idval('to_location_id')) {

            $stmt = db()->prepare(
                'SELECT campus_id FROM locations WHERE location_id = ?'
            );

            $stmt->execute([idval('to_location_id')]);

            if ((int) $stmt->fetchColumn() !== $toCampus) {
                fail('Destination location must belong to the destination campus.');
            }
        }

        db()->prepare(
            'INSERT INTO asset_transfers (
                asset_id,
                from_campus_id,
                to_campus_id,
                from_department_id,
                to_department_id,
                from_location_id,
                to_location_id,
                requested_by,
                reason
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $asset,
            $a['campus_id'],
            $toCampus,
            $a['department_id'],
            idval('to_department_id') ?: null,
            $a['location_id'],
            idval('to_location_id') ?: null,
            $_SESSION['user_id'],
            post('reason')
        ]);

        log_activity('request', 'transfers', 'asset', $asset, 'Asset transfer requested');

        done('Transfer request created.');
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE TRANSFER STATUS
    |--------------------------------------------------------------------------
    */

    if ($action === 'transfer_status') {

        require_permission('transfers.manage');

        $id = idval('transfer_id');
        $status = post('transfer_status');

        if (!in_array($status, ['approved', 'rejected', 'completed', 'cancelled'], true)) {
            fail('Invalid transfer status.');
        }

        $stmt = db()->prepare(
            'SELECT * FROM asset_transfers WHERE transfer_id = ?'
        );

        $stmt->execute([$id]);

        $transfer = $stmt->fetch();

        if (!$transfer) {
            fail('Transfer not found.');
        }

        if ($status === 'completed') {

            if ($transfer['transfer_status'] !== 'approved') {
                fail('Only approved transfers can be completed.');
            }

            db()->beginTransaction();

            db()->prepare(
                'UPDATE assets
                 SET campus_id = ?, department_id = ?, location_id = ?
                 WHERE asset_id = ?'
            )->execute([
                $transfer['to_campus_id'],
                $transfer['to_department_id'],
                $transfer['to_location_id'],
                $transfer['asset_id']
            ]);

            db()->prepare(
                "UPDATE asset_transfers
                 SET transfer_status = 'completed',
                     transfer_date = NOW(),
                     approved_by = ?
                 WHERE transfer_id = ?"
            )->execute([$_SESSION['user_id'], $id]);

            db()->commit();

        } else {

            db()->prepare(
                'UPDATE asset_transfers
                 SET transfer_status = ?,
                     approved_by = ?,
                     approval_notes = ?
                 WHERE transfer_id = ?'
            )->execute([
                $status,
                $_SESSION['user_id'],
                post('approval_notes'),
                $id
            ]);
        }

        log_activity($status, 'transfers', 'transfer', $id, 'Transfer status changed');

        done('Transfer updated.');
    }


    /*
    |--------------------------------------------------------------------------
    | CREATE MAINTENANCE RECORD
    |--------------------------------------------------------------------------
    */

    if ($action === 'maintenance_create') {

        require_permission('maintenance.manage');

        $asset = idval('asset_id');

        db()->prepare(
            "INSERT INTO maintenance_records (
                asset_id,
                reported_by,
                assigned_technician_id,
                maintenance_type,
                problem_description,
                maintenance_status,
                priority,
                scheduled_date,
                cost,
                notes
            ) VALUES (?, ?, ?, ?, ?, 'reported', ?, ?, ?, ?)"
        )->execute([
            $asset,
            $_SESSION['user_id'],
            idval('technician_id') ?: null,
            post('maintenance_type', 'corrective'),
            post('problem_description'),
            post('priority', 'medium'),
            post('scheduled_date') ?: null,
            post('cost') ?: null,
            post('notes')
        ]);

        db()->prepare(
            "UPDATE assets
             SET asset_status = 'under_maintenance'
             WHERE asset_id = ?"
        )->execute([$asset]);

        log_activity('report', 'maintenance', 'asset', $asset, 'Maintenance request created');

        done('Maintenance request recorded.');
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE MAINTENANCE
    |--------------------------------------------------------------------------
    */

    if ($action === 'maintenance_update') {

        require_permission('maintenance.manage');

        $id = idval('maintenance_id');
        $status = post('maintenance_status');

        if (!in_array($status, ['scheduled', 'in_progress', 'completed', 'cancelled'], true)) {
            fail('Invalid maintenance status.');
        }

        db()->prepare(
            'UPDATE maintenance_records
             SET maintenance_status = ?,
                 work_performed = ?,
                 cost = ?,
                 started_at = IF(? = "in_progress", COALESCE(started_at, NOW()), started_at),
                 completed_at = IF(? = "completed", NOW(), completed_at)
             WHERE maintenance_id = ?'
        )->execute([
            $status,
            post('work_performed'),
            post('cost') ?: null,
            $status,
            $status,
            $id
        ]);

        if ($status === 'completed') {

            $stmt = db()->prepare(
                'SELECT asset_id FROM maintenance_records WHERE maintenance_id = ?'
            );

            $stmt->execute([$id]);

            $asset = $stmt->fetchColumn();

            db()->prepare(
                "UPDATE assets SET asset_status = 'available' WHERE asset_id = ?"
            )->execute([$asset]);
        }

        done('Maintenance record updated.');
    }


    /*
    |--------------------------------------------------------------------------
    | SAVE UNIVERSITY STRUCTURE RECORD
    |--------------------------------------------------------------------------
    */

    if ($action === 'save_reference') {

        $type = post('ref_type');
        $id = idval('ref_id');

        $allowed = [
            'campuses' => [
                'campus_code',
                'campus_name',
                'address',
                'city',
                'phone',
                'email'
            ],

            'departments' => [
                'campus_id',
                'department_code',
                'department_name',
                'description'
            ],

            'locations' => [
                'campus_id',
                'department_id',
                'building_name',
                'floor_name',
                'room_code',
                'location_name',
                'description'
            ],

            'categories' => [
                'parent_category_id',
                'category_code',
                'category_name',
                'description'
            ],

            'suppliers' => [
                'supplier_name',
                'contact_person',
                'phone',
                'email',
                'address',
                'notes'
            ],

            'employees' => [
                'campus_id',
                'department_id',
                'employee_number',
                'first_name',
                'last_name',
                'sex',
                'job_title',
                'phone',
                'email',
                'employment_status',
                'hire_date'
            ]
        ];

        if (!isset($allowed[$type])) {
            fail('Unsupported record type.');
        }

        $permissionMap = [
            'campuses' => 'campuses.manage',
            'departments' => 'departments.manage',
            'locations' => 'locations.manage',
            'employees' => 'employees.manage',
            'categories' => 'categories.manage',
            'suppliers' => 'suppliers.manage'
        ];

        require_permission($permissionMap[$type]);

        $columns = $allowed[$type];
        $values = [];

        foreach ($columns as $column) {

            $value = post($column);

            if ($column === 'employment_status' && $value === '') {
                $value = 'active';
            }

            $values[] = $value === '' ? null : $value;
        }

        if (
            $type === 'employees' &&
            idval('campus_id') &&
            idval('department_id')
        ) {

            $stmt = db()->prepare(
                'SELECT campus_id FROM departments WHERE department_id = ?'
            );

            $stmt->execute([idval('department_id')]);

            if ((int) $stmt->fetchColumn() !== idval('campus_id')) {
                fail('The selected department does not belong to the selected campus.');
            }
        }

        $primaryKeys = [
            'campuses' => 'campus_id',
            'departments' => 'department_id',
            'locations' => 'location_id',
            'categories' => 'category_id',
            'suppliers' => 'supplier_id',
            'employees' => 'employee_id'
        ];

        if ($id) {

            $sets = implode(',', array_map(
                fn($column) => "$column = ?",
                $columns
            ));

            $values[] = $id;

            db()->prepare(
                "UPDATE $type SET $sets WHERE {$primaryKeys[$type]} = ?"
            )->execute($values);

        } else {

            $marks = implode(',', array_fill(0, count($columns), '?'));

            db()->prepare(
                "INSERT INTO $type (" . implode(',', $columns) . ")
                 VALUES ($marks)"
            )->execute($values);
        }

        log_activity(
            $id ? 'update' : 'create',
            'structure',
            $type,
            $id ?: null,
            'Reference record saved'
        );

        done('Record saved.');
    }


    /*
    |--------------------------------------------------------------------------
    | TOGGLE USER STATUS
    |--------------------------------------------------------------------------
    */

    if ($action === 'toggle_user') {

        require_permission('users.update');

        $id = idval('user_id');
        $status = post('user_status');

        if ($id === (int) $_SESSION['user_id']) {
            fail('You cannot deactivate your own account.');
        }

        if (!in_array($status, ['active', 'inactive', 'suspended'], true)) {
            fail('Invalid status.');
        }

        db()->prepare(
            'UPDATE users SET user_status = ? WHERE user_id = ?'
        )->execute([$status, $id]);

        done('User status updated.');
    }


    /*
    |--------------------------------------------------------------------------
    | CREATE USER
    |--------------------------------------------------------------------------
    */

    if ($action === 'create_user') {

        require_permission('users.create');

        $role = idval('role_id');
        $password = (string) ($_POST['password'] ?? '');

        if (strlen($password) < 10) {
            fail('Password must be at least 10 characters.');
        }

        db()->prepare(
            "INSERT INTO users (
                role_id,
                first_name,
                last_name,
                username,
                email,
                phone,
                password_hash,
                user_status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')"
        )->execute([
            $role,
            post('first_name'),
            post('last_name'),
            post('username'),
            post('email') ?: null,
            post('phone') ?: null,
            password_hash($password, PASSWORD_DEFAULT)
        ]);

        done('User account created.');
    }


    /*
    |--------------------------------------------------------------------------
    | SAVE SYSTEM SETTING
    |--------------------------------------------------------------------------
    */

    if ($action === 'save_setting') {

        require_permission('settings.manage');

        $key = post('setting_key');
        $value = post('setting_value');

        db()->prepare(
            "INSERT INTO system_settings (
                setting_key,
                setting_value,
                setting_group,
                description,
                updated_by
            ) VALUES (?, ?, 'general', 'Updated from administration', ?)
            ON DUPLICATE KEY UPDATE
                setting_value = VALUES(setting_value),
                updated_by = VALUES(updated_by)"
        )->execute([
            $key,
            $value,
            $_SESSION['user_id']
        ]);

        done('Setting saved.');
    }


    /*
    |--------------------------------------------------------------------------
    | UNKNOWN ACTION
    |--------------------------------------------------------------------------
    */

    fail('Unknown action.');

} catch (PDOException $ex) {

    if (db()->inTransaction()) {
        db()->rollBack();
    }

    error_log($ex->getMessage());

    fail('The change could not be saved. Check required fields and make sure referenced records exist.');

} catch (Throwable $ex) {

    if (db()->inTransaction()) {
        db()->rollBack();
    }

    error_log($ex->getMessage());

    fail('An unexpected error occurred. Please try again.');
}