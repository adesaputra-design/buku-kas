<?php
function mulai_sesi(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.gc_maxlifetime', '14400');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'path' => '/',
    ]);
    session_name('bukukas');
    session_start();
}

function isian(string $nama): string {
    $v = $_POST[$nama] ?? '';
    return is_string($v) ? $v : '';
}

function login(PDO $db, string $user, string $pass, string $ip): bool {
    $batas = date('Y-m-d H:i:s', time() - 900);
    jalankan($db, 'DELETE FROM percobaan_login WHERE waktu < ?', [$batas]);
    if (jalankan($db, 'SELECT COUNT(*) FROM percobaan_login WHERE ip = ?', [$ip])->fetchColumn() >= 5) {
        throw new ValidasiGagal('Terlalu banyak percobaan. Coba lagi 15 menit lagi.');
    }
    $b = jalankan($db, 'SELECT id, hash FROM bendahara WHERE username = ?', [$user])->fetch();
    if (!$b || !password_verify($pass, $b['hash'])) {
        jalankan($db, 'INSERT INTO percobaan_login (ip, waktu) VALUES (?, ?)', [$ip, date('Y-m-d H:i:s')]);
        return false;
    }
    jalankan($db, 'DELETE FROM percobaan_login WHERE ip = ?', [$ip]);
    session_regenerate_id(true);
    $_SESSION = ['bendahara' => (int) $b['id']];
    return true;
}

function wajib_login(): void {
    mulai_sesi();
    if (empty($_SESSION['bendahara'])) {
        header('Location: ../login.php?habis=1', true, 302);
        exit;
    }
}

function csrf_field(): string {
    mulai_sesi();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function wajib_csrf(): void {
    mulai_sesi();
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], isian('csrf'))) {
        http_response_code(403);
        exit('Formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function token_form(): string {
    mulai_sesi();
    $t = bin2hex(random_bytes(16));
    $_SESSION['token_form'] = array_slice(($_SESSION['token_form'] ?? []) + [$t => 1], -20, null, true);
    return $t;
}

function pakai_token_form(string $t): bool {
    mulai_sesi();
    if (!isset($_SESSION['token_form'][$t])) return false;
    unset($_SESSION['token_form'][$t]);
    return true;
}

function ganti_password(PDO $db, string $lama, string $baru): void {
    $id = (int) ($_SESSION['bendahara'] ?? 0);
    $hash = (string) jalankan($db, 'SELECT hash FROM bendahara WHERE id = ?', [$id])->fetchColumn();
    if (!password_verify($lama, $hash)) throw new ValidasiGagal('Password lama salah.');
    if (strlen($baru) < 8) throw new ValidasiGagal('Password baru minimal 8 karakter.');
    jalankan($db, 'UPDATE bendahara SET hash = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $id]);
    session_regenerate_id(true);
}
