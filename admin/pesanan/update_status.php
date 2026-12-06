<?php
session_start();
if (!isset($_SESSION['id_admin'])) { header('Location: ../login.php'); exit; }
require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../includes/log_aktivitas.php';
require_once __DIR__ . '/../includes/hak_akses.php';
cekAkses('pesanan');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['update_status'])) { header('Location: index.php'); exit; }
$id_pesanan=(int)($_POST['id_pesanan']??0); $status_baru=trim((string)($_POST['status_pesanan']??''));
if($id_pesanan<=0){header('Location: index.php?status=gagal');exit;}
mysqli_begin_transaction($conn);
try {
 $st=mysqli_prepare($conn,"SELECT nomor_pesanan,status_pesanan,metode_pembayaran,metode_pengiriman,id_voucher FROM pesanan WHERE id_pesanan=? LIMIT 1 FOR UPDATE");
 if(!$st) throw new Exception('Pesanan tidak dapat diperiksa.');
 mysqli_stmt_bind_param($st,'i',$id_pesanan); mysqli_stmt_execute($st); $order=mysqli_fetch_assoc(mysqli_stmt_get_result($st)); mysqli_stmt_close($st);
 if(!$order) throw new Exception('Pesanan tidak ditemukan.');
 if(($order['metode_pengiriman']??'Pickup')==='Kurir') throw new Exception('Pesanan kurir hanya dapat diperbarui melalui menu Manajemen Pengiriman.');
 $old=$order['status_pesanan']; $allowed=($old==='Diproses' && in_array($status_baru,['Siap Diambil','Dibatalkan'],true)) || ($old==='Siap Diambil' && in_array($status_baru,['Selesai','Dibatalkan'],true));
 if(!$allowed) throw new Exception('Perubahan status tidak diizinkan.');
 if($status_baru==='Dibatalkan') {
   $stD=mysqli_prepare($conn,"SELECT id_produk,id_varian,jumlah FROM detail_pesanan WHERE id_pesanan=? FOR UPDATE");
   if(!$stD) throw new Exception('Detail produk tidak dapat diperiksa.');
   mysqli_stmt_bind_param($stD,'i',$id_pesanan); mysqli_stmt_execute($stD); $rs=mysqli_stmt_get_result($stD); $sync=[];
   while($it=mysqli_fetch_assoc($rs)) {
     $qty=(int)$it['jumlah']; $pid=(int)$it['id_produk']; $vid=(int)($it['id_varian']??0);
     if($vid>0){$u=mysqli_prepare($conn,'UPDATE produk_varian SET stok=stok+? WHERE id_varian=?');mysqli_stmt_bind_param($u,'ii',$qty,$vid);if(!mysqli_stmt_execute($u))throw new Exception('Gagal mengembalikan stok varian.');mysqli_stmt_close($u);$sync[$pid]=true;}
     else {$u=mysqli_prepare($conn,'UPDATE produk SET stok=stok+? WHERE id_produk=?');mysqli_stmt_bind_param($u,'ii',$qty,$pid);if(!mysqli_stmt_execute($u))throw new Exception('Gagal mengembalikan stok produk.');mysqli_stmt_close($u);}
   }
   mysqli_stmt_close($stD);
   foreach(array_keys($sync) as $pid){$u=mysqli_prepare($conn,"UPDATE produk SET stok=(SELECT COALESCE(SUM(stok),0) FROM produk_varian WHERE id_produk=? AND status='Aktif'), stok_minimum=(SELECT COALESCE(SUM(stok_minimum),0) FROM produk_varian WHERE id_produk=? AND status='Aktif'), lokasi_rak=NULL WHERE id_produk=?");mysqli_stmt_bind_param($u,'iii',$pid,$pid,$pid);if(!mysqli_stmt_execute($u))throw new Exception('Gagal menyinkronkan stok varian.');mysqli_stmt_close($u);}
   $up=mysqli_prepare($conn,"UPDATE pesanan SET status_pesanan='Dibatalkan',status_pembayaran=IF(metode_pembayaran='COD','Dibatalkan',status_pembayaran),status_pengiriman='Dibatalkan' WHERE id_pesanan=? AND status_pesanan=?");
   mysqli_stmt_bind_param($up,'is',$id_pesanan,$old);
 } else {
   $isDone=($status_baru==='Selesai');
   $up=mysqli_prepare($conn,"UPDATE pesanan SET status_pesanan=?, status_pengiriman=CASE WHEN ?='Siap Diambil' THEN 'Siap Diambil' WHEN ?='Selesai' THEN 'Selesai' WHEN ?='Dibatalkan' THEN 'Dibatalkan' ELSE status_pengiriman END, status_pembayaran=IF(?='Selesai' AND metode_pembayaran='COD','Lunas',IF(?='Dibatalkan' AND metode_pembayaran='COD','Dibatalkan',status_pembayaran)), tanggal_selesai=IF(?='Selesai',NOW(),tanggal_selesai) WHERE id_pesanan=? AND status_pesanan=?");
   mysqli_stmt_bind_param($up,'sssssssis',$status_baru,$status_baru,$status_baru,$status_baru,$status_baru,$status_baru,$status_baru,$id_pesanan,$old);
 }
 if(!$up||!mysqli_stmt_execute($up)||mysqli_stmt_affected_rows($up)!==1) throw new Exception('Status pesanan gagal diperbarui.');
 mysqli_stmt_close($up);
 if($status_baru==='Dibatalkan' && ($order['metode_pembayaran']??'')==='COD' && !empty($order['id_voucher'])) {
  $voucherId=(int)$order['id_voucher'];$v=mysqli_prepare($conn,'UPDATE voucher SET jumlah_digunakan=GREATEST(jumlah_digunakan-1,0) WHERE id_voucher=?');mysqli_stmt_bind_param($v,'i',$voucherId);mysqli_stmt_execute($v);mysqli_stmt_close($v);
 }
 mysqli_commit($conn);
 try { catatLogAktivitas($conn,'pesanan','Perbarui Status Pesanan','Pesanan '.$order['nomor_pesanan'].' diubah dari '.$old.' menjadi '.$status_baru.'.'); } catch(Throwable $e) { error_log($e->getMessage()); }
 header('Location: detail.php?id='.$id_pesanan.'&status=berhasil'); exit;
} catch(Throwable $e) {
 mysqli_rollback($conn); error_log('Update status pesanan: '.$e->getMessage());
 header('Location: detail.php?id='.$id_pesanan.'&status=gagal'); exit;
}
