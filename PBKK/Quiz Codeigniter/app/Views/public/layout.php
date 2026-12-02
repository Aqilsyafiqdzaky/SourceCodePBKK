
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= esc($title ?? 'TIKETIN') ?> | TIKETIN</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <style>
        :root {
            --primary: #4935a8;
            --dark: #251d4a;
            --accent: #f59e0b;
            --bg: #f7f7fc;
        }

        body {
            background: var(--bg);
            font-family: 'Inter', Arial, sans-serif;
            color: #25233b;
        }

        .navbar {
            background: white;
            border-bottom: 1px solid #eeeeF5;
        }

        .navbar-brand {
            font-size: 27px;
            font-weight: 800;
            color: var(--dark);
            letter-spacing: -1.5px;
        }

        .navbar-brand span {
            color: var(--accent);
        }

        .nav-link {
            color: #5c5870;
            font-weight: 500;
        }

        .nav-link:hover {
            color: var(--primary);
        }

        .btn-tiketin {
            background: var(--primary);
            color: white;
            border-radius: 9px;
            padding: 10px 20px;
            font-weight: 600;
            border: 1px solid var(--primary);
        }

        .btn-tiketin:hover {
            background: #362584;
            color: white;
        }

        .hero {
            background: linear-gradient(120deg, #30216f, #7058d6);
            color: white;
            border-radius: 22px;
            padding: 65px 55px;
        }

        .hero h1 {
            font-weight: 800;
            letter-spacing: -1.5px;
            line-height: 1.2;
        }

        .hero p {
            color: #e5defe;
        }

        .section-title {
            font-weight: 800;
            letter-spacing: -.6px;
        }

        .event-card {
            background: white;
            border: 0;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 22px rgba(30, 25, 70, .05);
            transition: transform .2s, box-shadow .2s;
            height: 100%;
        }

        .event-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px rgba(30, 25, 70, .10);
        }

        .event-image {
            width: 100%;
            height: 190px;
            object-fit: cover;
        }

        .event-placeholder {
            width: 100%;
            height: 190px;
            background: linear-gradient(135deg, #e5dfff, #b9aaff);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
        }

        .category-badge {
            background: #eee9ff;
            color: var(--primary);
            font-size: 11px;
            font-weight: 700;
            padding: 6px 10px;
            border-radius: 6px;
        }

        .text-muted-custom {
            color: #77748a;
        }

        .search-panel {
            background: white;
            border-radius: 14px;
            padding: 18px;
            box-shadow: 0 5px 22px rgba(30, 25, 70, .05);
        }

        .form-control, .form-select {
            border-radius: 9px;
            padding: 11px 13px;
            border-color: #e8e6f0;
        }

        .footer {
            background: var(--dark);
            color: #ded9f0;
            margin-top: 80px;
            padding: 35px 0;
        }

        .ticket-card {
            background: white;
            border: 1px solid #eae8f1;
            border-radius: 14px;
            padding: 20px;
        }
    </style>

    <?= $this->renderSection('styles') ?>
</head>

<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container py-2">

        <a class="navbar-brand" href="<?= site_url('/') ?>">
            TIKE<span>TIN</span>
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">

            <div class="navbar-nav ms-auto align-items-lg-center gap-lg-3">

                <a class="nav-link" href="<?= site_url('/') ?>">
                    Beranda
                </a>

                <?php if (session()->get('isLoggedIn')): ?>

                    <?php if (session()->get('user_role') === 'user'): ?>

                        <a class="nav-link"
                        href="<?= site_url('my-tickets') ?>">
                            Tiket Saya
                        </a>

                    <?php endif; ?>

                    <a href="<?= site_url('dashboard') ?>"
                       class="btn btn-outline-secondary btn-sm">
                        Dashboard
                    </a>

                    <form action="<?= site_url('logout') ?>" method="post">
                        <?= csrf_field() ?>

                        <button class="btn btn-tiketin btn-sm">
                            Logout
                        </button>
                    </form>

                <?php else: ?>

                    <a href="<?= site_url('login') ?>"
                       class="nav-link">
                        Login
                    </a>

                    <a href="<?= site_url('register') ?>"
                       class="btn btn-tiketin btn-sm">
                        Daftar Sekarang
                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>
</nav>

<main>
    <?= $this->renderSection('content') ?>
</main>

<footer class="footer">
    <div class="container">

        <div class="row g-3">

            <div class="col-md-6">
                <div class="fs-3 fw-bold text-white">
                    TIKE<span style="color:#f59e0b">TIN</span>
                </div>

                <p class="mt-2 mb-0">
                    Satu platform untuk menemukan dan memesan tiket
                    berbagai acara menarik.
                </p>
            </div>

            <div class="col-md-6 text-md-end align-self-center">
                <small>&copy; <?= date('Y') ?> TIKETIN. All Rights Reserved.</small>
            </div>

        </div>

    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?= $this->renderSection('scripts') ?>

</body>
</html>
