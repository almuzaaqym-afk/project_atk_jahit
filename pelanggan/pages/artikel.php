<?php
// Kompatibilitas URL lama: halaman artikel publik dipusatkan di /artikelnya/.
$id = (int)($_GET['id'] ?? 0);
$target = '/project_atk_jahit/artikelnya/';
if ($id > 0) $target .= '?id=' . $id;
header('Location: ' . $target, true, 302);
exit;
