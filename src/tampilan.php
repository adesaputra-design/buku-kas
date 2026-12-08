<?php
function kepala(string $judul, bool $admin = false): void {
    $akar = $admin ? '../' : '';
    header('Referrer-Policy: no-referrer');
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow">'
        . '<title>' . e($judul) . '</title>'
        . '<link rel="stylesheet" href="' . $akar . 'assets/style.css"></head><body><main>';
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
