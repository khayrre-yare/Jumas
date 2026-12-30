<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if (!is_logged_in()) {
    redirect('login.php');
}
$page = $_GET['page'] ?? 'dashboard';
$allowed = ['dashboard','assets','operations','structure','reports','administration'];
if (!in_array($page, $allowed, true)) $page = 'dashboard';
require __DIR__ . '/includes/layout.php';
