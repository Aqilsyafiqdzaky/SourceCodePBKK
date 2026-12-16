@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<div class="auth-wrap">
    <div class="auth-card">
        <div class="text-center mb-4">
            <div class="auth-symbol">A</div>
            <h1 class="h3 fw-bold mt-3">Masuk ke Aspirasiku</h1>
            <p class="text-secondary">Gunakan akun Anda untuk melanjutkan.</p>
        </div>
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="email">Alamat email</label>
                <input class="form-control form-control-lg" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nama@email.com">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password">Password</label>
                <div class="input-group input-group-lg">
                    <input class="form-control" id="password" name="password" type="password" required autocomplete="current-password" placeholder="Masukkan password">
                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Lihat atau sembunyikan password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember">Ingat saya</label>
            </div>
            <button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk</button>
        </form>
        <p class="text-center text-secondary mt-4 mb-0">Belum punya akun? <a href="{{ route('register') }}">Daftar di sini</a></p>
    </div>
</div>
@endsection
