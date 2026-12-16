@extends('layouts.app')
@section('title', 'Tinjau Pengaduan')
@section('skeleton', 'detail')
@section('content')
<div class="mb-4">
    <a href="{{ route('admin.complaints.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Pengaduan</a>
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mt-2">
        <div>
            <span class="eyebrow">TINJAUAN ADMIN</span>
            <h1 class="h2 fw-bold mb-1">{{ $complaint->title }}</h1>
            <div class="text-secondary small">{{ $complaint->complaint_number }} · {{ $complaint->created_at->format('d M Y, H:i') }}</div>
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
            <h2 class="h5 fw-bold mb-3"><i class="bi bi-person-vcard text-primary me-2"></i>Informasi Pelapor</h2>
            <div class="row g-3 mb-4">
                <div class="col-sm-6"><div class="small text-secondary">Nama</div><div class="fw-semibold">{{ $complaint->user->name }}</div></div>
                <div class="col-sm-6"><div class="small text-secondary">Email</div><div class="fw-semibold">{{ $complaint->user->email }}</div></div>
                <div class="col-sm-6"><div class="small text-secondary">Telepon</div><div class="fw-semibold">{{ $complaint->user->phone ?: '—' }}</div></div>
                <div class="col-sm-6"><div class="small text-secondary">Kategori</div><div class="fw-semibold">{{ $complaint->category->name }}</div></div>
            </div>
            <hr>
            <h2 class="h5 fw-bold mb-3"><i class="bi bi-file-text text-primary me-2"></i>Isi Pengaduan</h2>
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
            <h2 class="h5 fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Penanganan</h2>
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
    </div>

    <div class="col-lg-5">
        <div class="form-panel mb-4">
            <h2 class="h5 fw-bold mb-3"><i class="bi bi-arrow-repeat text-primary me-2"></i>Perbarui Status</h2>
            <form method="POST" action="{{ route('admin.complaints.update-status', $complaint) }}" enctype="multipart/form-data">
                @csrf
                @method('PATCH')
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="status_id">Status</label>
                    <select class="form-select" id="status_id" name="status_id" required>
                        @foreach($statuses as $status)
                            <option value="{{ $status->id }}" @selected(old('status_id', $complaint->status_id)==$status->id)>{{ $status->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="note">Catatan perubahan / alasan penolakan</label>
                    <textarea class="form-control" id="note" name="note" rows="3" maxlength="2000" placeholder="Tuliskan informasi tindak lanjut. Wajib diisi jika status Ditolak.">{{ old('note') }}</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="evidence">Foto / bukti penanganan <span class="text-secondary fw-normal">(opsional)</span></label>
                    <div class="dropzone-box p-3" data-file-dropzone>
                        <input class="form-control form-control-sm" id="evidence" name="evidence" type="file" accept=".jpg,.jpeg,.png,.pdf">
                        <div class="form-text mt-1">Lampirkan foto bukti proses atau penyelesaian (JPG, PNG, PDF, maks. 5 MB).</div>
                        <div data-file-list></div>
                    </div>
                </div>
                <button class="btn btn-primary w-100"><i class="bi bi-check2-square me-1"></i>Simpan Perubahan Status</button>
            </form>
        </div>

        <div class="form-panel">
            <h2 class="h5 fw-bold mb-3"><i class="bi bi-send text-primary me-2"></i>Kirim Tanggapan</h2>
            <form method="POST" action="{{ route('admin.complaints.responses.store', $complaint) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="body">Tanggapan untuk pelapor</label>
                    <textarea class="form-control" id="body" name="body" rows="4" minlength="5" maxlength="5000" required placeholder="Tulis tanggapan atau informasi tindak lanjut..."></textarea>
                </div>
                <button class="btn btn-outline-primary w-100"><i class="bi bi-chat-left-text me-1"></i>Kirim Tanggapan</button>
            </form>
        </div>

        <div class="panel-card p-3 p-md-4 mt-4">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-chat-dots me-1 text-primary"></i>Tanggapan Sebelumnya</h3>
            @forelse($complaint->responses as $response)
                <div class="response-thread">
                    <div class="d-flex justify-content-between gap-2 mb-1">
                        <strong class="small">{{ $response->author->name }}</strong>
                        <span class="small text-secondary">{{ $response->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    <p class="small mb-0 text-dark">{{ $response->body }}</p>
                </div>
            @empty
                <p class="small text-secondary mb-0">Belum ada tanggapan.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
