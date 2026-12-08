<?php
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
require_once __DIR__ . '/../../config/koneksi.php';
if (!isset($_SESSION['id_pelanggan'])) { http_response_code(401); echo json_encode(['ok'=>false,'message'=>'Silakan login kembali.']); exit; }
$orderId=(int)($_GET['id']??0);$customerId=(int)$_SESSION['id_pelanggan'];
$st=mysqli_prepare($conn,"SELECT id_pesanan,nomor_pesanan,metode_pengiriman,status_pengiriman,nomor_resi FROM pesanan WHERE id_pesanan=? AND id_pelanggan=? AND metode_pengiriman='Kurir' LIMIT 1");
if(!$st){http_response_code(500);echo json_encode(['ok'=>false,'message'=>'Data pelacakan belum siap.']);exit;}
mysqli_stmt_bind_param($st,'ii',$orderId,$customerId);mysqli_stmt_execute($st);$order=mysqli_fetch_assoc(mysqli_stmt_get_result($st));mysqli_stmt_close($st);
if(!$order){http_response_code(404);echo json_encode(['ok'=>false,'message'=>'Pesanan tidak ditemukan.']);exit;}
$rows=[];$st=mysqli_prepare($conn,"SELECT t.status_pengiriman,t.lokasi_text,t.keterangan,t.created_at,a.nama AS nama_kurir FROM pesanan_tracking t LEFT JOIN admin a ON a.id_admin=t.id_admin WHERE t.id_pesanan=? ORDER BY t.created_at ASC,t.id_tracking ASC");
if($st){mysqli_stmt_bind_param($st,'i',$orderId);mysqli_stmt_execute($st);$rs=mysqli_stmt_get_result($st);while($r=mysqli_fetch_assoc($rs))$rows[]=$r;mysqli_stmt_close($st);}
if(!$rows){$rows[]=['status_pengiriman'=>$order['status_pengiriman']?:'Menunggu Pengiriman','lokasi_text'=>'Informasi awal pengiriman','keterangan'=>'Belum ada pembaruan lokasi dari kurir.','created_at'=>null,'nama_kurir'=>null];}
echo json_encode(['ok'=>true,'order'=>['nomor_pesanan'=>$order['nomor_pesanan'],'status_pengiriman'=>$order['status_pengiriman'],'nomor_resi'=>$order['nomor_resi']],'tracking'=>$rows],JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE);
