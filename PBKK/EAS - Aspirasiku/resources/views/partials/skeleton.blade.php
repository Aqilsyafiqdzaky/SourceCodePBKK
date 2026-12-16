@php
    $skeletonType = ($type ?? 'dashboard') ?: 'dashboard';
@endphp

<div class="page-skeleton" data-page-skeleton aria-hidden="true">
    @switch($skeletonType)
        @case('table')
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div>
                    <div class="skeleton skeleton-eyebrow mb-2"></div>
                    <div class="skeleton skeleton-title mb-2" style="width: 240px;"></div>
                    <div class="skeleton skeleton-line" style="width: 310px;"></div>
                </div>
                <div class="skeleton skeleton-btn" style="width: 165px;"></div>
            </div>

            <div class="panel-card p-3 mb-3">
                <div class="row g-2">
                    <div class="col-md-6"><div class="skeleton skeleton-input"></div></div>
                    <div class="col-md-4"><div class="skeleton skeleton-input"></div></div>
                    <div class="col-md-2"><div class="skeleton skeleton-input"></div></div>
                </div>
            </div>

            <div class="panel-card">
                <div class="p-3 border-bottom d-flex justify-content-between gap-3">
                    <div class="skeleton skeleton-line" style="width: 140px;"></div>
                    <div class="skeleton skeleton-line" style="width: 90px;"></div>
                    <div class="skeleton skeleton-line" style="width: 80px;"></div>
                    <div class="skeleton skeleton-line" style="width: 95px;"></div>
                    <div class="skeleton skeleton-line" style="width: 60px;"></div>
                </div>
                <div class="p-3">
                    @for($i = 0; $i < 6; $i++)
                        <div class="skeleton-table-row">
                            <div class="flex-grow-1">
                                <div class="skeleton skeleton-line mb-2" style="width: {{ 42 + ($i * 7) % 28 }}%;"></div>
                                <div class="skeleton skeleton-line-sm" style="width: 150px;"></div>
                            </div>
                            <div class="skeleton skeleton-line d-none d-md-block" style="width: 110px;"></div>
                            <div class="skeleton skeleton-badge"></div>
                            <div class="skeleton skeleton-line d-none d-sm-block" style="width: 85px;"></div>
                            <div class="skeleton skeleton-btn-sm"></div>
                        </div>
                    @endfor
                </div>
                <div class="p-3 border-top d-flex justify-content-between align-items-center">
                    <div class="skeleton skeleton-line-sm" style="width: 150px;"></div>
                    <div class="d-flex gap-2">
                        <div class="skeleton skeleton-btn-sm" style="width: 36px;"></div>
                        <div class="skeleton skeleton-btn-sm" style="width: 36px;"></div>
                        <div class="skeleton skeleton-btn-sm" style="width: 36px;"></div>
                    </div>
                </div>
            </div>
            @break

        @case('detail')
            <div class="mb-4">
                <div class="skeleton skeleton-line-sm mb-3" style="width: 185px;"></div>
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
                    <div>
                        <div class="skeleton skeleton-eyebrow mb-2"></div>
                        <div class="skeleton skeleton-title mb-2" style="width: 320px; max-width: 80vw;"></div>
                        <div class="skeleton skeleton-line-sm" style="width: 240px;"></div>
                    </div>
                    <div class="skeleton skeleton-badge" style="width: 110px; height: 32px;"></div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-lg-7">
                    <div class="panel-card p-4 mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="skeleton skeleton-line" style="width: 180px; height: 20px;"></div>
                            <div class="skeleton skeleton-badge" style="width: 100px;"></div>
                        </div>
                        <div class="skeleton skeleton-line mb-2" style="width: 100%;"></div>
                        <div class="skeleton skeleton-line mb-2" style="width: 94%;"></div>
                        <div class="skeleton skeleton-line mb-2" style="width: 88%;"></div>
                        <div class="skeleton skeleton-line mb-4" style="width: 65%;"></div>
                        <hr>
                        <div class="skeleton skeleton-line mb-3" style="width: 140px;"></div>
                        <div class="skeleton skeleton-line-sm mb-2" style="width: 220px;"></div>
                        <div class="skeleton skeleton-line-sm" style="width: 190px;"></div>
                    </div>

                    <div class="panel-card p-4">
                        <div class="skeleton skeleton-line mb-3" style="width: 165px; height: 20px;"></div>
                        <div class="skeleton skeleton-line mb-2" style="width: 85%;"></div>
                        <div class="skeleton skeleton-line" style="width: 62%;"></div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="panel-card p-4">
                        <div class="skeleton skeleton-line mb-4" style="width: 155px; height: 20px;"></div>
                        <div class="skeleton-timeline">
                            @for($i = 0; $i < 4; $i++)
                                <div class="skeleton-timeline-item">
                                    <div class="skeleton skeleton-dot"></div>
                                    <div class="skeleton skeleton-line mb-2" style="width: 120px;"></div>
                                    <div class="skeleton skeleton-line-sm mb-2" style="width: 175px;"></div>
                                    <div class="skeleton skeleton-line-sm" style="width: {{ 65 + ($i * 8) % 25 }}%;"></div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>
            @break

        @case('form')
            <div class="mb-4">
                <div class="skeleton skeleton-line-sm mb-3" style="width: 185px;"></div>
                <div class="skeleton skeleton-title mb-2" style="width: 230px;"></div>
                <div class="skeleton skeleton-line" style="width: 300px; max-width: 85vw;"></div>
            </div>

            <div class="form-panel">
                @for($i = 0; $i < 2; $i++)
                    <div class="mb-3">
                        <div class="skeleton skeleton-line-sm mb-2" style="width: 130px;"></div>
                        <div class="skeleton skeleton-input"></div>
                    </div>
                @endfor
                <div class="mb-3">
                    <div class="skeleton skeleton-line-sm mb-2" style="width: 110px;"></div>
                    <div class="skeleton skeleton-textarea"></div>
                </div>
                <div class="mb-4">
                    <div class="skeleton skeleton-line-sm mb-2" style="width: 150px;"></div>
                    <div class="skeleton skeleton-input"></div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <div class="skeleton skeleton-btn" style="width: 90px;"></div>
                    <div class="skeleton skeleton-btn" style="width: 150px;"></div>
                </div>
            </div>
            @break

        @default
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
                <div>
                    <div class="skeleton skeleton-eyebrow mb-2"></div>
                    <div class="skeleton skeleton-title mb-2" style="width: 235px;"></div>
                    <div class="skeleton skeleton-line" style="width: 320px; max-width: 85vw;"></div>
                </div>
                <div class="skeleton skeleton-btn" style="width: 160px;"></div>
            </div>

            <div class="row g-3 mb-4">
                @for($i = 0; $i < 4; $i++)
                    <div class="col-6 col-xl-3">
                        <div class="stat-card">
                            <div class="skeleton skeleton-line-sm mb-3" style="width: 110px;"></div>
                            <div class="skeleton skeleton-title" style="width: 56px; height: 34px;"></div>
                            <div class="skeleton skeleton-circle"></div>
                        </div>
                    </div>
                @endfor
            </div>

            <div class="row g-4">
                <div class="col-lg-8">
                    <div class="panel-card">
                        <div class="p-3 p-md-4 border-bottom d-flex justify-content-between align-items-center">
                            <div class="skeleton skeleton-line" style="width: 175px; height: 20px;"></div>
                            <div class="skeleton skeleton-btn-sm" style="width: 105px;"></div>
                        </div>
                        <div class="p-3">
                            @for($i = 0; $i < 5; $i++)
                                <div class="skeleton-table-row">
                                    <div class="flex-grow-1">
                                        <div class="skeleton skeleton-line mb-2" style="width: {{ 46 + ($i * 8) % 30 }}%;"></div>
                                        <div class="skeleton skeleton-line-sm" style="width: 145px;"></div>
                                    </div>
                                    <div class="skeleton skeleton-badge"></div>
                                    <div class="skeleton skeleton-line d-none d-sm-block" style="width: 80px;"></div>
                                    <div class="skeleton skeleton-btn-sm"></div>
                                </div>
                            @endfor
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="panel-card p-4">
                        <div class="skeleton skeleton-line mb-3" style="width: 155px; height: 20px;"></div>
                        @for($i = 0; $i < 5; $i++)
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <div class="skeleton skeleton-line-sm" style="width: 115px;"></div>
                                <div class="skeleton skeleton-line-sm" style="width: 28px;"></div>
                            </div>
                        @endfor
                    </div>
                </div>
            </div>
    @endswitch
</div>
