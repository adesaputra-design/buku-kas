<?php
// Halaman pantau untuk anggota: hanya baca, tanpa login, lewat link berkode.
require __DIR__ . '/_root.php';
$db = db();
$p = pengaturan($db);
$k = $_GET['k'] ?? '';
if (!is_string($k) || !hash_equals($p['kode_link'], $k)) {
    http_response_code(404);
    kepala('Buku Kas Kelas');
    echo '<h1>Buku Kas Kelas</h1><p>Buka halaman ini lewat link yang dibagikan bendahara.</p>'
        . '<p><a href="login.php">Login bendahara</a></p>';
    kaki();
    exit;
}
$periode = periode_bulan($p['awal_periode']);
$keluar = daftar_pengeluaran($db);

kepala('Iuran ' . $p['nama_kelas']);
echo '<h1>Iuran ' . e($p['nama_kelas']) . '</h1>';
echo '<p>' . label_bulan($periode[0]) . ' – ' . label_bulan($periode[11]) . ' · ' . rupiah($p['iuran']) . ' per bulan</p>';
echo ringkasan_html(ringkasan($db));
echo '<h2>Pembayaran per bulan</h2>';
echo tabel_html(tabel_iuran($db, bulan_sekarang()), $periode, true);
echo '<h2>Pengeluaran</h2><div class="geser"><table><thead><tr><th>Tanggal</th><th>Untuk apa</th><th>Jumlah</th></tr></thead><tbody>';
foreach ($keluar as $x) {
    echo '<tr><td>' . tanggal_pendek($x['tanggal']) . '</td><td>' . e($x['keperluan']) . '</td><td class="angka">' . rupiah((int) $x['jumlah']) . '</td></tr>';
}
if (!$keluar) echo '<tr><td colspan="3">Belum ada pengeluaran.</td></tr>';
echo '</tbody></table></div>';
kaki();
