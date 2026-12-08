<?php
foreach (glob(__DIR__ . '/../src/*.php') as $f) require_once $f;

function sama(mixed $harap, mixed $dapat, string $pesan = ''): void {
    if ($harap !== $dapat) {
        throw new RuntimeException("$pesan harap " . var_export($harap, true) . ' dapat ' . var_export($dapat, true));
    }
}

function lempar(callable $f, string $kelas = ValidasiGagal::class): void {
    try {
        $f();
    } catch (Throwable $e) {
        if ($e instanceof $kelas) return;
        throw $e;
    }
    throw new RuntimeException("seharusnya melempar $kelas");
}

putenv('BUKUKAS_CONFIG=' . __DIR__ . '/config.php');

/** Kosongkan database tes lalu buat ulang skemanya. */
function db_uji(): PDO {
    $db = db();
    if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'bukukas_test') {
        throw new RuntimeException('db_uji hanya boleh dipakai pada database bukukas_test');
    }
    $db->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) $db->exec("DROP TABLE `$t`");
    $db->exec('SET FOREIGN_KEY_CHECKS=1');
    buat_skema($db);
    return $db;
}
