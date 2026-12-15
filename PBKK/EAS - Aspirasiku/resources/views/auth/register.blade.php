@extends('layouts.app')
@section('title', 'Daftar')
@section('content')
<div class="auth-wrap"><div class="auth-card"><div class="text-center mb-4"><div class="auth-symbol">A</div><h1 class="h3 fw-bold mt-3">Buat Akun Pelapor</h1><p class="text-secondary">Daftar untuk mengirim dan memantau pengaduan.</p></div>
<form method="POST" action="{{ route('register.store') }}">@csrf
    <div class="mb-3"><label class="form-label" for="name">Nama lengkap</label><input class="form-control" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></div>
    <div class="mb-3"><label class="form-label" for="email">Alamat email</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"></div>
    <div class="mb-3"><label class="form-label" for="phone">Nomor telepon <span class="text-secondary">(opsional)</span></label><input class="form-control" id="phone" name="phone" value="{{ old('phone') }}" maxlength="30"></div>
    <div class="mb-3"><label class="form-label" for="password">Password</label><input class="form-control" id="password" name="password" type="password" required minlength="8" autocomplete="new-password"><div class="form-text">Minimal 8 karakter.</div></div>
    <div class="mb-4"><label class="form-label" for="password_confirmation">Konfirmasi password</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"></div>
    <button class="btn btn-primary btn-lg w-100" type="submit">Buat Akun</button>
</form><p class="text-center text-secondary mt-4 mb-0">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p></div></div>
@endsection
