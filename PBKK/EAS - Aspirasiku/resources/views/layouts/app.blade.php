<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Aspirasiku') | Aspirasiku</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @hasSection('skeleton')
        <script>
            if (!window.matchMedia || !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.documentElement.classList.add('is-skeleton-loading');
            }
        </script>
        <noscript><style>html.is-skeleton-loading [data-page-skeleton]{display:none!important}html.is-skeleton-loading [data-page-content]{display:block!important}</style></noscript>
    @endif
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark app-navbar">
    <div class="container">
        <a class="navbar-brand fw-bold d-inline-flex align-items-center" href="{{ route('home') }}"><span class="brand-mark">A</span> Aspirasiku</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka navigasi"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                @auth
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    </li>
                    @if(auth()->user()->isAdmin())
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.complaints.*') ? 'active' : '' }}" href="{{ route('admin.complaints.index') }}">
                                <i class="bi bi-inboxes me-1"></i>Pengaduan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">
                                <i class="bi bi-tags me-1"></i>Kategori
                            </a>
                        </li>
                    @else
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('complaints.index', 'complaints.show') ? 'active' : '' }}" href="{{ route('complaints.index') }}">
                                <i class="bi bi-journal-text me-1"></i>Pengaduan Saya
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('complaints.create') ? 'active' : '' }}" href="{{ route('complaints.create') }}">
                                <i class="bi bi-plus-circle me-1"></i>Buat Pengaduan
                            </a>
                        </li>
                    @endif
                    <li class="nav-item ms-lg-2 my-2 my-lg-0">
                        <div class="user-chip">
                            <span class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                            <span class="fw-semibold text-truncate" style="max-width: 140px;">{{ auth()->user()->name }}</span>
                            <span class="user-role-pill">{{ auth()->user()->isAdmin() ? 'Admin' : 'Pelapor' }}</span>
                        </div>
                    </li>
                    <li class="nav-item">
                        <form action="{{ route('logout') }}" method="POST">@csrf<button class="btn btn-sm btn-outline-light ms-lg-2" type="submit"><i class="bi bi-box-arrow-right me-1"></i>Keluar</button></form>
                    </li>
                @else
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}" href="{{ route('login') }}">Masuk</a></li>
                    <li class="nav-item"><a class="btn btn-light btn-sm px-3 ms-lg-1" href="{{ route('register') }}">Daftar</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4 py-lg-5">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-check-circle-fill"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger" role="alert"><div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle me-1"></i>Periksa kembali input berikut:</div><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @hasSection('skeleton')
        @include('partials.skeleton', ['type' => trim($__env->yieldContent('skeleton'))])
        <div data-page-content>@yield('content')</div>
    @else
        @yield('content')
    @endif
</main>

<div class="modal fade" id="imagePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold text-truncate" data-modal-title>Pratinjau Bukti Foto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body bg-light text-center p-3">
                <img src="" alt="Bukti foto" class="img-fluid rounded-3 shadow-sm" style="max-height: 70vh;" data-modal-image>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                <a href="#" class="btn btn-primary" data-modal-download><i class="bi bi-download me-1"></i>Unduh Asli</a>
            </div>
        </div>
    </div>
</div>

<footer class="app-footer mt-auto"><div class="container d-flex flex-column flex-md-row justify-content-between gap-2"><span class="fw-semibold">Aspirasiku</span><span>Platform pengaduan dan aspirasi · Final Project PBKK</span></div></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/skeleton.js') }}"></script>
<script src="{{ asset('js/ui.js') }}"></script>
@stack('scripts')
</body>
</html>
