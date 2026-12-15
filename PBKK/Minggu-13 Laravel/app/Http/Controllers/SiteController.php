<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class SiteController extends Controller
{
    public function haloJuga(): View
    {
        return view('site.halo_juga');
    }

    public function haloNama(string $nama): View
    {
        return view('site.halo_nama', [
            'nama' => $nama
        ]);
    }
}