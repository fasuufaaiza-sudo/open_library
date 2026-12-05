<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('admin');
$pdo=db();
$counts=$pdo->query("SELECT
    (SELECT COUNT(*) FROM users WHERE role='student') students,
    (SELECT COUNT(*) FROM books) titles,
    (SELECT COALESCE(SUM(quantity),0) FROM books) total_copies,
    (SELECT COALESCE(SUM(available),0) FROM books) available_copies,
    (SELECT COUNT(*) FROM borrowings WHERE status IN ('Borrowed','Overdue','Return Requested')) borrowed,
    (SELECT COUNT(*) FROM borrowings WHERE status='Pending') pending,
    (SELECT COUNT(*) FROM borrowings WHERE status='Returned') returned")->fetch();
$byCategory=$pdo->query('SELECT c.name,COUNT(DISTINCT b.id) titles,COALESCE(SUM(b.quantity),0) total_copies,COALESCE(SUM(b.available),0) available_copies FROM categories c LEFT JOIN books b ON b.category_id=c.id GROUP BY c.id ORDER BY c.name')->fetchAll();
$byStatus=$pdo->query('SELECT status,COUNT(*) total FROM borrowings GROUP BY status ORDER BY FIELD(status,\'Pending\',\'Approved\',\'Borrowed\',\'Return Requested\',\'Overdue\',\'Returned\',\'Rejected\')')->fetchAll();
$title='Library reports';
require __DIR__.'/../includes/header.php';
require __DIR__.'/../includes/navbar.php';
?>
<div class="app-layout"><?php require __DIR__.'/../includes/sidebar.php';?><main class="app-main">
<div class="eyebrow">Library operations</div><h1>Reports</h1><p class="muted">Current student, inventory, and borrowing summaries from the library database.</p>
<div class="stats-grid"><?php foreach(['Registered students'=>'students','Book titles'=>'titles','Total copies'=>'total_copies','Available copies'=>'available_copies','Currently borrowed'=>'borrowed','Pending requests'=>'pending','Returned books'=>'returned'] as $label=>$key):?><div class="stat-card"><span><?=e($label)?></span><strong><?=(int)$counts[$key]?></strong></div><?php endforeach;?></div>
<section class="panel"><h2>Inventory by category</h2><div class="table-wrap"><table><thead><tr><th>Category</th><th>Book titles</th><th>Total copies</th><th>Borrowed copies</th><th>Available copies</th></tr></thead><tbody><?php foreach($byCategory as $row):?><tr><td><?=e($row['name'])?></td><td><?=(int)$row['titles']?></td><td><?=(int)$row['total_copies']?></td><td><?=(int)$row['total_copies']-(int)$row['available_copies']?></td><td><?=(int)$row['available_copies']?></td></tr><?php endforeach;?></tbody></table></div></section>
<section class="panel"><h2>Borrowing requests by status</h2><div class="table-wrap"><table><thead><tr><th>Status</th><th>Requests</th></tr></thead><tbody><?php foreach($byStatus as $row):?><tr><td><?=e($row['status'])?></td><td><?=(int)$row['total']?></td></tr><?php endforeach;?></tbody></table></div><?php if(!$byStatus):?><div class="empty">No borrowing records yet.</div><?php endif;?></section>
</main></div><?php require __DIR__.'/../includes/footer.php';?>
