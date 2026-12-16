@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
<div class="auth-wrap">
    <div class="auth-card">
        <div class="text-center mb-4">
            <div class="auth-symbol">A</div>
            <h1 class="h3 fw-bold mt-3">Buat Akun Pelapor</h1>
            <p class="text-secondary">Daftar untuk mengirim dan memantau pengaduan.</p>
        </div>
        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="name">Nama lengkap</label>
                <input class="form-control" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name" placeholder="Nama lengkap Anda">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="email">Alamat email</label>
                <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" placeholder="nama@email.com">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="phone">Nomor telepon <span class="text-secondary fw-normal">(opsional)</span></label>
                <input class="form-control" id="phone" name="phone" value="{{ old('phone') }}" maxlength="30" placeholder="08xxxxxxxxxx">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password">Password</label>
                <div class="input-group">
                    <input class="form-control" id="password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="password" aria-label="Lihat atau sembunyikan password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <div class="form-text">Minimal 8 karakter.</div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold" for="password_confirmation">Konfirmasi password</label>
                <div class="input-group">
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" data-password-confirm-target="password" placeholder="Ulangi password yang sama">
                    <button class="btn btn-outline-secondary" type="button" data-toggle-password="password_confirmation" aria-label="Lihat atau sembunyikan konfirmasi password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
                <div class="form-text" data-password-match-feedback></div>
            </div>
            <button class="btn btn-primary btn-lg w-100" type="submit"><i class="bi bi-person-plus me-1"></i>Buat Akun</button>
        </form>
        <p class="text-center text-secondary mt-4 mb-0">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    </div>
</div>
@endsection
