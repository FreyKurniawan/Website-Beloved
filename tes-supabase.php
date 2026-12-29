<?php

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    Illuminate\Support\Facades\Storage::disk('public')->put('tes.txt', 'halo');
    echo "BERHASIL\n";
} catch (Throwable $e) {
    echo ($e->getPrevious() ?? $e)->getMessage(), "\n";
}