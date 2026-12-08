<?php
require __DIR__ . '/_root.php';
$db = db();
try {
    $sudah = (bool) $db->query('SELECT 1 FROM bendahara LIMIT 1')->fetch();
} catch (PDOException $e) {
    if ($e->getCode() !== '42S02') throw $e; // 42S02 = tabel belum ada
    $sudah = false;
}
if ($sudah) {
    http_response_code(404);
    exit('Tidak ditemukan.');
}
mulai_sesi();
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $kunci = (string) (konfigurasi()['kunci_pasang'] ?? '');
    $user = trim(isian('username'));
    if ($kunci === '' || !hash_equals($kunci, isian('kunci'))) {
        $galat = 'Kunci pemasangan salah.';
    } elseif ($user === '' || mb_strlen($user) > 40 || strlen(isian('password')) < 8) {
        $galat = 'Isi username (maks. 40 huruf) dan password minimal 8 karakter.';
    } else {
        buat_skema($db);
        jalankan($db, 'INSERT INTO bendahara (username, hash) VALUES (?, ?)', [$user, password_hash(isian('password'), PASSWORD_DEFAULT)]);
        kembali('login.php', 'Pemasangan selesai. Silakan masuk.');
    }
}
kepala('Pemasangan');
echo '<h1>Pemasangan Buku Kas</h1>';
tampilkan_pesan($galat);
?>
<form method="post" class="kartu">
  <?= csrf_field() ?>
  <label>Kunci pemasangan (dari config.php)<input name="kunci" type="password" required></label>
  <label>Username bendahara<input name="username" maxlength="40" required autocomplete="username"></label>
  <label>Password (minimal 8 karakter)<input name="password" type="password" minlength="8" required autocomplete="new-password"></label>
  <button>Pasang</button>
</form>
<?php kaki();
