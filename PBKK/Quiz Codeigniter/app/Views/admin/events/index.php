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

        .event-image {
            width: 75px;
            height: 55px;
            object-fit: cover;
            border-radius: 7px;
        }

        .btn-primary {
            background: #4935a8;
            border-color: #4935a8;
        }

        .btn-primary:hover {
            background: #362584;
            border-color: #362584;
        }
    </style>
</head>

<body>

<nav class="navbar navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="<?= site_url('admin/dashboard') ?>">
            TIKE<span>TIN</span>
        </a>

        <div class="d-flex gap-3 align-items-center">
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

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">

        <div>
            <h2 class="fw-bold mb-1">Manajemen Acara</h2>
            <p class="text-secondary mb-0">
                Kelola seluruh acara yang tersedia di TIKETIN.
            </p>
        </div>

        <a href="<?= site_url('admin/events/create') ?>"
           class="btn btn-primary px-4 py-2">
            + Tambah Acara
        </a>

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

    <div class="card main-card">
        <div class="card-body p-4">

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Banner</th>
                            <th>Nama Acara</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (empty($events)): ?>

                            <tr>
                                <td colspan="7" class="text-center py-5 text-secondary">
                                    Belum ada acara yang ditambahkan.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($events as $index => $event): ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>

                                    <td>
                                        <?php if ($event['banner']): ?>

                                            <img
                                                src="<?= base_url('uploads/events/' . $event['banner']) ?>"
                                                class="event-image"
                                                alt="Banner acara"
                                            >

                                        <?php else: ?>

                                            <div class="bg-light border rounded d-flex align-items-center justify-content-center event-image">
                                                🎫
                                            </div>

                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <strong><?= esc($event['title']) ?></strong>
                                        <div class="small text-secondary">
                                            <?= esc($event['venue']) ?>
                                        </div>
                                    </td>

                                    <td><?= esc($event['category_name']) ?></td>

                                    <td>
                                        <?= date('d M Y, H:i', strtotime($event['start_at'])) ?>
                                    </td>

                                    <td>
                                        <?php
                                            $statusClass = [
                                                'draft' => 'secondary',
                                                'published' => 'success',
                                                'cancelled' => 'danger',
                                            ][$event['status']] ?? 'secondary';
                                        ?>

                                        <span class="badge bg-<?= $statusClass ?>">
                                            <?= ucfirst(esc($event['status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                            <div class="d-flex gap-2">

                                                <a
                                                    href="<?= site_url('admin/events/' . $event['id'] . '/ticket-types') ?>"
                                                    class="btn btn-sm btn-primary"
                                                >
                                                    Tiket
                                                </a>

                                                <a
                                                    href="<?= site_url('admin/events/' . $event['id'] . '/edit') ?>"
                                                    class="btn btn-sm btn-warning"
                                                >
                                                    Edit
                                                </a>

                                            <form
                                                action="<?= site_url('admin/events/' . $event['id'] . '/delete') ?>"
                                                method="post"
                                                onsubmit="return confirm('Yakin ingin menghapus acara ini?')"
                                            >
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