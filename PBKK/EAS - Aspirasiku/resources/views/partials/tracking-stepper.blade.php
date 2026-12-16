@php
    $steps = [
        ['code' => 'submitted', 'label' => 'Dikirim', 'icon' => 'bi-send-check'],
        ['code' => 'verified', 'label' => 'Diverifikasi', 'icon' => 'bi-patch-check'],
        ['code' => 'processing', 'label' => 'Diproses', 'icon' => 'bi-gear-wide-connected'],
        ['code' => 'completed', 'label' => 'Selesai', 'icon' => 'bi-check2-circle'],
    ];

    $stepOrder = ['submitted' => 1, 'verified' => 2, 'processing' => 3, 'completed' => 4];
    $currentCode = $complaint->status->code;
    $isRejected = $currentCode === 'rejected';
    $currentStepNumber = $stepOrder[$currentCode] ?? 0;

    $historyByCode = [];
    foreach ($complaint->statusHistories->sortBy('created_at') as $item) {
        if ($item->toStatus) {
            $historyByCode[$item->toStatus->code] = $item;
        }
    }

    if ($isRejected) {
        $reachedBeforeReject = 1;
        foreach (['verified' => 2, 'processing' => 3] as $code => $pos) {
            if (isset($historyByCode[$code])) {
                $reachedBeforeReject = $pos;
            }
        }
        $currentStepNumber = $reachedBeforeReject;
    }

    $rejectedHistory = $historyByCode['rejected'] ?? null;
@endphp

<div class="panel-card p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <span class="eyebrow">TRACKING PENANGANAN</span>
            <h2 class="h6 fw-bold mb-0 mt-1">Progres Laporan Anda</h2>
        </div>
        <span class="status-badge status-badge-{{ $complaint->status->color }}">
            <span class="status-dot bg-{{ $complaint->status->color }}"></span>
            {{ $complaint->status->name }}
        </span>
    </div>

    <div class="tracking-stepper {{ $isRejected ? 'is-rejected' : '' }}">
        @foreach($steps as $index => $step)
            @php
                $num = $index + 1;
                $isDone = ! $isRejected && ($num < $currentStepNumber || ($currentCode === 'completed' && $num === 4));
                $isActive = ! $isRejected && $num === $currentStepNumber && $currentCode !== 'completed';
                $isPassedBeforeReject = $isRejected && $num <= $currentStepNumber;
                $stepHistory = $historyByCode[$step['code']] ?? null;
            @endphp
            <div class="tracking-step {{ $isDone ? 'is-done' : '' }} {{ $isActive ? 'is-active' : '' }} {{ $isPassedBeforeReject ? 'is-passed' : '' }}">
                <div class="tracking-step-circle">
                    @if($isDone)
                        <i class="bi bi-check-lg"></i>
                    @else
                        <i class="bi {{ $step['icon'] }}"></i>
                    @endif
                </div>
                <div class="tracking-step-body">
                    <div class="tracking-step-title">{{ $step['label'] }}</div>
                    <div class="tracking-step-meta">
                        @if($stepHistory)
                            {{ $stepHistory->created_at->format('d M Y, H:i') }}
                        @else
                            Menunggu
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if($isRejected)
        <div class="rejected-banner mt-3">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-x-octagon-fill text-danger fs-5 flex-shrink-0 mt-1"></i>
                <div>
                    <div class="fw-bold text-danger">Pengaduan Ditolak @if($rejectedHistory)· {{ $rejectedHistory->created_at->format('d M Y, H:i') }}@endif</div>
                    @if($rejectedHistory && $rejectedHistory->note)
                        <div class="small text-secondary mt-1">{{ $rejectedHistory->note }}</div>
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>
