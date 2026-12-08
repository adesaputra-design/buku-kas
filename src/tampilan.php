<?php
function kepala(string $judul, bool $admin = false): void {
    $akar = $admin ? '../' : '';
    header('Referrer-Policy: no-referrer');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow">'
        . '<title>' . e($judul) . '</title>'
        . '<link rel="stylesheet" href="' . $akar . 'assets/style.css"></head><body><main>';
    if ($admin) {
        echo '<nav>';
        $menu = ['index' => 'Beranda', 'pembayaran' => 'Pembayaran', 'pengeluaran' => 'Pengeluaran', 'anak' => 'Anak', 'sukarela' => 'Sukarela', 'pengaturan' => 'Pengaturan'];
        foreach ($menu as $halaman => $label) echo '<a href="' . $halaman . '.php">' . $label . '</a>';
        echo '<form method="post" action="../logout.php">' . csrf_field() . '<button class="kedua">Keluar</button></form></nav>';
    }
}

function kaki(): void {
    echo '</main></body></html>';
}

/** Simpan pesan lalu arahkan (pola Post-Redirect-Get). */
function kembali(string $url, string $pesan = ''): never {
    if ($pesan !== '') $_SESSION['pesan'] = $pesan;
    header('Location: ' . $url, true, 303);
    exit;
}

function tampilkan_pesan(string $galat = ''): void {
    if (!empty($_SESSION['pesan'])) {
        echo '<p class="pesan">' . e($_SESSION['pesan']) . '</p>';
        unset($_SESSION['pesan']);
    }
    if ($galat !== '') echo '<p class="galat">' . e($galat) . '</p>';
}

function ringkasan_html(array $r): string {
    $h = '<div class="ringkasan">';
    foreach (['saldo' => 'Saldo kas', 'iuran' => 'Iuran terkumpul', 'sukarela' => 'Dana sukarela', 'keluar' => 'Pengeluaran'] as $k => $label) {
        $h .= '<div><span>' . $label . '</span><b>' . rupiah($r[$k]) . '</b></div>';
    }
    return $h . '</div>';
}

/** Tabel anak x bulan. Bila $publik, status bebas disamarkan sebelum HTML dibuat. */
function tabel_html(array $baris, array $periode, bool $publik): string {
    $jenis = [
        'lunas' => ['✓', 'Lunas'],
        'sebagian' => ['◐', 'Baru sebagian'],
        'belum' => ['✗', 'Belum bayar'],
        'akan' => ['', 'Belum waktunya'],
        'tidak_ditagih' => ['·', 'Tidak ditagih'],
    ];
    if (!$publik) $jenis['bebas'] = ['B', 'Bebas iuran'];

    $h = '<div class="geser"><table class="iuran"><thead><tr><th>Nama</th>';
    foreach ($periode as $ym) {
        $h .= '<th title="' . label_bulan($ym) . '">' . substr(label_bulan($ym), 0, 3) . '</th>';
    }
    $h .= '</tr></thead><tbody>';
    foreach ($baris as $a) {
        $h .= '<tr><th>' . e($a['nama']) . '</th>';
        foreach ($periode as $ym) {
            $s = $publik ? status_publik($a['sel'][$ym]) : $a['sel'][$ym];
            $h .= '<td class="s-' . $s . '" title="' . label_bulan($ym) . ': ' . $jenis[$s][1] . '">' . $jenis[$s][0] . '</td>';
        }
        $h .= '</tr>';
    }
    if (!$baris) $h .= '<tr><td colspan="13">Belum ada data anak.</td></tr>';
    $h .= '</tbody></table></div><p class="legenda">';
    foreach ($jenis as $s => [$tanda, $arti]) {
        $h .= ($tanda === '' ? 'kosong' : $tanda) . ' ' . strtolower($arti) . ' &nbsp; ';
    }
    return $h . '</p>';
}

function pilihan_bulan(array $periode, string $terpilih): string {
    $h = '';
    foreach ($periode as $ym) {
        $h .= '<option value="' . $ym . '"' . ($ym === $terpilih ? ' selected' : '') . '>' . label_bulan($ym) . '</option>';
    }
    return $h;
}
