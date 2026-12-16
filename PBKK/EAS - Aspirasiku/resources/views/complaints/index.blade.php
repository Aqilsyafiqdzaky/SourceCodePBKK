@extends('layouts.app')
@section('title', 'Pengaduan Saya')
@section('skeleton', 'table')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <span class="eyebrow">AREA PELAPOR</span>
        <h1 class="h2 fw-bold mt-1 mb-1">Pengaduan Saya</h1>
        <p class="text-secondary mb-0">Daftar laporan dan status penanganannya.</p>
    </div>
    <a href="{{ route('complaints.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat Pengaduan</a>
</div>

<div class="panel-card mb-3">
    <form method="GET" class="row g-2 p-3">
        <div class="col-md-7">
            <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nomor pengaduan atau judul...">
        </div>
        <div class="col-md-3">
            <select class="form-select" name="status">
                <option value="">Semua Status</option>
                @foreach($statuses as $status)
                    <option value="{{ $status->code }}" @selected(request('status')===$status->code)>{{ $status->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-grid">
            <button class="btn btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
        </div>
    </form>
</div>

<div class="panel-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Pengaduan</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Dikirim</th>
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
                        <td>{{ $complaint->category->name }}</td>
                        <td>
                            <span class="status-badge status-badge-{{ $complaint->status->color }}">
                                <span class="status-dot bg-{{ $complaint->status->color }}"></span>
                                {{ $complaint->status->name }}
                            </span>
                        </td>
                        <td>{{ $complaint->submitted_at->format('d M Y') }}</td>
                        <td class="text-end"><a class="btn btn-sm btn-light border" href="{{ route('complaints.show', $complaint) }}"><i class="bi bi-eye me-1"></i>Detail</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-0">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="bi bi-journal-x"></i></div>
                                <div class="fw-bold text-dark mb-1">Tidak ada pengaduan yang cocok</div>
                                <p class="small mb-3">Coba ubah filter pencarian atau buat pengaduan baru.</p>
                                <a href="{{ route('complaints.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat Pengaduan</a>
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
