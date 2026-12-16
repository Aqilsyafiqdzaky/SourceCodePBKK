@extends('layouts.app')
@section('title', 'Buat Pengaduan')
@section('skeleton', 'form')
@section('content')
<div class="mb-4">
    <a href="{{ route('complaints.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Pengaduan Saya</a>
    <h1 class="h2 fw-bold mt-2 mb-1">Buat Pengaduan</h1>
    <p class="text-secondary mb-0">Jelaskan masalah dengan runtut agar mudah ditindaklanjuti.</p>
</div>
<div class="form-panel">
    <form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="mb-3">
            <label class="form-label fw-semibold" for="category_id">Kategori <span class="text-danger">*</span></label>
            <select class="form-select" id="category_id" name="category_id" required>
                <option value="">Pilih kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id')==$category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold" for="title">Judul pengaduan <span class="text-danger">*</span></label>
            <input class="form-control" id="title" name="title" maxlength="150" value="{{ old('title') }}" required placeholder="Contoh: Lampu penerangan jalan tidak berfungsi">
        </div>
        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <label class="form-label fw-semibold" for="description">Deskripsi <span class="text-danger">*</span></label>
                <span class="small text-secondary" data-char-counter="description">0 karakter</span>
            </div>
            <textarea class="form-control" id="description" name="description" rows="6" minlength="20" maxlength="10000" required placeholder="Jelaskan lokasi, waktu kejadian, kronologi, dan dampaknya...">{{ old('description') }}</textarea>
            <div class="form-text">Minimal 20 karakter. Hindari memasukkan kata sandi atau data pribadi yang sensitif.</div>
        </div>
        <div class="mb-4">
            <label class="form-label fw-semibold" for="evidences">Bukti pendukung <span class="text-secondary fw-normal">(opsional)</span></label>
            <div class="dropzone-box" data-file-dropzone>
                <div class="text-center mb-2">
                    <i class="bi bi-cloud-arrow-up fs-3 text-primary"></i>
                    <div class="small fw-semibold">Seret &amp; lepas file ke sini atau pilih dari perangkat</div>
                </div>
                <input class="form-control" id="evidences" name="evidences[]" type="file" multiple accept=".jpg,.jpeg,.png,.pdf">
                <div class="form-text mt-2">Maksimal 5 file, masing-masing 5 MB. Format: JPG, PNG, atau PDF.</div>
                <div data-file-list></div>
            </div>
        </div>
        <div class="d-flex flex-wrap justify-content-end gap-2">
            <a class="btn btn-light" href="{{ route('complaints.index') }}">Batal</a>
            <button class="btn btn-primary px-4" type="submit"><i class="bi bi-send me-1"></i>Kirim Pengaduan</button>
        </div>
    </form>
</div>
@endsection
