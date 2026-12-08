<?php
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
function test_anak_tanpa_catatan_bisa_dihapus() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-07');
    hapus_anak($db,$a); sama([], daftar_anak($db));
}
function test_bebas() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-12');
    lempar(fn() => set_bebas($db,$a,['2026-07'],true));
    set_bebas($db,$a,['2026-12'],true);
    sama(['2027-01'=>25000], array_column(pratinjau_pembayaran($db,null,$a,25000,'muka',null)['baris'],'nominal','bulan'));
    set_bebas($db,$a,['2026-12'],false);
    sama([], catatan_anak($db,$a)['bebas']);
}
function test_nama_kosong_atau_kembar_ditolak() {
    $db = db_uji(); tambah_anak($db,'Andi','2026-07');
    lempar(fn() => tambah_anak($db,'  ','2026-07')); lempar(fn() => tambah_anak($db,'andi','2026-07'));
    lempar(fn() => tambah_anak($db,'Budi','2025-01'));
}
function test_ganti_kode_link() {
    $db = db_uji(); $lama = pengaturan($db)['kode_link'];
    sama(32, strlen($lama)); sama(true, ganti_kode_link($db) !== $lama);
}
function test_ubah_setelah_iuran_naik_bulan_lunas_tetap_lunas() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-07');
    $p = bayar($db,$a,25000); simpan_pengaturan($db,'4A',30000);
    bayar($db,$a,25000,'muka',$p);
    sama(['jumlah'=>25000,'target'=>25000], catatan_anak($db,$a)['terbayar']['2026-07']);
}
function test_ubah_cicilan_yang_bulannya_sudah_dibebaskan() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-07');
    $p = bayar($db,$a,10000); set_bebas($db,$a,['2026-07'],true);
    simpan_pembayaran($db,$p,$a,'2026-07-06',10000,'muka',['2026-07'],'tunai');
    sama(10000, jml($db,$a,'2026-07'));
    bayar($db,$a,25000,'muka',$p);
    sama(10000, jml($db,$a,'2026-07'), 'bulan bebas tidak menerima uang tambahan');
    sama(15000, jml($db,$a,'2026-08'));
    sama(['2026-07'], catatan_anak($db,$a)['bebas']);
}
function test_bayar_di_muka_lanjut_ke_tahun_ajaran_berikutnya() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-07');
    bayar($db,$a,25000*14);
    sama(25000, jml($db,$a,'2027-08')); sama(0, jml($db,$a,'2027-09'));
    set_bebas($db,$a,['2027-10'],true);
    sama(['2027-10'], catatan_anak($db,$a)['bebas']);
}
function test_tambah_banyak_nama_dibersihkan() {
    $db = db_uji(); tambah_anak($db,'Anto','2026-07');
    $h = tambah_banyak_anak($db, "1. Budi\r\n2. Citra Nur'ain\n\n14. Eko Contoh Panjang - \n20. \u{2060}Agus Contoh Dua\n5. Bayu  \nanto\nBudi", '2026-07');
    sama(5, $h['ditambah']); sama(['anto','Budi'], $h['dilewati']);
    sama(['Agus Contoh Dua','Anto','Bayu','Budi','Citra Nur\'ain','Eko Contoh Panjang'], array_column(daftar_anak($db),'nama'));
}
function test_tambah_banyak_nama_batal_semua_bila_satu_salah() {
    $db = db_uji();
    lempar(fn() => tambah_banyak_anak($db, "Budi\n" . str_repeat('x', 61), '2026-07'));
    sama([], daftar_anak($db));
    lempar(fn() => tambah_banyak_anak($db, " \n ", '2026-07'));
}
