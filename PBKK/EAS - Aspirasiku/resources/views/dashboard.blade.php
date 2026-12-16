@extends('layouts.app')
@section('title', 'Dashboard')
@section('skeleton', 'dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <span class="eyebrow">AREA PELAPOR</span>
        <h1 class="h2 fw-bold mt-1 mb-1">Dashboard Pelapor</h1>
        <p class="text-secondary mb-0">Halo, {{ auth()->user()->name }}. Pantau perkembangan pengaduan yang Anda kirimkan.</p>
    </div>
    <a href="{{ route('complaints.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat Pengaduan</a>
</div>

<div class="row g-3 mb-4">
    @foreach([
        ['total', 'Total Pengaduan', 'primary', 'bi-collection'],
        ['submitted', 'Baru Dikirim', 'secondary', 'bi-send'],
        ['processing', 'Sedang Diproses', 'warning', 'bi-hourglass-split'],
        ['completed', 'Selesai', 'success', 'bi-check2-circle'],
    ] as $stat)
        <div class="col-6 col-xl-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="stat-label">{{ $stat[1] }}</div>
                    <div class="stat-icon stat-icon-{{ $stat[2] }}"><i class="bi {{ $stat[3] }}"></i></div>
                </div>
                <div class="stat-value">{{ $counts[$stat[0]] }}</div>
                <span class="stat-accent bg-{{ $stat[2] }}"></span>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="panel-card">
            <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center">
                <h2 class="h5 fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Pengaduan Terbaru</h2>
                <a class="btn btn-sm btn-outline-primary" href="{{ route('complaints.index') }}">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Judul / Nomor</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th>Dikirim</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentComplaints as $complaint)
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
                                <td>{{ $complaint->submitted_at->format('d/m/Y') }}</td>
                                <td><a class="btn btn-sm btn-light border" href="{{ route('complaints.show', $complaint) }}">Detail</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-0">
                                    <div class="empty-state">
                                        <div class="empty-state-icon"><i class="bi bi-inbox"></i></div>
                                        <div class="fw-bold text-dark mb-1">Belum ada pengaduan</div>
                                        <p class="small mb-3">Sampaikan aspirasi atau kendala Anda agar dapat segera ditindaklanjuti.</p>
                                        <a href="{{ route('complaints.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Buat Pengaduan Pertama</a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="notice-card">
            <strong><i class="bi bi-signpost-split text-primary me-1"></i>Alur Penanganan</strong>
            <p class="small mt-2 mb-3">Pengaduan Anda akan melalui tahapan <strong>Dikirim → Diverifikasi → Diproses → Selesai</strong>. Setiap pembaruan beserta bukti foto penyelesaian dapat dipantau di halaman detail pengaduan.</p>
            <div class="d-grid gap-2">
                <a class="btn btn-primary btn-sm" href="{{ route('complaints.create') }}"><i class="bi bi-plus-circle me-1"></i>Buat Pengaduan Baru</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('complaints.index') }}"><i class="bi bi-list-ul me-1"></i>Lihat Pengaduan Saya</a>
            </div>
        </div>
    </div>
</div>
@endsection
