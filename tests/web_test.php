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

function isi_contoh(PDO $db): int {
    $a = tambah_anak($db, 'Andi', '2026-07');
    set_bebas($db, $a, ['2026-07'], true);
    simpan_pembayaran($db, null, $a, '2026-08-05', 100000, 'sukarela', null, 'catatan-rahasia');
    simpan_pengeluaran($db, null, '2026-09-12', 'Beli sapu', 35000);
    return $a;
}
function test_umum_tanpa_kode_tidak_bocor() {
    $db = db_uji(); isi_contoh($db);
    foreach (['index.php', 'index.php?k=salah', 'index.php?k[]=1'] as $url) {
        $r = minta('GET', $url);
        sama(404, $r['kode'], $url);
        sama(false, str_contains($r['isi'], 'Andi'));
        memuat('Login bendahara', $r['isi']);
    }
}
function test_umum_dengan_kode() {
    $db = db_uji(); isi_contoh($db);
    $r = minta('GET', 'index.php?k=' . pengaturan($db)['kode_link']);
    sama(200, $r['kode']);
    foreach (['Andi', 'Beli sapu', 'Rp65.000', 'Jul', 'noindex', '✓'] as $c) memuat($c, $r['isi']);
    sama(false, (bool) stripos($r['isi'], 'bebas'), 'penanda bebas bocor');
    sama(false, str_contains($r['isi'], 'catatan-rahasia'));
    sama(1, substr_count($r['isi'], 'Rp75.000'), 'sukarela hanya total');
}
function test_umum_teks_di_escape_dan_link_lama_mati() {
    $db = db_uji();
    tambah_anak($db, '<script>"x\'', '2026-07');
    simpan_pengeluaran($db, null, '2026-09-12', '<b>sapu</b>', 1000);
    $kode = pengaturan($db)['kode_link'];
    $r = minta('GET', "index.php?k=$kode");
    sama(false, str_contains($r['isi'], '<script>'));
    sama(false, str_contains($r['isi'], '<b>sapu'));
    memuat('&lt;script&gt;&quot;x&#039;', $r['isi']);
    ganti_kode_link($db);
    sama(404, minta('GET', "index.php?k=$kode")['kode']);
}

function test_halaman_kelola_dijaga() {
    db_uji();
    foreach (['anak', 'pengeluaran', 'pengaturan'] as $h) {
        sama(302, minta('GET', "admin/$h.php")['kode'], $h);
        sama(302, minta('POST', "admin/$h.php", ['aksi' => 'hapus', 'id' => 1])['kode'], $h);
    }
    [$ck] = masuk(db_uji());
    foreach (['anak', 'pengeluaran', 'pengaturan'] as $h) {
        sama(403, minta('POST', "admin/$h.php", ['aksi' => 'hapus', 'id' => 1], $ck)['kode'], $h);
    }
}
function test_kelola_anak() {
    $db = db_uji(); [$ck, $c] = masuk($db);
    $kirim = fn(array $d) => minta('POST', 'admin/anak.php', ['csrf' => $c] + $d, $ck);
    sama(303, $kirim(['aksi'=>'tambah','nama'=>'Bunga','mulai'=>'2026-12'])['kode']);
    $id = (int) daftar_anak($db)[0]['id'];
    memuat('Bunga', minta('GET', 'admin/anak.php', [], $ck)['isi']);
    $r = $kirim(['aksi'=>'tambah','nama'=>'bunga','mulai'=>'2026-07']);
    memuat('Sudah ada anak', $r['isi']); memuat('value="bunga"', $r['isi']);
    sama(303, $kirim(['aksi'=>'ubah','id'=>$id,'nama'=>'Bunga A','mulai'=>'2026-07','aktif'=>'1'])['kode']);
    sama(303, $kirim(['aksi'=>'bebas','id'=>$id,'bulan'=>['2026-07','2026-08']])['kode']);
    sama(['2026-07','2026-08'], catatan_anak($db,$id)['bebas']);
    sama(303, $kirim(['aksi'=>'bebas','id'=>$id,'bulan'=>['2026-08']])['kode']);
    sama(['2026-08'], catatan_anak($db,$id)['bebas']);
    memuat('Ditagih mulai', minta('GET', "admin/anak.php?ubah=$id", [], $ck)['isi']);
    sama(303, $kirim(['aksi'=>'hapus','id'=>$id])['kode']);
    sama([], daftar_anak($db));
}
function test_kelola_pengeluaran_sekali_simpan() {
    $db = db_uji(); [$ck, $c] = masuk($db);
    $token = ambil_input(minta('GET', 'admin/pengeluaran.php', [], $ck)['isi'], 'token');
    $d = ['csrf'=>$c,'aksi'=>'simpan','id'=>'','token'=>$token,'tanggal'=>'2026-09-12','keperluan'=>'Beli sapu','jumlah'=>'35.000'];
    sama(303, minta('POST', 'admin/pengeluaran.php', $d, $ck)['kode']);
    sama(303, minta('POST', 'admin/pengeluaran.php', $d, $ck)['kode']);
    sama(1, count(daftar_pengeluaran($db)), 'klik ganda');
    memuat('Beli sapu', minta('GET', 'admin/pengeluaran.php', [], $ck)['isi']);
    $d['jumlah'] = '25rb';
    $d['token'] = ambil_input(minta('GET', 'admin/pengeluaran.php', [], $ck)['isi'], 'token');
    $r = minta('POST', 'admin/pengeluaran.php', $d, $ck);
    memuat('Nominal tidak dikenali', $r['isi']); memuat('value="25rb"', $r['isi']);
    $id = daftar_pengeluaran($db)[0]['id'];
    minta('POST', 'admin/pengeluaran.php', ['csrf'=>$c,'aksi'=>'hapus','id'=>$id], $ck);
    sama([], daftar_pengeluaran($db));
}
function test_pengaturan() {
    $db = db_uji(); [$ck, $c] = masuk($db);
    $kirim = fn(array $d) => minta('POST', 'admin/pengaturan.php', ['csrf' => $c] + $d, $ck);
    sama(303, $kirim(['aksi'=>'kelas','nama_kelas'=>'Kelas 4A','iuran'=>'30.000'])['kode']);
    sama(30000, pengaturan($db)['iuran']);
    $lama = pengaturan($db)['kode_link'];
    memuat("index.php?k=$lama", minta('GET', 'admin/pengaturan.php', [], $ck)['isi']);
    $kirim(['aksi'=>'link']);
    sama(true, pengaturan($db)['kode_link'] !== $lama);
    memuat('Password lama salah', $kirim(['aksi'=>'password','lama'=>'salah','baru'=>'rahasiabaru1'])['isi']);
    memuat('minimal 8', $kirim(['aksi'=>'password','lama'=>'rahasia123','baru'=>'pendek'])['isi']);
    sama(303, $kirim(['aksi'=>'password','lama'=>'rahasia123','baru'=>'rahasiabaru1'])['kode']);
    sama(true, password_verify('rahasiabaru1', $db->query('SELECT hash FROM bendahara')->fetchColumn()));
}
