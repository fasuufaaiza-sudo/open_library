<?php
require_once __DIR__.'/../includes/bootstrap.php';require_role('student');
$mustChange=!empty(current_user()['must_change_password']);$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();$current=$_POST['current_password']??'';$new=$_POST['new_password']??'';$confirm=$_POST['confirm_password']??'';
    $q=db()->prepare('SELECT password FROM users WHERE id=?');$q->execute([current_user()['id']]);$hash=$q->fetchColumn();
    if(!$hash||!password_verify($current,$hash))$errors[]='Current password is incorrect.';
    if(strlen($new)<10)$errors[]='New password must be at least 10 characters.';
    if($new!==$confirm)$errors[]='New password and confirmation do not match.';
    if($current===$new)$errors[]='Choose a new password different from your current password.';
    if(!$errors){
        db()->prepare('UPDATE users SET password=?,must_change_password=0 WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),current_user()['id']]);
        $_SESSION['user']['must_change_password']=false;flash('Password changed successfully.');header('Location: dashboard.php');exit;
    }
}
$title='Change password';require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/navbar.php';
?>
<div class="app-layout"><?php require __DIR__.'/../includes/sidebar.php';?><main class="app-main"><div class="eyebrow">Account security</div><h1><?= $mustChange?'Set your new password':'Change password' ?></h1><?php if($mustChange):?><p class="muted">Choose a new password before continuing to the student portal.</p><?php endif;?><section class="form-card" style="margin-top:22px"><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php foreach($errors as $error):?><p class="toast error" style="position:static;margin:10px 0"><?=e($error)?></p><?php endforeach;?><div class="field"><label for="current_password">Current password</label><input id="current_password" type="password" name="current_password" autocomplete="current-password" required></div><div class="field"><label for="new_password">New password (10+ characters)</label><input id="new_password" type="password" name="new_password" minlength="10" autocomplete="new-password" required></div><div class="field"><label for="confirm_password">Confirm new password</label><input id="confirm_password" type="password" name="confirm_password" minlength="10" autocomplete="new-password" required></div><button class="button">Save new password</button><?php if(!$mustChange):?> <a class="button button-outline" href="profile.php">Cancel</a><?php endif;?></form></section></main></div><?php require __DIR__.'/../includes/footer.php';?>
