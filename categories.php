<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('admin');
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $action=$_POST['action']??'';
    try{
        if($action==='delete'){
            db()->prepare('DELETE FROM categories WHERE id=?')->execute([(int)($_POST['id']??0)]);
        }else{
            $name=trim($_POST['name']??'');
            $description=trim($_POST['description']??'');
            if($name===''||strlen($name)>100)throw new RuntimeException('Category name must be between 1 and 100 characters.');
            if($action==='edit'){
                db()->prepare('UPDATE categories SET name=?,description=? WHERE id=?')->execute([$name,$description,(int)($_POST['id']??0)]);
            }elseif($action==='add'){
                db()->prepare('INSERT INTO categories(name,description) VALUES(?,?)')->execute([$name,$description]);
            }else{
                throw new RuntimeException('Invalid category action.');
            }
        }
        flash('Category saved.');
    }catch(Throwable $e){
        flash($e instanceof RuntimeException?$e->getMessage():'Could not save category. Category names must be unique.','error');
    }
    header('Location: categories.php');exit;
}
$rows=db()->query('SELECT c.*,COUNT(b.id) book_count FROM categories c LEFT JOIN books b ON b.category_id=c.id GROUP BY c.id ORDER BY c.name')->fetchAll();
$title='Categories';
require __DIR__.'/../includes/header.php';
require __DIR__.'/../includes/navbar.php';
?>
<div class="app-layout"><?php require __DIR__.'/../includes/sidebar.php';?><main class="app-main">
<h1>Categories</h1><p class="muted">Create, rename, and remove book categories.</p>
<section class="panel"><h2>Add a category</h2><form method="post" class="toolbar"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="add"><input class="search-input" name="name" maxlength="100" placeholder="Category name" required><input class="search-input" name="description" placeholder="Short description"><button class="button button-small">Add category</button></form></section>
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Category</th><th>Description</th><th>Books</th><th>Actions</th></tr></thead><tbody>
<?php foreach($rows as $r):?><tr><td><form id="category-edit-<?=(int)$r['id']?>" method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><input type="hidden" name="action" value="edit"><input name="name" maxlength="100" required value="<?=e($r['name'])?>"></form></td><td><input form="category-edit-<?=(int)$r['id']?>" name="description" value="<?=e($r['description'])?>"></td><td><?=(int)$r['book_count']?></td><td><button class="small-action" form="category-edit-<?=(int)$r['id']?>">Save</button><form method="post" style="display:inline"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="id" value="<?=(int)$r['id']?>"><button class="small-action" name="action" value="delete" data-confirm="Remove this category? Books will remain uncategorized.">Delete</button></form></td></tr><?php endforeach;?>
</tbody></table></div></section>
</main></div><?php require __DIR__.'/../includes/footer.php';?>
