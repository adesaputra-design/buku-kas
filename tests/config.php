<?php
// Hanya untuk tes lokal (Laragon). db_uji() menghapus semua tabel di database ini.
return [
    'dsn' => getenv('BUKUKAS_TEST_DSN') ?: 'mysql:host=127.0.0.1;dbname=bukukas_test;charset=utf8mb4',
    'user' => 'root',
    'password' => '',
    'kunci_pasang' => 'kunci-uji',
];
