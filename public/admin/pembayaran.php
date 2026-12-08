<?php
// Catat pembayaran dalam dua langkah: hitung (rincian), lalu simpan.
require __DIR__ . '/../_root.php';
wajib_login();
$db = db();
$galat = '';
$rincian = null;
$isi = ['id' => '', 'anak' => '', 'tanggal' => hari_ini(), 'nominal' => '', 'mode' => 'muka', 'catatan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    wajib_csrf();
    $aksi = isian('aksi');
    if ($aksi === 'hapus') {
        hapus_pembayaran($db, (int) isian('id'));
        kembali('pembayaran.php', 'Pembayaran dihapus.');
    }
    foreach (array_keys($isi) as $k) $isi[$k] = isian($k);

    if ($aksi !== 'batal') {
        try {
            $id = (int) $isi['id'] ?: null;
            $anak = (int) $isi['anak'];
            $nominal = parse_rupiah($isi['nominal']);
            parse_tanggal($isi['tanggal']);

            $pilihan = null;
            $dicentang = array_values(array_filter((array) ($_POST['bulan'] ?? []), 'is_string'));
            sort($dicentang);
            if (isian('pilih_manual') === '1') {
                $pilihan = $dicentang;
            } elseif ($id && ($lama = ambil_pembayaran($db, $id))
                && (int) $lama['anak_id'] === $anak && (int) $lama['nominal'] === $nominal
                && $isi['mode'] === ($lama['sukarela'] > 0 ? 'sukarela' : 'muka')) {
                $pilihan = array_keys($lama['bulan']); // pertahankan bulan semula
            }

            $berubah = $aksi === 'simpan' && implode(',', $dicentang) !== isian('dihitung');
            if ($aksi === 'simpan' && !$berubah) {
                if (!pakai_token_form(isian('token'))) {
                    kembali('pembayaran.php', 'Formulir ini sudah pernah dikirim. Periksa riwayat sebelum mengulang.');
                }
                simpan_pembayaran($db, $id, $anak, $isi['tanggal'], $nominal, $isi['mode'], $pilihan, $isi['catatan']);
                kembali('pembayaran.php', 'Pembayaran disimpan.');
            }
            if ($berubah) $galat = 'Pilihan bulan berubah. Periksa rincian di bawah, lalu tekan Simpan lagi.';
            $rincian = pratinjau_pembayaran($db, $id, $anak, $nominal, $isi['mode'], $pilihan);
        } catch (ValidasiGagal $e) {
            $galat = $e->getMessage();
        }
    }
} elseif (isset($_GET['ubah']) && ($lama = ambil_pembayaran($db, (int) $_GET['ubah']))) {
    $isi = ['id' => (string) $lama['id'], 'anak' => (string) $lama['anak_id'], 'tanggal' => $lama['tanggal'],
        'nominal' => (string) $lama['nominal'], 'mode' => $lama['sukarela'] > 0 ? 'sukarela' : 'muka', 'catatan' => $lama['catatan']];
}

$anak = array_filter(daftar_anak($db), fn($a) => $a['aktif'] || (string) $a['id'] === $isi['anak']);
$nama = array_column($anak, 'nama', 'id');
$tersembunyi = function (array $data): string {
    $h = '';
    foreach ($data as $k => $v) $h .= '<input type="hidden" name="' . $k . '" value="' . e((string) $v) . '">';
    return $h;
};

kepala('Pembayaran', true);
echo '<h1>Pembayaran</h1>';
tampilkan_pesan($galat);

if ($rincian):
    $terisi = array_column($rincian['baris'], null, 'bulan');
    $dihitung = array_keys($terisi);
    sort($dihitung);
    $terbuka = $rincian['terbuka'];
    usort($terbuka, fn($x, $y) => $x['bulan'] <=> $y['bulan']);
?>
<form method="post" action="pembayaran.php" class="kartu">
  <?= csrf_field() ?>
  <?= $tersembunyi($isi + ['token' => token_form(), 'dihitung' => implode(',', $dihitung), 'pilih_manual' => '1']) ?>
  <p><b><?= e($nama[(int) $isi['anak']] ?? '') ?></b> membayar <b><?= rupiah(parse_rupiah($isi['nominal'])) ?></b>
     (<?= $isi['mode'] === 'muka' ? 'bayar di muka' : 'plus sukarela' ?>)</p>
  <p>Bulan yang diisi (ubah centang bila perlu):</p>
  <?php foreach ($terbuka as $t):
      $baris = $terisi[$t['bulan']] ?? null; ?>
    <label><input type="checkbox" name="bulan[]" value="<?= $t['bulan'] ?>"<?= $baris ? ' checked' : '' ?>><?= label_bulan($t['bulan']) ?>
      <?php if ($baris): ?> — <?= rupiah($baris['nominal']) ?><?= $baris['nominal'] < $t['kurang'] ? ' (cicilan, kurang ' . rupiah($t['kurang'] - $baris['nominal']) . ')' : ' (lunas)' ?>
      <?php elseif ($t['kurang'] < $t['target']): ?> — kurang <?= rupiah($t['kurang']) ?><?php endif ?></label>
  <?php endforeach ?>
  <?php if (!$terbuka): ?><p>Tidak ada bulan yang masih perlu dibayar.</p><?php endif ?>
  <p>Dana sukarela: <b><?= rupiah($rincian['sukarela']) ?></b></p>
  <?php if ($rincian['peringatan']): ?><p class="galat"><?= e($rincian['peringatan']) ?></p><?php endif ?>
  <div class="aksi">
    <button name="aksi" value="simpan">Simpan</button>
    <button name="aksi" value="hitung" class="kedua">Hitung ulang</button>
    <button name="aksi" value="batal" class="kedua">Kembali</button>
  </div>
</form>
<?php else: ?>
<form method="post" action="pembayaran.php" class="kartu">
  <?= csrf_field() ?>
  <?= $tersembunyi(['id' => $isi['id']]) ?>
  <label>Nama anak<select name="anak" required>
    <option value="">— pilih —</option>
    <?php foreach ($nama as $idAnak => $n): ?>
      <option value="<?= (int) $idAnak ?>"<?= (string) $idAnak === $isi['anak'] ? ' selected' : '' ?>><?= e($n) ?></option>
    <?php endforeach ?>
  </select></label>
  <label>Tanggal diterima<input type="date" name="tanggal" required max="<?= hari_ini() ?>" value="<?= e($isi['tanggal']) ?>"></label>
  <label>Nominal diterima (Rp)<input name="nominal" inputmode="numeric" required value="<?= e($isi['nominal']) ?>"></label>
  <label><input type="radio" name="mode" value="muka"<?= $isi['mode'] !== 'sukarela' ? ' checked' : '' ?>>Bayar di muka / cicil (semua uang untuk iuran)</label>
  <label><input type="radio" name="mode" value="sukarela"<?= $isi['mode'] === 'sukarela' ? ' checked' : '' ?>>Plus sukarela (lunasi bulan, kelebihannya sukarela)</label>
  <label>Catatan (opsional, hanya untuk bendahara)<input name="catatan" maxlength="200" value="<?= e($isi['catatan']) ?>"></label>
  <div class="aksi"><button name="aksi" value="hitung">Lihat rincian</button><?= $isi['id'] !== '' ? ' <a href="pembayaran.php">Batal ubah</a>' : '' ?></div>
</form>
<?php endif ?>
<h2>Riwayat</h2>
<div class="geser"><table class="rincian">
  <thead><tr><th>Tanggal</th><th>Nama</th><th>Diterima</th><th>Untuk bulan</th><th>Sukarela</th><th></th></tr></thead>
  <tbody>
  <?php foreach (daftar_pembayaran($db) as $x): ?>
    <tr>
      <td><?= tanggal_pendek($x['tanggal']) ?></td>
      <td><?= e($x['nama']) ?><?= $x['catatan'] !== '' ? '<br><small>' . e($x['catatan']) . '</small>' : '' ?></td>
      <td class="angka"><?= rupiah((int) $x['nominal']) ?></td>
      <td><?= implode(', ', array_map('label_bulan', array_keys($x['bulan']))) ?: '—' ?></td>
      <td class="angka"><?= $x['sukarela'] > 0 ? rupiah($x['sukarela']) : '—' ?></td>
      <td>
        <a href="pembayaran.php?ubah=<?= (int) $x['id'] ?>">Ubah</a>
        <form method="post" action="pembayaran.php" onsubmit="return confirm('Hapus pembayaran ini?')">
          <?= csrf_field() ?><?= $tersembunyi(['aksi' => 'hapus', 'id' => $x['id']]) ?><button class="bahaya">Hapus</button>
        </form>
      </td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php kaki();
