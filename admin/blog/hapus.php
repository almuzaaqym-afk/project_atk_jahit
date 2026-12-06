<?php
require_once __DIR__.'/../includes/hak_akses.php';require_once __DIR__.'/../../config/koneksi.php';
if(!isset($_SESSION['id_admin'])){header('Location: ../login.php');exit;}
cekAkses('voucher');
if(empty($_SESSION['csrf_blog']) || !hash_equals($_SESSION['csrf_blog'],(string)($_POST['csrf_blog']??''))){header('Location: index.php?error=csrf');exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: index.php');exit;}
$id=(int)($_POST['id']??0);if($id>0){$st=mysqli_prepare($conn,'DELETE FROM artikel WHERE id_artikel=?');mysqli_stmt_bind_param($st,'i',$id);mysqli_stmt_execute($st);mysqli_stmt_close($st);}header('Location: index.php?deleted=1');exit;
