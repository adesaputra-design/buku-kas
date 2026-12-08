<?php
require __DIR__ . '/../_root.php';
wajib_login();
$db = db();
$p = pengaturan($db);
$cicilan = daftar_cicilan($db);

kepala('Beranda', true);
echo '<h1>' . e($p['nama_kelas']) . '</h1>';
tampilkan_pesan();
echo ringkasan_html(ringkasan($db));
echo '<h2>Pembayaran per bulan</h2>';
echo tabel_html(tabel_iuran($db, bulan_sekarang()), periode_bulan($p['awal_periode']), false);
if ($cicilan) {
    echo '<h2>Cicilan belum lunas</h2><ul>';
    foreach ($cicilan as $c) {
        echo '<li>' . e($c['nama']) . ', ' . label_bulan($c['bulan']) . ': terbayar ' . rupiah($c['terbayar']) . ', kurang ' . rupiah($c['kurang']) . '</li>';
    }
    echo '</ul>';
}
kaki();
