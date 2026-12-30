<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('JUMAS_SESSION');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
    session_start();
}
date_default_timezone_set('Africa/Mogadishu');
const SESSION_TIMEOUT = 300;

function redirect(string $url): never { header('Location: ' . $url); exit; }
function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function is_logged_in(): bool {
    if (empty($_SESSION['user_id'])) return false;
    if (!empty($_SESSION['last_activity']) && time() - (int)$_SESSION['last_activity'] > SESSION_TIMEOUT) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
        }
        session_destroy();
        if (basename($_SERVER['PHP_SELF']) !== 'login.php') {
            session_start(); $_SESSION['notice'] = 'Your session expired. Please sign in again.';
        }
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}
function current_user(): array { return $_SESSION['user'] ?? []; }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['_csrf'] ?? '')) {
        http_response_code(419); exit('Invalid request token. Refresh and try again.');
    }
}
function flash(string $message, string $type='success'): void { $_SESSION['flash'] = ['message'=>$message,'type'=>$type]; }
function get_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function log_activity(string $action, string $module, ?string $recordType=null, ?int $recordId=null, string $description=''): void {
    try {
        $st = db()->prepare('INSERT INTO activity_logs (user_id,campus_id,action,module_name,record_type,record_id,description,ip_address,user_agent) VALUES (?,?,?,?,?,?,?,?,?)');
        $st->execute([current_user()['user_id'] ?? null, $_SESSION['campus_id'] ?? null, $action, $module, $recordType, $recordId, $description, $_SERVER['REMOTE_ADDR'] ?? null, substr($_SERVER['HTTP_USER_AGENT'] ?? '',0,255)]);
    } catch (Throwable $ex) { error_log($ex->getMessage()); }
}
function can(string $permission): bool {
    $role = current_user()['role_key'] ?? '';
    if ($role === 'super_admin') return true;
    $map = [
        'asset_manager'=>['dashboard.view','assets.view','assets.create','assets.update','assets.delete','assignments.manage','transfers.manage','maintenance.view','maintenance.manage','reports.view','reports.export','employees.manage','categories.manage','suppliers.manage'],
        'campus_manager'=>['dashboard.view','assets.view','assets.create','assets.update','assignments.manage','transfers.manage','maintenance.view','maintenance.manage','reports.view','reports.export','employees.manage','departments.manage','locations.manage','categories.manage','suppliers.manage','users.view'],
        'department_head'=>['dashboard.view','assets.view','assignments.manage','transfers.manage','maintenance.view','reports.view'],
        'staff'=>['dashboard.view','assets.view'],
        'technician'=>['dashboard.view','assets.view','maintenance.view','maintenance.manage']
    ];
    return in_array($permission, $map[$role] ?? [], true);
}
function require_permission(string $permission): void {
    if (!can($permission)) { http_response_code(403); exit('You do not have permission to access this action.'); }
}
function scalar(string $sql, array $params=[]): int|float {
    $st=db()->prepare($sql); $st->execute($params); return $st->fetchColumn() ?: 0;
}
function rows(string $sql, array $params=[]): array {
    $st=db()->prepare($sql); $st->execute($params); return $st->fetchAll();
}
function post(string $key, string $default=''): string { return trim((string)($_POST[$key] ?? $default)); }
verify_csrf();
