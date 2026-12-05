<?php
require_once __DIR__.'/../includes/bootstrap.php';
if(current_user()){header('Location: '.(current_user()['role']==='admin'?'dashboard.php':'../student/dashboard.php'));exit;}
$pdo=db();
$adminCheck=$pdo->query("SELECT id FROM users WHERE role='admin' ORDER BY id LIMIT 1");
$existingAdmin=$adminCheck->fetchColumn();
if(!$existingAdmin){
    $seed=db()->prepare("INSERT INTO users(name,email,password,role,username,is_active) VALUES(?,?,?,'admin','admin',1)");
    $seed->execute(['Library Administrator','admin@rsu.local',password_hash('admin123',PASSWORD_DEFAULT)]);
}else{
    $usernameCheck=$pdo->prepare("SELECT id FROM users WHERE username=? AND role='admin' LIMIT 1");
    $usernameCheck->execute(['admin']);
    if(!$usernameCheck->fetchColumn()){
        // Reuse an existing administrator account rather than creating a duplicate.
        $pdo->prepare("UPDATE users SET username='admin' WHERE id=?")->execute([(int)$existingAdmin]);
    }
}
$title='Administrator sign in';
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();$username=trim($_POST['username']??'');
    $q=db()->prepare("SELECT * FROM users WHERE username=? AND role='admin' AND is_active=1 LIMIT 1");$q->execute([$username]);$u=$q->fetch();
    if($u&&password_verify($_POST['password']??'',$u['password'])){
        session_regenerate_id(true);$_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>'admin','must_change_password'=>false];
        header('Location: dashboard.php');exit;
    }
    flash('Administrator username or password is incorrect.','error');header('Location: login.php');exit;
}
require __DIR__.'/../includes/header.php';require __DIR__.'/../includes/navbar.php';
?>
<main class="auth-wrap"><form class="form-card" method="post"><div class="eyebrow">Administration</div><h1>Administrator sign in</h1><p class="muted">This portal is for authorized RSU Library administrators.</p><input type="hidden" name="csrf" value="<?=e(csrf())?>"><div class="field"><label for="username">Administrator username</label><input id="username" type="text" name="username" autocomplete="username" required></div><div class="field"><label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required></div><button class="button">Sign in to admin portal</button><p class="muted" style="font-size:12px;text-align:center;margin-top:18px"><a class="inline-link" href="../login.php">Student sign in</a></p></form></main><?php require __DIR__.'/../includes/footer.php';?>
