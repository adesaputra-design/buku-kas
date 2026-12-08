<?php
function test_rupiah_diterima() {
    foreach (['25000','25.000','Rp25.000','Rp 25.000',' 25000 '] as $s) sama(25000, parse_rupiah($s), $s);
}
function test_rupiah_ditolak() {
    foreach (['','0','-1','25rb','25,5','25.00','abc','100000001'] as $s) lempar(fn() => parse_rupiah($s));
}
function test_rupiah_tampil() {
    sama('Rp25.000', rupiah(25000)); sama('-Rp5.000', rupiah(-5000)); sama('Rp0', rupiah(0));
}
function test_tanggal() {
    sama('2026-07-01', parse_tanggal('2026-07-01'));
    lempar(fn() => parse_tanggal('2026-02-30'));
    lempar(fn() => parse_tanggal((new DateTime('+2 day', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d')));
}
function test_periode() {
    $p = periode_bulan('2026-07');
    sama(12, count($p)); sama('2026-07', $p[0]); sama('2027-06', $p[11]);
    sama('Jan 2027', label_bulan('2027-01'));
}
function test_bulan_sekarang_pakai_jakarta() {
    sama('2027-01', bulan_sekarang(new DateTimeImmutable('2026-12-31 18:00:00 UTC')));
}
function test_konfigurasi_tes_ikut_git() {
    exec('git -C ' . escapeshellarg(dirname(__DIR__)) . ' ls-files tests/config.php', $keluaran);
    sama(['tests/config.php'], $keluaran);
}
function test_bulan_awal_dibatasi_periode() {
    $p = periode_bulan('2026-07');
    sama('2026-12', bulan_awal($p, '2026-12'));
    sama('2026-07', bulan_awal($p, '2026-01'));
    sama('2027-06', bulan_awal($p, '2027-09'));
}
function test_rentang_bulan_mencakup_tahun_ajaran_berikutnya() {
    $r = rentang_bulan('2026-07', '2026-12');
    sama(24, count($r)); sama('2026-07', $r[0]); sama('2028-06', $r[23]);
    sama('2028-06', rentang_bulan('2026-07', '2027-06')[23]);
    sama(36, count(rentang_bulan('2026-07', '2027-07')));
    sama(24, count(rentang_bulan('2026-07', '2026-01')));
    sama(['2026/2027', '2027/2028'], array_keys(per_tahun_ajaran($r)));
}
