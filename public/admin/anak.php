<?php
require __DIR__ . '/../_root.php';
wajib_login();
$db = db();
$galat = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $id = (int) isian('id');
    try {
        switch (isian('aksi')) {
            case 'tambah':
                tambah_anak($db, isian('nama'), isian('mulai'));
                kembali('anak.php', 'Anak ditambahkan.');
            case 'banyak':
                $h = tambah_banyak_anak($db, isian('daftar'), isian('mulai'));
                $pesan = $h['ditambah'] . ' anak ditambahkan.';
                if ($h['dilewati']) $pesan .= ' Dilewati karena sudah ada: ' . implode(', ', $h['dilewati']) . '.';
                kembali('anak.php', $pesan);
            case 'ubah':
                ubah_anak($db, $id, isian('nama'), isian('mulai'), isian('aktif') === '1');
                kembali('anak.php', 'Data anak disimpan.');
            case 'bebas':
                $dipilih = array_values(array_filter((array) ($_POST['bulan'] ?? []), 'is_string'));
                $lama = catatan_anak($db, $id)['bebas'];
                set_bebas($db, $id, array_values(array_diff($dipilih, $lama)), true);
                set_bebas($db, $id, array_values(array_diff($lama, $dipilih)), false);
                kembali("anak.php?ubah=$id", 'Bebas iuran disimpan.');
            case 'hapus':
                hapus_anak($db, $id);
                kembali('anak.php', 'Anak dihapus.');
        }
    } catch (ValidasiGagal $e) {
        $galat = $e->getMessage();
    }
}
$p = pengaturan($db);
$periode = semua_bulan($db);
$semua = daftar_anak($db);
$ubah = null;
foreach ($semua as $a) {
    if ((int) $a['id'] === (int) ($_GET['ubah'] ?? 0)) $ubah = $a;
}
$gagal = $galat !== '';

kepala('Anak', true);
echo '<h1>Data anak</h1>';
tampilkan_pesan($galat);

if ($ubah):
    $c = catatan_anak($db, (int) $ubah['id']);
?>
<form method="post" class="kartu">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= (int) $ubah['id'] ?>">
  <label>Nama<input name="nama" maxlength="60" required value="<?= e($gagal && isian('aksi') === 'ubah' ? isian('nama') : $ubah['nama']) ?>"></label>
  <label>Ditagih mulai<select name="mulai"><?= pilihan_bulan($periode, $ubah['mulai']) ?></select></label>
  <label><input type="checkbox" name="aktif" value="1" <?= $ubah['aktif'] ? 'checked' : '' ?>>Aktif (hilangkan centang bila pindah sekolah)</label>
  <div class="aksi"><button>Simpan</button> <a href="anak.php">Batal</a></div>
</form>
<form method="post" class="kartu">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="bebas"><input type="hidden" name="id" value="<?= (int) $ubah['id'] ?>">
  <p><b>Bebas iuran</b> — centang bulan yang dibebaskan. Anggota melihatnya sama seperti lunas.</p>
  <?php foreach ($periode as $ym):
      $status = status_bulan($ym, $ubah['mulai'], $c['terbayar'], $c['bebas'], bulan_sekarang());
      if (in_array($status, ['lunas', 'tidak_ditagih'], true)) continue; ?>
    <label><input type="checkbox" name="bulan[]" value="<?= $ym ?>" <?= $status === 'bebas' ? 'checked' : '' ?>><?= label_bulan($ym) ?><?= $status === 'sebagian' ? ' (sudah dicicil)' : '' ?></label>
  <?php endforeach ?>
  <button>Simpan bebas iuran</button>
</form>
<?php else: ?>
<form method="post" action="anak.php" class="kartu">
  <?= csrf_field() ?>
  <input type="hidden" name="aksi" value="tambah">
  <label>Nama anak<input name="nama" maxlength="60" required value="<?= e($gagal ? isian('nama') : '') ?>"></label>
  <label>Ditagih mulai<select name="mulai"><?= pilihan_bulan($periode, $gagal ? isian('mulai') : $periode[0]) ?></select></label>
  <button>Tambah anak</button>
</form>
<details class="kartu"<?= $gagal && isian('aksi') === 'banyak' ? ' open' : '' ?>>
  <summary>Tambah banyak nama sekaligus</summary>
  <form method="post" action="anak.php">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="banyak">
    <label>Satu nama per baris (nomor urut boleh ikut)<textarea name="daftar" rows="10" required><?= e($gagal ? isian('daftar') : '') ?></textarea></label>
    <label>Ditagih mulai<select name="mulai"><?= pilihan_bulan($periode, $periode[0]) ?></select></label>
    <button>Tambah semua</button>
  </form>
</details>
<?php endif ?>
<div class="geser"><table class="rincian">
  <thead><tr><th>Nama</th><th>Ditagih mulai</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($semua as $a): ?>
    <tr>
      <td><?= e($a['nama']) ?><?= $a['aktif'] ? '' : ' (nonaktif)' ?></td>
      <td><?= label_bulan($a['mulai']) ?></td>
      <td>
        <a href="anak.php?ubah=<?= (int) $a['id'] ?>">Ubah / bebas</a>
        <form method="post" action="anak.php" onsubmit="return confirm('Hapus anak ini?')">
          <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
          <button class="bahaya">Hapus</button>
        </form>
      </td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php kaki();
