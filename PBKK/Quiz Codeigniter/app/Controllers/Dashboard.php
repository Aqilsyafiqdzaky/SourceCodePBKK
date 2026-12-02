<?php

namespace App\Controllers;

class Dashboard extends BaseController
{
    public function index()
    {
        if (session()->get('user_role') === 'admin') {
            return redirect()->to('/admin/dashboard');
        }

        return redirect()->to('/user/dashboard');
    }

    public function admin()
    {
        return view('dashboard/index', [
            'title' => 'Dashboard Admin',
            'heading' => 'Dashboard Pengelola',
            'description' => 'Kelola acara, tiket, transaksi, pembayaran, dan laporan penjualan TIKETIN.',
            'roleLabel' => 'Administrator',
        ]);
    }

    public function user()
    {
        if (session()->get('user_role') === 'admin') {
            return redirect()->to('/admin/dashboard');
        }

        return view('dashboard/index', [
            'title' => 'Dashboard Pengguna',
            'heading' => 'Selamat Datang di TIKETIN',
            'description' => 'Temukan acara menarik, pesan tiket, dan nikmati pengalaman event dengan lebih mudah.',
            'roleLabel' => 'Pengguna',
        ]);
    }
}