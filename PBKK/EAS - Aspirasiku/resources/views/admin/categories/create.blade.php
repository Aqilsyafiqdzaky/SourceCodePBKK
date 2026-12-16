@extends('layouts.app')
@section('title', 'Tambah Kategori')
@section('skeleton', 'form')
@section('content')<div class="mb-4"><a href="{{ route('admin.categories.index') }}" class="small text-decoration-none">← Kembali ke Kategori</a><h1 class="h2 fw-bold mt-2">Tambah Kategori</h1></div><div class="form-panel"><form method="POST" action="{{ route('admin.categories.store') }}">@csrf @include('admin.categories._form', ['submitLabel' => 'Simpan Kategori'])</form></div>@endsection
