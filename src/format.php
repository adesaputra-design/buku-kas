<?php
class ValidasiGagal extends RuntimeException {}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah(int $n): string {
    return ($n < 0 ? '-' : '') . 'Rp' . number_format(abs($n), 0, ',', '.');
}

function parse_rupiah(string $s): int {
    $s = preg_replace('/^Rp\s*/i', '', trim($s));
    if (!preg_match('/^(\d{1,9}|\d{1,3}(\.\d{3}){1,2})$/D', $s)) {
        throw new ValidasiGagal('Nominal tidak dikenali. Tulis angka saja, misalnya 25000 atau 25.000.');
    }
    $n = (int) str_replace('.', '', $s);
    if ($n < 1 || $n > 100000000) {
        throw new ValidasiGagal('Nominal harus antara Rp1 dan Rp100.000.000.');
    }
    return $n;
}

function hari_ini(): string {
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
}

function parse_tanggal(string $s): string {
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $s, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || $m[1] < '2000') {
        throw new ValidasiGagal('Tanggal tidak sah.');
    }
    if ($s > hari_ini()) {
        throw new ValidasiGagal('Tanggal tidak boleh di masa depan.');
    }
    return $s;
}

function tanggal_pendek(string $s): string {
    return date('j', strtotime($s)) . ' ' . label_bulan(substr($s, 0, 7));
}
