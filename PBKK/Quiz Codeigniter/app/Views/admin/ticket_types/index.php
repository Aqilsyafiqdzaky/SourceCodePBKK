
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
            font-size: 25px;
            font-weight: 800;
        }

        .navbar-brand span {
            color: #f59e0b;
        }

        .main-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,.04);
        }

        .btn-primary {
            background: #4935a8;
            border-color: #4935a8;
        }
    </style>
</head>

<body>

<nav class="navbar navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= site_url('admin/dashboard') ?>">
            TIKE<span>TIN</span>
        </a>

        <div class="d-flex gap-2">
            <a href="<?= site_url('admin/events') ?>"
               class="btn btn-outline-light btn-sm">
                Manajemen Acara
            </a>

            <form action="<?= site_url('logout') ?>" method="post">
                <?= csrf_field() ?>
                <button class="btn btn-outline-light btn-sm">
                    Logout
                </button>
            </form>
        </div>
    </div>
</nav>

<div class="container py-5">

    <div class="mb-4">
        <a href="<?= site_url('admin/events') ?>"
           class="text-decoration-none small">
            &larr; Kembali ke daftar acara
        </a>

        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-3">
            <div>
                <h2 class="fw-bold mb-1">Manajemen Jenis Tiket</h2>
                <p class="text-secondary mb-0">
                    <?= esc($event['title']) ?>
                </p>
            </div>

            <a href="<?= site_url('admin/events/' . $event['id'] . '/ticket-types/create') ?>"
               class="btn btn-primary px-4">
                + Tambah Jenis Tiket
            </a>
        </div>
    </div>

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

    <?php
        $totalQuota = 0;
        $totalSold = 0;
        $totalReserved = 0;

        foreach ($ticketTypes as $item) {
            $totalQuota += (int) $item['quota'];
            $totalSold += (int) $item['sold'];
            $totalReserved += (int) $item['reserved'];
        }

        $remaining = max(
            0,
            $totalQuota - $totalSold - $totalReserved
        );
    ?>

    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card main-card h-100">
                <div class="card-body">
                    <div class="text-secondary small">Jenis Tiket</div>
                    <h3 class="fw-bold mb-0"><?= count($ticketTypes) ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card main-card h-100">
                <div class="card-body">
                    <div class="text-secondary small">Total Kuota</div>
                    <h3 class="fw-bold mb-0"><?= number_format($totalQuota) ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card main-card h-100">
                <div class="card-body">
                    <div class="text-secondary small">Terjual</div>
                    <h3 class="fw-bold text-success mb-0"><?= number_format($totalSold) ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card main-card h-100">
                <div class="card-body">
                    <div class="text-secondary small">Sisa Kuota</div>
                    <h3 class="fw-bold text-primary mb-0"><?= number_format($remaining) ?></h3>
                </div>
            </div>
        </div>

    </div>

    <div class="card main-card">
        <div class="card-body p-4">

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Jenis Tiket</th>
                            <th>Harga</th>
                            <th>Kuota</th>
                            <th>Terjual</th>
                            <th>Dipesan</th>
                            <th>Tersedia</th>
                            <th>Penjualan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($ticketTypes)): ?>

                            <tr>
                                <td colspan="10" class="text-center py-5 text-secondary">
                                    Belum ada jenis tiket untuk acara ini.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($ticketTypes as $index => $ticket): ?>

                                <?php
                                    $available = max(
                                        0,
                                        (int) $ticket['quota']
                                        - (int) $ticket['sold']
                                        - (int) $ticket['reserved']
                                    );
                                ?>

                                <tr>

                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <strong><?= esc($ticket['name']) ?></strong>

                                        <div class="small text-secondary">
                                            <?= esc($ticket['description'] ?? '') ?>
                                        </div>
                                    </td>

                                    <td>
                                        Rp<?= number_format((float) $ticket['price'], 0, ',', '.') ?>
                                    </td>

                                    <td><?= number_format((int) $ticket['quota']) ?></td>

                                    <td class="text-success fw-semibold">
                                        <?= number_format((int) $ticket['sold']) ?>
                                    </td>

                                    <td>
                                        <?= number_format((int) $ticket['reserved']) ?>
                                    </td>

                                    <td class="fw-semibold">
                                        <?= number_format($available) ?>
                                    </td>

                                    <td>
                                        <div class="small">
                                            Mulai:
                                            <?= $ticket['sales_start_at']
                                                ? date('d/m/Y H:i', strtotime($ticket['sales_start_at']))
                                                : 'Tidak dibatasi' ?>
                                        </div>

                                        <div class="small">
                                            Akhir:
                                            <?= $ticket['sales_end_at']
                                                ? date('d/m/Y H:i', strtotime($ticket['sales_end_at']))
                                                : 'Tidak dibatasi' ?>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="badge bg-<?= $ticket['status'] === 'active' ? 'success' : 'secondary' ?>">
                                            <?= ucfirst(esc($ticket['status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="d-flex gap-2">

                                            <a href="<?= site_url('admin/ticket-types/' . $ticket['id'] . '/edit') ?>"
                                               class="btn btn-sm btn-warning">
                                                Edit
                                            </a>

                                            <form
                                                action="<?= site_url('admin/ticket-types/' . $ticket['id'] . '/delete') ?>"
                                                method="post"
                                                onsubmit="return confirm('Yakin ingin menghapus jenis tiket ini?')">

                                                <?= csrf_field() ?>

                                                <button class="btn btn-sm btn-danger">
                                                    Hapus
                                                </button>

                                            </form>

                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>
            </div>

        </div>
    </div>

</div>

</body>
</html>
