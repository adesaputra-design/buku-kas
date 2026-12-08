<?php
require __DIR__ . '/../_root.php';
wajib_login();
$rekap = rekap_sukarela(db());

kepala('Dana sukarela', true);
echo '<h1>Dana sukarela</h1><p>Hanya bendahara yang melihat halaman ini. Total: <b>' . rupiah(array_sum(array_column($rekap, 'total'))) . '</b></p>';
echo '<div class="geser"><table><thead><tr><th>Nama anak</th><th>Rincian</th><th>Total</th></tr></thead><tbody>';
foreach ($rekap as $r) {
    $rincian = array_map(fn($x) => tanggal_pendek($x['tanggal']) . ': ' . rupiah($x['nominal']), $r['rincian']);
    echo '<tr><td>' . e($r['nama']) . '</td><td>' . implode('<br>', $rincian) . '</td><td class="angka"><b>' . rupiah($r['total']) . '</b></td></tr>';
}
if (!$rekap) echo '<tr><td colspan="3">Belum ada dana sukarela.</td></tr>';
echo '</tbody></table></div>';
kaki();
