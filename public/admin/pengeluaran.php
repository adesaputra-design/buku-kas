<?php
require __DIR__ . '/../_root.php';
wajib_login();
$db = db();
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $id = (int) isian('id');
    if (isian('aksi') === 'hapus') {
        hapus_pengeluaran($db, $id);
        kembali('pengeluaran.php', 'Pengeluaran dihapus.');
    }
    try {
        $tanggal = parse_tanggal(isian('tanggal'));
        $jumlah = parse_rupiah(isian('jumlah'));
        $keperluan = periksa_teks(isian('keperluan'), 150, 'Keperluan');
        if (!pakai_token_form(isian('token'))) {
            kembali('pengeluaran.php', 'Formulir ini sudah pernah dikirim. Periksa daftar sebelum mengulang.');
        }
        simpan_pengeluaran($db, $id ?: null, $tanggal, $keperluan, $jumlah);
        kembali('pengeluaran.php', 'Pengeluaran disimpan.');
    } catch (ValidasiGagal $e) {
        $galat = $e->getMessage();
    }
}
$semua = daftar_pengeluaran($db);
$gagal = $galat !== '';
// Setelah isian ditolak, formulir harus tetap mengubah catatan yang sama.
$dicari = $gagal ? (int) isian('id') : (int) ($_GET['ubah'] ?? 0);
$ubah = null;
foreach ($semua as $x) {
    if ((int) $x['id'] === $dicari) $ubah = $x;
}
$nilai = fn(string $nama, string $awal) => e($gagal ? isian($nama) : $awal);
$saldo = ringkasan($db)['saldo'];

kepala('Pengeluaran', true);
echo '<h1>Pengeluaran</h1>';
tampilkan_pesan($galat);
echo '<p>Saldo kas: <b>' . rupiah($saldo) . '</b></p>';
if ($saldo < 0) echo '<p class="galat">Saldo minus. Periksa apakah ada pembayaran yang belum dicatat.</p>';
?>
<form method="post" action="pengeluaran.php" class="kartu">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="simpan">
  <input type="hidden" name="id" value="<?= $ubah ? (int) $ubah['id'] : '' ?>">
  <input type="hidden" name="token" value="<?= token_form() ?>">
  <label>Tanggal<input type="date" name="tanggal" required max="<?= hari_ini() ?>" value="<?= $nilai('tanggal', $ubah['tanggal'] ?? hari_ini()) ?>"></label>
  <label>Untuk apa<input name="keperluan" maxlength="150" required value="<?= $nilai('keperluan', $ubah['keperluan'] ?? '') ?>"></label>
  <label>Jumlah (Rp)<input name="jumlah" inputmode="numeric" required value="<?= $nilai('jumlah', isset($ubah['jumlah']) ? (string) $ubah['jumlah'] : '') ?>"></label>
  <div class="aksi"><button><?= $ubah ? 'Simpan perubahan' : 'Catat pengeluaran' ?></button><?= $ubah ? ' <a href="pengeluaran.php">Batal</a>' : '' ?></div>
</form>
<div class="geser"><table class="rincian">
  <thead><tr><th>Tanggal</th><th>Untuk apa</th><th>Jumlah</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($semua as $x): ?>
    <tr>
      <td><?= tanggal_pendek($x['tanggal']) ?></td>
      <td><?= e($x['keperluan']) ?></td>
      <td class="angka"><?= rupiah((int) $x['jumlah']) ?></td>
      <td>
        <a href="pengeluaran.php?ubah=<?= (int) $x['id'] ?>">Ubah</a>
        <form method="post" action="pengeluaran.php" onsubmit="return confirm('Hapus pengeluaran ini?')">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>">
          <button class="bahaya">Hapus</button>
        </form>
      </td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php kaki();
