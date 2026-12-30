
<?php

$user = current_user();
$flash = get_flash();
$campuses = rows("SELECT campus_id, campus_name FROM campuses WHERE status = 'active' ORDER BY campus_name");

$campusId = (int) ($_GET['campus'] ?? $_SESSION['campus_id'] ?? 0);

if ($campusId > 0) {
    $_SESSION['campus_id'] = $campusId;
}

$campusName = 'All campuses';

foreach ($campuses as $campus) {
    if ((int) $campus['campus_id'] === $campusId) {
        $campusName = $campus['campus_name'];
        break;
    }
}

$pages = [
    'dashboard' => 'Dashboard',
    'assets' => 'Assets',
    'operations' => 'Asset Operations',
    'structure' => 'University Structure',
    'reports' => 'Reports',
    'administration' => 'Administration'
];

$structureLabels = [
    'campuses' => 'Campuses',
    'departments' => 'Departments',
    'locations' => 'Locations',
    'employees' => 'Employees',
    'categories' => 'Categories',
    'suppliers' => 'Suppliers'
];

$operationLabels = [
    'assignments' => 'Assignments',
    'transfers' => 'Transfers',
    'maintenance' => 'Maintenance'
];

$activeTab = $_GET['tab'] ?? '';

if ($page === 'structure') {
    $activeTab = $activeTab ?: 'campuses';
    $pages[$page] = $structureLabels[$activeTab] ?? 'University Structure';
}

if ($page === 'operations') {
    $activeTab = $activeTab ?: 'assignments';
    $pages[$page] = $operationLabels[$activeTab] ?? 'Asset Operations';
}

$descriptions = [
    'dashboard' => 'A clear overview of assets across your authorized university campuses.',
    'assets' => 'Register, locate and maintain the university asset inventory.',
    'operations' => 'Manage asset assignments, transfers and maintenance in one workspace.',
    'structure' => 'Manage university reference records and organizational structure.',
    'reports' => 'Review inventory performance and operational activity.',
    'administration' => 'Manage user access, roles and essential system settings.'
];
?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($pages[$page]) ?> | JUMAS</title>

    <link rel="stylesheet" href="assets/css/app.css">
    <script defer src="assets/js/app.js"></script>

    <style>
        /* SIDEBAR LAYOUT */

        .sidebar {
            height: 100vh;
            height: 100dvh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .brand {
            flex-shrink: 0;
        }

        .side-nav {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: rgba(255,255,255,.25) transparent;
            overscroll-behavior: contain;
        }

        .side-nav::-webkit-scrollbar {
            width: 5px;
        }

        .side-nav::-webkit-scrollbar-track {
            background: transparent;
        }

        .side-nav::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,.25);
            border-radius: 10px;
        }

        .side-nav::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,.45);
        }

        .sidebar-bottom {
            flex-shrink: 0;
        }


        /* CONSISTENT SIDEBAR TYPOGRAPHY */

        .side-nav,
        .side-nav a,
        .nav-group-label,
        .nav-accordion-toggle,
        .nav-submenu a {
            font-family: inherit;
        }

        .side-nav > a {
            font-size: 14px;
            font-weight: 600;
            line-height: 1.5;
        }

        .nav-group-label {
            font-size: 14px;
            font-weight: 600;
            line-height: 1.5;
            letter-spacing: 0;
        }

        .nav-accordion-toggle {
            font-size: 14px;
            font-weight: 600;
            line-height: 1.5;
        }

        .nav-submenu a {
            font-size: 13px;
            font-weight: 500;
            line-height: 1.5;
        }


        /* NAVIGATION ACCORDION */

        .nav-accordion {
            width: 100%;
        }

        .nav-accordion-toggle {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            padding: 12px 14px;
            border: 0;
            outline: none;
            box-shadow: none;
            border-radius: 8px;
            background: transparent;
            color: inherit;
            text-align: left;
            cursor: pointer;
            list-style: none;
            transition: background .2s ease;
        }

        .nav-accordion-toggle::-webkit-details-marker {
            display: none;
        }

        .nav-accordion-toggle::marker {
            content: "";
        }

        .nav-accordion-toggle:hover,
        .nav-accordion-toggle.active {
            background: rgba(255,255,255,.07);
        }


        /* CHEVRON ICON */

        .nav-chevron {
            margin-left: auto;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border-radius: 6px;
            font-size: 0;
            transition:
                transform .25s ease,
                background .2s ease;
        }

        .nav-chevron::before {
            content: "";
            width: 7px;
            height: 7px;
            border-right: 1.7px solid currentColor;
            border-bottom: 1.7px solid currentColor;
            transform: rotate(45deg);
            margin-top: -4px;
        }

        .nav-accordion[open] .nav-chevron {
            transform: rotate(180deg);
        }

        .nav-accordion-toggle:hover .nav-chevron {
            background: rgba(255,255,255,.10);
        }


        /* SUBMENU */

        .nav-submenu {
            display: flex;
            flex-direction: column;
            gap: 3px;
            margin-top: 4px;
            padding-left: 25px;
        }

        .nav-submenu a {
            display: flex;
            align-items: center;
            padding: 10px 14px;
            border-radius: 7px;
            color: inherit;
            text-decoration: none;
            transition: background .2s ease;
        }

        .nav-submenu a:hover,
        .nav-submenu a.active {
            background: rgba(255,255,255,.09);
        }

        .nav-submenu a.active {
            font-weight: 600;
        }


        /* RESPONSIVE SIDEBAR */

        @media (max-height: 600px) {
            .side-nav > a,
            .nav-accordion-toggle {
                padding-top: 9px;
                padding-bottom: 9px;
            }

            .nav-submenu a {
                padding-top: 8px;
                padding-bottom: 8px;
            }
        }
    </style>
</head>

<body>

<div class="app-shell">

    <aside class="sidebar" id="sidebar">

        <a class="brand" href="index.php">
            <span class="brand-mark">J</span>
            <span>
                <b>JUMAS</b>
                <small>Asset Management System</small>
            </span>
        </a>

        <nav class="side-nav">

            <a class="<?= $page === 'dashboard' ? 'active' : '' ?>"
               href="index.php?page=dashboard">
                <span class="nav-icon">▦</span>
                <span>Dashboard</span>
            </a>

            <a class="<?= $page === 'assets' ? 'active' : '' ?>"
               href="index.php?page=assets">
                <span class="nav-icon">▣</span>
                <span>Assets</span>
            </a>

            <div class="nav-group-label">ASSET OPERATIONS</div>

            <?php foreach ($operationLabels as $tab => $label): ?>

                <a class="<?= $page === 'operations' && $activeTab === $tab ? 'active' : '' ?>"
                   href="index.php?page=operations&tab=<?= e($tab) ?>">

                    <span class="nav-icon"><?= [
                        'assignments' => '▤',
                        'transfers' => '⇄',
                        'maintenance' => '⚒'
                    ][$tab] ?></span>

                    <span><?= e($label) ?></span>
                </a>

            <?php endforeach; ?>

            <details class="nav-accordion"
                <?= $page === 'structure' ? 'open' : '' ?>>

                <summary class="nav-accordion-toggle <?= $page === 'structure' ? 'active' : '' ?>">

                    <span class="nav-icon">⌂</span>

                    <span>University Structure</span>

                    <span class="nav-chevron" aria-hidden="true"></span>

                </summary>

                <div class="nav-submenu">

                    <?php foreach ($structureLabels as $tab => $label): ?>

                        <a class="<?= $page === 'structure' && $activeTab === $tab ? 'active' : '' ?>"
                           href="index.php?page=structure&tab=<?= e($tab) ?>">
                            <span><?= e($label) ?></span>
                        </a>

                    <?php endforeach; ?>

                </div>

            </details>

            <a class="<?= $page === 'reports' ? 'active' : '' ?>"
               href="index.php?page=reports">
                <span class="nav-icon">▥</span>
                <span>Reports</span>
            </a>

            <a class="<?= $page === 'administration' ? 'active' : '' ?>"
               href="index.php?page=administration">
                <span class="nav-icon">⚙</span>
                <span>Administration</span>
            </a>

        </nav>

        <div class="sidebar-bottom">
            <div class="university-mark">JUST</div>
            <small>Smart Assets.<br>Better University.</small>
        </div>

    </aside>


    <div class="main-area">

        <header class="topbar">

            <button class="icon-btn mobile-menu"
                    data-menu-toggle
                    aria-label="Toggle menu">☰</button>

            <div class="search-box">
                <span>⌕</span>
                <input id="globalSearch"
                       placeholder="Search this page..."
                       aria-label="Search this page">
            </div>

            <div class="top-actions">

                <form method="get" class="campus-form">

                    <input type="hidden"
                           name="page"
                           value="<?= e($page) ?>">

                    <?php if (isset($_GET['tab'])): ?>
                        <input type="hidden"
                               name="tab"
                               value="<?= e((string) $_GET['tab']) ?>">
                    <?php endif; ?>

                    <select name="campus" onchange="this.form.submit()">

                        <option value="0">All campuses</option>

                        <?php foreach ($campuses as $campus): ?>

                            <option
                                value="<?= (int) $campus['campus_id'] ?>"
                                <?= $campusId === (int) $campus['campus_id'] ? 'selected' : '' ?>>
                                <?= e($campus['campus_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </form>

                <span class="top-divider"></span>

                <div class="user-menu">

                    <span class="avatar">
                        <?= e(strtoupper(substr($user['first_name'] ?? 'U', 0, 1))) ?>
                    </span>

                    <span>
                        <b>
                            <?= e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?>
                        </b>
                        <small><?= e($user['role_name'] ?? 'User') ?></small>
                    </span>

                    <a class="logout-link"
                       href="includes/auth.php?logout=1"
                       title="Sign out">↗</a>

                </div>

            </div>

        </header>


        <main class="content">

            <div class="page-heading">

                <div>
                    <div class="eyebrow">JUMAS / UNIVERSITY ASSET MANAGEMENT</div>
                    <h1><?= e($pages[$page]) ?></h1>
                    <p><?= e($descriptions[$page]) ?></p>
                </div>

                <div class="page-context">
                    <span class="context-dot"></span>
                    <?= e($campusName) ?>
                </div>

            </div>

            <?php if ($flash): ?>
                <div class="alert <?= e($flash['type']) ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?php require __DIR__ . '/../pages/' . $page . '.php'; ?>

        </main>


        <footer class="footer">
            <span>© <?= date('Y') ?> JUMAS · University Asset Management System</span>
            <span>Secure internal system</span>
        </footer>

    </div>

</div>

</body>
</html>
