<?php
function test_ringkasan_dan_rekap() {
    $db = db_uji(); $a = tambah_anak($db,'Andi','2026-07');
    simpan_pembayaran($db,null,$a,'2026-07-05',100000,'sukarela',null,'');
    simpan_pengeluaran($db,null,'2026-09-12','Beli sapu',35000);
    sama(['iuran'=>25000,'sukarela'=>75000,'keluar'=>35000,'saldo'=>65000], ringkasan($db));
    sama(75000, rekap_sukarela($db)[0]['total']);
    sama([['tanggal'=>'2026-07-05','nominal'=>75000]], rekap_sukarela($db)[0]['rincian']);
    ubah_anak($db,$a,'Andi','2026-07',false);
    sama([], tabel_iuran($db,'2026-12')); sama(65000, ringkasan($db)['saldo']);
    sama(75000, rekap_sukarela($db)[0]['total']);
}
function test_tabel_urut_nama_dan_status() {
    $db = db_uji(); tambah_anak($db,'Citra','2026-12'); $a = tambah_anak($db,'Andi','2026-07');
    set_bebas($db,$a,['2026-07'],true);
    $t = tabel_iuran($db,'2026-12');
    sama(['Andi','Citra'], array_column($t,'nama'));
    sama('bebas', $t[0]['sel']['2026-07']); sama('tidak_ditagih', $t[1]['sel']['2026-07']);
    sama(12, count($t[1]['sel']));
}
function test_pengeluaran_ubah_hapus_urut() {
    $db = db_uji();
    $x = simpan_pengeluaran($db,null,'2026-09-12','Sapu',1000);
    simpan_pengeluaran($db,null,'2026-10-01','Spidol',2000);
    simpan_pengeluaran($db,$x,'2026-09-13','Sapu lidi',1500);
    sama(['Spidol','Sapu lidi'], array_column(daftar_pengeluaran($db),'keperluan'));
    hapus_pengeluaran($db,$x); sama(2000, ringkasan($db)['keluar']);
}
function test_keperluan_wajib() {
    lempar(fn() => simpan_pengeluaran(db_uji(),null,'2026-09-12',' ',1000));
}
