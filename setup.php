<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
if ((int)scalar('SELECT COUNT(*) FROM users') > 0) { exit('Setup is already complete. Delete or rename setup.php for security. <a href="login.php">Sign in</a>'); }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $first=post('first_name'); $last=post('last_name'); $username=post('username'); $password=(string)($_POST['password']??'');
    if ($first===''||$last===''||$username===''||strlen($password)<10) $error='Complete all fields. Password must be at least 10 characters.';
    else {
        $role=db()->query("SELECT role_id FROM roles WHERE role_key='super_admin'")->fetchColumn();
        $st=db()->prepare("INSERT INTO users(role_id,first_name,last_name,username,password_hash,user_status,password_changed_at) VALUES(?,?,?,?,?,'active',NOW())");
        $st->execute([$role,$first,$last,$username,password_hash($password,PASSWORD_DEFAULT)]);
        flash('First administrator created. Sign in to continue.'); redirect('login.php');
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Initial Setup | JUMAS</title><link rel="stylesheet" href="assets/css/app.css"></head><body class="login-body"><main class="login-wrap setup-wrap"><section class="login-brand"><div class="brand-mark">J</div><div class="brand-name">JUMAS</div><p>Initial system setup</p></section><section class="login-panel"><div class="eyebrow">ONE-TIME SETUP</div><h1>Create Super Admin</h1><p class="muted">This creates the first administrator account in your existing database.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><form method="post" class="form-stack"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><label>First name<input name="first_name" required></label><label>Last name<input name="last_name" required></label><label>Username<input name="username" required></label><label>Password<input type="password" name="password" minlength="10" required><small>Use at least 10 characters.</small></label><button class="btn btn-primary btn-block">Create administrator</button></form></section></main></body></html>
