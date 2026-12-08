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
$b = $_GET['b'] ?? '';
$bulan = in_array($b, $periode, true) ? $b : bulan_awal($periode, bulan_sekarang());
$r = ringkasan($db);
$keluar = daftar_pengeluaran($db);

kepala('Kas ' . $p['nama_kelas'], false, 'anggota');
echo '<h1>Kas ' . e($p['nama_kelas']) . '</h1>';
echo '<p class="sub">Iuran ' . rupiah($p['iuran']) . ' per bulan. Pilih bulan untuk melihat siapa yang sudah bayar.</p>';

echo '<nav class="pilih" aria-label="Pilih bulan">';
foreach ($periode as $ym) {
    echo '<a href="index.php?k=' . e($k) . '&amp;b=' . $ym . '"' . ($ym === $bulan ? ' aria-current="true"' : '') . '>'
        . substr(label_bulan($ym), 0, 3) . '<small>' . substr($ym, 0, 4) . '</small></a>';
}
echo '</nav>';

echo daftar_bulan_html(tabel_iuran($db, bulan_sekarang()), $bulan);

echo '<h2>Kas kelas</h2><dl class="kas">'
    . '<div><dt>Iuran terkumpul</dt><dd>' . rupiah($r['iuran']) . '</dd></div>'
    . '<div><dt>Dana sukarela</dt><dd>' . rupiah($r['sukarela']) . '</dd></div>'
    . '<div><dt>Pengeluaran</dt><dd>' . rupiah($r['keluar']) . '</dd></div>'
    . '<div class="utama"><dt>Saldo</dt><dd>' . rupiah($r['saldo']) . '</dd></div></dl>';

echo '<h2>Pengeluaran</h2><div class="geser"><table><thead><tr><th>Tanggal</th><th>Untuk apa</th><th>Jumlah</th></tr></thead><tbody>';
foreach ($keluar as $x) {
    echo '<tr><td>' . tanggal_pendek($x['tanggal']) . '</td><td>' . e($x['keperluan']) . '</td><td class="angka">' . rupiah((int) $x['jumlah']) . '</td></tr>';
}
if (!$keluar) echo '<tr><td colspan="3">Belum ada pengeluaran.</td></tr>';
echo '</tbody></table></div>';
// Geser baris bulan agar bulan terpilih terlihat di tengah.
echo '<script src="assets/bulan.js"></script>';
kaki();
