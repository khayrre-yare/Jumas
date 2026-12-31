# JUMAS - University Asset Management System

#gruop members:
1.Daahir xasan jaamac ID c1231136
 2.Muad Ahmed Mohamed Id: C1231097
2.Maxamed Ali Omar Id: c 1231076
 3.Safia Abdirahman Ahmed C1231030
 4.saddam husseain mohamed: Id c1231038

JUMAS is a private PHP and MySQL application for managing university assets across campuses. It uses the existing `jumas_db` database and the agreed six-section interface.

## Requirements
- XAMPP with PHP 8.1+ and MariaDB/MySQL
- Existing database: `jumas_db`
- PHP PDO MySQL extension enabled

## Installation
1. Extract the `JUMAS` folder into `C:\xampp\htdocs\`.
2. Confirm Apache and MySQL are running in XAMPP.
3. Open `config/database.php` and confirm host, database, username and password.
4. Do **not** import the database SQL again if `jumas_db` already exists and contains your tables. The original SQL script drops and recreates tables.
5. Open `http://localhost/JUMAS/setup.php`.
6. Create the first Super Admin using a strong password (minimum 10 characters).
7. Sign in at `http://localhost/JUMAS/login.php`.
8. After successful setup, delete or rename `setup.php`.

## Six main sections
1. Dashboard
2. Assets
3. Asset Operations (Assignments, Transfers, Maintenance)
4. University Structure (Campuses, Departments, Locations, Employees, Categories, Suppliers)
5. Reports
6. Administration (Users, Roles & Access, Settings)

The JUMAS brand uses the agreed palette:
- Primary Blue: `#263B91`
- Secondary Green: `#16834A`
- Accent Gold: `#D5AE35`

The compact J mark is a placeholder letterform direction, not the final custom J + asset-tag logo artwork. Replace `brand-mark` text with the final approved logo asset when it is supplied.

## Security notes
- Passwords are stored with `password_hash()` and checked with `password_verify()`.
- Mutating forms use CSRF tokens.
- SQL queries use PDO prepared statements.
- Session inactivity timeout is five minutes.
- Public registration is disabled. Users are created from Administration.
- Assets with assignment history are retired rather than hard-deleted.
- Campus and department authorization is role-aware, but this academic build still needs a full campus-scope audit before production deployment.

## Important implementation notes
- Campus and department selectors are provided for the core workflows. The administrator should verify that selected departments and locations belong to the selected campus.
- A first Super Admin must be created using the one-time setup page.
- The Remember Me token table is prepared in the database; login stores a hashed token, but automatic token-based restoration is not enabled in this build.
- The six main sections contain tabs/forms rather than separate navigation pages, keeping the interface compact.
- No fictional campuses, employees, assets, or users are inserted.

## Troubleshooting
- If you see a database connection error, verify MySQL is running and the credentials in `config/database.php` match your XAMPP setup.
- If a table is missing, compare your imported schema with `JUMAS_Complete_Database.sql`.
- PHP errors are written to the Apache/PHP error log. Do not display raw database errors to end users.


## UX navigation and separated screens

The application uses six primary navigation areas: Dashboard, Assets, Asset Operations, University Structure, Reports, and Administration. University Structure is a collapsible sidebar group containing Campuses, Departments, Locations, Employees, Categories, and Suppliers. Assignments, Transfers, and Maintenance are separate sidebar destinations.

List and data-entry screens are separated for Assets, all six University Structure records, Assignments, Transfers, Maintenance, and user creation. Use the Add/New action from each list to open its own form route.

## Local installation

1. Extract the `JUMAS` folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL in XAMPP.
3. Import `JUMAS_Complete_Database.sql` once into phpMyAdmin. It creates the `jumas_db` database. Do not import again over an existing database unless you have a verified backup.
4. Check `config/database.php` for your local MySQL credentials.
5. Open `http://localhost/JUMAS/setup.php` to create the first Super Admin, then sign in at `http://localhost/JUMAS/login.php`.
6. After setup, remove or restrict access to `setup.php` as a deployment hardening step.

The app uses PHP 8+, MySQL/MariaDB, PDO, server-side CSRF validation, role checks, and a five-minute inactivity timeout. The code has been checked with PHP CLI syntax validation. Database runtime, browser workflows, and XAMPP-specific behavior still require execution in the target local environment.
