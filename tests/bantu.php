<?php
foreach (glob(__DIR__ . '/../src/*.php') as $f) require_once $f;

function sama(mixed $harap, mixed $dapat, string $pesan = ''): void {
    if ($harap !== $dapat) {
        throw new RuntimeException("$pesan harap " . var_export($harap, true) . ' dapat ' . var_export($dapat, true));
    }
}

function lempar(callable $f, string $kelas = ValidasiGagal::class): void {
    try {
        $f();
    } catch (Throwable $e) {
        if ($e instanceof $kelas) return;
        throw $e;
    }
    throw new RuntimeException("seharusnya melempar $kelas");
}
