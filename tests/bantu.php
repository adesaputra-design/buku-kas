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

const ALAMAT_UJI = '127.0.0.1:8099';

function server_uji(): string {
    static $proses = null;
    if ($proses === null) {
        if (@fsockopen('127.0.0.1', 8099)) throw new RuntimeException('Port 8099 sedang dipakai');
        $log = sys_get_temp_dir() . '/bukukas-server-uji.log';
        $proses = proc_open([PHP_BINARY, '-S', ALAMAT_UJI, '-t', __DIR__ . '/../public'],
            [1 => ['file', $log, 'w'], 2 => ['file', $log, 'a']], $pipa);
        register_shutdown_function(function () use (&$proses) { proc_terminate($proses); });
        for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', 8099); $i++) usleep(50000);
    }
    return 'http://' . ALAMAT_UJI . '/';
}

/** Permintaan HTTP tanpa mengikuti redirect. */
function minta(string $metode, string $url, array $data = [], array &$cookie = []): array {
    $c = curl_init(server_uji() . $url);
    $lokasi = null;
    curl_setopt_array($c, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $metode,
        CURLOPT_COOKIE => http_build_query($cookie, '', '; '),
        CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$cookie, &$lokasi) {
            if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;\r\n]*)/i', $h, $m)) $cookie[$m[1]] = $m[2];
            if (preg_match('/^Location:\s*(.+?)\s*$/i', $h, $m)) $lokasi = $m[1];
            return strlen($h);
        },
    ]);
    if ($metode === 'POST') curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($data));
    $isi = curl_exec($c);
    if ($isi === false) throw new RuntimeException(curl_error($c));
    return ['kode' => curl_getinfo($c, CURLINFO_RESPONSE_CODE), 'isi' => $isi, 'lokasi' => $lokasi];
}

function ambil_input(string $html, string $nama): string {
    if (!preg_match('/name="' . $nama . '" value="([^"]*)"/', $html, $m)) throw new RuntimeException("input $nama tidak ada");
    return $m[1];
}

function memuat(string $cari, string $isi): void {
    if (!str_contains($isi, $cari)) throw new RuntimeException("tidak memuat '$cari' dalam: " . substr(strip_tags($isi), 0, 600));
}

/** Buat akun bendahara dan kembalikan cookie + token CSRF yang sudah login. */
function masuk(PDO $db): array {
    jalankan($db, 'INSERT IGNORE INTO bendahara (username, hash) VALUES (?, ?)', ['bendahara', password_hash('rahasia123', PASSWORD_DEFAULT)]);
    $ck = [];
    $csrf = ambil_input(minta('GET', 'login.php', [], $ck)['isi'], 'csrf');
    $r = minta('POST', 'login.php', ['csrf' => $csrf, 'username' => 'bendahara', 'password' => 'rahasia123'], $ck);
    sama(303, $r['kode'], 'login');
    $csrf = ambil_input(minta('GET', 'admin/index.php', [], $ck)['isi'], 'csrf');
    return [$ck, $csrf];
}
