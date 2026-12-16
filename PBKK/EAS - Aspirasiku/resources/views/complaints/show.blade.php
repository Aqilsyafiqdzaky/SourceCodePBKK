@extends('layouts.app')
@section('title', 'Detail Pengaduan')
@section('skeleton', 'detail')
@section('content')
<div class="mb-4">
    <a href="{{ route('complaints.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Pengaduan Saya</a>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mt-2">
        <div>
            <span class="eyebrow">DETAIL PENGADUAN</span>
            <h1 class="h2 fw-bold mb-1">{{ $complaint->title }}</h1>
            <div class="text-secondary small">
                <i class="bi bi-hash"></i>{{ $complaint->complaint_number }} ·
                <i class="bi bi-clock ms-1 me-1"></i>Dikirim {{ $complaint->submitted_at->format('d M Y, H:i') }}
            </div>
        </div>
        <span class="status-badge status-badge-{{ $complaint->status->color }}">
            <span class="status-dot bg-{{ $complaint->status->color }}"></span>
            {{ $complaint->status->name }}
        </span>
    </div>
</div>

@include('partials.tracking-stepper', ['complaint' => $complaint])

<div class="row g-4">
    <div class="col-lg-7">
        <div class="panel-card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h2 class="h5 fw-bold mb-0"><i class="bi bi-file-text text-primary me-2"></i>Informasi Pengaduan</h2>
                <span class="badge rounded-pill text-bg-light border">{{ $complaint->category->name }}</span>
            </div>
            <div class="description-text">{{ $complaint->description }}</div>

            @if($complaint->evidences->isNotEmpty())
                <hr>
                <h3 class="h6 fw-bold mb-3"><i class="bi bi-paperclip me-1"></i>Bukti Pendukung ({{ $complaint->evidences->count() }})</h3>
                <div class="evidence-grid">
                    @foreach($complaint->evidences as $evidence)
                        <div class="evidence-card">
                            @if($evidence->isImage())
                                <button
                                    type="button"
                                    class="evidence-thumb-btn"
                                    data-preview-image="{{ route('evidences.download', [$evidence, 'inline' => 1]) }}"
                                    data-download-url="{{ route('evidences.download', $evidence) }}"
                                    data-preview-title="{{ $evidence->original_name }}"
                                >
                                    <img
                                        src="{{ route('evidences.download', [$evidence, 'inline' => 1]) }}"
                                        alt="{{ $evidence->original_name }}"
                                        class="evidence-thumb-img"
                                        loading="lazy"
                                    >
                                </button>
                            @else
                                <div class="evidence-pdf-box"><i class="bi bi-file-earmark-pdf-fill"></i></div>
                            @endif
                            <div class="evidence-meta">
                                <div class="small fw-semibold text-truncate" title="{{ $evidence->original_name }}">{{ $evidence->original_name }}</div>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="small text-secondary">{{ max(1, (int) round($evidence->file_size / 1024)) }} KB</span>
                                    <a href="{{ route('evidences.download', $evidence) }}" class="btn btn-sm btn-outline-primary py-0 px-2"><i class="bi bi-download me-1"></i>Unduh</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="panel-card p-4">
            <h2 class="h5 fw-bold mb-3"><i class="bi bi-chat-dots text-primary me-2"></i>Tanggapan Admin</h2>
            @forelse($complaint->responses as $response)
                <div class="response-thread">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="response-avatar">{{ strtoupper(substr($response->author->name, 0, 1)) }}</div>
                        <div class="flex-grow-1">
                            <div class="fw-semibold small">{{ $response->author->name }}</div>
                            <div class="small text-secondary">{{ $response->created_at->format('d M Y, H:i') }}</div>
                        </div>
                    </div>
                    <div class="description-text small">{{ $response->body }}</div>
                </div>
            @empty
                <div class="empty-state py-4">
                    <div class="empty-state-icon"><i class="bi bi-chat-square-text"></i></div>
                    <div class="fw-semibold">Belum ada tanggapan</div>
                    <div class="small">Tanggapan resmi dari pengelola akan muncul di sini.</div>
                </div>
            @endforelse
        </div>
    </div>

    <div class="col-lg-5">
        <div class="panel-card p-4">
            <h2 class="h5 fw-bold mb-4"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Status</h2>
            <div class="timeline">
                @foreach($complaint->statusHistories as $history)
                    <div class="timeline-item">
                        <div class="timeline-dot bg-{{ $history->toStatus->color }}"></div>
                        <div class="fw-semibold">{{ $history->toStatus->name }}</div>
                        <div class="small text-secondary">{{ $history->created_at->format('d M Y, H:i') }} · {{ $history->changer->name }}</div>
                        @if($history->note)
                            <div class="small mt-2 text-dark">{{ $history->note }}</div>
                        @endif
                        @if($history->hasEvidence())
                            <div class="history-evidence-card">
                                <div class="small fw-semibold mb-2">
                                    <i class="bi bi-camera-fill text-primary me-1"></i>
                                    {{ $history->toStatus->code === 'completed' ? 'Bukti Penyelesaian' : 'Bukti Penanganan' }}
                                </div>
                                @if($history->isEvidenceImage())
                                    <button
                                        type="button"
                                        class="evidence-thumb-btn rounded-2 mb-2"
                                        data-preview-image="{{ route('histories.evidence', [$history, 'inline' => 1]) }}"
                                        data-download-url="{{ route('histories.evidence', $history) }}"
                                        data-preview-title="{{ $history->evidence_original_name ?: 'Bukti Penanganan' }}"
                                    >
                                        <img
                                            src="{{ route('histories.evidence', [$history, 'inline' => 1]) }}"
                                            alt="{{ $history->evidence_original_name ?: 'Bukti Penanganan' }}"
                                            class="history-evidence-img"
                                            loading="lazy"
                                        >
                                    </button>
                                @endif
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="small text-secondary text-truncate">{{ $history->evidence_original_name }}</span>
                                    <a href="{{ route('histories.evidence', $history) }}" class="btn btn-sm btn-outline-primary py-0 px-2 flex-shrink-0"><i class="bi bi-download"></i></a>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        <div class="notice-card mt-3">
            <strong><i class="bi bi-info-circle me-1"></i>Catatan</strong>
            <p class="small mb-0 mt-1">Status terbaru, bukti penyelesaian foto, dan seluruh perubahan penanganan ditampilkan pada halaman ini.</p>
        </div>
    </div>
</div>
@endsection
