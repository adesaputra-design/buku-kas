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
$tahunan = per_tahun_ajaran(rentang_bulan($p['awal_periode'], bulan_sekarang()));
$t = $_GET['t'] ?? '';
if (!is_string($t) || !isset($tahunan[$t])) {
    $t = array_key_first($tahunan);
    foreach ($tahunan as $label => $setahun) {
        if (in_array(bulan_sekarang(), $setahun, true)) $t = $label;
    }
}
echo '<nav aria-label="Tahun ajaran">';
foreach (array_keys($tahunan) as $label) {
    echo '<a href="index.php?t=' . urlencode($label) . '">' . ($label === $t ? '<b>' . $label . '</b>' : $label) . '</a>';
}
echo '</nav>';
echo tabel_html(tabel_iuran($db, bulan_sekarang()), $tahunan[$t]);
if ($cicilan) {
    echo '<h2>Cicilan belum lunas</h2><ul>';
    foreach ($cicilan as $c) {
        echo '<li>' . e($c['nama']) . ', ' . label_bulan($c['bulan']) . ': terbayar ' . rupiah($c['terbayar']) . ', kurang ' . rupiah($c['kurang']) . '</li>';
    }
    echo '</ul>';
}
kaki();
