-- ============================================================
-- JUMAS DATABASE
-- Jamhuriya University Management & Asset System
-- MySQL 8+ / MariaDB 10.4+
-- Generated: 2026-12-24
--
-- IMPORTANT:
-- 1. This script creates the database and all core tables.
-- 2. It does NOT insert fictional campuses, departments, assets,
--    employees, or users.
-- 3. Create the first Super Admin through a PHP setup script using
--    password_hash(). Never store a plain-text password.
-- ============================================================

CREATE DATABASE IF NOT EXISTS jumas_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE jumas_db;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Drop tables in dependency-safe order so this file can be re-run.
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS system_settings;
DROP TABLE IF EXISTS remember_tokens;
DROP TABLE IF EXISTS maintenance_records;
DROP TABLE IF EXISTS asset_transfers;
DROP TABLE IF EXISTS asset_assignments;
DROP TABLE IF EXISTS assets;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS locations;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS employees;
DROP TABLE IF EXISTS user_campuses;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS permissions;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS campuses;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- 1. UNIVERSITY STRUCTURE
-- ============================================================

CREATE TABLE campuses (
    campus_id       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campus_code     VARCHAR(30) NOT NULL UNIQUE,
    campus_name     VARCHAR(150) NOT NULL,
    address         VARCHAR(255) NULL,
    city            VARCHAR(100) NULL,
    phone           VARCHAR(30) NULL,
    email           VARCHAR(150) NULL,
    status          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE departments (
    department_id   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campus_id       BIGINT UNSIGNED NOT NULL,
    department_code VARCHAR(30) NOT NULL,
    department_name VARCHAR(150) NOT NULL,
    description     TEXT NULL,
    status          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_departments_campus
      FOREIGN KEY (campus_id) REFERENCES campuses(campus_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    UNIQUE KEY uq_department_campus_code (campus_id, department_code),
    UNIQUE KEY uq_department_campus_name (campus_id, department_name),
    KEY idx_departments_status (status)
) ENGINE=InnoDB;

CREATE TABLE locations (
    location_id     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campus_id       BIGINT UNSIGNED NOT NULL,
    department_id   BIGINT UNSIGNED NULL,
    building_name   VARCHAR(150) NOT NULL,
    floor_name      VARCHAR(80) NULL,
    room_code       VARCHAR(50) NULL,
    location_name   VARCHAR(150) NULL,
    description     TEXT NULL,
    status          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_locations_campus
      FOREIGN KEY (campus_id) REFERENCES campuses(campus_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_locations_department
      FOREIGN KEY (department_id) REFERENCES departments(department_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_locations_campus (campus_id),
    KEY idx_locations_department (department_id),
    KEY idx_locations_building_room (building_name, room_code)
) ENGINE=InnoDB;

-- ============================================================
-- 2. ROLES, PERMISSIONS AND USERS
-- ============================================================

CREATE TABLE roles (
    role_id         SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_key        VARCHAR(50) NOT NULL UNIQUE,
    role_name       VARCHAR(100) NOT NULL,
    description     VARCHAR(255) NULL,
    is_system_role  TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE permissions (
    permission_id   SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    permission_key  VARCHAR(100) NOT NULL UNIQUE,
    permission_name VARCHAR(150) NOT NULL,
    module_name     VARCHAR(80) NOT NULL,
    description     VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE role_permissions (
    role_id         SMALLINT UNSIGNED NOT NULL,
    permission_id   SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    CONSTRAINT fk_role_permissions_role
      FOREIGN KEY (role_id) REFERENCES roles(role_id)
      ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_role_permissions_permission
      FOREIGN KEY (permission_id) REFERENCES permissions(permission_id)
      ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE users (
    user_id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id          SMALLINT UNSIGNED NOT NULL,
    first_name       VARCHAR(100) NOT NULL,
    last_name        VARCHAR(100) NOT NULL,
    sex              ENUM('male','female','other','prefer_not_to_say') NULL,
    username         VARCHAR(60) NOT NULL UNIQUE,
    password_hash    VARCHAR(255) NOT NULL,
    phone            VARCHAR(30) NULL,
    email            VARCHAR(150) NULL UNIQUE,
    profile_picture  VARCHAR(255) NULL,
    user_status      ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    last_login_at    DATETIME NULL,
    password_changed_at DATETIME NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role
      FOREIGN KEY (role_id) REFERENCES roles(role_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_users_status (user_status),
    KEY idx_users_role_status (role_id, user_status)
) ENGINE=InnoDB;

-- A user can be authorized for one or more campuses.
-- Super Admin access to all campuses is enforced by application authorization.
CREATE TABLE user_campuses (
    user_id          BIGINT UNSIGNED NOT NULL,
    campus_id        BIGINT UNSIGNED NOT NULL,
    assigned_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, campus_id),
    CONSTRAINT fk_user_campuses_user
      FOREIGN KEY (user_id) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_user_campuses_campus
      FOREIGN KEY (campus_id) REFERENCES campuses(campus_id)
      ON UPDATE CASCADE ON DELETE CASCADE,
    KEY idx_user_campuses_campus (campus_id)
) ENGINE=InnoDB;

-- Remember-me tokens are stored as hashes, never as raw cookie values.
CREATE TABLE remember_tokens (
    token_id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          BIGINT UNSIGNED NOT NULL,
    selector         CHAR(24) NOT NULL UNIQUE,
    token_hash       CHAR(64) NOT NULL,
    expires_at       DATETIME NOT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_remember_tokens_user
      FOREIGN KEY (user_id) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE CASCADE,
    KEY idx_remember_tokens_expiry (expires_at)
) ENGINE=InnoDB;

-- ============================================================
-- 3. EMPLOYEES
-- ============================================================

CREATE TABLE employees (
    employee_id      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campus_id        BIGINT UNSIGNED NOT NULL,
    department_id    BIGINT UNSIGNED NULL,
    user_id          BIGINT UNSIGNED NULL,
    employee_number  VARCHAR(50) NOT NULL,
    first_name       VARCHAR(100) NOT NULL,
    last_name        VARCHAR(100) NOT NULL,
    sex              ENUM('male','female','other','prefer_not_to_say') NULL,
    job_title        VARCHAR(120) NULL,
    phone            VARCHAR(30) NULL,
    email            VARCHAR(150) NULL,
    employment_status ENUM('active','inactive','on_leave','terminated') NOT NULL DEFAULT 'active',
    hire_date        DATE NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_employees_campus
      FOREIGN KEY (campus_id) REFERENCES campuses(campus_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_employees_department
      FOREIGN KEY (department_id) REFERENCES departments(department_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_employees_user
      FOREIGN KEY (user_id) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    UNIQUE KEY uq_employee_campus_number (campus_id, employee_number),
    UNIQUE KEY uq_employee_user (user_id),
    KEY idx_employees_name (last_name, first_name),
    KEY idx_employees_department (department_id),
    KEY idx_employees_status (employment_status)
) ENGINE=InnoDB;

-- ============================================================
-- 4. ASSET CLASSIFICATION AND SUPPLIERS
-- ============================================================

CREATE TABLE categories (
    category_id      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_category_id BIGINT UNSIGNED NULL,
    category_code    VARCHAR(40) NOT NULL UNIQUE,
    category_name    VARCHAR(120) NOT NULL,
    description      TEXT NULL,
    status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_categories_parent
      FOREIGN KEY (parent_category_id) REFERENCES categories(category_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_categories_status (status)
) ENGINE=InnoDB;

CREATE TABLE suppliers (
    supplier_id      BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    supplier_name    VARCHAR(180) NOT NULL,
    contact_person   VARCHAR(120) NULL,
    phone            VARCHAR(30) NULL,
    email            VARCHAR(150) NULL,
    address          VARCHAR(255) NULL,
    notes            TEXT NULL,
    status           ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_suppliers_name (supplier_name),
    KEY idx_suppliers_status (status)
) ENGINE=InnoDB;

-- ============================================================
-- 5. ASSETS
-- ============================================================

CREATE TABLE assets (
    asset_id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campus_id         BIGINT UNSIGNED NOT NULL,
    department_id     BIGINT UNSIGNED NULL,
    location_id       BIGINT UNSIGNED NULL,
    category_id       BIGINT UNSIGNED NOT NULL,
    supplier_id       BIGINT UNSIGNED NULL,
    asset_code        VARCHAR(70) NOT NULL UNIQUE,
    asset_name        VARCHAR(180) NOT NULL,
    description       TEXT NULL,
    brand             VARCHAR(100) NULL,
    model             VARCHAR(100) NULL,
    serial_number     VARCHAR(120) NULL,
    purchase_date     DATE NULL,
    purchase_cost     DECIMAL(14,2) NULL,
    currency_code     CHAR(3) NOT NULL DEFAULT 'USD',
    warranty_until    DATE NULL,
    asset_condition   ENUM('new','good','fair','poor','damaged') NOT NULL DEFAULT 'good',
    asset_status      ENUM('available','assigned','under_maintenance','retired','lost','disposed') NOT NULL DEFAULT 'available',
    image_path        VARCHAR(255) NULL,
    created_by        BIGINT UNSIGNED NULL,
    updated_by        BIGINT UNSIGNED NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_assets_campus
      FOREIGN KEY (campus_id) REFERENCES campuses(campus_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_assets_department
      FOREIGN KEY (department_id) REFERENCES departments(department_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_assets_location
      FOREIGN KEY (location_id) REFERENCES locations(location_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_assets_category
      FOREIGN KEY (category_id) REFERENCES categories(category_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_assets_supplier
      FOREIGN KEY (supplier_id) REFERENCES suppliers(supplier_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_assets_created_by
      FOREIGN KEY (created_by) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_assets_updated_by
      FOREIGN KEY (updated_by) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    UNIQUE KEY uq_assets_serial (serial_number),
    KEY idx_assets_campus_status (campus_id, asset_status),
    KEY idx_assets_department (department_id),
    KEY idx_assets_category (category_id),
    KEY idx_assets_location (location_id),
    KEY idx_assets_name (asset_name),
    KEY idx_assets_purchase_date (purchase_date)
) ENGINE=InnoDB;

-- ============================================================
-- 6. ASSET ASSIGNMENTS
-- ============================================================

CREATE TABLE asset_assignments (
    assignment_id    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_id         BIGINT UNSIGNED NOT NULL,
    employee_id      BIGINT UNSIGNED NOT NULL,
    assigned_by      BIGINT UNSIGNED NOT NULL,
    assigned_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expected_return_date DATE NULL,
    returned_at      DATETIME NULL,
    assignment_notes TEXT NULL,
    return_condition ENUM('new','good','fair','poor','damaged') NULL,
    assignment_status ENUM('active','returned','cancelled') NOT NULL DEFAULT 'active',
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_assignments_asset
      FOREIGN KEY (asset_id) REFERENCES assets(asset_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_assignments_employee
      FOREIGN KEY (employee_id) REFERENCES employees(employee_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_assignments_user
      FOREIGN KEY (assigned_by) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_assignments_asset_status (asset_id, assignment_status),
    KEY idx_assignments_employee (employee_id),
    KEY idx_assignments_date (assigned_at)
) ENGINE=InnoDB;

-- ============================================================
-- 7. ASSET TRANSFERS
-- ============================================================

CREATE TABLE asset_transfers (
    transfer_id       BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_id          BIGINT UNSIGNED NOT NULL,
    from_campus_id    BIGINT UNSIGNED NOT NULL,
    to_campus_id      BIGINT UNSIGNED NOT NULL,
    from_department_id BIGINT UNSIGNED NULL,
    to_department_id  BIGINT UNSIGNED NULL,
    from_location_id  BIGINT UNSIGNED NULL,
    to_location_id    BIGINT UNSIGNED NULL,
    requested_by      BIGINT UNSIGNED NOT NULL,
    approved_by       BIGINT UNSIGNED NULL,
    transfer_date     DATETIME NULL,
    reason            TEXT NOT NULL,
    transfer_status   ENUM('pending','approved','rejected','completed','cancelled') NOT NULL DEFAULT 'pending',
    approval_notes    TEXT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_transfers_asset
      FOREIGN KEY (asset_id) REFERENCES assets(asset_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_transfers_from_campus
      FOREIGN KEY (from_campus_id) REFERENCES campuses(campus_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_transfers_to_campus
      FOREIGN KEY (to_campus_id) REFERENCES campuses(campus_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_transfers_from_department
      FOREIGN KEY (from_department_id) REFERENCES departments(department_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_transfers_to_department
      FOREIGN KEY (to_department_id) REFERENCES departments(department_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_transfers_from_location
      FOREIGN KEY (from_location_id) REFERENCES locations(location_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_transfers_to_location
      FOREIGN KEY (to_location_id) REFERENCES locations(location_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_transfers_requested_by
      FOREIGN KEY (requested_by) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_transfers_approved_by
      FOREIGN KEY (approved_by) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_transfers_asset_status (asset_id, transfer_status),
    KEY idx_transfers_date (created_at)
) ENGINE=InnoDB;

-- ============================================================
-- 8. MAINTENANCE
-- ============================================================

CREATE TABLE maintenance_records (
    maintenance_id    BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    asset_id          BIGINT UNSIGNED NOT NULL,
    reported_by       BIGINT UNSIGNED NOT NULL,
    assigned_technician_id BIGINT UNSIGNED NULL,
    maintenance_type  ENUM('preventive','corrective','inspection','other') NOT NULL DEFAULT 'corrective',
    problem_description TEXT NOT NULL,
    work_performed    TEXT NULL,
    maintenance_status ENUM('reported','scheduled','in_progress','completed','cancelled') NOT NULL DEFAULT 'reported',
    priority          ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
    reported_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    scheduled_date    DATE NULL,
    started_at        DATETIME NULL,
    completed_at      DATETIME NULL,
    cost              DECIMAL(14,2) NULL,
    currency_code     CHAR(3) NOT NULL DEFAULT 'USD',
    next_service_date DATE NULL,
    notes             TEXT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_maintenance_asset
      FOREIGN KEY (asset_id) REFERENCES assets(asset_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_maintenance_reporter
      FOREIGN KEY (reported_by) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_maintenance_technician
      FOREIGN KEY (assigned_technician_id) REFERENCES employees(employee_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_maintenance_asset_status (asset_id, maintenance_status),
    KEY idx_maintenance_priority (priority),
    KEY idx_maintenance_reported (reported_at),
    KEY idx_maintenance_next_service (next_service_date)
) ENGINE=InnoDB;

-- ============================================================
-- 9. AUDIT LOGS AND SETTINGS
-- ============================================================

CREATE TABLE activity_logs (
    log_id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id           BIGINT UNSIGNED NULL,
    campus_id         BIGINT UNSIGNED NULL,
    action            VARCHAR(100) NOT NULL,
    module_name       VARCHAR(100) NOT NULL,
    record_type       VARCHAR(100) NULL,
    record_id         BIGINT UNSIGNED NULL,
    description       TEXT NULL,
    ip_address        VARCHAR(45) NULL,
    user_agent        VARCHAR(255) NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_activity_user
      FOREIGN KEY (user_id) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_activity_campus
      FOREIGN KEY (campus_id) REFERENCES campuses(campus_id)
      ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_activity_user_date (user_id, created_at),
    KEY idx_activity_module_date (module_name, created_at),
    KEY idx_activity_record (record_type, record_id)
) ENGINE=InnoDB;

CREATE TABLE system_settings (
    setting_id        BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    setting_key       VARCHAR(100) NOT NULL UNIQUE,
    setting_value     TEXT NULL,
    setting_group     VARCHAR(80) NOT NULL DEFAULT 'general',
    description       VARCHAR(255) NULL,
    updated_by        BIGINT UNSIGNED NULL,
    updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_settings_updated_by
      FOREIGN KEY (updated_by) REFERENCES users(user_id)
      ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 10. INITIAL ROLES
-- ============================================================

INSERT INTO roles (role_key, role_name, description) VALUES
('super_admin', 'Super Administrator', 'System-wide administration across all campuses'),
('asset_manager', 'Asset Manager', 'Manages assets within authorized campus scope'),
('campus_manager', 'Campus Manager', 'Manages operations for assigned campus'),
('department_head', 'Department Head', 'Views and manages permitted department assets'),
('staff', 'Staff', 'Views assets assigned to the employee'),
('technician', 'Technician', 'Handles asset maintenance tasks');

-- ============================================================
-- 11. INITIAL PERMISSIONS
-- ============================================================

INSERT INTO permissions (permission_key, permission_name, module_name, description) VALUES
('dashboard.view', 'View Dashboard', 'dashboard', 'Access dashboard summaries'),
('users.view', 'View Users', 'users', 'View user accounts'),
('users.create', 'Create Users', 'users', 'Create user accounts'),
('users.update', 'Update Users', 'users', 'Update user accounts'),
('users.delete', 'Delete Users', 'users', 'Deactivate or delete user accounts'),
('campuses.manage', 'Manage Campuses', 'campuses', 'Manage university campuses'),
('departments.manage', 'Manage Departments', 'departments', 'Manage departments'),
('locations.manage', 'Manage Locations', 'locations', 'Manage buildings and rooms'),
('employees.manage', 'Manage Employees', 'employees', 'Manage employee records'),
('categories.manage', 'Manage Categories', 'categories', 'Manage asset categories'),
('suppliers.manage', 'Manage Suppliers', 'suppliers', 'Manage suppliers'),
('assets.view', 'View Assets', 'assets', 'View authorized asset records'),
('assets.create', 'Create Assets', 'assets', 'Register new assets'),
('assets.update', 'Update Assets', 'assets', 'Update asset records'),
('assets.delete', 'Delete Assets', 'assets', 'Delete eligible asset records'),
('assignments.manage', 'Manage Assignments', 'assignments', 'Assign and return assets'),
('transfers.manage', 'Manage Transfers', 'transfers', 'Request, approve and complete transfers'),
('maintenance.view', 'View Maintenance', 'maintenance', 'View maintenance records'),
('maintenance.manage', 'Manage Maintenance', 'maintenance', 'Create and update maintenance records'),
('reports.view', 'View Reports', 'reports', 'View asset reports and analytics'),
('reports.export', 'Export Reports', 'reports', 'Export authorized reports'),
('activity_logs.view', 'View Activity Logs', 'activity_logs', 'View audit history'),
('settings.manage', 'Manage Settings', 'settings', 'Manage system settings');

-- Super Admin receives every permission.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
CROSS JOIN permissions p
WHERE r.role_key = 'super_admin';

-- Asset Manager: asset operations and related reference data.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_key IN (
    'dashboard.view','employees.manage','categories.manage','suppliers.manage',
    'assets.view','assets.create','assets.update','assets.delete',
    'assignments.manage','transfers.manage','maintenance.view','maintenance.manage',
    'reports.view','reports.export'
)
WHERE r.role_key = 'asset_manager';

-- Campus Manager: campus-level operations. Actual campus scope is enforced
-- using user_campuses in the PHP authorization layer.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_key IN (
    'dashboard.view','users.view','employees.manage','departments.manage',
    'locations.manage','categories.manage','suppliers.manage',
    'assets.view','assets.create','assets.update',
    'assignments.manage','transfers.manage','maintenance.view','maintenance.manage',
    'reports.view','reports.export'
)
WHERE r.role_key = 'campus_manager';

-- Department Head: view department assets and request operational actions.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_key IN (
    'dashboard.view','assets.view','assignments.manage',
    'transfers.manage','maintenance.view','reports.view'
)
WHERE r.role_key = 'department_head';

-- Staff: dashboard and own assigned asset visibility.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_key IN (
    'dashboard.view','assets.view','maintenance.view'
)
WHERE r.role_key = 'staff';

-- Technician: maintenance work and asset visibility.
INSERT INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.permission_id
FROM roles r
JOIN permissions p ON p.permission_key IN (
    'dashboard.view','assets.view','maintenance.view','maintenance.manage'
)
WHERE r.role_key = 'technician';

-- Default system settings. Session inactivity timeout is 5 minutes,
-- as required by the coursework brief.
INSERT INTO system_settings (setting_key, setting_value, setting_group, description) VALUES
('system_name', 'JUMAS', 'general', 'Application name'),
('institution_name', 'Jamhuriya University of Science & Technology', 'general', 'Institution name'),
('session_timeout_minutes', '5', 'security', 'Session inactivity timeout in minutes'),
('default_currency', 'USD', 'general', 'Default currency for asset costs'),
('allow_public_registration', '0', 'security', 'Public self-registration is disabled');

-- ============================================================
-- END OF JUMAS DATABASE
--
-- APPLICATION RULES TO IMPLEMENT IN PHP:
-- 1. Use password_hash() and password_verify() for user passwords.
-- 2. Use PDO prepared statements for every query with user input.
-- 3. Validate role permissions AND campus/department scope server-side.
-- 4. Enforce only one active assignment per asset in a transaction.
-- 5. On assignment return, update assignment_status and asset_status.
-- 6. On completed transfer, update the asset's campus/department/location.
-- 7. On maintenance completion, update asset condition/status as appropriate.
-- 8. Never hard-delete assets with assignment, transfer or maintenance history;
--    use retired/disposed statuses instead.
-- 9. Validate campus consistency between departments, locations and assets
--    in PHP before INSERT/UPDATE.
-- 10. Store uploaded image paths, not image binaries, in the database.
-- ============================================================
