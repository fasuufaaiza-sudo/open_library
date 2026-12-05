<?php
require_once __DIR__.'/includes/bootstrap.php';
$title='Student registration';
$departments=['Economics','Banking','Business','IT','Computer Science','Health Science','Education'];
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $name=trim($_POST['name']??'');$department=trim($_POST['department']??'');
    $number=trim($_POST['student_number']??'');$phone=trim($_POST['phone']??'');
    $email=filter_var(trim($_POST['email']??''),FILTER_VALIDATE_EMAIL);
    if(strlen($name)<2||strlen($name)>120)$errors[]='Enter your full name (2–120 characters).';
    if(!in_array($department,$departments,true))$errors[]='Select a department from the list.';
    if($number===''||strlen($number)>40)$errors[]='Enter your Student ID.';
    if($phone===''||strlen($phone)>40)$errors[]='Enter your phone number.';
    if(!$email)$errors[]='Enter a valid email address.';
    if(!$errors){
        $check=db()->prepare('SELECT id FROM users WHERE email=? OR student_number=?');$check->execute([$email,$number]);
        if($check->fetch())$errors[]='That email or Student ID is already registered.';
        else try{
            $initialPassword=$number.'123';
            $s=db()->prepare('INSERT INTO users(name,email,password,student_number,phone,department,must_change_password) VALUES(?,?,?,?,?,?,1)');
            $s->execute([$name,$email,password_hash($initialPassword,PASSWORD_DEFAULT),$number,$phone,$department]);
            $id=(int)db()->lastInsertId();notify($id,'Welcome to RSU Library','Your initial password is your Student ID followed by 123. You must change it at first sign-in.');
            flash('Your account is ready. Sign in with your Student ID and its initial password (Student ID + 123), then choose a new password.');header('Location: login.php');exit;
        }catch(PDOException $e){$errors[]='Unable to register with those details. Check the Student ID and email.';}
    }
}
require __DIR__.'/includes/header.php';require __DIR__.'/includes/navbar.php';
?>
<main class="auth-wrap"><form class="form-card" method="post" novalidate><div class="eyebrow">Red Sea University</div><h1>Student registration</h1><p class="muted">Create your RSU Library account. Your initial password is generated from your Student ID.</p><input type="hidden" name="csrf" value="<?=e(csrf())?>"><?php foreach($errors as $error):?><p class="toast error" style="position:static;margin:10px 0"><?=e($error)?></p><?php endforeach;?>
<div class="field"><label for="name">Full name</label><input id="name" name="name" required maxlength="120" autocomplete="name" value="<?=e($_POST['name']??'')?>"></div>
<div class="field"><label for="department">Department</label><select id="department" name="department" required><option value="">Select your department</option><?php foreach($departments as $item):?><option value="<?=e($item)?>" <?=($_POST['department']??'')===$item?'selected':''?>><?=e($item)?></option><?php endforeach;?></select></div>
<div class="field"><label for="student_number">Student ID</label><input id="student_number" name="student_number" required maxlength="40" value="<?=e($_POST['student_number']??'')?>"></div>
<div class="field"><label for="phone">Phone number</label><input id="phone" name="phone" type="tel" required maxlength="40" autocomplete="tel" value="<?=e($_POST['phone']??'')?>"></div>
<div class="field"><label for="email">Email address</label><input id="email" type="email" name="email" required autocomplete="email" value="<?=e($_POST['email']??'')?>"></div>
<p class="muted">Your initial password is Student ID + 123. You will be asked to change it when you first sign in.</p><button class="button">Create account</button><p class="muted" style="text-align:center">Already registered? <a class="inline-link" href="login.php">Student sign in</a></p></form></main><?php require __DIR__.'/includes/footer.php';?>
