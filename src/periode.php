<?php
function periode_bulan(string $awal): array {
    $mulai = new DateTimeImmutable($awal . '-01');
    $hasil = [];
    for ($i = 0; $i < 12; $i++) $hasil[] = $mulai->modify("+$i month")->format('Y-m');
    return $hasil;
}

function bulan_sekarang(?DateTimeImmutable $now = null): string {
    $zona = new DateTimeZone('Asia/Jakarta');
    return ($now ?? new DateTimeImmutable('now'))->setTimezone($zona)->format('Y-m');
}

function label_bulan(string $ym): string {
    $nama = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return $nama[(int) substr($ym, 5, 2) - 1] . ' ' . substr($ym, 0, 4);
}

/** Bulan yang dibuka pertama kali: bulan berjalan, dibatasi ke dalam periode. */
function bulan_awal(array $periode, string $sekarang): string {
    return max($periode[0], min($sekarang, $periode[count($periode) - 1]));
}

/**
 * Semua bulan yang bisa dipakai: sejak awal periode sampai akhir tahun ajaran
 * berikutnya, sehingga otomatis bertambah setiap tahun ajaran baru.
 */
function rentang_bulan(string $awal, string $sekarang): array {
    $selisih = (substr($sekarang, 0, 4) - substr($awal, 0, 4)) * 12 + (substr($sekarang, 5, 2) - substr($awal, 5, 2));
    $jumlah = (intdiv(max(0, $selisih), 12) + 2) * 12;
    $mulai = new DateTimeImmutable($awal . '-01');
    $hasil = [];
    for ($i = 0; $i < $jumlah; $i++) $hasil[] = $mulai->modify("+$i month")->format('Y-m');
    return $hasil;
}

/** ['2026/2027' => [12 bulan], ...] */
function per_tahun_ajaran(array $bulan): array {
    $hasil = [];
    foreach (array_chunk($bulan, 12) as $setahun) {
        $tahun = (int) substr($setahun[0], 0, 4);
        $hasil[$tahun . '/' . ($tahun + 1)] = $setahun;
    }
    return $hasil;
}
