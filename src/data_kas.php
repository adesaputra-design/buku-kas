<?php
// Pengeluaran, ringkasan, tabel iuran, rekap sukarela.

function simpan_pengeluaran(PDO $db, ?int $id, string $tanggal, string $keperluan, int $jumlah): int {
    $tanggal = parse_tanggal($tanggal);
    $keperluan = periksa_teks($keperluan, 150, 'Keperluan');
    if ($jumlah < 1 || $jumlah > 100000000) throw new ValidasiGagal('Jumlah pengeluaran tidak sah.');
    if ($id === null) {
        jalankan($db, 'INSERT INTO pengeluaran (tanggal, keperluan, jumlah) VALUES (?, ?, ?)', [$tanggal, $keperluan, $jumlah]);
        return (int) $db->lastInsertId();
    }
    jalankan($db, 'UPDATE pengeluaran SET tanggal = ?, keperluan = ?, jumlah = ? WHERE id = ?', [$tanggal, $keperluan, $jumlah, $id]);
    return $id;
}

function hapus_pengeluaran(PDO $db, int $id): void {
    jalankan($db, 'DELETE FROM pengeluaran WHERE id = ?', [$id]);
}

function daftar_pengeluaran(PDO $db): array {
    return jalankan($db, 'SELECT id, tanggal, keperluan, jumlah FROM pengeluaran ORDER BY tanggal DESC, id DESC')->fetchAll();
}

function ringkasan(PDO $db): array {
    $angka = fn(string $sql) => (int) jalankan($db, $sql)->fetchColumn();
    $diterima = $angka('SELECT COALESCE(SUM(nominal), 0) FROM pembayaran');
    $iuran = $angka('SELECT COALESCE(SUM(nominal), 0) FROM pembayaran_bulan');
    $keluar = $angka('SELECT COALESCE(SUM(jumlah), 0) FROM pengeluaran');
    return ['iuran' => $iuran, 'sukarela' => $diterima - $iuran, 'keluar' => $keluar, 'saldo' => $diterima - $keluar];
}

function tabel_iuran(PDO $db, string $sekarang): array {
    $periode = rentang_bulan(pengaturan($db)['awal_periode'], $sekarang);
    $hasil = [];
    foreach (jalankan($db, 'SELECT id, nama, mulai FROM anak WHERE aktif = 1 ORDER BY nama')->fetchAll() as $a) {
        $c = catatan_anak($db, (int) $a['id']);
        $sel = [];
        foreach ($periode as $ym) $sel[$ym] = status_bulan($ym, $a['mulai'], $c['terbayar'], $c['bebas'], $sekarang);
        $hasil[] = ['id' => (int) $a['id'], 'nama' => $a['nama'], 'sel' => $sel];
    }
    return $hasil;
}

function rekap_sukarela(PDO $db): array {
    $s = jalankan($db, 'SELECT a.id anak_id, a.nama, p.tanggal, p.nominal - COALESCE(SUM(b.nominal), 0) lebih
        FROM pembayaran p JOIN anak a ON a.id = p.anak_id
        LEFT JOIN pembayaran_bulan b ON b.pembayaran_id = p.id
        GROUP BY p.id, a.id, a.nama, p.tanggal, p.nominal
        HAVING lebih > 0 ORDER BY a.nama, a.id, p.tanggal, p.id');
    $hasil = [];
    foreach ($s as $r) {
        $id = (int) $r['anak_id'];
        $hasil[$id] ??= ['anak_id' => $id, 'nama' => $r['nama'], 'total' => 0, 'rincian' => []];
        $hasil[$id]['total'] += (int) $r['lebih'];
        $hasil[$id]['rincian'][] = ['tanggal' => $r['tanggal'], 'nominal' => (int) $r['lebih']];
    }
    return array_values($hasil);
}

/** Bulan yang baru terbayar sebagian pada anak aktif. */
function daftar_cicilan(PDO $db): array {
    $hasil = [];
    foreach (jalankan($db, 'SELECT id, nama FROM anak WHERE aktif = 1 ORDER BY nama')->fetchAll() as $a) {
        $c = catatan_anak($db, (int) $a['id']);
        foreach ($c['terbayar'] as $ym => $b) {
            if ($b['jumlah'] < $b['target'] && !in_array($ym, $c['bebas'], true)) {
                $hasil[] = ['nama' => $a['nama'], 'bulan' => $ym, 'terbayar' => $b['jumlah'], 'kurang' => $b['target'] - $b['jumlah']];
            }
        }
    }
    return $hasil;
}
