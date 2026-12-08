<?php
/**
 * Jalankan melalui CLI/cron setiap 5-10 menit.
 * Contoh jadwal cron setiap 5 menit: gunakan pola 5-minute interval pada panel hosting.
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("Jalankan script melalui CLI cron.\n"); }
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__.'/../config/koneksi.php';
require_once __DIR__.'/../includes/pembayaran_qris.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
mysqli_query($conn, "SET time_zone = '+07:00'");
mysqli_begin_transaction($conn);
$cancelled=0;
try {
 $q=mysqli_query($conn,"SELECT id_pesanan,id_voucher FROM pesanan WHERE metode_pembayaran='COD' AND metode_pengiriman='Pickup' AND status_pembayaran='Belum Dibayar' AND status_pesanan IN ('Diproses','Siap Diambil') AND batas_ambil IS NOT NULL AND batas_ambil<=NOW() ORDER BY id_pesanan ASC FOR UPDATE");
 $ids=[];while($row=mysqli_fetch_assoc($q))$ids[]=['id'=>(int)$row['id_pesanan'],'voucher'=>(int)($row['id_voucher']??0)];
 foreach($ids as $orderRow){
  $id=(int)$orderRow['id'];
  $st=mysqli_prepare($conn,"SELECT id_produk,id_varian,jumlah FROM detail_pesanan WHERE id_pesanan=? FOR UPDATE");mysqli_stmt_bind_param($st,'i',$id);mysqli_stmt_execute($st);$rs=mysqli_stmt_get_result($st);$sync=[];
  while($it=mysqli_fetch_assoc($rs)){$pid=(int)$it['id_produk'];$vid=(int)($it['id_varian']??0);$qty=(int)$it['jumlah'];
   if($vid>0){$u=mysqli_prepare($conn,'UPDATE produk_varian SET stok=stok+? WHERE id_varian=?');mysqli_stmt_bind_param($u,'ii',$qty,$vid);mysqli_stmt_execute($u);mysqli_stmt_close($u);$sync[$pid]=true;}
   else{$u=mysqli_prepare($conn,'UPDATE produk SET stok=stok+? WHERE id_produk=?');mysqli_stmt_bind_param($u,'ii',$qty,$pid);mysqli_stmt_execute($u);mysqli_stmt_close($u);}
  }
  mysqli_stmt_close($st);
  foreach(array_keys($sync) as $pid){$u=mysqli_prepare($conn,"UPDATE produk SET stok=(SELECT COALESCE(SUM(stok),0) FROM produk_varian WHERE id_produk=? AND status='Aktif'),stok_minimum=(SELECT COALESCE(SUM(stok_minimum),0) FROM produk_varian WHERE id_produk=? AND status='Aktif') WHERE id_produk=?");mysqli_stmt_bind_param($u,'iii',$pid,$pid,$pid);mysqli_stmt_execute($u);mysqli_stmt_close($u);}
  $u=mysqli_prepare($conn,"UPDATE pesanan SET status_pesanan='Dibatalkan',status_pembayaran='Dibatalkan',status_pengiriman='Dibatalkan',catatan=CONCAT(COALESCE(catatan,''),' Pesanan COD Pickup dibatalkan otomatis karena tidak diambil pada hari pemesanan.') WHERE id_pesanan=? AND metode_pembayaran='COD' AND metode_pengiriman='Pickup' AND status_pembayaran='Belum Dibayar' AND status_pesanan IN ('Diproses','Siap Diambil') AND batas_ambil<=NOW()");mysqli_stmt_bind_param($u,'i',$id);mysqli_stmt_execute($u);$affected=mysqli_stmt_affected_rows($u);mysqli_stmt_close($u);if($affected===1){$cancelled++;if((int)$orderRow['voucher']>0){$voucherId=(int)$orderRow['voucher'];$v=mysqli_prepare($conn,'UPDATE voucher SET jumlah_digunakan=GREATEST(jumlah_digunakan-1,0) WHERE id_voucher=?');mysqli_stmt_bind_param($v,'i',$voucherId);mysqli_stmt_execute($v);mysqli_stmt_close($v);}}
 }
 mysqli_commit($conn);
 $qrisCancelled = ranita_batalkan_qris_kedaluwarsa($conn);
 echo "COD pickup dibatalkan: ".$cancelled.PHP_EOL;
 echo "QRIS kedaluwarsa dibatalkan: ".$qrisCancelled.PHP_EOL;
} catch(Throwable $e){mysqli_rollback($conn);fwrite(STDERR,'Gagal menjalankan pembatalan COD pickup: '.$e->getMessage().PHP_EOL);exit(1);}
