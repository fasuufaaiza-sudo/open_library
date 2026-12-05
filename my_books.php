<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('student');
$id=current_user()['id'];
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $borrowingId=(int)($_POST['borrowing_id']??0);
    $s=db()->prepare("UPDATE borrowings SET status='Return Requested' WHERE id=? AND user_id=? AND status IN ('Borrowed','Overdue')");
    $s->execute([$borrowingId,$id]);
    if($s->rowCount()===1)flash('Return request sent. Book availability will update after an administrator confirms the return.');
    else flash('This loan cannot be returned.','error');
    header('Location: my_books.php');exit;
}
$s=db()->prepare("SELECT r.*,b.title,b.cover_image,a.name author FROM borrowings r JOIN books b ON b.id=r.book_id LEFT JOIN authors a ON a.id=b.author_id WHERE r.user_id=? AND r.status IN ('Pending','Approved','Borrowed','Overdue','Return Requested') ORDER BY r.created_at DESC");
$s->execute([$id]);
$rows=$s->fetchAll();
$title='My books';
require __DIR__.'/../includes/header.php';
require __DIR__.'/../includes/navbar.php';
?>
<div class="app-layout"><?php require __DIR__.'/../includes/sidebar.php';?><main class="app-main">
<h1>My books</h1><p class="muted">Track requests, loans, and return dates.</p>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Title</th><th>Status</th><th>Due</th><th>Action</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td><?=e($r['title'])?><div class="book-author"><?=e($r['author']??'')?></div></td><td><span class="pill"><?=e($r['status'])?></span></td><td><?=e($r['due_at'])?></td><td><?php if(in_array($r['status'],['Borrowed','Overdue'],true)):?><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="borrowing_id" value="<?=(int)$r['id']?>"><button class="small-action">Request return</button></form><?php elseif($r['status']==='Return Requested'):?>Awaiting admin confirmation<?php else:?>—<?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div><?php if(!$rows):?><div class="empty">No current requests or loans.</div><?php endif;?></section>
</main></div><?php require __DIR__.'/../includes/footer.php';?>
