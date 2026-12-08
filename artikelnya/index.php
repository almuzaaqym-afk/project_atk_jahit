<?php
if (session_status() === PHP_SESSION_NONE) session_start();
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/../config/koneksi.php';
$id = (int)($_GET['id'] ?? 0);
$artikel = null;
$related = [];
if ($id > 0) {
    $st = mysqli_prepare($conn, "SELECT a.id_artikel,a.judul,a.isi,a.tanggal_terbit,a.thumbnail,a.ringkasan,ad.nama AS nama_penulis FROM artikel a LEFT JOIN admin ad ON ad.id_admin=a.id_admin WHERE a.id_artikel=? AND a.status='Terbit' AND (a.tanggal_terbit IS NULL OR a.tanggal_terbit<=NOW()) LIMIT 1");
    if ($st) {
        mysqli_stmt_bind_param($st, 'i', $id);
        mysqli_stmt_execute($st);
        $artikel = mysqli_fetch_assoc(mysqli_stmt_get_result($st));
        mysqli_stmt_close($st);
    }
}
if ($artikel) {
    $st = mysqli_prepare($conn, "SELECT id_artikel,judul,ringkasan,tanggal_terbit FROM artikel WHERE status='Terbit' AND id_artikel<>? AND (tanggal_terbit IS NULL OR tanggal_terbit<=NOW()) ORDER BY COALESCE(tanggal_terbit,created_at) DESC,id_artikel DESC LIMIT 3");
    if ($st) {
        mysqli_stmt_bind_param($st, 'i', $id);
        mysqli_stmt_execute($st);
        $rs = mysqli_stmt_get_result($st);
        while ($row = mysqli_fetch_assoc($rs)) $related[] = $row;
        mysqli_stmt_close($st);
    }
}
function artikelnya_h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
$paragraphs = $artikel ? preg_split('/\R{2,}/u', trim((string)$artikel['isi'])) : [];
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="<?=artikelnya_h($artikel['ringkasan'] ?? 'Artikel dan informasi dari Ranita Jaya ATK & Alat Jahit.')?>">
<title><?= $artikel ? artikelnya_h($artikel['judul']) : 'Artikel tidak ditemukan' ?> | Ranita Jaya</title>
<style>
*{box-sizing:border-box}html{overflow-x:hidden}body{margin:0;background:#f4f6f8;color:#263b4d;font-family:Arial,Helvetica,sans-serif;line-height:1.7}.editorial-header{background:#102a43;color:#fff;padding:18px 22px}.editorial-header-inner{max-width:1120px;margin:auto;display:flex;justify-content:space-between;align-items:center;gap:18px}.editorial-brand{display:flex;align-items:center;gap:12px;color:#fff;text-decoration:none;font-weight:700}.editorial-brand img{width:48px;height:48px;object-fit:contain;background:#fff;border-radius:10px}.editorial-brand span{display:block;font-size:12px;color:#dbe5ec;font-weight:400}.editorial-back{color:#f0d8a7;text-decoration:none;font-weight:700;font-size:13px}.article-wrap{max-width:980px;margin:38px auto 64px;padding:0 18px}.article-back-mobile{display:inline-block;margin:0 0 16px;color:#345b78;text-decoration:none;font-weight:700}.article-paper{background:#fff;border:1px solid #e4eaf0;border-radius:18px;padding:clamp(24px,5vw,58px);box-shadow:0 8px 28px rgba(16,42,67,.05);min-width:0}.article-kicker{display:inline-block;color:#9b7740;font-size:11px;font-weight:800;letter-spacing:1.5px;text-transform:uppercase;margin-bottom:12px}.article-meta{display:flex;flex-wrap:wrap;gap:8px 15px;color:#8293a2;font-size:13px;margin-bottom:14px}.article-title{font-size:clamp(30px,5vw,48px);line-height:1.18;color:#102a43;margin:0 0 18px;overflow-wrap:anywhere;word-break:break-word}.article-lead{font-size:18px;line-height:1.8;color:#526779;border-left:4px solid #c7a56a;padding:2px 0 2px 18px;margin:0 0 28px;overflow-wrap:anywhere;word-break:break-word}.article-cover{display:block;width:100%;max-height:520px;object-fit:cover;border-radius:13px;margin:25px 0 32px}.article-body{max-width:760px;margin:0 auto;color:#354b5f;font-size:17px;line-height:1.95;white-space:normal;overflow-wrap:anywhere;word-break:break-word;hyphens:auto;text-align:left}.article-body p{margin:0 0 1.35em}.article-body p:last-child{margin-bottom:0}.article-body img{max-width:100%;height:auto;border-radius:10px}.article-related{margin-top:28px}.article-related h2{color:#102a43;font-size:21px;margin:0 0 14px}.related-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}.related-item{display:block;min-width:0;padding:16px;border:1px solid #e4eaf0;border-radius:12px;text-decoration:none;background:#fff;color:#263b4d}.related-item strong{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere;line-height:1.4}.related-item span{display:block;margin-top:8px;color:#75889a;font-size:12px;line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere}.article-notfound{background:#fff;padding:35px;border:1px solid #e5eaf0;border-radius:16px}.article-notfound h1{color:#102a43}.article-notfound a{color:#345b78;font-weight:700}@media(max-width:700px){.editorial-header{padding:13px 15px}.editorial-brand img{width:40px;height:40px}.editorial-header-inner{align-items:flex-start}.editorial-back{font-size:12px;text-align:right}.article-wrap{margin:22px auto 40px}.article-paper{padding:24px 19px}.article-lead{font-size:16px}.article-body{font-size:15px;line-height:1.85}.related-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<header class="editorial-header"><div class="editorial-header-inner"><a class="editorial-brand" href="/project_atk_jahit/pelanggan/pages/blog.php"><img src="/project_atk_jahit/pelanggan/assets/images/logo.png" alt="Logo Ranita Jaya"><div>Ranita Jaya<span>ATK & Alat Jahit · Artikel dan Informasi</span></div></a><a class="editorial-back" href="/project_atk_jahit/pelanggan/pages/blog.php">← Semua Artikel</a></div></header>
<main class="article-wrap">
<?php if (!$artikel): ?>
<section class="article-notfound"><h1>Artikel tidak ditemukan</h1><p>Artikel belum diterbitkan atau sudah tidak tersedia.</p><a href="/project_atk_jahit/pelanggan/pages/blog.php">Kembali ke daftar artikel</a></section>
<?php else: ?>
<a class="article-back-mobile" href="/project_atk_jahit/pelanggan/pages/blog.php">← Kembali ke semua artikel</a>
<article class="article-paper">
    <span class="article-kicker">Artikel Ranita Jaya</span>
    <div class="article-meta"><span><?=!empty($artikel['tanggal_terbit'])?artikelnya_h(date('d F Y',strtotime($artikel['tanggal_terbit']))):'Informasi Ranita Jaya'?></span><?php if(!empty($artikel['nama_penulis'])): ?><span>Ditulis oleh <?=artikelnya_h($artikel['nama_penulis'])?></span><?php endif; ?></div>
    <h1 class="article-title"><?=artikelnya_h($artikel['judul'])?></h1>
    <?php if(!empty($artikel['ringkasan'])): ?><p class="article-lead"><?=artikelnya_h($artikel['ringkasan'])?></p><?php endif; ?>
    <?php if(!empty($artikel['thumbnail'])): ?><img class="article-cover" src="/project_atk_jahit/uploads/blog/<?=rawurlencode(basename($artikel['thumbnail']))?>" alt="<?=artikelnya_h($artikel['judul'])?>"><?php endif; ?>
    <div class="article-body"><?php foreach($paragraphs as $paragraph): ?><p><?=nl2br(artikelnya_h($paragraph))?></p><?php endforeach; ?></div>
</article>
<?php if($related): ?><section class="article-related"><h2>Artikel lainnya</h2><div class="related-grid"><?php foreach($related as $r): ?><a class="related-item" href="/project_atk_jahit/artikelnya/?id=<?=(int)$r['id_artikel']?>"><strong><?=artikelnya_h($r['judul'])?></strong><span><?=artikelnya_h($r['ringkasan']??'Baca artikel ini untuk informasi selengkapnya.')?></span></a><?php endforeach; ?></div></section><?php endif; ?>
<?php endif; ?>
</main>
</body>
</html>
