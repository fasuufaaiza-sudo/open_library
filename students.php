<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('admin');
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $id=(int)($_POST['id']??0);
    $active=($_POST['action']??'')==='activate'?1:0;
    $s=db()->prepare("UPDATE users SET is_active=? WHERE id=? AND role='student'");
    $s->execute([$active,$id]);
    flash($active?'Student account activated.':'Student account deactivated.');
    header('Location: students.php');exit;
}
$q=trim($_GET['q']??'');
$s=db()->prepare("SELECT u.*,(SELECT COUNT(*) FROM borrowings r WHERE r.user_id=u.id AND r.status IN ('Borrowed','Overdue','Return Requested')) active_loans FROM users u WHERE role='student' AND (name LIKE ? OR email LIKE ? OR student_number LIKE ? OR department LIKE ? OR phone LIKE ?) ORDER BY created_at DESC");
$pattern="%$q%";
$s->execute([$pattern,$pattern,$pattern,$pattern,$pattern]);
$rows=$s->fetchAll();
$title='Students';
require __DIR__.'/../includes/header.php';
require __DIR__.'/../includes/navbar.php';
?>
<div class="app-layout"><?php require __DIR__.'/../includes/sidebar.php';?><main class="app-main">
<h1>Students</h1><p class="muted">Search student accounts, review their loan history, and control access.</p>
<div class="toolbar"><form method="get"><input class="search-input" name="q" value="<?=e($q)?>" placeholder="Search students, email, ID, department"><button class="button button-small">Search</button></form></div>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Name</th><th>Student ID</th><th>Department</th><th>Email</th><th>Registered</th><th>Active loans</th><th>Account</th><th>History</th></tr></thead><tbody>
<?php foreach($rows as $u):?><tr><td><?=e($u['name'])?></td><td><?=e($u['student_number']??'—')?></td><td><?=e($u['department']??'—')?></td><td><?=e($u['email'])?></td><td><?=e(substr($u['created_at'],0,10))?></td><td><?=(int)$u['active_loans']?></td><td><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$u['id']?>"><button class="small-action" name="action" value="<?=$u['is_active']?'deactivate':'activate'?>"><?=$u['is_active']?'Deactivate':'Activate'?></button></form></td><td><a class="small-action" href="borrowings.php?student_id=<?=(int)$u['id']?>">View history</a></td></tr><?php endforeach;?>
</tbody></table></div><?php if(!$rows):?><div class="empty">No students found.</div><?php endif;?></section>
</main></div><?php require __DIR__.'/../includes/footer.php';?>
