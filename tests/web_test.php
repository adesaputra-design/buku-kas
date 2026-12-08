<?php
function jumlah_baris(PDO $db): array {
    $h = [];
    foreach (['bendahara','anak','pembayaran','pengeluaran'] as $t) $h[$t] = (int) $db->query("SELECT COUNT(*) FROM $t")->fetchColumn();
    return $h;
}

function test_pasang_sekali_pakai() {
    $db = db_uji(); $ck = [];
    $csrf = ambil_input(minta('GET', 'pasang.php', [], $ck)['isi'], 'csrf');
    $data = ['csrf' => $csrf, 'kunci' => 'salah', 'username' => 'bendahara', 'password' => 'rahasia123'];
    memuat('Kunci pemasangan salah', minta('POST', 'pasang.php', $data, $ck)['isi']);
    sama(0, jumlah_baris($db)['bendahara']);
    minta('POST', 'pasang.php', ['kunci' => 'kunci-uji', 'password' => 'pendek'] + $data, $ck);
    sama(0, jumlah_baris($db)['bendahara'], 'password pendek');
    sama(303, minta('POST', 'pasang.php', ['kunci' => 'kunci-uji'] + $data, $ck)['kode']);
    sama(1, jumlah_baris($db)['bendahara']);
    sama(404, minta('GET', 'pasang.php')['kode']);
    sama(404, minta('POST', 'pasang.php', ['kunci' => 'kunci-uji'] + $data, $ck)['kode']);
}
function test_admin_tanpa_login_ditolak() {
    $db = db_uji(); $sebelum = jumlah_baris($db);
    foreach (['GET', 'POST'] as $m) {
        $r = minta($m, 'admin/index.php', ['x' => 1]);
        sama(302, $r['kode']); sama('../login.php?habis=1', $r['lokasi']);
    }
    sama($sebelum, jumlah_baris($db));
    memuat('Sesi berakhir', minta('GET', 'login.php?habis=1')['isi']);
}
function test_login_dan_keluar() {
    [$ck, $csrf] = masuk(db_uji());
    sama(200, minta('GET', 'admin/index.php', [], $ck)['kode']);
    sama(403, minta('POST', 'logout.php', [], $ck)['kode']);
    sama(303, minta('POST', 'logout.php', ['csrf' => $csrf], $ck)['kode']);
    sama(302, minta('GET', 'admin/index.php', [], $ck)['kode']);
}
function test_login_tanpa_csrf_ditolak() {
    db_uji(); $ck = [];
    minta('GET', 'login.php', [], $ck);
    sama(403, minta('POST', 'login.php', ['username' => 'a', 'password' => 'b'], $ck)['kode']);
}
function test_percobaan_login_dibatasi() {
    $db = db_uji(); masuk($db); $ck = [];
    $csrf = ambil_input(minta('GET', 'login.php', [], $ck)['isi'], 'csrf');
    for ($i = 0; $i < 5; $i++) {
        memuat('Username atau password salah', minta('POST', 'login.php', ['csrf'=>$csrf,'username'=>'bendahara','password'=>'x'], $ck)['isi']);
    }
    memuat('Terlalu banyak percobaan', minta('POST', 'login.php', ['csrf'=>$csrf,'username'=>'bendahara','password'=>'rahasia123'], $ck)['isi']);
}
