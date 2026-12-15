<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('aspirasiku:info', function () {
    $this->info('Aspirasiku siap dikembangkan. Jalankan php artisan migrate --seed.');
})->purpose('Menampilkan informasi singkat aplikasi Aspirasiku');
