# Rancangan: Buku Kas Kelas

Tanggal: 8 Desember 2026
Status: disetujui 8 Desember 2026, dengan catatan sukarela dan pengeluaran (sudah dimasukkan)

Tanda **[usulan]** berarti keputusan dari perancang, bukan permintaan pemilik. Silakan dikoreksi.

## Tujuan

Bendahara mencatat iuran kas satu kelas dan uang keluarnya. Anggota (orang tua murid / "bunda") bisa memantau siapa yang sudah bayar tiap bulan, sisa saldo, dan uang dipakai untuk apa. Sebagian anak tidak mampu membayar, dan sebagian bunda ingin memberi lebih.

## Sasaran

- Anggota membuka satu link tanpa login, terutama dari HP.
- Bendahara mencatat pembayaran sesuai nominal yang diterima, tanpa menghitung manual.
- Saldo di aplikasi sama dengan uang yang dipegang bendahara.
- Online di Hostinger.

## Bukan sasaran

- Banyak kelas atau banyak akun bendahara.
- Akun untuk anggota.
- Pembayaran online (payment gateway) atau unggah bukti transfer.
- Pemasukan di luar iuran dan dana sukarela dari anggota.
- Pengingat WhatsApp, cetak PDF, grafik.
- Pergantian periode ke tahun ajaran berikutnya (data disimpan per bulan-tahun supaya bisa ditambah nanti).

## Yang tidak boleh terjadi

- Orang selain bendahara bisa mengubah data.
- Halaman umum membuat anak yang tidak mampu atau bunda yang memberi lebih jadi sorotan.
- Data pribadi selain nama tampil di halaman umum.

## Batasan

- PHP 8.1 ke atas + MySQL/MariaDB, tanpa framework dan tanpa proses build. Cukup unggah file ke hosting web Hostinger.
- Seluruh antarmuka berbahasa Indonesia.
- Repo `bagussatoto/Buku-Kas` tidak dipakai (tanpa pemeriksaan login, memakai `mysql_*` yang sudah dihapus dari PHP, hanya 3 bulan x 4 minggu). Dibangun dari nol.

## Pendekatan yang dipertimbangkan

| Pendekatan | Untung | Rugi |
|---|---|---|
| **A. PHP + MySQL tanpa framework (dipilih)** | Jalan di paket hosting web mana pun, hampir tanpa perawatan | Keamanan login dan formulir harus disusun dan diuji sendiri |
| B. Laravel | Lengkap, siap berkembang ke banyak kelas | Terlalu besar untuk satu kelas, pemasangan lebih repot |
| C. Next.js (Node.js) | Modern | Umumnya perlu paket Business/Cloud, ada proses build |

Pemilik memilih A.

## Aturan iuran

- Satu periode: **Juli 2026 - Juni 2027** [usulan].
- Iuran Rp25.000 per bulan, bisa diubah di pengaturan [usulan: bisa diubah]. Perubahan nominal hanya berlaku untuk bulan yang belum ada pembayarannya; bulan yang sudah lunas atau sedang dicicil memakai nominal saat pembayaran pertamanya.
- **Bulan mulai ditagih diatur per anak.** Bendahara juga menentukan apakah bulan sebelum anak itu mulai membayar ikut ditagih. [usulan penerapan: satu isian "Ditagih mulai bulan". Diisi Desember berarti Juli-November tidak ditagih. Diisi Juli berarti Juli-November tetap jadi tunggakan walau baru dibayar Desember.]
- **Pembayaran dicatat sesuai nominal yang diterima**, dengan tanggal terima (boleh tanggal lampau).
- Saat mencatat, bendahara memilih: bayar di muka (melunasi beberapa bulan), atau satu/beberapa bulan ditambah dana sukarela.
  - [usulan] Aplikasi mengisi otomatis bulan tertunggak paling lama lebih dulu; bendahara bisa mengubah bulan yang dipilih.
  - [usulan] Dana sukarela = nominal diterima dikurangi bagian yang dipakai melunasi bulan. Boleh seluruhnya sukarela (0 bulan).
- **Iuran boleh dicicil.** Satu bulan bisa diisi beberapa kali bayar, dan lunas begitu jumlahnya mencapai iuran bulan itu. Di halaman umum bulan yang baru terbayar sebagian bertanda ◐; nominal terbayar dan kekurangannya hanya dilihat bendahara.
  - [usulan] Sisa uang yang tidak cukup untuk satu bulan penuh: pada pilihan "bayar di muka" menjadi cicilan bulan berikutnya; pada pilihan "plus sukarela" menjadi sukarela. Aplikasi menampilkan rinciannya sebelum disimpan.
  - [usulan] Kekurangan bulan yang sedang dicicil diisi lebih dulu.
- [usulan] **Bebas iuran** ditandai bendahara per anak per bulan (bisa beberapa bulan sekaligus). Tidak menambah uang. Bulan yang sedang dicicil juga bisa dibebaskan sisanya; uang yang sudah masuk tetap dihitung sebagai iuran.

### Kasus pinggiran [usulan]

- Yang bisa dibayar atau dibebaskan hanya bulan yang ditagih, dalam periode, dan belum lunas/bebas.
- Bulan mulai ditagih tidak bisa digeser melewati bulan yang sudah ada pembayaran atau bebas; hapus dulu catatannya.
- Kalau bulan yang bisa dibayar habis, sisa uang tercatat sebagai sukarela, dan aplikasi memberi tahu sebelum disimpan.
- Anak nonaktif tidak tampil di tabel, tetapi uang yang pernah dibayarkan tetap dihitung di saldo.
- "Bulan sudah berjalan" mengikuti waktu Asia/Jakarta, termasuk bulan yang sedang berlangsung.

## Halaman umum (tanpa login)

**Diperbarui 8 Desember 2026:** pemilik memilih tampilan **C, "Fokus per Bulan"** (lihat `docs/desain/index.html`). Halaman anggota menampilkan satu bulan: baris pilihan bulan, "N dari M anak lunas", daftar nama dengan label status, lalu kas dan pengeluaran. Bulan yang dibuka pertama adalah bulan berjalan. Sketsa tabel setahun di bawah kini hanya berlaku untuk beranda bendahara; aturan privasinya tetap berlaku untuk halaman anggota.

```
Iuran Kelas ...                 Juli 2026 - Juni 2027

Saldo Rp...   Iuran Rp...   Sukarela Rp...   Keluar Rp...

Nama      Jul  Agu  Sep  Okt  Nov  Des  Jan ...
Andi       ✓    ✓    ✓    ✓    ✓    ✗
Bunga      ·    ·    ·    ·    ·    ✓

Pengeluaran
12 Sep   Beli sapu           Rp35.000
```

| Tanda | Arti |
|---|---|
| ✓ | Lunas (termasuk bebas iuran) |
| ◐ | Baru terbayar sebagian (bulan lalu, berjalan, atau mendatang) |
| ✗ | Belum bayar sama sekali, bulannya sudah berjalan |
| kosong | Bulan belum tiba dan belum dibayar |
| · | Tidak ditagih |

- Di HP, kolom nama tetap terlihat saat tabel digeser ke samping [usulan].
- [usulan] Dana sukarela hanya tampil sebagai total. Tidak ada nama pemberi atau nominal per anak.
- [usulan] Bebas iuran tampil persis sama dengan lunas. Total uang tetap dihitung dari uang yang benar-benar masuk.
- [usulan] Link berisi kode acak (misalnya `https://domain/?k=8f3a...`). Tanpa kode yang benar, data tidak tampil. Bendahara bisa menyalin link dan menggantinya bila tersebar. Halaman diberi `noindex` supaya tidak muncul di Google.

Daftar pengeluaran (tanggal, untuk apa, jumlah) selalu bisa dilihat anggota.

Rumus: **Saldo = semua uang diterima (iuran + sukarela) - semua pengeluaran.**

**Revisi 8 Desember 2026 (menggantikan yang bertentangan di atas):**

- Judul dua baris di tengah ("Kas Kelas Santri" + nama kelas), disusul kutipan hadits.
- Urutan: kas kelas, pengeluaran (5 baris per halaman), lalu iuran per bulan.
- Bulan dipilih lewat dropdown yang dikelompokkan per tahun ajaran.
- Daftar nama urut abjad dan hanya memuat yang lunas atau sebagian pada bulan itu; anak bebas iuran tetap tampil sebagai lunas.
- Periode tidak lagi berhenti di Juni 2027: bulan tersedia sejak Juli 2026 sampai akhir tahun ajaran berikutnya dan bertambah sendiri. Beranda bendahara menampilkan satu tahun ajaran per tabel.
- Bendahara bisa menambah banyak nama sekaligus.

## Halaman bendahara (login)

- **Beranda**: ringkasan saldo dan tabel yang sama, tetapi bebas iuran dibedakan.
- **Anak**: tambah, ubah nama, atur bulan mulai ditagih, tandai bebas iuran. [usulan] Anak yang punya pembayaran tidak bisa dihapus, hanya dinonaktifkan (pindah sekolah), supaya saldo tidak berubah.
- **Pembayaran**: catat, daftar riwayat berisi rincian sukarela, ubah, hapus dengan konfirmasi.
- **Dana sukarela**: rekap per anak (siapa yang memberi lebih, tanggal, nominal, total). Hanya untuk bendahara.
- **Pengeluaran**: catat tanggal, keperluan, jumlah; ubah; hapus dengan konfirmasi.
- **Pengaturan**: nama kelas, nominal iuran, link umum, ganti password.

## Data

| Tabel | Isi |
|---|---|
| pengaturan | nama kelas, nominal iuran, awal periode, kode link |
| bendahara | username, hash password |
| anak | nama, bulan mulai ditagih, aktif |
| pembayaran | anak, tanggal terima, nominal diterima, catatan |
| pembayaran_bulan | pembayaran, anak, bulan, nominal, target iuran bulan itu (total per anak per bulan tidak boleh melebihi target) |
| bebas_iuran | anak, bulan |
| pengeluaran | tanggal, keperluan, jumlah |

Uang disimpan sebagai bilangan bulat rupiah.

## Keamanan

- Password disimpan dengan `password_hash`; query memakai prepared statement; semua keluaran di-escape.
- Token CSRF di semua formulir; cookie sesi `HttpOnly`, `Secure`, `SameSite`.
- Pembatasan percobaan login.
- Setiap halaman dan aksi bendahara memeriksa sesi di server.
- File konfigurasi database tidak bisa diakses lewat web dan tidak masuk git.
- Wajib HTTPS.

## Pemasangan

- [usulan] Halaman pemasangan sekali pakai untuk membuat tabel dan akun bendahara; terkunci setelah akun ada.
- Panduan langkah demi langkah untuk Hostinger (buat database, unggah file, isi konfigurasi), termasuk cara reset password dan cadangkan data lewat phpMyAdmin.
- Domain atau subdomain ditentukan saat pemasangan.

## Diuji

- Perhitungan alokasi bulan, cicilan (termasuk setelah pembayaran diubah atau dihapus), sukarela, saldo, dan status tiap kotak tabel.
- Aksi bendahara ditolak tanpa login atau tanpa token CSRF.
- Halaman umum tidak memuat nominal sukarela per anak maupun penanda bebas iuran, termasuk di sumber HTML.

## Diserahkan ke pembangun

Struktur file, gaya tampilan, cara menjalankan tes, dan susunan formulir.
