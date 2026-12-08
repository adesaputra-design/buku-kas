<?php
require __DIR__ . '/../_root.php';
wajib_login();
kepala('Beranda', true);
echo '<h1>Beranda</h1>';
tampilkan_pesan();
echo '<form method="post" action="../logout.php">' . csrf_field() . '<button>Keluar</button></form>';
kaki();
