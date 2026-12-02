<?php

$ticketType = $ticketType ?? [];

$startValue = old(
    'sales_start_at',
    !empty($ticketType['sales_start_at'])
        ? date('Y-m-d\TH:i', strtotime($ticketType['sales_start_at']))
        : ''
);

$endValue = old(
    'sales_end_at',
    !empty($ticketType['sales_end_at'])
        ? date('Y-m-d\TH:i', strtotime($ticketType['sales_end_at']))
        : ''
);

$currentStatus = old(
    'status',
    $ticketType['status'] ?? 'active'
);

?>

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

        .form-control, .form-select {
            padding: 11px;
            border-radius: 9px;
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

        <a href="<?= site_url('admin/events/' . $event['id'] . '/ticket-types') ?>"
           class="btn btn-outline-light btn-sm">
            Kembali
        </a>

    </div>
</nav>

<div class="container py-5">

    <div class="mb-4">
        <h2 class="fw-bold"><?= esc($title) ?></h2>

        <p class="text-secondary mb-1">
            Acara: <?= esc($event['title']) ?>
        </p>
        <p class="text-secondary">
            Atur informasi dan kuota jenis tiket.
        </p>
    </div>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($validation) && $validation->getErrors()): ?>
        <div class="alert alert-danger">
            <?php foreach ($validation->getErrors() as $error): ?>
                <div><?= esc($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card main-card">
        <div class="card-body p-4 p-md-5">

            <form
                action="<?= $ticketType
                    ? site_url('admin/ticket-types/' . $ticketType['id'] . '/edit')
                    : site_url('admin/events/' . $event['id'] . '/ticket-types/create') ?>"
                method="post"
            >

                <?= csrf_field() ?>

                <div class="row g-3">

                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            Nama Jenis Tiket
                        </label>

                        <input
                            type="text"
                            name="name"
                            class="form-control"
                            placeholder="Contoh: Early Bird, Regular, VIP"
                            value="<?= esc(old('name', $ticketType['name'] ?? '')) ?>"
                            required
                        >
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold">
                            Deskripsi
                        </label>

                        <textarea
                            name="description"
                            class="form-control"
                            rows="3"
                            placeholder="Informasi mengenai jenis tiket ini..."
                        ><?= esc(old('description', $ticketType['description'] ?? '')) ?></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Harga Tiket (Rupiah)
                        </label>

                        <div class="input-group">
                            <span class="input-group-text">Rp</span>

                            <input
                                type="number"
                                name="price"
                                class="form-control"
                                min="0"
                                step="0.01"
                                placeholder="50000"
                                value="<?= esc(old('price', $ticketType['price'] ?? '')) ?>"
                                required
                            >
                        </div>

                        <small class="text-secondary">
                            Masukkan angka tanpa titik pemisah ribuan.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Kuota Tiket
                        </label>

                        <input
                            type="number"
                            name="quota"
                            class="form-control"
                            min="1"
                            placeholder="100"
                            value="<?= esc(old('quota', $ticketType['quota'] ?? '')) ?>"
                            required
                        >

                        <?php if ($ticketType): ?>
                            <small class="text-secondary">
                                Terjual: <?= (int) $ticketType['sold'] ?>,
                                dipesan: <?= (int) $ticketType['reserved'] ?>.
                                Kuota tidak boleh lebih kecil dari jumlah keduanya.
                            </small>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Awal Penjualan
                        </label>

                        <input
                            type="datetime-local"
                            name="sales_start_at"
                            class="form-control"
                            value="<?= esc($startValue) ?>"
                        >

                        <small class="text-secondary">
                            Kosongkan jika tidak ada batas awal penjualan.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Akhir Penjualan
                        </label>

                        <input
                            type="datetime-local"
                            name="sales_end_at"
                            class="form-control"
                            value="<?= esc($endValue) ?>"
                        >

                        <small class="text-secondary">
                            Kosongkan jika tidak ada batas akhir penjualan.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold">
                            Status Jenis Tiket
                        </label>

                        <select name="status" class="form-select" required>

                            <option value="active"
                                <?= $currentStatus === 'active' ? 'selected' : '' ?>>
                                Aktif
                            </option>

                            <option value="inactive"
                                <?= $currentStatus === 'inactive' ? 'selected' : '' ?>>
                                Nonaktif
                            </option>

                        </select>
                    </div>

                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">

                    <a href="<?= site_url('admin/events/' . $event['id'] . '/ticket-types') ?>"
                       class="btn btn-light px-4">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary px-4">
                        <?= $ticketType ? 'Simpan Perubahan' : 'Tambah Jenis Tiket' ?>
                    </button>

                </div>

            </form>

        </div>
    </div>

</div>

</body>
</html>