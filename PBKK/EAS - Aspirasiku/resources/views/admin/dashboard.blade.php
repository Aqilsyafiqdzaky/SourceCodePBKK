@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('skeleton', 'dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <span class="eyebrow">PANEL ADMINISTRATOR</span>
        <h1 class="h2 fw-bold mt-1 mb-1">Dashboard Admin</h1>
        <p class="text-secondary mb-0">Ringkasan pengaduan yang masuk dan status penanganannya.</p>
    </div>
    <a href="{{ route('admin.complaints.index') }}" class="btn btn-primary"><i class="bi bi-inboxes me-1"></i>Kelola Pengaduan</a>
</div>

<div class="row g-3 mb-4">
    @foreach([
        ['total', 'Semua Pengaduan', 'primary', 'bi-collection'],
        ['submitted', 'Baru Dikirim', 'secondary', 'bi-inbox'],
        ['processing', 'Dalam Penanganan', 'warning', 'bi-gear'],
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
                <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.complaints.index') }}">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Pelapor / Pengaduan</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
                    <tbody>
                        @forelse($recentComplaints as $complaint)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $complaint->title }}</div>
                                    <div class="small text-secondary">{{ $complaint->user->name }} · {{ $complaint->complaint_number }}</div>
                                </td>
                                <td>
                                    <span class="status-badge status-badge-{{ $complaint->status->color }}">
                                        <span class="status-dot bg-{{ $complaint->status->color }}"></span>
                                        {{ $complaint->status->name }}
                                    </span>
                                </td>
                                <td>{{ $complaint->created_at->format('d/m/Y') }}</td>
                                <td><a class="btn btn-sm btn-light border" href="{{ route('admin.complaints.show', $complaint) }}">Buka</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="p-0">
                                    <div class="empty-state">
                                        <div class="empty-state-icon"><i class="bi bi-inboxes"></i></div>
                                        <div class="fw-bold text-dark mb-1">Belum ada pengaduan</div>
                                        <div class="small">Laporan yang dikirim oleh pelapor akan tampil di sini.</div>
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
        @php $totalForBar = max(1, (int) ($counts['total'] ?? 0)); @endphp
        <div class="panel-card p-4">
            <h2 class="h5 fw-bold mb-3"><i class="bi bi-bar-chart-line text-primary me-2"></i>Ringkasan Status</h2>
            @foreach($statusSummary as $status)
                @php $pct = (int) round(($status->complaints_count / $totalForBar) * 100); @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="small fw-semibold"><span class="status-dot bg-{{ $status->color }}"></span>{{ $status->name }}</span>
                        <strong class="small">{{ $status->complaints_count }}</strong>
                    </div>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-{{ $status->color }}" role="progressbar" style="width: {{ $pct }}%" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="notice-card mt-3">
            <strong><i class="bi bi-lightbulb text-primary me-1"></i>Pengingat</strong>
            <p class="small mt-1 mb-0">Periksa laporan yang baru masuk, sertakan catatan dan bukti foto penyelesaian saat status diubah menjadi Selesai.</p>
        </div>
    </div>
</div>
@endsection
