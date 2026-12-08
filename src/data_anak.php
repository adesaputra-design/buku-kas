<?php
// Pengaturan kelas, data anak, bebas iuran.

function pengaturan(PDO $db): array {
    return jalankan($db, 'SELECT nama_kelas, iuran, awal_periode, kode_link FROM pengaturan WHERE id = 1')->fetch();
}

/** Bulan yang bisa dipakai saat ini. */
function semua_bulan(PDO $db): array {
    return rentang_bulan(pengaturan($db)['awal_periode'], bulan_sekarang());
}

function periksa_teks(string $s, int $maks, string $label): string {
    $s = trim($s);
    if ($s === '' || mb_strlen($s) > $maks) throw new ValidasiGagal("$label wajib diisi, paling banyak $maks huruf.");
    return $s;
}

function simpan_pengaturan(PDO $db, string $nama_kelas, int $iuran): void {
    $nama_kelas = periksa_teks($nama_kelas, 60, 'Nama kelas');
    if ($iuran < 1 || $iuran > 100000000) throw new ValidasiGagal('Nominal iuran tidak sah.');
    jalankan($db, 'UPDATE pengaturan SET nama_kelas = ?, iuran = ? WHERE id = 1', [$nama_kelas, $iuran]);
}

function ganti_kode_link(PDO $db): string {
    $kode = bin2hex(random_bytes(16));
    jalankan($db, 'UPDATE pengaturan SET kode_link = ? WHERE id = 1', [$kode]);
    return $kode;
}

function daftar_anak(PDO $db): array {
    return jalankan($db, 'SELECT id, nama, mulai, aktif FROM anak ORDER BY aktif DESC, nama')->fetchAll();
}

/** Ambil dan kunci baris anak (dipakai di dalam transaksi). */
function kunci_anak(PDO $db, int $id): array {
    $a = jalankan($db, 'SELECT id, nama, mulai, aktif FROM anak WHERE id = ? FOR UPDATE', [$id])->fetch();
    if (!$a) throw new ValidasiGagal('Anak tidak ditemukan.');
    return $a;
}

function periksa_anak(PDO $db, string $nama, string $mulai, bool $aktif, int $id = 0): string {
    $nama = periksa_teks($nama, 60, 'Nama anak');
    if (!in_array($mulai, semua_bulan($db), true)) {
        throw new ValidasiGagal('Bulan mulai ditagih harus di dalam periode.');
    }
    if ($aktif && jalankan($db, 'SELECT 1 FROM anak WHERE aktif = 1 AND nama = ? AND id <> ?', [$nama, $id])->fetch()) {
        throw new ValidasiGagal("Sudah ada anak bernama $nama. Tambahkan pembeda, misalnya huruf awal nama belakang.");
    }
    return $nama;
}

function tambah_anak(PDO $db, string $nama, string $mulai): int {
    $nama = periksa_anak($db, $nama, $mulai, true);
    jalankan($db, 'INSERT INTO anak (nama, mulai) VALUES (?, ?)', [$nama, $mulai]);
    return (int) $db->lastInsertId();
}

/** Tambah banyak anak sekaligus, satu nama per baris. */
function tambah_banyak_anak(PDO $db, string $teks, string $mulai): array {
    $nama = [];
    foreach (preg_split('/\R/u', $teks) as $baris) {
        // Buang karakter tak terlihat, nomor urut di depan, dan strip di belakang.
        $baris = preg_replace('/[\x{200B}-\x{200F}\x{2060}\x{FEFF}]/u', '', $baris);
        $baris = preg_replace('/^\s*\d+\s*[.)]\s*/u', '', $baris);
        $baris = preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}\-–]+$/u', '', $baris);
        if ($baris !== '') $nama[] = $baris;
    }
    if (!$nama) throw new ValidasiGagal('Isi minimal satu nama.');

    return transaksi($db, function () use ($db, $nama, $mulai) {
        $ditambah = 0;
        $dilewati = [];
        foreach ($nama as $n) {
            if (jalankan($db, 'SELECT 1 FROM anak WHERE aktif = 1 AND nama = ?', [$n])->fetch()) {
                $dilewati[] = $n;
                continue;
            }
            tambah_anak($db, $n, $mulai);
            $ditambah++;
        }
        return ['ditambah' => $ditambah, 'dilewati' => $dilewati];
    });
}

function ubah_anak(PDO $db, int $id, string $nama, string $mulai, bool $aktif): void {
    transaksi($db, function () use ($db, $id, $nama, $mulai, $aktif) {
        kunci_anak($db, $id);
        $nama = periksa_anak($db, $nama, $mulai, $aktif, $id);
        $c = catatan_anak($db, $id);
        foreach (array_merge(array_keys($c['terbayar']), $c['bebas']) as $ym) {
            if ($ym < $mulai) {
                throw new ValidasiGagal(label_bulan($ym) . ' sudah ada catatan. Hapus dulu pembayaran atau tanda bebasnya.');
            }
        }
        jalankan($db, 'UPDATE anak SET nama = ?, mulai = ?, aktif = ? WHERE id = ?', [$nama, $mulai, (int) $aktif, $id]);
    });
}

function hapus_anak(PDO $db, int $id): void {
    transaksi($db, function () use ($db, $id) {
        kunci_anak($db, $id);
        if (jalankan($db, 'SELECT 1 FROM pembayaran WHERE anak_id = ? LIMIT 1', [$id])->fetch()) {
            throw new ValidasiGagal('Anak ini sudah punya pembayaran, jadi tidak bisa dihapus. Nonaktifkan saja.');
        }
        jalankan($db, 'DELETE FROM anak WHERE id = ?', [$id]);
    });
}

function set_bebas(PDO $db, int $anak, array $bulan, bool $bebas): void {
    transaksi($db, function () use ($db, $anak, $bulan, $bebas) {
        $a = kunci_anak($db, $anak);
        $periode = semua_bulan($db);
        $c = catatan_anak($db, $anak);
        foreach ($bulan as $ym) {
            if (!$bebas) {
                jalankan($db, 'DELETE FROM bebas_iuran WHERE anak_id = ? AND bulan = ?', [$anak, $ym]);
                continue;
            }
            $status = status_bulan($ym, $a['mulai'], $c['terbayar'], $c['bebas'], bulan_sekarang());
            if (!in_array($ym, $periode, true) || !in_array($status, ['belum', 'akan', 'sebagian'], true)) {
                throw new ValidasiGagal(label_bulan($ym) . ' tidak bisa ditandai bebas iuran.');
            }
            jalankan($db, 'INSERT IGNORE INTO bebas_iuran (anak_id, bulan) VALUES (?, ?)', [$anak, $ym]);
        }
    });
}

function catatan_anak(PDO $db, int $anak, ?int $kecuali_pembayaran = null): array {
    $terbayar = [];
    $s = jalankan($db, 'SELECT bulan, SUM(nominal) jumlah, MAX(target) target FROM pembayaran_bulan
        WHERE anak_id = ? AND pembayaran_id <> ? GROUP BY bulan ORDER BY bulan', [$anak, $kecuali_pembayaran ?? 0]);
    foreach ($s as $r) $terbayar[$r['bulan']] = ['jumlah' => (int) $r['jumlah'], 'target' => (int) $r['target']];
    $bebas = jalankan($db, 'SELECT bulan FROM bebas_iuran WHERE anak_id = ? ORDER BY bulan', [$anak])->fetchAll(PDO::FETCH_COLUMN);
    return ['terbayar' => $terbayar, 'bebas' => $bebas];
}
