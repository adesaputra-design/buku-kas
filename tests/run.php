<?php
error_reporting(E_ALL);
set_error_handler(function ($no, $pesan, $file, $baris) {
    if (!(error_reporting() & $no)) return false;
    throw new ErrorException($pesan, 0, $no, $file, $baris);
});
require __DIR__ . '/bantu.php';

$saring = $argv[1] ?? '';
foreach (glob(__DIR__ . '/*_test.php') as $f) {
    if ($saring === '' || str_contains(basename($f), $saring)) require $f;
}
$tes = array_filter(get_defined_functions()['user'], fn($n) => str_starts_with($n, 'test_'));
$gagal = [];
foreach ($tes as $nama) {
    try {
        $nama();
    } catch (Throwable $e) {
        $gagal[] = "$nama: " . get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';
    }
}
if (!$tes) { echo "Tidak ada tes\n"; exit(1); }
if ($gagal) { echo implode("\n", $gagal), "\n", count($gagal), ' gagal dari ', count($tes), " tes\n"; exit(1); }
echo 'OK ', count($tes), " tes\n";
