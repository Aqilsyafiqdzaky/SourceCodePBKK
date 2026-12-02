<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= esc($title) ?> - TIKETIN</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            background: #f4f5fb;
            font-family: Arial, sans-serif;
        }

        .navbar {
            background: #251d4a;
        }

        .navbar-brand {
            color: white;
            font-weight: 800;
            font-size: 25px;
        }

        .navbar-brand span {
            color: #f59e0b;
        }

        .dashboard-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,.04);
        }

        .welcome-panel {
            background: linear-gradient(120deg, #4935a8, #7156d9);
            color: white;
            border-radius: 18px;
        }
    </style>
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">

        <a class="navbar-brand" href="<?= site_url('/') ?>">
            TIKE<span>TIN</span>
        </a>

        <div class="d-flex align-items-center gap-3">

        <?php if (session()->get('user_role') === 'admin'): ?>

            <a href="<?= site_url('admin/reports') ?>"
            class="btn btn-outline-light btn-sm">
                Laporan Penjualan
            </a>

        <?php endif; ?>

        <?php if (session()->get('user_role') === 'admin'): ?>

            <a href="<?= site_url('admin/tickets/scanner') ?>"
            class="btn btn-outline-light btn-sm">
                Validasi Tiket
            </a>

        <?php endif; ?>

        <?php if (session()->get('user_role') === 'admin'): ?>

            <a href="<?= site_url('admin/payments') ?>"
            class="btn btn-outline-light btn-sm">
                Verifikasi Pembayaran
            </a>

        <?php endif; ?>

            <span class="text-white small">
                <?= esc(session()->get('user_name')) ?>
            </span>

            <form action="<?= site_url('logout') ?>" method="post">
                <?= csrf_field() ?>

                <button type="submit" class="btn btn-outline-light btn-sm">
                    Logout
                </button>
            </form>

        </div>

    </div>
</nav>

<div class="container py-5">

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success">
            <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <div class="welcome-panel p-4 p-md-5 mb-4">

        <span class="badge bg-warning text-dark mb-3">
            <?= esc($roleLabel) ?>
        </span>

        <h2 class="fw-bold">
            <?= esc($heading) ?>
        </h2>

        <p class="mb-0">
            Halo, <?= esc(session()->get('user_name')) ?>!
            <?= esc($description) ?>
        </p>

    </div>

    <div class="row g-4">

        <div class="col-md-4">
            <div class="card dashboard-card h-100">
                <div class="card-body p-4">
                    <div class="fs-2 mb-3">🎫</div>
                    <h5 class="fw-bold">Pemesanan Tiket</h5>
                    <p class="text-secondary mb-0">
                        Sistem pemesanan tiket online TIKETIN.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dashboard-card h-100">
                <div class="card-body p-4">
                    <div class="fs-2 mb-3">🎉</div>
                    <h5 class="fw-bold">Manajemen Acara</h5>
                    <p class="text-secondary mb-0">
                        Pengelolaan informasi dan kategori acara.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card dashboard-card h-100">
                <div class="card-body p-4">
                    <div class="fs-2 mb-3">💳</div>
                    <h5 class="fw-bold">Pembayaran</h5>
                    <p class="text-secondary mb-0">
                        Pengelolaan transaksi dan pembayaran tiket.
                    </p>
                </div>
            </div>
        </div>

    </div>

    <div class="card dashboard-card mt-4">
        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">Informasi Akun</h5>

            <div class="row mb-2">
                <div class="col-md-3 text-secondary">Nama</div>
                <div class="col-md-9 fw-semibold">
                    <?= esc(session()->get('user_name')) ?>
                </div>
            </div>

            <div class="row mb-2">
                <div class="col-md-3 text-secondary">Email</div>
                <div class="col-md-9">
                    <?= esc(session()->get('user_email')) ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3 text-secondary">Role</div>
                <div class="col-md-9">
                    <span class="badge bg-primary">
                        <?= esc($roleLabel) ?>
                    </span>
                </div>
            </div>

        </div>
    </div>

</div>

</body>
</html>