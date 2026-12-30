<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $username = post('username');
    $password = (string)($_POST['password'] ?? '');
    $st = db()->prepare("SELECT u.*, r.role_key, r.role_name FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.username=? AND u.user_status='active' LIMIT 1");
    $st->execute([$username]); $user = $st->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['user'] = $user;
        $_SESSION['last_activity'] = time();
        $up=db()->prepare('UPDATE users SET last_login_at=NOW() WHERE user_id=?'); $up->execute([$user['user_id']]);
        log_activity('login','authentication','user',(int)$user['user_id'],'User signed in');
        if (!empty($_POST['remember'])) {
            $selector=bin2hex(random_bytes(12)); $validator=bin2hex(random_bytes(32));
            $ins=db()->prepare('INSERT INTO remember_tokens(user_id,selector,token_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(),INTERVAL 30 DAY))');
            $ins->execute([$user['user_id'],$selector,hash('sha256',$validator)]);
            setcookie('jumas_remember',$selector.':'.$validator,['expires'=>time()+2592000,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])]);
        }
        redirect('../index.php');
    }
    flash('Username or password is incorrect.','error');
    redirect('../login.php');
}
if (isset($_GET['logout'])) {
    if (!empty($_SESSION['user_id'])) log_activity('logout','authentication','user',(int)$_SESSION['user_id'],'User signed out');
    if (!empty($_COOKIE['jumas_remember'])) {
        $parts=explode(':',$_COOKIE['jumas_remember'],2);
        if (count($parts)===2) { $d=db()->prepare('DELETE FROM remember_tokens WHERE selector=?'); $d->execute([$parts[0]]); }
        setcookie('jumas_remember','',time()-3600,'/');
    }
    $_SESSION=[]; session_destroy(); redirect('../login.php');
}
