<?php
if (!defined('APP_ROOT')) define('APP_ROOT', dirname(__DIR__));
date_default_timezone_set('Asia/Jakarta');

// Di web, detail galat hanya masuk log server, tidak pernah ke layar.
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    set_exception_handler(function (Throwable $e) {
        error_log((string) $e);
        if (!headers_sent()) http_response_code(500);
        echo 'Terjadi gangguan. Coba lagi sebentar lagi, atau hubungi bendahara.';
    });
}

foreach (glob(__DIR__ . '/*.php') as $berkas) require_once $berkas;

function konfigurasi(): array {
    static $k = null;
    return $k ??= require (getenv('BUKUKAS_CONFIG') ?: APP_ROOT . '/config.php');
}

function db(): PDO {
    static $db = null;
    if ($db === null) {
        $k = konfigurasi();
        $db = new PDO($k['dsn'], $k['user'], $k['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $db;
}

function buat_skema(PDO $db): void {
    foreach (explode(';', file_get_contents(__DIR__ . '/schema.sql')) as $sql) {
        if (trim($sql) !== '') $db->exec($sql);
    }
    $db->prepare('INSERT IGNORE INTO pengaturan (id, nama_kelas, iuran, awal_periode, kode_link) VALUES (1, ?, 25000, ?, ?)')
        ->execute(['SMP TQS Assalaam - Tepus - GunKid', '2026-07', bin2hex(random_bytes(16))]);
}

function jalankan(PDO $db, string $sql, array $isi = []): PDOStatement {
    $s = $db->prepare($sql);
    $s->execute($isi);
    return $s;
}

function transaksi(PDO $db, callable $f): mixed {
    $db->beginTransaction();
    try {
        $hasil = $f();
        $db->commit();
        return $hasil;
    } catch (Throwable $e) {
        $db->rollBack();
        throw $e;
    }
}
