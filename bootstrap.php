<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']),'samesite'=>'Lax']);
    session_start();
}
require_once __DIR__ . '/../config/database.php';
function e(?string $s): string { return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function check_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Session expired. Go back and try again.'); } }
function flash(string $message, string $type='success'): void { $_SESSION['flash']=['message'=>$message,'type'=>$type]; }
function require_role(string $role): void {
    $user=current_user();
    $isAdminPage=str_contains($_SERVER['SCRIPT_NAME']??'','/admin/');
    if(!$user){header('Location: '.($isAdminPage?'login.php':'../login.php'));exit;}
    $q=db()->prepare('SELECT role,must_change_password,is_active FROM users WHERE id=?');$q->execute([(int)$user['id']]);$account=$q->fetch();
    if(!$account){$_SESSION=[];session_destroy();header('Location: '.($isAdminPage?'login.php':'../login.php'));exit;}
    if(!(bool)$account['is_active']){$_SESSION=[];session_destroy();header('Location: '.($isAdminPage?'login.php':'../login.php'));exit;}
    $_SESSION['user']['role']=$account['role'];
    $_SESSION['user']['must_change_password']=(bool)$account['must_change_password'];
    if($account['role']!==$role){$destination=$account['role']==='admin'?($isAdminPage?'dashboard.php':'../admin/dashboard.php'):'../student/dashboard.php';header('Location: '.$destination);exit;}
    if($role==='student'&&$account['must_change_password']&&basename($_SERVER['SCRIPT_NAME']??'')!=='change_password.php'){header('Location: change_password.php');exit;}
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function asset_url(?string $path): string { if (!$path) return ''; if (preg_match('~^https?://~i', $path)) return $path; $path=ltrim(str_replace('../','',$path),'/'); return (str_contains($_SERVER['SCRIPT_NAME'],'/admin/') || str_contains($_SERVER['SCRIPT_NAME'],'/student/')) ? '../'.$path : $path; }
function notify(int $userId, string $title, string $body): void { $q=db()->prepare('INSERT INTO notifications(user_id,title,message) VALUES(?,?,?)'); $q->execute([$userId,$title,$body]); }
