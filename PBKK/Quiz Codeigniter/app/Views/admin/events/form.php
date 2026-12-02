<?php
$event = $event ?? [];

$startValue = old(
    'start_at',
    !empty($event['start_at'])
        ? date('Y-m-d\TH:i', strtotime($event['start_at']))
        : ''
);

$endValue = old(
    'end_at',
    !empty($event['end_at'])
        ? date('Y-m-d\TH:i', strtotime($event['end_at']))
        : ''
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

        <a href="<?= site_url('admin/events') ?>"
           class="btn btn-outline-light btn-sm">
            Kembali
        </a>
    </div>
</nav>

<div class="container py-5">

    <div class="mb-4">
        <h2 class="fw-bold"><?= esc($title) ?></h2>

        <p class="text-secondary">
            Lengkapi informasi acara yang akan dikelola.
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
                action="<?= $event
                    ? site_url('admin/events/' . $event['id'] . '/edit')
                    : site_url('admin/events/create') ?>"
                method="post"
                enctype="multipart/form-data"
            >

                <?= csrf_field() ?>

                <div class="row g-3">

                    <div class="col-12">

                        <label class="form-label fw-semibold">
                            Nama Acara
                        </label>

                        <input
                            type="text"
                            name="title"
                            class="form-control"
                            placeholder="Contoh: Seminar Teknologi Digital 2026"
                            value="<?= esc(old('title', $event['title'] ?? '')) ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label class="form-label fw-semibold">
                            Kategori Acara
                        </label>

                        <select name="category_id" class="form-select" required>

                            <option value="">Pilih Kategori</option>

                            <?php foreach ($categories as $category): ?>

                                <option
                                    value="<?= $category['id'] ?>"
                                    <?= (string) old(
                                        'category_id',
                                        $event['category_id'] ?? ''
                                    ) === (string) $category['id'] ? 'selected' : '' ?>
                                >
                                    <?= esc($category['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label fw-semibold">
                            Lokasi Acara
                        </label>

                        <input
                            type="text"
                            name="venue"
                            class="form-control"
                            placeholder="Contoh: Auditorium ITS"
                            value="<?= esc(old('venue', $event['venue'] ?? '')) ?>"
                            required
                        >

                    </div>

                    <div class="col-12">

                        <label class="form-label fw-semibold">
                            Alamat Lengkap
                        </label>

                        <textarea
                            name="address"
                            class="form-control"
                            rows="2"
                            placeholder="Masukkan alamat lengkap acara"
                        ><?= esc(old('address', $event['address'] ?? '')) ?></textarea>

                    </div>

                    <div class="col-12">

                        <label class="form-label fw-semibold">
                            Deskripsi Acara
                        </label>

                        <textarea
                            name="description"
                            class="form-control"
                            rows="5"
                            placeholder="Jelaskan informasi dan detail acara..."
                            required
                        ><?= esc(old('description', $event['description'] ?? '')) ?></textarea>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label fw-semibold">
                            Waktu Mulai
                        </label>

                        <input
                            type="datetime-local"
                            name="start_at"
                            class="form-control"
                            value="<?= esc($startValue) ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label class="form-label fw-semibold">
                            Waktu Selesai
                        </label>

                        <input
                            type="datetime-local"
                            name="end_at"
                            class="form-control"
                            value="<?= esc($endValue) ?>"
                            required
                        >

                    </div>

                    <div class="col-md-6">

                        <label class="form-label fw-semibold">
                            Banner Acara
                        </label>

                        <input
                            type="file"
                            name="banner"
                            class="form-control"
                            accept=".jpg,.jpeg,.png,.webp"
                        >

                        <small class="text-secondary">
                            Format JPG, PNG, WEBP. Maksimal 2 MB.
                        </small>

                        <?php if (!empty($event['banner'])): ?>

                            <div class="mt-3">

                                <p class="small text-secondary mb-2">
                                    Banner saat ini:
                                </p>

                                <img
                                    src="<?= base_url('uploads/events/' . $event['banner']) ?>"
                                    alt="Banner acara"
                                    style="max-width: 220px; border-radius: 10px;"
                                >

                            </div>

                        <?php endif; ?>

                    </div>

                    <div class="col-md-6">

                        <label class="form-label fw-semibold">
                            Status Acara
                        </label>

                        <select name="status" class="form-select" required>

                            <?php
                            $currentStatus = old(
                                'status',
                                $event['status'] ?? 'draft'
                            );
                            ?>

                            <option value="draft"
                                <?= $currentStatus === 'draft' ? 'selected' : '' ?>>
                                Draft
                            </option>

                            <option value="published"
                                <?= $currentStatus === 'published' ? 'selected' : '' ?>>
                                Published
                            </option>

                            <option value="cancelled"
                                <?= $currentStatus === 'cancelled' ? 'selected' : '' ?>>
                                Cancelled
                            </option>

                        </select>

                    </div>

                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-end gap-2">

                    <a href="<?= site_url('admin/events') ?>"
                       class="btn btn-light px-4">
                        Batal
                    </a>

                    <button type="submit" class="btn btn-primary px-4">
                        <?= $event ? 'Simpan Perubahan' : 'Tambah Acara' ?>
                    </button>

                </div>

            </form>

        </div>
    </div>

</div>

</body>
</html> 