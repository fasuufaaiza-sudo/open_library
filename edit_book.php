<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('admin');
$id=(int)($_GET['id']??0);
$s=db()->prepare('SELECT * FROM books WHERE id=?');
$s->execute([$id]);
$b=$s->fetch();
if(!$b){http_response_code(404);exit('Book not found');}
$cats=db()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$authors=db()->query('SELECT * FROM authors ORDER BY name')->fetchAll();
$borrowed=(int)$b['quantity']-(int)$b['available'];
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    check_csrf();
    $bookTitle=trim($_POST['title']??'');
    $quantity=filter_var($_POST['quantity']??null,FILTER_VALIDATE_INT);
    if($bookTitle===''||strlen($bookTitle)>220)$err='Enter a book title (up to 220 characters).';
    elseif($quantity===false||$quantity<$borrowed)$err='Total copies cannot be lower than the number currently borrowed ('.$borrowed.').';
    $cover=$b['cover_image'];
    if(!$err&&!empty($_FILES['cover']['name'])){
        $f=$_FILES['cover'];
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'][$mime]??null;
        if(!$ext||$f['size']>3145728)$err='Invalid image. Use JPG, PNG, WEBP, or GIF under 3 MB.';
        else{
            $file=bin2hex(random_bytes(16)).'.'.$ext;
            $dir=__DIR__.'/../assets/uploads';
            if(!is_dir($dir))mkdir($dir,0755,true);
            if(move_uploaded_file($f['tmp_name'],$dir.'/'.$file))$cover='assets/uploads/'.$file;
            else $err='Could not save uploaded cover.';
        }
    }
    if(!$err){
        $pdo=db();
        try{
            $pdo->beginTransaction();
            $lock=$pdo->prepare('SELECT quantity,available FROM books WHERE id=? FOR UPDATE');
            $lock->execute([$id]);
            $current=$lock->fetch();
            if(!$current)throw new RuntimeException('Book not found.');
            $borrowed=(int)$current['quantity']-(int)$current['available'];
            if($quantity<$borrowed)throw new RuntimeException('Total copies cannot be lower than the number currently borrowed ('.$borrowed.').');
            $update=$pdo->prepare('UPDATE books SET title=?,author_id=?,category_id=?,description=?,isbn=?,published_on=?,cover_image=?,quantity=?,available=? WHERE id=?');
            $available=$quantity-$borrowed;
            $update->execute([$bookTitle,$_POST['author_id']?:null,$_POST['category_id']?:null,trim($_POST['description']??''),trim($_POST['isbn']??'')?:null,$_POST['published_on']?:null,$cover,$quantity,$available,$id]);
            $pdo->commit();
            flash('Book details updated.');
            header('Location: books.php');exit;
        }catch(RuntimeException $e){
            if($pdo->inTransaction())$pdo->rollBack();
            $err=$e->getMessage();
        }catch(PDOException $e){
            if($pdo->inTransaction())$pdo->rollBack();
            $err='Could not update this book. Ensure ISBN is unique and book details are valid.';
        }
    }
}
$title='Edit book';
require __DIR__.'/../includes/header.php';
require __DIR__.'/../includes/navbar.php';
?>
<div class="app-layout"><?php require __DIR__.'/../includes/sidebar.php';?><main class="app-main"><h1>Edit book</h1><?php if($err):?><p class="toast error" style="position:static"><?=e($err)?></p><?php endif;?>
<form class="form-card" style="width:min(800px,100%);margin-top:20px" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=e(csrf())?>">
<div class="two-col"><div class="field"><label>Title</label><input name="title" maxlength="220" required value="<?=e($_POST['title']??$b['title'])?>"></div><div class="field"><label>ISBN</label><input name="isbn" value="<?=e($_POST['isbn']??$b['isbn'])?>"></div>
<div class="field"><label>Author</label><select name="author_id"><option value="">Select author</option><?php foreach($authors as $a):?><option value="<?=$a['id']?>" <?=((string)($_POST['author_id']??$b['author_id'])===(string)$a['id'])?'selected':''?>><?=e($a['name'])?></option><?php endforeach;?></select></div>
<div class="field"><label>Category</label><select name="category_id"><option value="">Select category</option><?php foreach($cats as $c):?><option value="<?=$c['id']?>" <?=((string)($_POST['category_id']??$b['category_id'])===(string)$c['id'])?'selected':''?>><?=e($c['name'])?></option><?php endforeach;?></select></div>
<div class="field"><label>Publication date</label><input type="date" name="published_on" value="<?=e($_POST['published_on']??$b['published_on'])?>"></div><div class="field"><label>Total quantity (currently borrowed: <?=$borrowed?>)</label><input type="number" min="<?=$borrowed?>" name="quantity" value="<?=e((string)($_POST['quantity']??$b['quantity']))?>" required></div></div>
<div class="field"><label>Description</label><textarea name="description" rows="4"><?=e($_POST['description']??$b['description'])?></textarea></div><div class="field"><label>Replace cover image</label><input type="file" name="cover" accept="image/jpeg,image/png,image/webp,image/gif"></div>
<button class="button">Save changes</button> <a class="button button-outline" href="books.php">Cancel</a></form></main></div><?php require __DIR__.'/../includes/footer.php';?>
