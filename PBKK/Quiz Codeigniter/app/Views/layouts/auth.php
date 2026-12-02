<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= esc($title ?? 'TIKETIN') ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <style>
        body {
            min-height: 100vh;
            background: #f4f5fb;
            font-family: Arial, sans-serif;
        }

        .auth-wrapper {
            min-height: 100vh;
        }

        .brand {
            color: #4935a8;
            font-size: 28px;
            font-weight: 800;
            text-decoration: none;
            letter-spacing: -1px;
        }

        .brand span {
            color: #f59e0b;
        }

        .auth-card {
            border: none;
            border-radius: 18px;
            box-shadow: 0 12px 40px rgba(30, 30, 60, 0.08);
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
            padding: 12px;
            border-radius: 9px;
        }
    </style>
</head>

<body>

<div class="container auth-wrapper d-flex align-items-center justify-content-center py-5">

    <div class="w-100" style="max-width: 460px;">

        <div class="text-center mb-4">
            <a href="<?= site_url('/') ?>" class="brand">
                TIKE<span>TIN</span>
            </a>
            <p class="text-secondary mt-2">
                Platform pemesanan tiket acara online
            </p>
        </div>

        <div class="card auth-card">
            <div class="card-body p-4 p-md-5">

                <?= $this->renderSection('content') ?>

            </div>
        </div>

        <div class="text-center text-secondary mt-4 small">
            &copy; <?= date('Y') ?> TIKETIN. All Rights Reserved.
        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>