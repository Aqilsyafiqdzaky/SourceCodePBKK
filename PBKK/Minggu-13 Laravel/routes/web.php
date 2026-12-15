<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SiteController;

Route::get('/', function () {
    return view('hello');
});

Route::get('/halo', function () {
    return 'Halo, bro';
});

Route::get('/halo-juga', [SiteController::class, 'haloJuga']);

Route::get('/halo/{nama}', [SiteController::class, 'haloNama']);