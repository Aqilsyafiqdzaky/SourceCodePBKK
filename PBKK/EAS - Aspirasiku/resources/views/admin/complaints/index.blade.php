@extends('layouts.app')
@section('title', 'Kelola Pengaduan')
@section('skeleton', 'table')
@section('content')
<div class="mb-4">
    <span class="eyebrow">PANEL ADMINISTRATOR</span>
    <h1 class="h2 fw-bold mt-1 mb-1">Daftar Pengaduan</h1>
    <p class="text-secondary mb-0">Tinjau laporan yang masuk dan lakukan tindak lanjut.</p>
</div>

<div class="panel-card mb-3">
    <form method="GET" class="row g-2 p-3">
        <div class="col-lg-5">
            <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nomor, judul, atau nama pelapor...">
        </div>
        <div class="col-lg-3">
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->code }}" @selected(request('status')===$status->code)>{{ $status->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-2">
            <select name="category" class="form-select">
                <option value="">Semua kategori</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected((string)request('category')===(string)$category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-lg-2 d-grid">
            <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
        </div>
    </form>
</div>

<div class="panel-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Nomor / Judul</th>
                    <th>Pelapor</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($complaints as $complaint)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $complaint->title }}</div>
                            <div class="small text-secondary">{{ $complaint->complaint_number }}</div>
                        </td>
                        <td>{{ $complaint->user->name }}</td>
                        <td>{{ $complaint->category->name }}</td>
                        <td>
                            <span class="status-badge status-badge-{{ $complaint->status->color }}">
                                <span class="status-dot bg-{{ $complaint->status->color }}"></span>
                                {{ $complaint->status->name }}
                            </span>
                        </td>
                        <td>{{ $complaint->created_at->format('d/m/Y') }}</td>
                        <td class="text-end"><a class="btn btn-sm btn-primary" href="{{ route('admin.complaints.show', $complaint) }}"><i class="bi bi-search me-1"></i>Tinjau</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-0">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="bi bi-inboxes"></i></div>
                                <div class="fw-bold text-dark mb-1">Tidak ada pengaduan yang cocok</div>
                                <div class="small">Ubah filter status/kategori untuk melihat laporan lainnya.</div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($complaints->hasPages())
        <div class="p-3 border-top">{{ $complaints->links() }}</div>
    @endif
</div>
@endsection
