<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('admin');
$pdo=db();
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $id=(int)($_POST['id']??0);
    $action=$_POST['action']??'';
    try{
        $pdo->beginTransaction();
        $s=$pdo->prepare('SELECT r.*,b.title,b.id book_id,b.available,b.quantity,u.id student FROM borrowings r JOIN books b ON b.id=r.book_id JOIN users u ON u.id=r.user_id WHERE r.id=? FOR UPDATE');
        $s->execute([$id]);
        $r=$s->fetch();
        if(!$r)throw new RuntimeException('Borrowing not found.');
        if($action==='approve'&&$r['status']==='Pending'){
            $days=in_array((int)$r['duration_days'],[7,14,21,30],true)?(int)$r['duration_days']:14;
            $updateBook=$pdo->prepare('UPDATE books SET available=available-1 WHERE id=? AND available>0');
            $updateBook->execute([$r['book_id']]);
            if($updateBook->rowCount()!==1)throw new RuntimeException('No available copies remain.');
            $pdo->prepare("UPDATE borrowings SET status='Borrowed',borrowed_at=CURDATE(),due_at=DATE_ADD(CURDATE(),INTERVAL ? DAY) WHERE id=? AND status='Pending'")->execute([$days,$id]);
            notify((int)$r['student'],'Borrowing confirmed','Your loan for “'.$r['title'].'” is due in '.$days.' days.');
        }elseif($action==='reject'&&$r['status']==='Pending'){
            $pdo->prepare("UPDATE borrowings SET status='Rejected' WHERE id=? AND status='Pending'")->execute([$id]);
            notify((int)$r['student'],'Borrow request update','Your request for “'.$r['title'].'” was not approved.');
        }elseif($action==='return'&&in_array($r['status'],['Borrowed','Overdue','Return Requested'],true)){
            $returned=$pdo->prepare("UPDATE borrowings SET status='Returned',returned_at=CURDATE() WHERE id=? AND status IN ('Borrowed','Overdue','Return Requested')");
            $returned->execute([$id]);
            if($returned->rowCount()!==1)throw new RuntimeException('This borrowing has already been returned.');
            $increase=$pdo->prepare('UPDATE books SET available=available+1 WHERE id=? AND available<quantity');
            $increase->execute([$r['book_id']]);
            if($increase->rowCount()!==1)throw new RuntimeException('Book inventory is inconsistent; the return was not recorded.');
            $pdo->prepare('INSERT INTO returns(borrowing_id,returned_by,notes) VALUES(?,?,?)')->execute([$id,current_user()['id'],'Return confirmed by administrator']);
            notify((int)$r['student'],'Book return confirmed','Your return of “'.$r['title'].'” has been confirmed.');
        }else{
            throw new RuntimeException('This action is not available for the borrowing status.');
        }
        $pdo->commit();
        flash('Borrowing updated.');
    }catch(Throwable $e){
        if($pdo->inTransaction())$pdo->rollBack();
        flash($e->getMessage(),'error');
    }
    header('Location: borrowings.php');exit;
}
$pdo->exec("UPDATE borrowings SET status='Overdue' WHERE status='Borrowed' AND due_at<CURDATE()");
$q=trim($_GET['q']??'');
$studentId=(int)($_GET['student_id']??0);
$pattern="%$q%";
$s=$pdo->prepare("SELECT r.*,u.name student,u.student_number,u.department student_department,u.phone student_phone,u.email,b.title FROM borrowings r JOIN users u ON u.id=r.user_id JOIN books b ON b.id=r.book_id WHERE (?=0 OR r.user_id=?) AND (u.name LIKE ? OR u.student_number LIKE ? OR b.title LIKE ? OR r.guarantor_name LIKE ?) ORDER BY FIELD(r.status,'Pending','Overdue','Borrowed','Return Requested','Returned','Rejected'),r.created_at DESC");
$s->execute([$studentId,$studentId,$pattern,$pattern,$pattern,$pattern]);
$rows=$s->fetchAll();
$title='Borrowings';
require __DIR__.'/../includes/header.php';
require __DIR__.'/../includes/navbar.php';
?>
<div class="app-layout"><?php require __DIR__.'/../includes/sidebar.php';?><main class="app-main">
<h1>Borrowings</h1><p class="muted">Review requests, student and guarantor details, loan dates, and returns.</p>
<div class="toolbar"><form method="get"><?php if($studentId):?><input type="hidden" name="student_id" value="<?=$studentId?>"><?php endif;?><input class="search-input" name="q" value="<?=e($q)?>" placeholder="Search student, guarantor, or title"><button class="button button-small">Search</button></form></div>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Student</th><th>Book</th><th>Borrowed</th><th>Expected return</th><th>Duration</th><th>Guarantor</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td><?=e($r['student'])?><br><small><?=e($r['student_number']??'—')?> · <?=e($r['student_department']??'—')?><br><?=e($r['student_phone']??'—')?> · <?=e($r['email'])?></small></td><td><?=e($r['title'])?></td><td><?=e($r['borrowed_at']??substr($r['created_at'],0,10))?></td><td><?=e($r['due_at'])?></td><td><?=in_array((int)$r['duration_days'],[7,14,21,30],true)?(int)$r['duration_days']:14?> days</td><td><?=e($r['guarantor_name']??'—')?><br><small><?=e($r['guarantor_position']??'—')?> · <?=e($r['guarantor_department']??'—')?><br><?=e($r['guarantor_phone']??'—')?></small></td><td><span class="pill"><?=e($r['status'])?></span></td><td class="table-actions"><form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><?php if($r['status']==='Pending'):?><button class="small-action" name="action" value="approve">Approve</button><button class="small-action" name="action" value="reject">Reject</button><?php elseif(in_array($r['status'],['Borrowed','Overdue','Return Requested'],true)):?><button class="small-action" name="action" value="return"><?= $r['status']==='Return Requested'?'Confirm return':'Record return' ?></button><?php endif;?></form></td></tr><?php endforeach;?>
</tbody></table></div><?php if(!$rows):?><div class="empty">No borrowing records found.</div><?php endif;?></section>
</main></div><?php require __DIR__.'/../includes/footer.php';?>
