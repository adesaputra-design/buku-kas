<?php
require __DIR__ . '/_root.php';
mulai_sesi();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') kembali('login.php');
wajib_csrf();
$_SESSION = [];
session_destroy();
kembali('login.php');
