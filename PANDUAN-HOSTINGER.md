# Panduan pasang di Hostinger

## 1. Siapkan

- Di hPanel, pilih website atau domain yang dipakai.
- **Advanced → PHP Configuration**: pilih PHP 8.1 atau lebih baru.
- **Security → SSL**: pastikan SSL aktif (HTTPS wajib).
- **Databases → MySQL Databases**: buat database, user, dan password. Catat ketiganya. Nama dan user biasanya berawalan `u123456789_`.

## 2. Unggah file (File Manager)

Susunan untuk domain utama:

```
domains/domainanda.com/
├── config.php          (dibuat di langkah 3)
├── src/                (seluruh isi folder src, termasuk .htaccess)
└── public_html/        (ISI folder public, termasuk .htaccess)
    ├── _root.php
    ├── index.php  login.php  logout.php  pasang.php  robots.txt  .htaccess
    ├── admin/
    └── assets/
```

Yang **tidak** perlu diunggah: `tests/`, `docs/`, `.git/`, `.claude/`, `.superpowers/`, dan `config.php` dari komputer Anda.

`_root.php` tidak perlu diubah untuk susunan ini.

### Kalau memakai subdomain

Di Hostinger, folder subdomain biasanya berada **di dalam** `public_html`, misalnya `public_html/kas/`. Jangan menaruh `src/` dan `config.php` di dalam `public_html`.

1. Isi folder `public` diunggah ke `public_html/kas/`.
2. `src/` dan `config.php` diletakkan di folder baru di luar `public_html`, misalnya `domains/domainanda.com/bukukas-app/`.
3. Ubah baris `define` di `public_html/kas/_root.php` menjadi:

```php
define('APP_ROOT', dirname(__DIR__, 2) . '/bukukas-app');
```

(`dirname(__DIR__, 2)` berarti naik dua tingkat dari `public_html/kas`, yaitu ke `domains/domainanda.com`.)

## 3. Buat config.php

Buat file `config.php` di sebelah folder `src/`:

```php
<?php
return [
    'dsn' => 'mysql:host=localhost;dbname=u123456789_kas;charset=utf8mb4',
    'user' => 'u123456789_kas',
    'password' => 'PASSWORD_DATABASE',
    'kunci_pasang' => 'GANTI-DENGAN-TEKS-ACAK-YANG-PANJANG',
];
```

## 4. Pasang

1. Buka `https://domainanda.com/pasang.php`.
2. Isi kunci pemasangan, username, dan password bendahara (minimal 8 karakter).
3. Setelah berhasil, `pasang.php` otomatis terkunci. Sebaiknya file itu juga dihapus.
4. Masuk lewat `https://domainanda.com/login.php`.

## 5. Mulai dipakai

1. **Pengaturan**: isi nama kelas dan nominal iuran.
2. **Anak**: tambah nama (cukup nama panggilan), pilih bulan mulai ditagih.
   Untuk banyak nama sekaligus, buka **Tambah banyak nama sekaligus**, tempel daftarnya (satu nama per baris, misalnya dari `daftar-nama.txt`), lalu pilih bulan mulai.
3. **Pembayaran** dan **Pengeluaran**: masukkan catatan sejak Juli dengan tanggal aslinya.
4. Cocokkan saldo di Beranda dengan uang yang dipegang.
5. **Pengaturan → Salin link**, lalu bagikan ke grup.

## Periksa setelah pasang

- `https://domainanda.com/` tanpa kode tidak menampilkan data.
- `http://` otomatis pindah ke `https://`.
- `https://domainanda.com/config.php` dan `/src/schema.sql` tidak bisa dibuka.

## Lupa password

1. Buat hash password baru, di komputer yang ada PHP:

```powershell
php -r "echo password_hash('PASSWORD_BARU', PASSWORD_DEFAULT), PHP_EOL;"
```

2. Di hPanel buka **phpMyAdmin → tabel `bendahara` → Edit**, tempel hasilnya ke kolom `hash`.
3. Bila muncul "Terlalu banyak percobaan", tunggu 15 menit atau kosongkan tabel `percobaan_login`.

## Cadangan

- **Cadangkan** (disarankan tiap bulan): phpMyAdmin → pilih database → **Export** → Go. Simpan file `.sql`.
- **Pulihkan**: buat database kosong → **Import** file `.sql` tersebut → sesuaikan `config.php`.

## Kalau muncul "Terjadi gangguan"

Biasanya isi `config.php` salah atau PHP terlalu lama. Detailnya ada di hPanel → **Advanced → PHP Configuration → error log** atau file `error_log` di folder website.
