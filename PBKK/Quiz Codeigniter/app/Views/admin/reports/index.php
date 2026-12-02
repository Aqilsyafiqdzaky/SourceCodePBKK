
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
            color: #29263d;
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

        .report-card {
            background: white;
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,.04);
        }

        .stat-number {
            font-size: 29px;
            font-weight: 800;
            letter-spacing: -.5px;
        }

        .stat-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 22px;
        }

        .primary-icon {
            background: #eee9ff;
            color: #4935a8;
        }

        .green-icon {
            background: #e0f7eb;
        }

        .orange-icon {
            background: #fff0d9;
        }

        .blue-icon {
            background: #e1f1ff;
        }

        .bar-track {
            background: #eeeaf8;
            border-radius: 20px;
            height: 12px;
            overflow: hidden;
            min-width: 70px;
        }

        .bar-fill {
            height: 12px;
            background: linear-gradient(90deg, #4935a8, #8169df);
            border-radius: 20px;
        }

        .btn-primary {
            background: #4935a8;
            border-color: #4935a8;
        }

        .btn-primary:hover {
            background: #362584;
            border-color: #362584;
        }

        .form-control {
            border-radius: 9px;
            padding: 10px;
        }
    </style>
</head>

<body>

<nav class="navbar navbar-dark">

    <div class="container">

        <a class="navbar-brand" href="<?= site_url('admin/dashboard') ?>">
            TIKE<span>TIN</span>
        </a>

        <div class="d-flex gap-2 flex-wrap">

            <a href="<?= site_url('admin/dashboard') ?>"
               class="btn btn-outline-light btn-sm">
                Dashboard
            </a>

            <a href="<?= site_url('admin/events') ?>"
               class="btn btn-outline-light btn-sm">
                Acara
            </a>

            <a href="<?= site_url('admin/payments') ?>"
               class="btn btn-outline-light btn-sm">
                Pembayaran
            </a>

            <a href="<?= site_url('admin/tickets/scanner') ?>"
               class="btn btn-outline-light btn-sm">
                Scanner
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

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">

        <div>
            <h2 class="fw-bold mb-1">
                Dashboard Laporan
            </h2>

            <p class="text-secondary mb-0">
                Statistik penjualan dan performa TIKETIN.
            </p>
        </div>

        <span class="badge text-bg-light border p-2">
            Laporan Penjualan
        </span>

    </div>

    <!-- FILTER PERIODE -->

    <div class="card report-card mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-3">
                Filter Periode Laporan
            </h5>

            <form action="<?= site_url('admin/reports') ?>"
                  method="get">

                <div class="row g-3 align-items-end">

                    <div class="col-md-4">

                        <label class="form-label fw-semibold">
                            Dari Tanggal
                        </label>

                        <input
                            type="date"
                            name="from"
                            class="form-control"
                            value="<?= esc($period['from']) ?>"
                            required
                        >

                    </div>

                    <div class="col-md-4">

                        <label class="form-label fw-semibold">
                            Sampai Tanggal
                        </label>

                        <input
                            type="date"
                            name="to"
                            class="form-control"
                            value="<?= esc($period['to']) ?>"
                            min="<?= esc($period['from']) ?>"
                            required
                        >

                    </div>

                    <div class="col-md-4 d-flex gap-2">

                        <button class="btn btn-primary flex-fill">
                            Terapkan
                        </button>

                        <a
                            href="<?= site_url('admin/reports/export') ?>?from=<?= urlencode($period['from']) ?>&to=<?= urlencode($period['to']) ?>"
                            class="btn btn-success flex-fill"
                        >
                            Export CSV
                        </a>

                    </div>

                </div>

            </form>

            <small class="text-secondary d-block mt-3">
                Periode:
                <?= date('d M Y', strtotime($period['from'])) ?>
                –
                <?= date('d M Y', strtotime($period['to'])) ?>
            </small>

        </div>

    </div>

    <!-- SUMMARY CARDS -->

    <div class="row g-3 mb-4">

        <div class="col-md-6 col-xl-3">

            <div class="card report-card h-100">

                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <span class="text-secondary small">
                            Total Pendapatan
                        </span>

                        <div class="stat-icon green-icon">
                            💰
                        </div>

                    </div>

                    <div class="stat-number text-success">
                        Rp<?= number_format(
                            (float) $summary['revenue'],
                            0,
                            ',',
                            '.'
                        ) ?>
                    </div>

                    <small class="text-secondary">
                        Transaksi terverifikasi
                    </small>

                </div>

            </div>

        </div>

        <div class="col-md-6 col-xl-3">

            <div class="card report-card h-100">

                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <span class="text-secondary small">
                            Pesanan Berhasil
                        </span>

                        <div class="stat-icon primary-icon">
                            🧾
                        </div>

                    </div>

                    <div class="stat-number">
                        <?= number_format((int) $summary['total_orders']) ?>
                    </div>

                    <small class="text-secondary">
                        Pesanan berstatus paid
                    </small>

                </div>

            </div>

        </div>

        <div class="col-md-6 col-xl-3">

            <div class="card report-card h-100">

                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <span class="text-secondary small">
                            Tiket Terjual
                        </span>

                        <div class="stat-icon orange-icon">
                            🎫
                        </div>

                    </div>

                    <div class="stat-number">
                        <?= number_format((int) $ticketSummary['total_tickets']) ?>
                    </div>

                    <small class="text-secondary">
                        Akumulasi tiket terbayar
                    </small>

                </div>

            </div>

        </div>

        <div class="col-md-6 col-xl-3">

            <div class="card report-card h-100">

                <div class="card-body p-4">

                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <span class="text-secondary small">
                            Pengguna Aktif
                        </span>

                        <div class="stat-icon blue-icon">
                            👥
                        </div>

                    </div>

                    <div class="stat-number">
                        <?= number_format((int) $totalUsers) ?>
                    </div>

                    <small class="text-secondary">
                        Akun pengguna terdaftar
                    </small>

                </div>

            </div>

        </div>

    </div>

    <!-- PENDING PAYMENTS -->

    <div class="card report-card mb-4">

        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>

                <h5 class="fw-bold mb-1">
                    Pembayaran Menunggu Verifikasi
                </h5>

                <p class="text-secondary mb-0 small">
                    Total pembayaran yang masih memerlukan pemeriksaan admin.
                </p>

            </div>

            <div class="d-flex align-items-center gap-3">

                <h3 class="fw-bold text-warning mb-0">
                    <?= number_format((int) $pendingPayments) ?>
                </h3>

                <a href="<?= site_url('admin/payments') ?>"
                   class="btn btn-outline-primary btn-sm">
                    Periksa Pembayaran
                </a>

            </div>

        </div>

    </div>

    <!-- DAILY SALES -->

    <div class="card report-card mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-1">
                Penjualan Harian
            </h5>

            <p class="text-secondary small mb-4">
                Pendapatan berdasarkan tanggal pembayaran diverifikasi.
            </p>

            <?php
                $maxRevenue = 0;

                foreach ($dailySales as $sale) {
                    $maxRevenue = max(
                        $maxRevenue,
                        (float) $sale['revenue']
                    );
                }
            ?>

            <?php if (empty($dailySales)): ?>

                <div class="text-center text-secondary py-4">
                    Belum ada transaksi berhasil pada periode ini.
                </div>

            <?php else: ?>

                <?php foreach ($dailySales as $sale): ?>

                    <?php
                        $percentage = $maxRevenue > 0
                            ? ((float) $sale['revenue'] / $maxRevenue) * 100
                            : 0;
                    ?>

                    <div class="mb-4">

                        <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">

                            <div>
                                <strong>
                                    <?= date(
                                        'd M Y',
                                        strtotime($sale['sales_date'])
                                    ) ?>
                                </strong>

                                <span class="small text-secondary">
                                    · <?= (int) $sale['total_orders'] ?> pesanan
                                </span>
                            </div>

                            <strong>
                                Rp<?= number_format(
                                    (float) $sale['revenue'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </strong>

                        </div>

                        <div class="bar-track">
                            <div
                                class="bar-fill"
                                style="width:<?= $percentage ?>%"
                            ></div>
                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    </div>

    <!-- EVENT SALES -->

    <div class="card report-card mb-4">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-1">
                Penjualan Berdasarkan Acara
            </h5>

            <p class="text-secondary small mb-4">
                Sepuluh acara dengan pendapatan tertinggi pada periode terpilih.
            </p>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Nama Acara</th>
                            <th>Tiket Terjual</th>
                            <th>Pendapatan</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($eventSales)): ?>

                            <tr>
                                <td colspan="4"
                                    class="text-center text-secondary py-4">
                                    Belum ada data penjualan acara.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($eventSales as $index => $event): ?>

                                <tr>

                                    <td><?= $index + 1 ?></td>

                                    <td class="fw-semibold">
                                        <?= esc($event['event_title']) ?>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (int) $event['tickets_sold']
                                        ) ?>
                                    </td>

                                    <td class="fw-semibold text-success">
                                        Rp<?= number_format(
                                            (float) $event['revenue'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

    <!-- RECENT TRANSACTIONS -->

    <div class="card report-card">

        <div class="card-body p-4">

            <h5 class="fw-bold mb-1">
                Transaksi Terbaru
            </h5>

            <p class="text-secondary small mb-4">
                Sepuluh pesanan terbaru yang pembayarannya berhasil.
            </p>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Kode Pesanan</th>
                            <th>Pengguna</th>
                            <th>Tanggal</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($recentTransactions)): ?>

                            <tr>
                                <td colspan="5"
                                    class="text-center text-secondary py-4">
                                    Belum ada transaksi berhasil.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($recentTransactions as $transaction): ?>

                                <tr>

                                    <td class="fw-semibold">
                                        <?= esc($transaction['order_code']) ?>
                                    </td>

                                    <td>
                                        <div class="fw-semibold">
                                            <?= esc($transaction['customer_name']) ?>
                                        </div>

                                        <small class="text-secondary">
                                            <?= esc($transaction['customer_email']) ?>
                                        </small>
                                    </td>

                                    <td>
                                        <?= date(
                                            'd/m/Y H:i',
                                            strtotime($transaction['updated_at'])
                                        ) ?>
                                    </td>

                                    <td class="fw-semibold">
                                        Rp<?= number_format(
                                            (float) $transaction['total_amount'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-success">
                                            Paid
                                        </span>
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
