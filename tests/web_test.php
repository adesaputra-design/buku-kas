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
    $r = minta('GET', 'index.php?b=2026-08&k=' . pengaturan($db)['kode_link']);
    sama(200, $r['kode']);
    foreach (['Andi', 'Beli sapu', 'Rp65.000', 'Jul', 'noindex', '✓'] as $c) memuat($c, $r['isi']);
    sama(false, (bool) stripos($r['isi'], 'bebas'), 'penanda bebas bocor');
    sama(false, str_contains($r['isi'], 'catatan-rahasia'));
    sama(1, substr_count($r['isi'], 'Rp75.000'), 'sukarela hanya total');
}
function test_umum_teks_di_escape_dan_link_lama_mati() {
    $db = db_uji();
    $id = tambah_anak($db, '<script>"x\'', '2026-07');
    set_bebas($db, $id, ['2026-07'], true); // hanya yang sudah lunas yang tampil
    simpan_pengeluaran($db, null, '2026-09-12', '<b>sapu</b>', 1000);
    $kode = pengaturan($db)['kode_link'];
    $r = minta('GET', "index.php?k=$kode&b=2026-07");
    sama(false, str_contains($r['isi'], '<script>"'));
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

function kirim_bayar(array &$ck, string $c, array $d): array {
    return minta('POST', 'admin/pembayaran.php', $d + ['csrf'=>$c,'id'=>'','tanggal'=>'2026-08-05','catatan'=>'','mode'=>'muka'], $ck);
}
/** Isi formulir pratinjau seperti yang akan dikirim browser. */
function dari_pratinjau(string $html): array {
    $d = [];
    foreach (['id','anak','tanggal','nominal','mode','catatan','token','dihitung','pilih_manual'] as $n) $d[$n] = ambil_input($html, $n);
    preg_match_all('/name="bulan\[\]" value="([^"]+)" checked/', $html, $m);
    $d['bulan'] = $m[1];
    return $d;
}
function banyak(PDO $db): int { return (int) $db->query('SELECT COUNT(*) FROM pembayaran')->fetchColumn(); }

function test_halaman_pembayaran_dijaga() {
    db_uji();
    foreach (['pembayaran', 'sukarela'] as $h) sama(302, minta('GET', "admin/$h.php")['kode'], $h);
    sama(302, minta('POST', 'admin/pembayaran.php', ['aksi'=>'hapus','id'=>1])['kode']);
    [$ck] = masuk(db_uji());
    sama(403, minta('POST', 'admin/pembayaran.php', ['aksi'=>'hapus','id'=>1], $ck)['kode']);
}
function test_pratinjau_lalu_simpan_sekali() {
    $db = db_uji(); [$ck, $c] = masuk($db); $a = tambah_anak($db, 'Andi', '2026-07');
    $r = kirim_bayar($ck, $c, ['aksi'=>'hitung','anak'=>$a,'nominal'=>'100.000','mode'=>'sukarela']);
    sama(200, $r['kode']); memuat('Rp75.000', $r['isi']); memuat('Jul 2026', $r['isi']);
    sama(0, banyak($db), 'pratinjau tidak menyimpan');
    $d = ['aksi'=>'simpan','csrf'=>$c] + dari_pratinjau($r['isi']);
    sama(303, minta('POST', 'admin/pembayaran.php', $d, $ck)['kode']);
    sama(303, minta('POST', 'admin/pembayaran.php', $d, $ck)['kode']);
    sama(1, banyak($db), 'klik ganda');
    sama(75000, ringkasan($db)['sukarela']);
    $s = minta('GET', 'admin/sukarela.php', [], $ck)['isi'];
    memuat('Andi', $s); memuat('Rp75.000', $s);
    memuat('Rp100.000', minta('GET', 'admin/pembayaran.php', [], $ck)['isi']);
}
function test_ganti_centang_tidak_langsung_tersimpan() {
    $db = db_uji(); [$ck, $c] = masuk($db); $a = tambah_anak($db, 'Andi', '2026-07');
    $d = dari_pratinjau(kirim_bayar($ck, $c, ['aksi'=>'hitung','anak'=>$a,'nominal'=>'25000'])['isi']);
    $d['bulan'] = ['2026-09'];
    $r = minta('POST', 'admin/pembayaran.php', ['aksi'=>'simpan','csrf'=>$c] + $d, $ck);
    sama(0, banyak($db)); memuat('Pilihan bulan berubah', $r['isi']);
    sama(303, minta('POST', 'admin/pembayaran.php', ['aksi'=>'simpan','csrf'=>$c] + dari_pratinjau($r['isi']), $ck)['kode']);
    sama(['2026-09'], array_keys(catatan_anak($db, $a)['terbayar']));
}
function test_ubah_catatan_tidak_memindahkan_bulan_lalu_hapus() {
    $db = db_uji(); [$ck, $c] = masuk($db); $a = tambah_anak($db, 'Andi', '2026-07');
    $p = simpan_pembayaran($db, null, $a, '2026-08-05', 25000, 'muka', ['2026-10'], '');
    $form = minta('GET', "admin/pembayaran.php?ubah=$p", [], $ck)['isi'];
    memuat('value="25000"', $form);
    $r = kirim_bayar($ck, $c, ['aksi'=>'hitung','id'=>$p,'anak'=>$a,'nominal'=>'25000','catatan'=>'tunai']);
    sama(303, minta('POST', 'admin/pembayaran.php', ['aksi'=>'simpan','csrf'=>$c] + dari_pratinjau($r['isi']), $ck)['kode']);
    sama(['2026-10'], array_keys(catatan_anak($db, $a)['terbayar'])); sama(1, banyak($db));
    minta('POST', 'admin/pembayaran.php', ['aksi'=>'hapus','id'=>$p,'csrf'=>$c], $ck);
    sama(0, banyak($db));
}
function test_nominal_salah_ditolak() {
    $db = db_uji(); [$ck, $c] = masuk($db); $a = tambah_anak($db, 'Andi', '2026-07');
    $r = kirim_bayar($ck, $c, ['aksi'=>'hitung','anak'=>$a,'nominal'=>'25rb']);
    memuat('Nominal tidak dikenali', $r['isi']); memuat('value="25rb"', $r['isi']); sama(0, banyak($db));
}
function test_beranda_bendahara() {
    $db = db_uji(); [$ck] = masuk($db); $a = isi_contoh($db);
    simpan_pembayaran($db, null, $a, '2026-09-01', 10000, 'muka', null, '');
    $r = minta('GET', 'admin/index.php', [], $ck)['isi'];
    memuat('class="s-bebas"', $r); memuat('bebas iuran', $r); memuat('kurang Rp15.000', $r);
}

function test_galat_database_tidak_membocorkan_detail() {
    putenv('BUKUKAS_TEST_DSN=mysql:host=127.0.0.1;dbname=bukukas_tidak_ada');
    $log = sys_get_temp_dir() . '/bukukas-server-galat.log';
    $proses = proc_open([PHP_BINARY, '-S', '127.0.0.1:8098', '-t', __DIR__ . '/../public'],
        [1 => ['file', $log, 'w'], 2 => ['file', $log, 'a']], $pipa);
    putenv('BUKUKAS_TEST_DSN');
    try {
        for ($i = 0; $i < 100 && !@fsockopen('127.0.0.1', 8098); $i++) usleep(50000);
        $c = curl_init('http://127.0.0.1:8098/index.php');
        curl_setopt($c, CURLOPT_RETURNTRANSFER, true);
        $isi = curl_exec($c);
        sama(500, curl_getinfo($c, CURLINFO_RESPONSE_CODE));
        memuat('Terjadi gangguan', $isi);
        foreach (['SQLSTATE', 'root', 'bukukas_tidak_ada', 'src'] as $rahasia) sama(false, str_contains($isi, $rahasia), $rahasia);
    } finally {
        proc_terminate($proses);
    }
}

function test_ubah_pengeluaran_setelah_salah_ketik_tidak_menggandakan() {
    $db = db_uji(); [$ck, $c] = masuk($db);
    $id = simpan_pengeluaran($db, null, '2026-09-12', 'Beli sapu', 35000);
    $token = ambil_input(minta('GET', "admin/pengeluaran.php?ubah=$id", [], $ck)['isi'], 'token');
    $d = ['csrf'=>$c,'aksi'=>'simpan','id'=>$id,'token'=>$token,'tanggal'=>'2026-09-12','keperluan'=>'Beli sapu','jumlah'=>'40rb'];
    $form = minta('POST', 'admin/pengeluaran.php', $d, $ck)['isi'];
    $d = ['id'=>ambil_input($form, 'id'), 'token'=>ambil_input($form, 'token'), 'jumlah'=>'40.000'] + $d;
    minta('POST', 'admin/pengeluaran.php', $d, $ck);
    sama([40000], array_map('intval', array_column(daftar_pengeluaran($db), 'jumlah')));
}

/** Status yang tampil per nama pada halaman anggota. */
function status_tampil(string $html): array {
    preg_match_all('~<li><span class="nama">(.*?)</span><span class="lencana s-(\w+)">~', $html, $m);
    return array_combine($m[1], $m[2]);
}
function test_umum_per_bulan() {
    $db = db_uji(); isi_contoh($db);
    tambah_anak($db, 'Bunga', '2026-12');
    $c = tambah_anak($db, 'Citra', '2026-07');
    simpan_pembayaran($db, null, $c, '2026-08-05', 10000, 'muka', null, '');
    tambah_anak($db, 'Dewi', '2026-07');
    $k = pengaturan($db)['kode_link'];
    $r = minta('GET', "index.php?k=$k&b=2026-07")['isi'];
    // Hanya yang sudah membayar (atau dibebaskan) yang tampil, urut abjad.
    sama(['Andi'=>'lunas', 'Citra'=>'sebagian'], status_tampil($r));
    memuat('<b>1 dari 3</b> anak lunas untuk Jul 2026', $r);
    sama(false, str_contains($r, 'Dewi'));
    memuat('<option value="2026-07" selected>', $r);
    memuat('<option value="2028-06">', $r);
    memuat('<optgroup label="2027/2028">', $r);
    memuat('name="k" value="' . $k . '"', $r);
    sama(false, (bool) stripos($r, 'bebas'));
    sama(false, str_contains($r, 'Rp10.000'), 'nominal cicilan tidak ditampilkan');
    $r = minta('GET', "index.php?k=$k&b=2027-05")['isi'];
    memuat('Belum ada yang membayar', $r); sama([], status_tampil($r));
}
function test_umum_bulan_tidak_sah_pakai_bulan_berjalan() {
    $db = db_uji(); isi_contoh($db);
    $k = pengaturan($db)['kode_link'];
    $awal = bulan_awal(rentang_bulan('2026-07', bulan_sekarang()), bulan_sekarang());
    foreach (['', '&b=2040-01', '&b[]=1', '&b=%3Cscript%3E', '&h[]=1', '&h=-5'] as $tambahan) {
        $r = minta('GET', "index.php?k=$k$tambahan");
        sama(200, $r['kode'], $tambahan);
        memuat('<option value="' . $awal . '" selected>', $r['isi']);
        sama(false, str_contains($r['isi'], '<script>"'));
    }
}
function test_header_dan_kutipan_halaman_anggota() {
    $db = db_uji();
    $r = minta('GET', 'index.php?k=' . pengaturan($db)['kode_link'])['isi'];
    memuat('<h1 class="judul">Kas Kelas Santri<br>SMP TQS Assalaam - Tepus - GunKid</h1>', $r);
    memuat('<blockquote class="kutipan"><p>“Bersegeralah kalian untuk mengeluarkan sedekah, karena sungguh bencana tak dapat melewati sedekah” (HR Thabrani)</p></blockquote>', $r);
    sama(false, str_contains($r, 'vitiligo'));
}
function test_footer_di_semua_halaman() {
    $db = db_uji(); [$ck] = masuk($db);
    $tautan = '<a href="https://akstudio.web.id/" target="_blank" rel="noopener noreferrer">Developed by Adha Kreativai Studio</a>';
    foreach (['index.php?k=' . pengaturan($db)['kode_link'], 'index.php', 'login.php', 'admin/index.php', 'admin/pembayaran.php'] as $url) {
        $r = minta('GET', $url, [], $ck)['isi'];
        memuat($tautan, $r);
        sama(1, substr_count($r, '<footer'), $url);
    }
}

function test_umum_urutan_dan_paginasi_pengeluaran() {
    $db = db_uji();
    for ($i = 1; $i <= 7; $i++) simpan_pengeluaran($db, null, "2026-09-0$i", "Belanja ke-$i", 1000);
    $k = pengaturan($db)['kode_link'];
    $r = minta('GET', "index.php?k=$k")['isi'];
    sama(true, strpos($r, 'Kas kelas</h2>') < strpos($r, 'Pengeluaran</h2>'));
    sama(true, strpos($r, 'Pengeluaran</h2>') < strpos($r, '<select name="b"'));
    sama(5, substr_count($r, 'Belanja ke-')); memuat('Belanja ke-7', $r); memuat('Halaman 1 dari 2', $r);
    memuat("index.php?k=$k&amp;b=", $r); memuat('&amp;h=2#pengeluaran', $r);
    foreach (['2', '99'] as $h) {
        $r = minta('GET', "index.php?k=$k&h=$h")['isi'];
        sama(2, substr_count($r, 'Belanja ke-'), $h); memuat('Belanja ke-1', $r); memuat('Halaman 2 dari 2', $r);
    }
}
function test_tambah_banyak_nama_lewat_halaman() {
    $db = db_uji(); [$ck, $c] = masuk($db);
    memuat('name="daftar"', minta('GET', 'admin/anak.php', [], $ck)['isi']);
    sama(303, minta('POST', 'admin/anak.php', ['csrf'=>$c,'aksi'=>'banyak','daftar'=>"1. Dodi\n2. Budi",'mulai'=>'2026-07'], $ck)['kode']);
    sama(['Budi','Dodi'], array_column(daftar_anak($db), 'nama'));
}
function test_beranda_per_tahun_ajaran() {
    $db = db_uji(); [$ck] = masuk($db); tambah_anak($db, 'Andi', '2026-07');
    $r = minta('GET', 'admin/index.php?t=2027%2F2028', [], $ck)['isi'];
    memuat('title="Jul 2027: ', $r); sama(false, str_contains($r, 'title="Jul 2026: '));
    memuat('title="Jul 2026: ', minta('GET', 'admin/index.php?t=ngawur', [], $ck)['isi']);
}
