<?php
require_once __DIR__ . '/../includes/hak_akses.php';
require_once __DIR__ . '/../../config/koneksi.php';
if (!isset($_SESSION['id_admin'])) { header('Location: ../login.php'); exit; }
cekAkses('faq');
if (empty($_SESSION['csrf_faq_admin'])) $_SESSION['csrf_faq_admin'] = bin2hex(random_bytes(24));
$csrf = $_SESSION['csrf_faq_admin'];
$message = ''; $error = '';
$edit = ['id_faq'=>0,'kategori'=>'Umum','pertanyaan'=>'','jawaban'=>'','urutan'=>0,'aktif'=>1];

function faq_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, (string)($_POST['csrf_faq'] ?? ''))) {
        $error = 'Sesi formulir tidak valid. Muat ulang halaman.';
    } else {
        $action = (string)($_POST['action'] ?? 'save');
        $id = (int)($_POST['id_faq'] ?? 0);
        if ($action === 'delete') {
            $st = mysqli_prepare($conn, 'DELETE FROM faq WHERE id_faq=?');
            if ($st) { mysqli_stmt_bind_param($st, 'i', $id); if (mysqli_stmt_execute($st)) $message = 'FAQ berhasil dihapus.'; else $error = 'FAQ gagal dihapus.'; mysqli_stmt_close($st); }
            else $error = 'Tidak dapat menyiapkan penghapusan FAQ.';
        } elseif ($action === 'toggle') {
            $st = mysqli_prepare($conn, 'UPDATE faq SET aktif=IF(aktif=1,0,1) WHERE id_faq=?');
            if ($st) { mysqli_stmt_bind_param($st, 'i', $id); if (mysqli_stmt_execute($st)) $message = 'Status FAQ diperbarui.'; else $error = 'Status FAQ gagal diperbarui.'; mysqli_stmt_close($st); }
            else $error = 'Tidak dapat memperbarui status FAQ.';
        } else {
            $kategori = trim((string)($_POST['kategori'] ?? 'Umum'));
            $pertanyaan = trim((string)($_POST['pertanyaan'] ?? ''));
            $jawaban = trim((string)($_POST['jawaban'] ?? ''));
            $urutan = (int)($_POST['urutan'] ?? 0);
            $aktif = isset($_POST['aktif']) ? 1 : 0;
            if ($kategori === '') $kategori = 'Umum';
            if ($pertanyaan === '' || $jawaban === '') $error = 'Pertanyaan dan jawaban wajib diisi.';
            elseif (mb_strlen($pertanyaan) > 255) $error = 'Pertanyaan maksimal 255 karakter.';
            else {
                if ($id > 0) {
                    $st = mysqli_prepare($conn, 'UPDATE faq SET kategori=?,pertanyaan=?,jawaban=?,urutan=?,aktif=? WHERE id_faq=?');
                    if ($st) { mysqli_stmt_bind_param($st, 'sssiii', $kategori, $pertanyaan, $jawaban, $urutan, $aktif, $id); }
                } else {
                    $st = mysqli_prepare($conn, 'INSERT INTO faq(kategori,pertanyaan,jawaban,urutan,aktif) VALUES(?,?,?,?,?)');
                    if ($st) { mysqli_stmt_bind_param($st, 'sssii', $kategori, $pertanyaan, $jawaban, $urutan, $aktif); }
                }
                if (isset($st) && $st) {
                    if (mysqli_stmt_execute($st)) { $message = $id > 0 ? 'FAQ berhasil diperbarui.' : 'FAQ berhasil ditambahkan.'; }
                    else $error = 'FAQ gagal disimpan: ' . mysqli_stmt_error($st);
                    mysqli_stmt_close($st);
                } elseif (!$error) $error = 'Tidak dapat menyiapkan penyimpanan FAQ.';
            }
        }
    }
}
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $st = mysqli_prepare($conn, 'SELECT * FROM faq WHERE id_faq=? LIMIT 1');
    if ($st) { mysqli_stmt_bind_param($st, 'i', $id); mysqli_stmt_execute($st); $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st)); mysqli_stmt_close($st); if ($row) $edit = $row; }
}
$rows = [];
$q = mysqli_query($conn, 'SELECT * FROM faq ORDER BY urutan ASC,id_faq DESC');
if ($q) while ($r = mysqli_fetch_assoc($q)) $rows[] = $r;
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Kelola FAQ</title><link rel="stylesheet" href="../assets/css/admin.css"><style>
.faq-admin-wrap{max-width:1180px;padding:24px}.faq-admin-head{margin-bottom:20px}.faq-admin-head p{color:#65788a}.faq-admin-grid{display:grid;grid-template-columns:minmax(280px,.85fr) minmax(0,1.4fr);gap:18px;align-items:start}.faq-panel{background:#fff;border:1px solid #e3e8ee;border-radius:14px;padding:20px;box-shadow:0 4px 14px rgba(16,42,67,.04)}.faq-panel h2{margin:0 0 16px;color:#102a43;font-size:18px}.faq-field{display:block;margin:12px 0;color:#334e68;font-size:13px;font-weight:600}.faq-field input,.faq-field textarea,.faq-field select{display:block;width:100%;box-sizing:border-box;margin-top:6px;padding:11px;border:1px solid #d5dee7;border-radius:8px;font:inherit;font-weight:400}.faq-field textarea{min-height:125px;resize:vertical}.faq-actions{display:flex;gap:8px;flex-wrap:wrap}.faq-btn{border:0;border-radius:8px;padding:10px 14px;background:#102a43;color:#fff;text-decoration:none;cursor:pointer}.faq-btn.secondary{background:#edf2f7;color:#243b53}.faq-table-wrap{overflow:auto}.faq-table{width:100%;border-collapse:collapse;min-width:560px}.faq-table th,.faq-table td{text-align:left;padding:12px;border-bottom:1px solid #edf0f3;vertical-align:top;font-size:13px}.faq-table th{color:#627d98}.faq-chip{display:inline-block;padding:4px 8px;border-radius:20px;background:#eef3f8;font-size:11px}.faq-alert{padding:12px 14px;border-radius:9px;margin:10px 0;background:#eef8f2;color:#276749}.faq-alert.error{background:#fff1f0;color:#a12d2d}@media(max-width:850px){.faq-admin-grid{grid-template-columns:1fr}.faq-admin-wrap{padding:16px}}
</style></head><body><div class="admin-layout"><?php require_once __DIR__.'/../includes/sidebar.php';?><main class="admin-main"><?php require_once __DIR__.'/../includes/navbar.php';?><section class="admin-content"><div class="faq-admin-wrap"><header class="faq-admin-head"><h1>Kelola FAQ</h1><p>Tambah, ubah, urutkan, aktifkan, atau hapus pertanyaan yang tampil untuk pelanggan.</p></header>
<?php if($message):?><div class="faq-alert"><?=faq_h($message)?></div><?php endif;?><?php if($error):?><div class="faq-alert error"><?=faq_h($error)?></div><?php endif;?>
<div class="faq-admin-grid"><section class="faq-panel"><h2><?=$edit['id_faq']?'Edit Pertanyaan':'Tambah Pertanyaan'?></h2><form method="post"><input type="hidden" name="csrf_faq" value="<?=faq_h($csrf)?>"><input type="hidden" name="id_faq" value="<?=(int)$edit['id_faq']?>"><input type="hidden" name="action" value="save"><label class="faq-field">Kategori<input name="kategori" maxlength="80" value="<?=faq_h($edit['kategori'])?>" placeholder="Contoh: Pesanan" required></label><label class="faq-field">Pertanyaan<input name="pertanyaan" maxlength="255" value="<?=faq_h($edit['pertanyaan'])?>" required></label><label class="faq-field">Jawaban<textarea name="jawaban" required><?=faq_h($edit['jawaban'])?></textarea></label><label class="faq-field">Urutan tampil<input name="urutan" type="number" value="<?=(int)$edit['urutan']?>"></label><label class="faq-field"><input type="checkbox" name="aktif" value="1" <?=$edit['aktif']?'checked':''?>> Tampilkan kepada pelanggan</label><div class="faq-actions"><button class="faq-btn" type="submit">Simpan FAQ</button><a class="faq-btn secondary" href="index.php">Bersihkan Form</a></div></form></section>
<section class="faq-panel"><h2>Daftar FAQ (<?=count($rows)?>)</h2><div class="faq-table-wrap"><table class="faq-table"><thead><tr><th>Pertanyaan</th><th>Kategori</th><th>Status</th><th>Aksi</th></tr></thead><tbody><?php if(!$rows):?><tr><td colspan="4">Belum ada FAQ. Tambahkan pertanyaan melalui formulir.</td></tr><?php else:foreach($rows as $r):?><tr><td><strong><?=faq_h($r['pertanyaan'])?></strong><br><small><?=faq_h(mb_strimwidth($r['jawaban'],0,110,'…'))?></small></td><td><?=faq_h($r['kategori'])?></td><td><span class="faq-chip"><?=$r['aktif']?'Aktif':'Nonaktif'?></span></td><td><div class="faq-actions"><a class="faq-btn secondary" href="?edit=<?=(int)$r['id_faq']?>">Edit</a><form method="post"><input type="hidden" name="csrf_faq" value="<?=faq_h($csrf)?>"><input type="hidden" name="id_faq" value="<?=(int)$r['id_faq']?>"><button class="faq-btn secondary" name="action" value="toggle" type="submit"><?=$r['aktif']?'Nonaktifkan':'Aktifkan'?></button><button class="faq-btn secondary" name="action" value="delete" type="submit" onclick="return confirm('Hapus FAQ ini?')">Hapus</button></form></div></td></tr><?php endforeach;endif;?></tbody></table></div></section></div></div></section></main></div><script src="../assets/js/admin.js"></script></body></html>
