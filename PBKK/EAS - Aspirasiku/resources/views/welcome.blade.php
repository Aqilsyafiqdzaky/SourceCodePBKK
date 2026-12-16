@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
<section class="hero-panel p-4 p-lg-5 mb-5">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="eyebrow">SUARA ANDA, PERUBAHAN BERSAMA</span>
            <h1 class="display-5 fw-bold mt-3 mb-3">Sampaikan aspirasi.<br><span class="text-primary">Pantau tindak lanjutnya.</span></h1>
            <p class="lead text-secondary mb-4">Aspirasiku membantu Anda mengirim pengaduan, menyertakan bukti, dan memantau proses penanganan hingga selesai lengkap dengan bukti foto.</p>
            @guest
                <a href="{{ route('register') }}" class="btn btn-primary btn-lg px-4 me-2"><i class="bi bi-megaphone me-2"></i>Mulai Buat Pengaduan</a>
                <a href="{{ route('login') }}" class="btn btn-outline-primary btn-lg px-4">Masuk</a>
            @else
                <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg px-4"><i class="bi bi-speedometer2 me-2"></i>Buka Dashboard</a>
            @endguest
        </div>
        <div class="col-lg-5">
            <div class="hero-illustration">
                <div class="hero-icon"><i class="bi bi-envelope-paper-heart"></i></div>
                <div class="hero-line"></div>
                <div class="hero-status"><span class="dot dot-green"></span> Aspirasi ditindaklanjuti</div>
                <div class="hero-caption">Satu tempat untuk menyampaikan masukan, tracking progres, dan bukti penyelesaian.</div>
            </div>
        </div>
    </div>
</section>
<section class="mb-5">
    <div class="text-center mb-4"><span class="eyebrow">ALUR SEDERHANA</span><h2 class="h2 fw-bold mt-2">Bagaimana Aspirasiku bekerja?</h2></div>
    <div class="row g-3">
        @foreach([
            ['01', 'Kirim Pengaduan', 'Pilih kategori, tulis masalah, dan lampirkan bukti pendukung.'],
            ['02', 'Admin Memeriksa', 'Admin memverifikasi laporan, memproses, dan melampirkan bukti tindak lanjut.'],
            ['03', 'Pantau Status', 'Lihat stepper progres, riwayat status, bukti foto selesai, dan tanggapan admin.'],
        ] as $step)
            <div class="col-md-4">
                <div class="feature-card h-100">
                    <div class="step-number">{{ $step[0] }}</div>
                    <h3 class="h5 fw-bold mt-3">{{ $step[1] }}</h3>
                    <p class="text-secondary mb-0">{{ $step[2] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>
<section class="callout-panel p-4 p-lg-5 text-center">
    <h2 class="h3 fw-bold">Aspirasi yang baik dimulai dari laporan yang jelas.</h2>
    <p class="text-secondary mb-3">Sampaikan informasi secara sopan, rinci, dan sertakan bukti bila tersedia.</p>
    @guest
        <a href="{{ route('register') }}" class="btn btn-primary px-4">Daftar Sekarang</a>
    @else
        <a href="{{ auth()->user()->isAdmin() ? route('admin.complaints.index') : route('complaints.create') }}" class="btn btn-primary px-4">Lanjutkan</a>
    @endguest
</section>
@endsection
