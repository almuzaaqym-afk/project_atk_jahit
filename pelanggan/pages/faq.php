<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/koneksi.php';
$is_login = isset($_SESSION['id_pelanggan']);
$faqs = [];
$q = mysqli_query($conn, "SELECT id_faq,kategori,pertanyaan,jawaban FROM faq WHERE aktif=1 ORDER BY urutan ASC,id_faq DESC");
if ($q) while ($row = mysqli_fetch_assoc($q)) $faqs[] = $row;
function faq_public_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pertanyaan Umum - Ranita Jaya</title><link rel="stylesheet" href="/project_atk_jahit/pelanggan/assets/css/pelanggan.css"><style>
.faq-page{max-width:1000px;margin:38px auto;padding:0 18px 50px;color:#243b53}.faq-hero{padding:34px;border-radius:18px;background:linear-gradient(135deg,#102a43,#1d4965);color:#fff;margin-bottom:24px}.faq-hero small{letter-spacing:1.5px;color:#d9c49b;font-weight:700}.faq-hero h1{font-size:32px;margin:10px 0}.faq-hero p{margin:0;color:#e2eaf0;line-height:1.7}.faq-search{width:100%;box-sizing:border-box;padding:14px 16px;border:1px solid #d8e1e9;border-radius:10px;margin:0 0 22px;font:inherit}.faq-group{margin:20px 0}.faq-group h2{font-size:18px;color:#102a43;margin:0 0 12px}.faq-item{border:1px solid #e3e9ef;border-radius:12px;background:#fff;margin:10px 0;overflow:hidden}.faq-item summary{list-style:none;cursor:pointer;padding:17px 20px;font-weight:700;color:#243b53;display:flex;justify-content:space-between;gap:15px}.faq-item summary::-webkit-details-marker{display:none}.faq-item summary:after{content:'+';color:#9a7740;font-size:20px}.faq-item[open] summary:after{content:'−'}.faq-answer{padding:0 20px 18px;color:#526779;line-height:1.8;white-space:pre-wrap;overflow-wrap:anywhere}.faq-empty{padding:24px;background:#f5f8fa;border-radius:12px;color:#627d98}@media(max-width:600px){.faq-page{margin:22px auto}.faq-hero{padding:24px}.faq-hero h1{font-size:26px}.faq-item summary{padding:15px}}
</style></head><body>
<?php if($is_login) require_once __DIR__.'/../user/includes/navbar.php'; else require_once __DIR__.'/../guest/includes/navbar.php'; ?>
<main class="faq-page"><section class="faq-hero"><small>PUSAT INFORMASI</small><h1>Pertanyaan yang Sering Diajukan</h1><p>Temukan informasi mengenai akun, produk, pemesanan, pembayaran, pengiriman, dan pengembalian barang di Ranita Jaya.</p></section>
<input class="faq-search" id="faqSearch" type="search" placeholder="Cari pertanyaan atau jawaban..." autocomplete="off">
<?php if(!$faqs):?><div class="faq-empty">Belum ada pertanyaan yang dipublikasikan. Silakan hubungi layanan pelanggan untuk bantuan.</div><?php else:$groups=[];foreach($faqs as $f)$groups[$f['kategori']][]=$f;foreach($groups as $category=>$group):?><section class="faq-group"><h2><?=faq_public_h($category)?></h2><?php foreach($group as $faq):?><details class="faq-item" data-faq-item><summary><?=faq_public_h($faq['pertanyaan'])?></summary><div class="faq-answer"><?=faq_public_h($faq['jawaban'])?></div></details><?php endforeach;?></section><?php endforeach;?><p id="faqNoResult" class="faq-empty" hidden>Pertanyaan tidak ditemukan. Coba kata kunci lain.</p><?php endif;?></main>
<?php if($is_login) require_once __DIR__.'/../user/includes/footer.php'; else require_once __DIR__.'/../guest/includes/footer.php'; ?>
<script>
(function(){const input=document.getElementById('faqSearch'),items=[...document.querySelectorAll('[data-faq-item]')],no=document.getElementById('faqNoResult');if(!input)return;input.addEventListener('input',()=>{const q=input.value.trim().toLocaleLowerCase('id');let count=0;items.forEach(item=>{const show=item.textContent.toLocaleLowerCase('id').includes(q);item.hidden=!show;if(show)count++;});document.querySelectorAll('.faq-group').forEach(group=>{group.hidden=!group.querySelector('[data-faq-item]:not([hidden])')});if(no)no.hidden=count!==0;});})();
</script></body></html>
