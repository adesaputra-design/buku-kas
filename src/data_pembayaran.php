<?php
// Pratinjau, simpan, hapus pembayaran.

function pratinjau_pembayaran(PDO $db, ?int $id, int $anak, int $nominal, string $mode, ?array $pilihan): array {
    $a = jalankan($db, 'SELECT mulai FROM anak WHERE id = ?', [$anak])->fetch();
    if (!$a) throw new ValidasiGagal('Pilih nama anak.');
    if ($nominal < 1) throw new ValidasiGagal('Nominal harus lebih dari nol.');
    $p = pengaturan($db);
    $c = catatan_anak($db, $anak, $id);

    // Bulan yang sudah diisi pembayaran yang sedang diubah.
    $lama = [];
    foreach (jalankan($db, 'SELECT bulan, nominal, target FROM pembayaran_bulan WHERE pembayaran_id = ? AND anak_id = ?', [$id ?? 0, $anak]) as $r) {
        $lama[$r['bulan']] = ['nominal' => (int) $r['nominal'], 'target' => (int) $r['target']];
    }
    // Uang yang sudah masuk ke bulan yang kemudian dibebaskan tetap boleh di sana.
    $bebas = array_values(array_diff($c['bebas'], array_keys($lama)));
    $terbuka = bulan_terbuka(periode_bulan($p['awal_periode']), $a['mulai'], $c['terbayar'], $bebas, $p['iuran']);
    foreach ($terbuka as &$t) {
        $l = $lama[$t['bulan']] ?? null;
        if (!$l) continue;
        // Bulan miliknya tetap memakai target iuran semula.
        if (!isset($c['terbayar'][$t['bulan']])) $t['target'] = $t['kurang'] = $l['target'];
        // Bulan bebas tidak menerima tambahan melebihi yang dulu masuk.
        if (in_array($t['bulan'], $c['bebas'], true)) $t['kurang'] = min($t['kurang'], $l['nominal']);
    }
    unset($t);
    return alokasi($nominal, $terbuka, $mode, $pilihan) + ['terbuka' => $terbuka];
}

function simpan_pembayaran(PDO $db, ?int $id, int $anak, string $tanggal, int $nominal, string $mode, ?array $pilihan, string $catatan): int {
    $tanggal = parse_tanggal($tanggal);
    $catatan = trim($catatan);
    if (mb_strlen($catatan) > 200) throw new ValidasiGagal('Catatan paling banyak 200 huruf.');

    return transaksi($db, function () use ($db, $id, $anak, $tanggal, $nominal, $mode, $pilihan, $catatan) {
        kunci_anak($db, $anak);
        if ($id !== null && !jalankan($db, 'SELECT 1 FROM pembayaran WHERE id = ? FOR UPDATE', [$id])->fetch()) {
            throw new ValidasiGagal('Pembayaran tidak ditemukan.');
        }
        $h = pratinjau_pembayaran($db, $id, $anak, $nominal, $mode, $pilihan);
        if ($id === null) {
            jalankan($db, 'INSERT INTO pembayaran (anak_id, tanggal, nominal, catatan) VALUES (?, ?, ?, ?)',
                [$anak, $tanggal, $nominal, $catatan]);
            $id = (int) $db->lastInsertId();
        } else {
            jalankan($db, 'UPDATE pembayaran SET anak_id = ?, tanggal = ?, nominal = ?, catatan = ? WHERE id = ?',
                [$anak, $tanggal, $nominal, $catatan, $id]);
            jalankan($db, 'DELETE FROM pembayaran_bulan WHERE pembayaran_id = ?', [$id]);
        }
        foreach ($h['baris'] as $b) {
            jalankan($db, 'INSERT INTO pembayaran_bulan (pembayaran_id, anak_id, bulan, nominal, target) VALUES (?, ?, ?, ?, ?)',
                [$id, $anak, $b['bulan'], $b['nominal'], $b['target']]);
        }
        return $id;
    });
}

function hapus_pembayaran(PDO $db, int $id): void {
    jalankan($db, 'DELETE FROM pembayaran WHERE id = ?', [$id]);
}

function ambil_pembayaran(PDO $db, int $id): ?array {
    $p = jalankan($db, 'SELECT id, anak_id, tanggal, nominal, catatan FROM pembayaran WHERE id = ?', [$id])->fetch();
    if (!$p) return null;
    $p['bulan'] = jalankan($db, 'SELECT bulan, nominal FROM pembayaran_bulan WHERE pembayaran_id = ? ORDER BY bulan', [$id])
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    $p['sukarela'] = (int) $p['nominal'] - array_sum($p['bulan']);
    return $p;
}

function daftar_pembayaran(PDO $db): array {
    $ids = jalankan($db, 'SELECT p.id, a.nama FROM pembayaran p JOIN anak a ON a.id = p.anak_id ORDER BY p.tanggal DESC, p.id DESC')
        ->fetchAll(PDO::FETCH_KEY_PAIR);
    $hasil = [];
    foreach ($ids as $id => $nama) $hasil[] = ambil_pembayaran($db, (int) $id) + ['nama' => $nama];
    return $hasil;
}
