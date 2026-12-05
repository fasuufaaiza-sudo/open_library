<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('admin');
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $current=$_POST['current_password']??'';
    $new=$_POST['new_password']??'';
    $confirm=$_POST['confirm_password']??'';
    $s=db()->prepare('SELECT password FROM users WHERE id=? AND role=\'admin\'');
    $s->execute([current_user()['id']]);
    $hash=$s->fetchColumn();
    if(!$hash||!password_verify($current,$hash))$errors[]='Current password is incorrect.';
    if(strlen($new)<10)$errors[]='New password must be at least 10 characters.';
    if($new!==$confirm)$errors[]='New password and confirmation do not match.';
    if($current===$new)$errors[]='Choose a password different from your current password.';
    if(!$errors){
        db()->prepare("UPDATE users SET password=? WHERE id=? AND role='admin'")->execute([password_hash($new,PASSWORD_DEFAULT),current_user()['id']]);
        flash('Administrator password changed successfully.');
        header('Location: settings.php');exit;
    }
}
$title='Settings';
require __DIR__.'/../includes/header.php';
require __DIR__.'/../includes/navbar.php';
?>
<div class="app-layout"><?php require __DIR__.'/../includes/sidebar.php';?><main class="app-main">
<h1>Library settings</h1><p class="muted">Operational details and account security.</p>
<section class="panel"><h2>Administrator access</h2><p>Administrator sign-in is separate from student sign-in. The initial account uses username <strong>admin</strong>; change its default password immediately after the first sign-in.</p>
<?php foreach($errors as $error):?><p class="toast error" style="position:static;margin:10px 0"><?=e($error)?></p><?php endforeach;?>
<form method="post" class="form-card" style="width:min(560px,100%);box-shadow:none"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><div class="field"><label for="current_password">Current password</label><input id="current_password" type="password" name="current_password" required autocomplete="current-password"></div><div class="field"><label for="new_password">New password (10+ characters)</label><input id="new_password" type="password" name="new_password" minlength="10" required autocomplete="new-password"></div><div class="field"><label for="confirm_password">Confirm new password</label><input id="confirm_password" type="password" name="confirm_password" minlength="10" required autocomplete="new-password"></div><button class="button">Change administrator password</button></form>
</section>
<section class="panel"><h2>Database</h2><p>Connection settings are in <code>config/database.php</code>. The default XAMPP configuration uses MySQL at 127.0.0.1, database open_library, user root, and an empty password.</p><p class="muted">Student and administrator accounts are checked against the MySQL role and active status on each protected request.</p></section>
</main></div><?php require __DIR__.'/../includes/footer.php';?>
