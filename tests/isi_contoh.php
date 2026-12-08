<?php
// Data contoh untuk mencoba di komputer sendiri: php tests/isi_contoh.php
// Hanya mau mengisi database lokal bernama "bukukas" yang masih kosong.
// Login contoh: bendahara / contoh-lokal-123
require __DIR__ . '/../src/bootstrap.php';
$db = db();
if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'bukukas') exit("Bukan database lokal 'bukukas'.\n");
buat_skema($db);
if ($db->query('SELECT COUNT(*) FROM anak')->fetchColumn() || $db->query('SELECT COUNT(*) FROM bendahara')->fetchColumn()) {
    exit("Database sudah berisi, tidak diubah.\n");
}
jalankan($db, 'INSERT INTO bendahara (username, hash) VALUES (?, ?)', ['bendahara', password_hash('contoh-lokal-123', PASSWORD_DEFAULT)]);
simpan_pengaturan($db, 'Kelas Contoh', 25000);
$andi = tambah_anak($db, 'Andi', '2026-07');
$bunga = tambah_anak($db, 'Bunga', '2026-12');
$citra = tambah_anak($db, 'Citra', '2026-07');
$dewi = tambah_anak($db, 'Dewi', '2026-07');
simpan_pembayaran($db, null, $andi, '2026-07-10', 125000, 'muka', null, '');
simpan_pembayaran($db, null, $bunga, '2026-12-02', 100000, 'sukarela', null, '');
simpan_pembayaran($db, null, $citra, '2026-08-03', 35000, 'muka', null, '');
set_bebas($db, $dewi, ['2026-07', '2026-08'], true);
simpan_pengeluaran($db, null, '2026-09-12', 'Beli sapu dan pengki', 35000);
echo "Terisi. Link anggota: http://localhost:8000/index.php?k=", pengaturan($db)['kode_link'], "\n";
