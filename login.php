<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect('index.php');
$notice=$_SESSION['notice'] ?? ''; unset($_SESSION['notice']);
$flash=get_flash();
$hasUsers=(int)scalar('SELECT COUNT(*) FROM users') > 0;
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in | JUMAS</title><link rel="stylesheet" href="assets/css/app.css"></head>
<body class="login-body"><main class="login-wrap"><section class="login-brand"><div class="brand-mark">J</div><div class="brand-name">JUMAS</div><p>Asset Management System</p><div class="login-line"></div><small>Smart assets. Better university.</small></section>
<section class="login-panel"><div class="eyebrow">UNIVERSITY ASSET MANAGEMENT</div><h1>Welcome back</h1><p class="muted">Sign in to manage university assets securely.</p>
<?php if($notice): ?><div class="alert warning"><?=e($notice)?></div><?php endif; ?>
<?php if($flash): ?><div class="alert <?=e($flash['type'])?>"><?=e($flash['message'])?></div><?php endif; ?>
<?php if(!$hasUsers): ?><div class="alert info">No administrator account exists yet. Run the one-time setup first.</div><a class="btn btn-primary btn-block" href="setup.php">Create first administrator</a><?php else: ?>
<form method="post" action="includes/auth.php" class="form-stack"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="login">
<label>Username<input name="username" autocomplete="username" required autofocus placeholder="Enter your username"></label>
<label>Password<input type="password" name="password" autocomplete="current-password" required placeholder="Enter your password"></label>
<div class="form-between"><label class="check"><input type="checkbox" name="remember"> Remember me</label><span class="muted small">Session expires after 5 minutes</span></div>
<button class="btn btn-primary btn-block">Sign in <span>→</span></button></form><?php endif; ?>
<div class="login-foot">JUMAS · Internal university system</div></section></main></body></html>
