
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

        .proof-link {
            font-size: 13px;
            text-decoration: none;
        }

        .notes-input {
            min-width: 160px;
            font-size: 12px;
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

            <a href="<?= site_url('admin/dashboard') ?>"
               class="btn btn-outline-light btn-sm">
                Dashboard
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

        <h2 class="fw-bold mb-1">
            Verifikasi Pembayaran
        </h2>

        <p class="text-secondary">
            Periksa bukti transfer dan kelola status pembayaran pengguna.
        </p>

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
        $pendingCount = count(array_filter(
            $payments,
            fn($p) => $p['status'] === 'pending'
        ));

        $verifiedCount = count(array_filter(
            $payments,
            fn($p) => $p['status'] === 'verified'
        ));

        $rejectedCount = count(array_filter(
            $payments,
            fn($p) => $p['status'] === 'rejected'
        ));
    ?>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="card main-card">
                <div class="card-body">
                    <div class="text-secondary small">
                        Menunggu Verifikasi
                    </div>

                    <h3 class="fw-bold text-warning">
                        <?= $pendingCount ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card main-card">
                <div class="card-body">
                    <div class="text-secondary small">
                        Pembayaran Disetujui
                    </div>

                    <h3 class="fw-bold text-success">
                        <?= $verifiedCount ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card main-card">
                <div class="card-body">
                    <div class="text-secondary small">
                        Pembayaran Ditolak
                    </div>

                    <h3 class="fw-bold text-danger">
                        <?= $rejectedCount ?>
                    </h3>
                </div>
            </div>
        </div>

    </div>

    <div class="card main-card">

        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center mb-3">

                <h5 class="fw-bold mb-0">
                    Daftar Transaksi Pembayaran
                </h5>

                <span class="text-secondary small">
                    <?= count($payments) ?> data
                </span>

            </div>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Kode Pesanan</th>
                            <th>Pengguna</th>
                            <th>Nominal</th>
                            <th>Bukti Transfer</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($payments)): ?>

                            <tr>
                                <td colspan="8" class="text-center py-5 text-secondary">
                                    Belum ada pembayaran yang masuk.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($payments as $index => $payment): ?>

                                <tr>

                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <strong>
                                            <?= esc($payment['order_code']) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= esc($payment['user_name']) ?>
                                        </strong>

                                        <div class="small text-secondary">
                                            <?= esc($payment['user_email']) ?>
                                        </div>
                                    </td>

                                    <td class="fw-semibold">
                                        Rp<?= number_format(
                                            (float) $payment['amount'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </td>

                                    <td>

                                        <?php if ($payment['proof_path']): ?>

                                            <a
                                                href="<?= site_url('admin/payments/' . $payment['id'] . '/proof') ?>"
                                                target="_blank"
                                                class="proof-link"
                                            >
                                                Lihat Bukti
                                            </a>

                                        <?php else: ?>

                                            <span class="text-secondary small">
                                                Tidak tersedia
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <span class="small">
                                            <?= date(
                                                'd/m/Y H:i',
                                                strtotime($payment['created_at'])
                                            ) ?>
                                        </span>
                                    </td>

                                    <td>

                                        <?php
                                        $badgeClass = [
                                            'pending' => 'warning',
                                            'verified' => 'success',
                                            'rejected' => 'danger',
                                        ][$payment['status']] ?? 'secondary';
                                        ?>

                                        <span class="badge bg-<?= $badgeClass ?>">
                                            <?= ucfirst(esc($payment['status'])) ?>
                                        </span>

                                        <?php if ($payment['notes']): ?>
                                            <div class="small text-secondary mt-1">
                                                <?= esc($payment['notes']) ?>
                                            </div>
                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($payment['status'] === 'pending'): ?>

                                            <div class="d-grid gap-2"
                                                 style="min-width:150px">

                                                <form
                                                    action="<?= site_url('admin/payments/' . $payment['id'] . '/approve') ?>"
                                                    method="post"
                                                    onsubmit="return confirm('Setujui pembayaran ini?')"
                                                >

                                                    <?= csrf_field() ?>

                                                    <button class="btn btn-success btn-sm w-100">
                                                        Setujui
                                                    </button>

                                                </form>

                                                <form
                                                    action="<?= site_url('admin/payments/' . $payment['id'] . '/reject') ?>"
                                                    method="post"
                                                    onsubmit="return confirm('Tolak pembayaran ini?')"
                                                >

                                                    <?= csrf_field() ?>

                                                    <textarea
                                                        name="notes"
                                                        class="form-control notes-input mb-1"
                                                        rows="2"
                                                        placeholder="Alasan penolakan..."
                                                        required
                                                    ></textarea>

                                                    <button class="btn btn-danger btn-sm w-100">
                                                        Tolak
                                                    </button>

                                                </form>

                                            </div>

                                        <?php else: ?>

                                            <span class="text-secondary small">
                                                Sudah diperiksa
                                            </span>

                                        <?php endif; ?>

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
