<?php
require __DIR__ . '/../_root.php';
wajib_login();
$db = db();
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    try {
        switch (isian('aksi')) {
            case 'kelas':
                simpan_pengaturan($db, isian('nama_kelas'), parse_rupiah(isian('iuran')));
                kembali('pengaturan.php', 'Pengaturan disimpan.');
            case 'link':
                ganti_kode_link($db);
                kembali('pengaturan.php', 'Link diganti. Link lama tidak bisa dibuka lagi.');
            case 'password':
                ganti_password($db, isian('lama'), isian('baru'));
                kembali('pengaturan.php', 'Password diganti.');
        }
    } catch (ValidasiGagal $e) {
        $galat = $e->getMessage();
    }
}
$p = pengaturan($db);
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'], 2)), '/');
$link = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? '') . $folder . '/index.php?k=' . $p['kode_link'];

kepala('Pengaturan', true);
echo '<h1>Pengaturan</h1>';
tampilkan_pesan($galat);
?>
<div class="kartu">
  <label>Link untuk anggota (bagikan ke grup)<input id="link" readonly value="<?= e($link) ?>"></label>
  <div class="aksi">
    <button type="button" onclick="var i=document.getElementById('link');i.select();navigator.clipboard?navigator.clipboard.writeText(i.value):document.execCommand('copy');this.textContent='Tersalin'">Salin link</button>
    <a href="<?= e($link) ?>" target="_blank" rel="noopener noreferrer">Lihat</a>
    <form method="post" onsubmit="return confirm('Link lama akan mati. Lanjutkan?')">
      <?= csrf_field() ?><input type="hidden" name="aksi" value="link"><button class="bahaya">Ganti link</button>
    </form>
  </div>
</div>
<form method="post" class="kartu">
  <?= csrf_field() ?><input type="hidden" name="aksi" value="kelas">
  <label>Nama kelas<input name="nama_kelas" maxlength="60" required value="<?= e($p['nama_kelas']) ?>"></label>
  <label>Iuran per bulan (Rp)<input name="iuran" inputmode="numeric" required value="<?= (int) $p['iuran'] ?>"></label>
  <p class="legenda">Perubahan iuran hanya berlaku untuk bulan yang belum ada pembayarannya.</p>
  <button>Simpan</button>
</form>
<form method="post" class="kartu">
  <?= csrf_field() ?><input type="hidden" name="aksi" value="password">
  <label>Password lama<input type="password" name="lama" required autocomplete="current-password"></label>
  <label>Password baru (minimal 8 karakter)<input type="password" name="baru" required autocomplete="new-password"></label>
  <button>Ganti password</button>
</form>
<?php kaki();
