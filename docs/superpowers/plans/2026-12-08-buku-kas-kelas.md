# Buku Kas Kelas Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Aplikasi web iuran kas satu kelas: bendahara mencatat, anggota memantau lewat link tanpa login.

**Architecture:** PHP tanpa framework. `public/` adalah satu-satunya folder web; logika ada di `src/` (aturan iuran murni terpisah dari akses database); halaman hanya membaca input, memanggil fungsi `src/`, dan menampilkan HTML.

**Tech Stack:** PHP 8.1+ (lokal 8.3 via Laragon `D:\laragon`), MySQL 8 / MariaDB, PDO, HTML + CSS biasa. Tanpa Composer, tanpa build.

**Spec:** `docs/superpowers/specs/2026-12-08-buku-kas-kelas-design.md`

## Global Constraints

- Kode harus jalan di PHP 8.1; tidak memakai fitur 8.2+.
- Seluruh teks antarmuka berbahasa Indonesia.
- Uang selalu `int` rupiah. Bulan selalu string `YYYY-MM`. Zona waktu `Asia/Jakarta`.
- Iuran awal `25000`; periode awal `2026-07` (12 bulan, sampai `2027-06`).
- Semua query prepared statement; semua keluaran lewat `e()`; semua formulir POST memakai CSRF.
- `config.php` tidak masuk git dan tidak berada di dalam `public/`.
- Pesan commit diakhiri baris `Co-Authored-By: Claude Sonnet 5.5 <noreply@anthropic.com>`.
- Tes: `php tests/run.php [filter]`, MySQL Laragon harus menyala, database `bukukas_test`.

## Review Focus

1. Nominal diketik `25.000` atau `Rp 25.000` terbaca 25000, bukan 25; `25rb`, `25,5`, `0`, `-1` ditolak dengan pesan. (Task 1)
2. Tombol Simpan ditekan dua kali / halaman di-refresh: hanya satu catatan tersimpan. (Task 8)
3. Mengubah pembayaran lama: bulan miliknya sendiri tersedia lagi untuk dialokasikan, tidak dianggap sudah terisi. (Task 3)
4. Sesi habis saat menyimpan: tidak ada yang tersimpan, diarahkan ke login dengan pesan. (Task 5)
5. Nama anak atau keperluan berisi `<script>` atau tanda kutip tampil sebagai teks. (Task 6)

## Struktur file

```
config.example.php          contoh konfigurasi
src/.htaccess               Require all denied
src/bootstrap.php           konfigurasi, zona waktu, koneksi, require lainnya
src/format.php              rupiah, tanggal, e()
src/periode.php             daftar dan label bulan
src/aturan.php              status kotak dan alokasi (tanpa database)
src/schema.sql
src/data_anak.php           pengaturan, anak, bebas iuran
src/data_pembayaran.php     pratinjau, simpan, hapus pembayaran
src/data_kas.php            pengeluaran, ringkasan, tabel, rekap sukarela
src/auth.php                sesi, login, CSRF, token formulir
src/tampilan.php            kerangka HTML, tabel iuran
public/_root.php            menentukan APP_ROOT
public/index.php            halaman umum
public/login.php  public/logout.php  public/pasang.php
public/admin/{index,anak,pembayaran,sukarela,pengeluaran,pengaturan}.php
public/assets/style.css
public/robots.txt  public/.htaccess
tests/run.php  tests/bantu.php  tests/config.php  tests/*_test.php
PANDUAN-HOSTINGER.md
```

---

### Task 1: Kerangka, tes, format, periode

**Files:** Create `.gitignore`, `src/.htaccess`, `src/format.php`, `src/periode.php`, `tests/run.php`, `tests/bantu.php`, `tests/format_test.php`

**Interfaces — Produces:**
- `e(string $s): string`
- `rupiah(int $n): string` → `Rp25.000`, negatif `-Rp5.000`
- `parse_rupiah(string $s): int`, `parse_tanggal(string $s): string` — melempar `ValidasiGagal extends RuntimeException` (didefinisikan di `format.php`)
- `periode_bulan(string $awal): array` (12 string), `bulan_sekarang(?DateTimeImmutable $now = null): string`, `label_bulan(string $ym): string` → `Jul 2026`
- Tes: fungsi bernama `test_*`; `sama(mixed $harap, mixed $dapat, string $pesan = ''): void`; `lempar(callable $f, string $kelas = ValidasiGagal::class): void`

- [ ] **Step 1:** `git init`; `.gitignore` berisi `config.php`, `.superpowers/`. Buat `tests/run.php`: memuat `bantu.php` dan semua `*_test.php` (disaring argumen pertama pada nama file), menjalankan tiap `test_*`, mencetak `OK n tes` atau daftar gagal, exit code 0/1.
- [ ] **Step 2:** Tulis `tests/format_test.php`:

```php
function test_rupiah_diterima() {
    foreach (['25000','25.000','Rp25.000','Rp 25.000',' 25000 '] as $s) sama(25000, parse_rupiah($s), $s);
}
function test_rupiah_ditolak() {
    foreach (['','0','-1','25rb','25,5','25.00','abc','100000001'] as $s) lempar(fn() => parse_rupiah($s));
}
function test_tanggal() {
    sama('2026-07-01', parse_tanggal('2026-07-01'));
    lempar(fn() => parse_tanggal('2026-02-30'));
    lempar(fn() => parse_tanggal((new DateTime('+2 day', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d')));
}
function test_periode() {
    $p = periode_bulan('2026-07');
    sama(12, count($p)); sama('2026-07', $p[0]); sama('2027-06', $p[11]);
    sama('Jan 2027', label_bulan('2027-01'));
}
function test_bulan_sekarang_pakai_jakarta() {
    sama('2027-01', bulan_sekarang(new DateTimeImmutable('2026-12-31 18:00:00 UTC')));
}
```

- [ ] **Step 3:** `php tests/run.php format` → gagal (fungsi belum ada).
- [ ] **Step 4:** Implementasikan fungsi-fungsi di atas. Titik hanya sah sebagai pemisah ribuan (kelompok 3 digit); batas nominal 100.000.000.
- [ ] **Step 5:** `php tests/run.php format` → `OK`.
- [ ] **Step 6:** Commit `feat: kerangka, format rupiah, periode` (sertakan folder `docs/`).

### Task 2: Aturan iuran (murni)

**Files:** Create `src/aturan.php`, `tests/aturan_test.php`

**Interfaces — Produces:**
- `$terbayar`: `array<string ym, array{jumlah:int,target:int}>`; `$bebas`: `list<string ym>`
- `status_bulan(string $ym, string $mulai, array $terbayar, array $bebas, string $sekarang): string` → `lunas|bebas|sebagian|belum|akan|tidak_ditagih`, diperiksa berurutan: bebas, lunas, sebagian, tidak_ditagih, belum (`$ym <= $sekarang`), akan
- `status_publik(string $status): string` — `bebas` menjadi `lunas`
- `bulan_terbuka(array $periode, string $mulai, array $terbayar, array $bebas, int $iuran): array` → `list<array{bulan:string,kurang:int,target:int}>`; bulan sebagian dulu, lalu sisanya, masing-masing urut terlama. Target bulan sebagian = target tersimpan, selain itu `$iuran`
- `alokasi(int $nominal, array $terbuka, string $mode, ?array $pilihan = null): array` → `array{baris:list<array{bulan:string,nominal:int,target:int}>, sukarela:int, peringatan:?string}`

Perilaku `alokasi`: bulan diproses sesuai urutan `$terbuka`. `muka`: `$pilihan` null = semua bulan terbuka; bulan terakhir boleh terisi sebagian. `sukarela`: `$pilihan` null = bulan terbuka pertama saja, `[]` = tidak ada; bulan hanya diisi bila uang cukup menutup seluruh `kurang`. Sisa selalu menjadi `sukarela`. `peringatan` diisi hanya pada mode `muka` bila masih ada sisa. Mode lain atau pilihan di luar `$terbuka` melempar `ValidasiGagal`.

- [ ] **Step 1:** Tulis tes:

```php
function buka($mulai = '2026-07', $bayar = [], $bebas = []) {
    return bulan_terbuka(periode_bulan('2026-07'), $mulai, $bayar, $bebas, 25000);
}
function ringkas($h) { return [array_column($h['baris'], 'nominal', 'bulan'), $h['sukarela']]; }

function test_status() {
    $b = ['2026-08' => ['jumlah'=>10000,'target'=>25000], '2026-09' => ['jumlah'=>25000,'target'=>25000]];
    $s = fn($ym, $mulai='2026-07') => status_bulan($ym, $mulai, $b, ['2026-10'], '2026-12');
    sama('belum', $s('2026-07')); sama('sebagian', $s('2026-08')); sama('lunas', $s('2026-09'));
    sama('bebas', $s('2026-10')); sama('belum', $s('2026-12')); sama('akan', $s('2027-01'));
    sama('tidak_ditagih', $s('2026-07', '2026-12'));
    sama('lunas', status_publik('bebas'));
}
function test_terbuka_cicilan_dulu() {
    $t = buka('2026-07', ['2026-09'=>['jumlah'=>10000,'target'=>25000]], ['2026-07']);
    sama(['2026-09','2026-08','2026-10'], array_slice(array_column($t, 'bulan'), 0, 3));
    sama(15000, $t[0]['kurang']);
}
function test_muka_100rb_empat_bulan() {
    sama([['2026-07'=>25000,'2026-08'=>25000,'2026-09'=>25000,'2026-10'=>25000], 0], ringkas(alokasi(100000, buka(), 'muka')));
}
function test_muka_sisa_jadi_cicilan() {
    sama([['2026-07'=>25000,'2026-08'=>5000], 0], ringkas(alokasi(30000, buka(), 'muka')));
}
function test_sukarela_default_satu_bulan() {
    sama([['2026-07'=>25000], 75000], ringkas(alokasi(100000, buka(), 'sukarela')));
}
function test_sukarela_dua_bulan() {
    sama([['2026-07'=>25000,'2026-08'=>25000], 50000], ringkas(alokasi(100000, buka(), 'sukarela', ['2026-08','2026-07'])));
}
function test_sukarela_tidak_cukup_dan_semua_sukarela() {
    sama([[], 10000], ringkas(alokasi(10000, buka(), 'sukarela')));
    sama([[], 100000], ringkas(alokasi(100000, buka(), 'sukarela', [])));
}
function test_bulan_habis_ada_peringatan() {
    $h = alokasi(60000, buka('2027-06'), 'muka');
    sama([['2027-06'=>25000], 35000], ringkas($h)); sama(true, $h['peringatan'] !== null);
}
function test_pilihan_tidak_sah() {
    lempar(fn() => alokasi(25000, buka('2026-12'), 'muka', ['2026-07']));
    lempar(fn() => alokasi(25000, buka(), 'lain'));
}
```

- [ ] **Step 2:** `php tests/run.php aturan` → gagal.
- [ ] **Step 3:** Implementasikan keempat fungsi.
- [ ] **Step 4:** `php tests/run.php aturan` → `OK`.
- [ ] **Step 5:** Commit `feat: aturan status dan alokasi iuran`.

### Task 3: Database, anak, pembayaran

**Files:** Create `src/schema.sql`, `src/bootstrap.php`, `config.example.php`, `src/data_anak.php`, `src/data_pembayaran.php`, `tests/config.php`, `tests/data_test.php`; Modify `tests/bantu.php`

**Interfaces:**
- Consumes: Task 1, 2.
- `config.php` mengembalikan `['dsn'=>…, 'user'=>…, 'password'=>…, 'kunci_pasang'=>…]`; `bootstrap.php` membaca env `BUKUKAS_CONFIG`, default `APP_ROOT/config.php`.
- Produces: `db(): PDO` (exception mode, fetch assoc, emulate prepares off); `buat_skema(PDO $db): void` (menjalankan schema, mengisi baris pengaturan dengan `kode_link` = `bin2hex(random_bytes(16))`)
- `pengaturan(PDO): array` (`nama_kelas, iuran, awal_periode, kode_link`), `simpan_pengaturan(PDO, string $nama_kelas, int $iuran): void`, `ganti_kode_link(PDO): string`
- `tambah_anak(PDO, string $nama, string $mulai): int`, `ubah_anak(PDO, int $id, string $nama, string $mulai, bool $aktif): void`, `hapus_anak(PDO, int $id): void`, `daftar_anak(PDO): array`, `set_bebas(PDO, int $anak, array $bulan, bool $bebas): void`
- `catatan_anak(PDO, int $anak, ?int $kecuali_pembayaran = null): array{terbayar:array,bebas:list<string>}`
- `pratinjau_pembayaran(PDO, ?int $id, int $anak, int $nominal, string $mode, ?array $pilihan): array` (bentuk hasil `alokasi`)
- `simpan_pembayaran(PDO, ?int $id, int $anak, string $tanggal, int $nominal, string $mode, ?array $pilihan, string $catatan): int` (`$id` null = baru)
- `hapus_pembayaran(PDO, int $id): void`
- `db_uji(): PDO` — hapus semua tabel di `bukukas_test` lalu `buat_skema`

Tabel (InnoDB, utf8mb4): `pengaturan(id=1, …)`, `bendahara(id, username UNIQUE, hash)`, `anak(id, nama VARCHAR(60), mulai CHAR(7), aktif)`, `pembayaran(id, anak_id FK RESTRICT, tanggal DATE, nominal INT, catatan VARCHAR(200))`, `pembayaran_bulan(pembayaran_id FK CASCADE, anak_id, bulan CHAR(7), nominal INT, target INT, PK(pembayaran_id, bulan))`, `bebas_iuran(anak_id FK CASCADE, bulan, PK(anak_id,bulan))`, `pengeluaran(id, tanggal, keperluan VARCHAR(150), jumlah INT)`, `percobaan_login(ip VARCHAR(45), waktu DATETIME)`.

`simpan_pembayaran` berjalan dalam satu transaksi dengan `SELECT … FOR UPDATE` pada baris anak; saat ubah, baris alokasi lama dihapus dulu baru dihitung ulang.

- [ ] **Step 1:** Tulis tes (`$a = tambah_anak($db,'Andi','2026-07')`):

```php
function bayar($db, $a, $n, $mode='muka', $id=null) { return simpan_pembayaran($db, $id, $a, '2026-07-05', $n, $mode, null, ''); }
function jml($db, $a, $ym) { return catatan_anak($db, $a)['terbayar'][$ym]['jumlah'] ?? 0; }

function test_cicil_sampai_lunas_lalu_hapus() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-07');
    $p1 = bayar($db,$a,10000); bayar($db,$a,15000);
    sama(25000, jml($db,$a,'2026-07'));
    hapus_pembayaran($db,$p1); sama(15000, jml($db,$a,'2026-07'));
}
function test_ubah_pembayaran_memakai_lagi_bulannya() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-07');
    $p = bayar($db,$a,25000); bayar($db,$a,50000,'muka',$p);
    sama(25000, jml($db,$a,'2026-07')); sama(25000, jml($db,$a,'2026-08')); sama(0, jml($db,$a,'2026-09'));
}
function test_nominal_iuran_berubah_cicilan_pakai_target_lama() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-07');
    bayar($db,$a,10000); simpan_pengaturan($db,'4A',30000); bayar($db,$a,45000);
    sama(25000, jml($db,$a,'2026-07')); sama(30000, jml($db,$a,'2026-08'));
}
function test_mulai_tidak_boleh_melewati_catatan() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-07'); bayar($db,$a,25000);
    lempar(fn() => ubah_anak($db,$a,'Andi','2026-12',true));
}
function test_anak_berbayar_tidak_bisa_dihapus() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-07'); bayar($db,$a,25000);
    lempar(fn() => hapus_anak($db,$a));
}
function test_bebas() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-12');
    lempar(fn() => set_bebas($db,$a,['2026-07'],true));
    set_bebas($db,$a,['2026-12'],true);
    sama(['2027-01'=>25000], array_column(pratinjau_pembayaran($db,null,$a,25000,'muka',null)['baris'],'nominal','bulan'));
}
function test_nama_kosong_atau_kembar_ditolak() {
    $db = db_uji(); tambah_anak($db,'Andi','2026-07');
    lempar(fn() => tambah_anak($db,'  ','2026-07')); lempar(fn() => tambah_anak($db,'andi','2026-07'));
}
```

Aturan validasi: nama 1–60 karakter, unik di antara anak aktif (tanpa beda huruf besar); `mulai` harus dalam periode; `set_bebas(…, true)` hanya untuk bulan ditagih yang belum lunas/bebas (bulan sebagian boleh).

- [ ] **Step 2:** `php tests/run.php data` → gagal.
- [ ] **Step 3:** Implementasikan skema, bootstrap, dan fungsi di atas.
- [ ] **Step 4:** `php tests/run.php` → `OK`.
- [ ] **Step 5:** Commit `feat: database anak dan pembayaran`.

### Task 4: Pengeluaran, ringkasan, tabel, rekap sukarela

**Files:** Create `src/data_kas.php`, `tests/kas_test.php`

**Interfaces — Produces:**
- `simpan_pengeluaran(PDO, ?int $id, string $tanggal, string $keperluan, int $jumlah): int`, `hapus_pengeluaran(PDO, int $id): void`, `daftar_pengeluaran(PDO): array` (terbaru dulu)
- `ringkasan(PDO): array{iuran:int,sukarela:int,keluar:int,saldo:int}` — iuran = jumlah `pembayaran_bulan`; sukarela = total diterima − iuran; saldo = total diterima − keluar
- `tabel_iuran(PDO, string $sekarang): array` → `list<array{id:int,nama:string,sel:array<ym,status>}>`, anak aktif urut nama, status asli (belum disamarkan)
- `rekap_sukarela(PDO): array` → `list<array{anak_id:int,nama:string,total:int,rincian:list<array{tanggal:string,nominal:int}>}>`, hanya yang total > 0, termasuk anak nonaktif

- [ ] **Step 1:** Tes:

```php
function test_ringkasan_dan_rekap() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-07');
    simpan_pembayaran($db,null,$a,'2026-07-05',100000,'sukarela',null,'');
    simpan_pengeluaran($db,null,'2026-09-12','Beli sapu',35000);
    sama(['iuran'=>25000,'sukarela'=>75000,'keluar'=>35000,'saldo'=>65000], ringkasan($db));
    sama(75000, rekap_sukarela($db)[0]['total']);
    ubah_anak($db,$a,'Andi','2026-07',false);
    sama([], tabel_iuran($db,'2026-12')); sama(65000, ringkasan($db)['saldo']);
}
function test_keperluan_wajib() {
    lempar(fn() => simpan_pengeluaran(db_uji(),null,'2026-09-12',' ',1000));
}
```

- [ ] **Step 2:** `php tests/run.php kas` → gagal.
- [ ] **Step 3:** Implementasikan (keperluan 1–150 karakter).
- [ ] **Step 4:** `php tests/run.php` → `OK`.
- [ ] **Step 5:** Commit `feat: pengeluaran dan ringkasan kas`.

### Task 5: Pemasangan, login, CSRF

**Files:** Create `src/auth.php`, `src/tampilan.php`, `public/_root.php`, `public/pasang.php`, `public/login.php`, `public/logout.php`, `public/admin/index.php` (sementara: judul "Beranda"), `public/assets/style.css`, `tests/web_test.php`; Modify `tests/bantu.php`

**Interfaces:**
- Consumes: `db()`, `buat_skema()`.
- Produces: `mulai_sesi(): void` (HttpOnly, SameSite=Lax, Secure bila HTTPS), `login(PDO, string $user, string $pass, string $ip): bool` (5 gagal per 15 menit per IP → `ValidasiGagal`; sukses → `session_regenerate_id`), `wajib_login(): void` (redirect `../login.php?habis=1`), `csrf_field(): string` (input `csrf`), `wajib_csrf(): void` (403), `token_form(): string` + `pakai_token_form(string $t): bool` (sekali pakai, disimpan di sesi)
- `kepala(string $judul, bool $admin = false): void`, `kaki(): void` — viewport HP, `<meta name="robots" content="noindex,nofollow">`
- Tes: `server_uji(): string` (menjalankan `php -S 127.0.0.1:8099 -t public` dengan `BUKUKAS_CONFIG=tests/config.php`, sekali), `minta(string $metode, string $url, array $data = [], array &$cookie = []): array{kode:int,isi:string,lokasi:?string}` tanpa mengikuti redirect

`pasang.php`: minta `kunci_pasang`, username, password (min. 8); membuat skema bila belum ada; **404** bila bendahara sudah ada.

- [ ] **Step 1:** Tes: `pasang.php` dengan kunci salah tidak membuat akun; dengan kunci benar membuat akun; kunjungan berikutnya 404. `GET admin/index.php` tanpa login → 302 ke login. `POST admin/index.php` tanpa login → 302 ke login dan jumlah baris semua tabel tidak berubah. Login benar → 302 ke `admin/`. POST login tanpa `csrf` → 403. Enam kali password salah → pesan "Terlalu banyak percobaan". `login.php?habis=1` memuat "Sesi berakhir".
- [ ] **Step 2:** `php tests/run.php web` → gagal.
- [ ] **Step 3:** Implementasikan. `_root.php` mendefinisikan `APP_ROOT` (default `dirname(__DIR__)`).
- [ ] **Step 4:** `php tests/run.php` → `OK`.
- [ ] **Step 5:** Commit `feat: pemasangan dan login bendahara`.

### Task 6: Halaman umum

**Files:** Create `public/index.php`, `public/robots.txt` (`Disallow: /`); Modify `src/tampilan.php`, `public/assets/style.css`, `tests/web_test.php`

**Interfaces:**
- Consumes: `pengaturan`, `ringkasan`, `tabel_iuran`, `daftar_pengeluaran`, `status_publik`.
- Produces: `tabel_html(array $baris, array $periode, bool $publik): string` — simbol: lunas `✓`, sebagian `◐`, belum `✗`, akan kosong, tidak_ditagih `·`, bebas `B` (hanya `$publik=false`); tiap sel punya `title`; kolom nama `position: sticky`. Bila `$publik`, status disamarkan **sebelum** HTML dibuat (juga pada nama class).

Kode `k` dibandingkan dengan `hash_equals`; salah/kosong → 404 berisi tautan "Login bendahara" tanpa data apa pun. Header `Referrer-Policy: no-referrer`.

- [ ] **Step 1:** Tes: tanpa `k` → 404 dan tidak memuat nama anak; `k` benar → 200, memuat nama, "Beli sapu", saldo `Rp65.000`; dengan satu bulan bebas dan sukarela 75000 dari Andi: isi tidak memuat `bebas` (tanpa beda huruf) dan `Rp75.000` hanya muncul sekali (total); anak bernama `<script>"x'` tampil ter-escape; setelah `ganti_kode_link`, kode lama → 404.
- [ ] **Step 2:** `php tests/run.php web` → gagal.
- [ ] **Step 3:** Implementasikan: nama kelas, periode, empat angka ringkasan, tabel, legenda, daftar pengeluaran.
- [ ] **Step 4:** `php tests/run.php` → `OK`.
- [ ] **Step 5:** Commit `feat: halaman pantau tanpa login`.

### Task 7: Bendahara — anak, pengeluaran, pengaturan

**Files:** Create `public/admin/anak.php`, `public/admin/pengeluaran.php`, `public/admin/pengaturan.php`; Modify `src/tampilan.php` (menu), `src/auth.php`, `tests/web_test.php`

**Interfaces:**
- Consumes: Task 3–5.
- Produces: `ganti_password(PDO, string $lama, string $baru): void` (min. 8).

Setiap halaman: `wajib_login()`; pada POST `wajib_csrf()`; tangkap `ValidasiGagal` dan tampilkan pesannya dengan isian tetap terisi; sukses → redirect 303 (PRG). Hapus lewat POST dengan `confirm()`. Anak: tambah, ubah nama/mulai/aktif, hapus, centang bebas per bulan. Pengaturan: nama kelas, iuran, link umum + tombol salin dan ganti link, ganti password.

- [ ] **Step 1:** Tes HTTP: tiap halaman tanpa login → 302; POST tanpa `csrf` → 403; tambah anak, tambah pengeluaran, simpan iuran `30.000` berhasil dan tampil; password lama salah ditolak.
- [ ] **Step 2:** `php tests/run.php web` → gagal.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php tests/run.php` → `OK`.
- [ ] **Step 5:** Commit `feat: kelola anak, pengeluaran, pengaturan`.

### Task 8: Bendahara — pembayaran, sukarela, beranda

**Files:** Create `public/admin/pembayaran.php`, `public/admin/sukarela.php`; Modify `public/admin/index.php`, `tests/web_test.php`

**Interfaces:** Consumes: `pratinjau_pembayaran`, `simpan_pembayaran`, `hapus_pembayaran`, `rekap_sukarela`, `tabel_html`, `token_form`.

Alur pembayaran dua langkah: (1) pilih anak, tanggal (default hari ini), nominal, mode (default "Bayar di muka"; "Plus sukarela"), catatan → (2) rincian: bulan yang bisa dicentang, hasil tiap bulan, sukarela, peringatan, tombol "Hitung ulang" dan "Simpan". "Simpan" hanya diproses bila `pakai_token_form` true. Riwayat: tanggal, anak, nominal, bulan terisi, sukarela, ubah, hapus. Pilihan bulan dikirim sebagai `bulan[]` dengan penanda `pilih_manual=1`; tanpa penanda, `$pilihan = null`.

Beranda: ringkasan, `tabel_html(..., false)`, dan daftar kekurangan cicilan per anak.

- [ ] **Step 1:** Tes HTTP: pratinjau 100000 mode sukarela tidak menyimpan apa pun dan memuat `Rp75.000`; Simpan menyimpan satu baris; mengirim ulang POST Simpan yang sama → tetap satu baris; halaman sukarela memuat nama dan total; beranda menampilkan `B` untuk bulan bebas.
- [ ] **Step 2:** `php tests/run.php web` → gagal.
- [ ] **Step 3:** Implementasikan.
- [ ] **Step 4:** `php tests/run.php` → `OK`.
- [ ] **Step 5:** Periksa di browser lebar 375px: jalankan `php -S 127.0.0.1:8000 -t public`; coba catat, ubah, hapus; kolom nama tetap terlihat saat tabel digeser; tidak ada geser mendatar pada halaman.
- [ ] **Step 6:** Commit `feat: pencatatan pembayaran dan rekap sukarela`.

### Task 9: Siap pasang di Hostinger

**Files:** Create `public/.htaccess`, `PANDUAN-HOSTINGER.md`; Modify `tests/web_test.php`

`.htaccess`: paksa HTTPS kecuali host `localhost`/`127.0.0.1`; `Options -Indexes`; header `X-Content-Type-Options nosniff`, `X-Frame-Options DENY`. `bootstrap.php`: `display_errors` mati; kegagalan database menampilkan pesan umum tanpa detail.

Panduan: versi PHP 8.1+; buat database; susunan folder (isi `public/` ke `public_html`; `src/` dan `config.php` satu tingkat di atasnya); **untuk subdomain yang foldernya di dalam `public_html`**, letakkan `src/` dan `config.php` di luar `public_html` dan ubah `_root.php`; isi `config.php` dengan `kunci_pasang` acak; buka `pasang.php`; aktifkan SSL; reset password (perintah `password_hash` + phpMyAdmin); cadangan dan pulihkan.

- [ ] **Step 1:** Tes: dengan DSN salah, `index.php` → 500 dan isi tidak memuat `SQLSTATE` maupun nama user database.
- [ ] **Step 2:** `php tests/run.php web` → gagal.
- [ ] **Step 3:** Implementasikan dan tulis panduan.
- [ ] **Step 4:** `php tests/run.php` → `OK`.
- [ ] **Step 5:** Commit `docs: panduan pasang Hostinger`.

Pengunggahan ke Hostinger sendiri tidak termasuk rencana ini; dilakukan setelah pemilik menyetujui dan memberi akses.
