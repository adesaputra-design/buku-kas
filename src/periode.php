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
