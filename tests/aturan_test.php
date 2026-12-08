<?php
function buka($mulai = '2026-07', $bayar = [], $bebas = []) {
    return bulan_terbuka(periode_bulan('2026-07'), $mulai, $bayar, $bebas, 25000);
}
function ringkas($h) { return [array_column($h['baris'], 'nominal', 'bulan'), $h['sukarela']]; }

function test_status() {
    $b = ['2026-08' => ['jumlah'=>10000,'target'=>25000], '2026-09' => ['jumlah'=>25000,'target'=>25000]];
    $s = fn($ym, $mulai='2026-07') => status_bulan($ym, $mulai, $b, ['2026-10'], '2026-12');
    sama('belum', $s('2026-07')); sama('sebagian', $s('2026-08')); sama('lunas', $s('2026-09'));
    sama('bebas', $s('2026-10')); sama('belum', $s('2026-12')); sama('akan', $s('2027-01'));
    sama('tidak_ditagih', $s('2026-07', '2026-12'));
    sama('lunas', status_publik('bebas')); sama('belum', status_publik('belum'));
}
function test_terbuka_cicilan_dulu() {
    $t = buka('2026-07', ['2026-09'=>['jumlah'=>10000,'target'=>25000]], ['2026-07']);
    sama(['2026-09','2026-08','2026-10'], array_slice(array_column($t, 'bulan'), 0, 3));
    sama(15000, $t[0]['kurang']);
}
function test_muka_100rb_empat_bulan() {
    sama([['2026-07'=>25000,'2026-08'=>25000,'2026-09'=>25000,'2026-10'=>25000], 0], ringkas(alokasi(100000, buka(), 'muka')));
}
function test_muka_sisa_jadi_cicilan() {
    sama([['2026-07'=>25000,'2026-08'=>5000], 0], ringkas(alokasi(30000, buka(), 'muka')));
}
function test_sukarela_default_satu_bulan() {
    sama([['2026-07'=>25000], 75000], ringkas(alokasi(100000, buka(), 'sukarela')));
}
function test_sukarela_dua_bulan() {
    sama([['2026-07'=>25000,'2026-08'=>25000], 50000], ringkas(alokasi(100000, buka(), 'sukarela', ['2026-08','2026-07'])));
}
function test_sukarela_tidak_cukup_dan_semua_sukarela() {
    sama([[], 10000], ringkas(alokasi(10000, buka(), 'sukarela')));
    sama([[], 100000], ringkas(alokasi(100000, buka(), 'sukarela', [])));
}
function test_bulan_habis_ada_peringatan() {
    $h = alokasi(60000, buka('2027-06'), 'muka');
    sama([['2027-06'=>25000], 35000], ringkas($h)); sama(true, $h['peringatan'] !== null);
}
function test_pilihan_tidak_sah() {
    lempar(fn() => alokasi(25000, buka('2026-12'), 'muka', ['2026-07']));
    lempar(fn() => alokasi(25000, buka(), 'lain'));
}
