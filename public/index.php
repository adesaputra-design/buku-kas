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
$periode = rentang_bulan($p['awal_periode'], bulan_sekarang());
$b = $_GET['b'] ?? '';
$bulan = in_array($b, $periode, true) ? $b : bulan_awal($periode, bulan_sekarang());
$r = ringkasan($db);

const PER_HALAMAN = 5;
$keluar = daftar_pengeluaran($db);
$jumlahHalaman = max(1, (int) ceil(count($keluar) / PER_HALAMAN));
$h = $_GET['h'] ?? 1;
$halaman = min($jumlahHalaman, max(1, is_string($h) ? (int) $h : 1));
$tautan = fn(int $n) => 'index.php?k=' . e($k) . '&amp;b=' . $bulan . '&amp;h=' . $n . '#pengeluaran';

kepala('Kas Kelas Santri ' . $p['nama_kelas'], false, 'anggota');
echo '<h1 class="judul">Kas Kelas Santri<br>' . e($p['nama_kelas']) . '</h1>';
echo '<blockquote class="kutipan"><p>“Bersegeralah kalian untuk mengeluarkan sedekah, karena sungguh bencana tak dapat melewati sedekah” (HR Thabrani)</p></blockquote>';
echo '<p class="sub">Iuran ' . rupiah($p['iuran']) . ' per bulan.</p>';

echo '<h2>Kas kelas</h2><dl class="kas">'
    . '<div><dt>Iuran terkumpul</dt><dd>' . rupiah($r['iuran']) . '</dd></div>'
    . '<div><dt>Dana sukarela</dt><dd>' . rupiah($r['sukarela']) . '</dd></div>'
    . '<div><dt>Pengeluaran</dt><dd>' . rupiah($r['keluar']) . '</dd></div>'
    . '<div class="utama"><dt>Saldo</dt><dd>' . rupiah($r['saldo']) . '</dd></div></dl>';

echo '<h2 id="pengeluaran">Pengeluaran</h2><div class="geser"><table><thead><tr><th>Tanggal</th><th>Untuk apa</th><th>Jumlah</th></tr></thead><tbody>';
foreach (array_slice($keluar, ($halaman - 1) * PER_HALAMAN, PER_HALAMAN) as $x) {
    echo '<tr><td>' . tanggal_pendek($x['tanggal']) . '</td><td>' . e($x['keperluan']) . '</td><td class="angka">' . rupiah((int) $x['jumlah']) . '</td></tr>';
}
if (!$keluar) echo '<tr><td colspan="3">Belum ada pengeluaran.</td></tr>';
echo '</tbody></table></div>';
if ($jumlahHalaman > 1) {
    echo '<nav class="halaman" aria-label="Halaman pengeluaran">'
        . ($halaman > 1 ? '<a href="' . $tautan($halaman - 1) . '">‹ Sebelumnya</a>' : '<span></span>')
        . '<span>Halaman ' . $halaman . ' dari ' . $jumlahHalaman . '</span>'
        . ($halaman < $jumlahHalaman ? '<a href="' . $tautan($halaman + 1) . '">Berikutnya ›</a>' : '<span></span>')
        . '</nav>';
}

echo '<h2 id="bulan">Iuran per bulan</h2>';
echo '<form method="get" action="index.php#bulan" class="pilih-bulan"><input type="hidden" name="k" value="' . e($k) . '">'
    . '<select name="b" aria-label="Pilih bulan">';
foreach (per_tahun_ajaran($periode) as $tahun => $setahun) {
    echo '<optgroup label="' . $tahun . '">';
    foreach ($setahun as $ym) {
        echo '<option value="' . $ym . '"' . ($ym === $bulan ? ' selected' : '') . '>' . label_bulan($ym) . '</option>';
    }
    echo '</optgroup>';
}
echo '</select><button>Tampilkan</button></form>';
echo daftar_bulan_html(tabel_iuran($db, bulan_sekarang()), $bulan);
echo '<script src="assets/bulan.js"></script>';
kaki();
