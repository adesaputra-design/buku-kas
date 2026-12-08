<?php
// Aturan iuran, tanpa database.
// $terbayar: ['YYYY-MM' => ['jumlah' => int, 'target' => int]], $bebas: ['YYYY-MM', ...]

function status_bulan(string $ym, string $mulai, array $terbayar, array $bebas, string $sekarang): string {
    if (in_array($ym, $bebas, true)) return 'bebas';
    $b = $terbayar[$ym] ?? null;
    if ($b && $b['jumlah'] >= $b['target']) return 'lunas';
    if ($b && $b['jumlah'] > 0) return 'sebagian';
    if ($ym < $mulai) return 'tidak_ditagih';
    return $ym <= $sekarang ? 'belum' : 'akan';
}

function status_publik(string $status): string {
    return $status === 'bebas' ? 'lunas' : $status;
}

/** Bulan yang masih bisa dibayar: yang sedang dicicil dulu, lalu yang terlama. */
function bulan_terbuka(array $periode, string $mulai, array $terbayar, array $bebas, int $iuran): array {
    $cicilan = [];
    $lain = [];
    foreach ($periode as $ym) {
        if ($ym < $mulai || in_array($ym, $bebas, true)) continue;
        $jumlah = $terbayar[$ym]['jumlah'] ?? 0;
        $target = $jumlah > 0 ? $terbayar[$ym]['target'] : $iuran;
        if ($jumlah >= $target) continue;
        $baris = ['bulan' => $ym, 'kurang' => $target - $jumlah, 'target' => $target];
        if ($jumlah > 0) $cicilan[] = $baris;
        else $lain[] = $baris;
    }
    return array_merge($cicilan, $lain);
}

function alokasi(int $nominal, array $terbuka, string $mode, ?array $pilihan = null): array {
    if ($mode !== 'muka' && $mode !== 'sukarela') {
        throw new ValidasiGagal('Cara pembayaran tidak dikenal.');
    }
    $tersedia = array_column($terbuka, 'bulan');
    $pilihan ??= $mode === 'muka' ? $tersedia : array_slice($tersedia, 0, 1);
    if (array_diff($pilihan, $tersedia)) {
        throw new ValidasiGagal('Ada bulan yang dipilih tetapi tidak bisa dibayar.');
    }

    $sisa = $nominal;
    $baris = [];
    foreach ($terbuka as $t) {
        if ($sisa <= 0 || !in_array($t['bulan'], $pilihan, true)) continue;
        // "Plus sukarela" tidak membuat cicilan baru.
        if ($mode === 'sukarela' && $sisa < $t['kurang']) continue;
        $isi = min($sisa, $t['kurang']);
        $baris[] = ['bulan' => $t['bulan'], 'nominal' => $isi, 'target' => $t['target']];
        $sisa -= $isi;
    }

    $peringatan = $mode === 'muka' && $sisa > 0
        ? 'Tidak ada bulan lagi untuk sisa ' . rupiah($sisa) . ' (dari bulan yang dipilih), jadi dicatat sebagai dana sukarela.'
        : null;
    return ['baris' => $baris, 'sukarela' => $sisa, 'peringatan' => $peringatan];
}
