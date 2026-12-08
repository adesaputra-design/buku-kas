<?php
require __DIR__ . '/_root.php';
mulai_sesi();
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    try {
        if (login(db(), trim(isian('username')), isian('password'), $_SERVER['REMOTE_ADDR'] ?? '')) kembali('admin/index.php');
        $galat = 'Username atau password salah.';
    } catch (ValidasiGagal $e) {
        $galat = $e->getMessage();
    }
} elseif (isset($_GET['habis'])) {
    $galat = 'Sesi berakhir atau belum masuk. Silakan masuk; isian yang belum tersimpan perlu diulang.';
}
kepala('Login Bendahara');
echo '<h1>Login Bendahara</h1>';
tampilkan_pesan($galat);
?>
<form method="post" action="login.php" class="kartu">
  <?= csrf_field() ?>
  <label>Username<input name="username" required autocomplete="username"></label>
  <label>Password<input name="password" type="password" required autocomplete="current-password"></label>
  <button>Masuk</button>
</form>
<?php kaki();
