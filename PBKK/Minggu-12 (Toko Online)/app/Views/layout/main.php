<?php $storeInfo = model(\App\Models\StoreSettingModel::class)->allSettings(); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?> · TokoKita</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root { --ink:#172033; --muted:#657087; --line:#e8ebf1; --brand:#3157d5; --soft:#f5f7fb; }
        body { background:#f7f8fc; color:var(--ink); }
        .navbar { background:#fff; border-bottom:1px solid var(--line); }
        .navbar-brand { font-weight:800; letter-spacing:-.04em; color:var(--brand)!important; }
        .nav-link { color:#465168; font-weight:500; }
        .navbar-collapse { padding-top:.25rem; }
        .carousel-control-prev-icon, .carousel-control-next-icon { filter: invert(1) grayscale(100%); }
        .navbar-nav { flex-wrap:wrap; }
        .navbar .container { min-width:0; }
        @media (max-width: 390px) { .navbar-brand { font-size:1.1rem; } .page-wrap { padding-left:12px!important; padding-right:12px!important; } .card { border-radius:13px; } .invoice-box { padding:16px; } }
        .page-wrap { min-height:calc(100vh - 150px); }
        .card { border:1px solid var(--line); border-radius:16px; box-shadow:0 5px 20px rgba(25,35,60,.035); }
        .btn-primary { background:var(--brand); border-color:var(--brand); }
        .btn-primary:hover { background:#2446b7; border-color:#2446b7; }
        .text-muted { color:var(--muted)!important; }
        .price { font-weight:800; color:#1c2d5b; }
        .product-thumb { height:180px; background:var(--soft); display:flex; align-items:center; justify-content:center; overflow:hidden; border-radius:12px; }
        .product-thumb img { width:100%; height:100%; object-fit:cover; }
        .stat-card { padding:20px; }
        .stat-value { font-size:1.75rem; font-weight:800; letter-spacing:-.04em; }
        .table > :not(caption) > * > * { padding: .85rem .75rem; vertical-align:middle; }
        .badge-status { background:#eef2ff; color:#304db4; }
        .invoice-box { background:#fff; border:1px solid var(--line); border-radius:16px; padding:28px; }
        footer { color:#8a93a5; border-top:1px solid var(--line); background:#fff; }
        @media print { .navbar, footer, .no-print, .alert { display:none!important; } body { background:#fff; } .invoice-box { border:0; box-shadow:none; } }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?= site_url('/') ?>">TokoKita<span class="text-dark">.</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka navigasi"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto ms-lg-4">
                <li class="nav-item"><a class="nav-link" href="<?= site_url('/') ?>">Katalog</a></li>
                <li class="nav-item"><a class="nav-link" href="<?= site_url('kontak') ?>">Kontak</a></li>
                <?php if (session()->get('role') === 'customer'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('keranjang') ?>">Keranjang</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('pesanan') ?>">Pesanan Saya</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('alamat') ?>">Buku Alamat</a></li>
                <?php elseif (session()->get('role') === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('admin') ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/produk') ?>">Produk</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/kategori') ?>">Kategori</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/pesanan') ?>">Pesanan</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/laporan') ?>">Laporan</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/pengguna') ?>">Pengguna</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('admin/pengaturan') ?>">Pengaturan</a></li>
                <?php elseif (session()->get('role') === 'gudang'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('gudang') ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= site_url('gudang/pesanan') ?>">Antrean pengiriman</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if (session()->get('user_id')): ?>
                    <span class="small text-muted d-none d-md-inline">Halo, <?= esc(session()->get('name')) ?></span>
                    <a class="btn btn-outline-primary btn-sm" href="<?= site_url('profil') ?>">Profil</a>
                    <form method="post" action="<?= site_url('logout') ?>" class="m-0">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-secondary btn-sm">Logout</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-outline-secondary btn-sm" href="<?= site_url('login') ?>">Login</a>
                    <a class="btn btn-primary btn-sm" href="<?= site_url('register') ?>">Daftar</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="container page-wrap py-4 py-lg-5">
    <?php if ($success = session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert"><?= esc($success) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($error = session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert"><?= esc($error) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($errors = session()->getFlashdata('errors')): ?>
        <div class="alert alert-danger"><strong>Periksa kembali input:</strong><ul class="mb-0 mt-2">
            <?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>
    <?= $content ?>
</main>

<footer class="py-4"><div class="container small d-flex justify-content-between flex-wrap gap-2"><span>© <?= date('Y') ?> TokoKita · Demo aplikasi toko online</span><span class="d-flex flex-wrap gap-3"><span>CodeIgniter 4 · MySQL</span><?php if ($storeInfo['store_email']): ?><a href="mailto:<?= esc($storeInfo['store_email']) ?>"><?= esc($storeInfo['store_email']) ?></a><?php endif; ?><?php if ($storeInfo['store_whatsapp']): ?><span>WhatsApp: <?= esc($storeInfo['store_whatsapp']) ?></span><?php endif; ?></span></div></footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
