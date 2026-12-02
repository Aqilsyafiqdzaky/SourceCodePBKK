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

        .scanner-card {
            border: none;
            border-radius: 18px;
            box-shadow: 0 5px 25px rgba(0,0,0,.05);
        }

        #reader {
            width: 100%;
            max-width: 520px;
            margin: auto;
        }

        #reader video {
            border-radius: 12px;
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

    <div class="text-center mb-4">

        <h2 class="fw-bold">
            Validasi E-ticket
        </h2>

        <p class="text-secondary">
            Pindai QR Code pengunjung untuk melakukan check-in acara.
        </p>

    </div>

    <?php
        $scanResult = session()->getFlashdata('scan_result');
    ?>

    <?php if ($scanResult): ?>

        <div class="alert alert-<?= esc($scanResult['type']) ?>">

            <h5 class="fw-bold">
                <?= $scanResult['type'] === 'success'
                    ? 'Check-in Berhasil'
                    : 'Hasil Validasi' ?>
            </h5>

            <?= esc($scanResult['message']) ?>

            <?php if (!empty($scanResult['ticket'])): ?>

                <hr>

                <div class="small">
                    <strong>Kode Tiket:</strong>
                    <?= esc($scanResult['ticket']['ticket_code']) ?>
                    <br>

                    <strong>Acara:</strong>
                    <?= esc($scanResult['ticket']['event_title']) ?>
                    <br>

                    <strong>Jenis Tiket:</strong>
                    <?= esc($scanResult['ticket']['ticket_name']) ?>
                </div>

            <?php endif; ?>

        </div>

    <?php endif; ?>

    <div class="row justify-content-center">

        <div class="col-lg-7">

            <div class="card scanner-card">

                <div class="card-body p-4">

                    <h5 class="fw-bold mb-3">
                        Kamera Scanner
                    </h5>

                    <div id="reader"></div>

                    <div id="scanner-status"
                         class="text-center small text-secondary mt-3">
                        Aktifkan kamera untuk mulai memindai.
                    </div>

                    <hr class="my-4">

                    <h5 class="fw-bold mb-3">
                        Validasi Manual
                    </h5>

                    <p class="small text-secondary">
                        Gunakan opsi ini apabila kamera tidak tersedia.
                    </p>

                    <form
                        id="checkin-form"
                        action="<?= site_url('admin/tickets/check-in') ?>"
                        method="post"
                    >

                        <?= csrf_field() ?>

                        <div class="mb-3">

                            <label class="form-label fw-semibold">
                                Token QR Code
                            </label>

                            <input
                                type="text"
                                name="qr_token"
                                id="qr-token"
                                class="form-control"
                                placeholder="Masukkan token QR Code"
                                maxlength="64"
                                required
                            >

                        </div>

                        <button type="submit"
                                class="btn btn-primary w-100"
                                style="background:#4935a8;border-color:#4935a8">
                            Validasi Tiket
                        </button>

                    </form>

                </div>

            </div>

            <div class="alert alert-light border mt-4 small">

                <strong>Informasi:</strong>

                Setiap QR Code hanya dapat digunakan satu kali.
                Setelah check-in berhasil, tiket otomatis berubah
                menjadi status Used.

            </div>

        </div>

    </div>

</div>

<script src="https://unpkg.com/html5-qrcode"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const status = document.getElementById('scanner-status');
    const form = document.getElementById('checkin-form');
    const input = document.getElementById('qr-token');

    if (typeof Html5QrcodeScanner === 'undefined') {

        status.textContent =
            'Library scanner tidak berhasil dimuat. Gunakan validasi manual.';

        return;
    }

    let processing = false;

    const scanner = new Html5QrcodeScanner(
        'reader',
        {
            fps: 10,
            qrbox: {
                width: 250,
                height: 250
            },
            rememberLastUsedCamera: true
        },
        false
    );

    function onScanSuccess(decodedText) {

        if (processing) {
            return;
        }

        const token = decodedText.trim();

        // QR TIKETIN harus berupa 64 karakter hexadecimal.
        if (!/^[a-f0-9]{64}$/i.test(token)) {

            status.textContent =
                'QR Code bukan merupakan tiket TIKETIN yang valid.';

            return;
        }

        processing = true;

        status.textContent =
            'QR Code berhasil dibaca. Memproses check-in...';

        input.value = token;

        scanner.clear()
            .then(function () {
                form.submit();
            })
            .catch(function () {
                form.submit();
            });
    }

    function onScanFailure() {
        // Kegagalan membaca frame kamera merupakan hal normal.
    }

    scanner.render(
        onScanSuccess,
        onScanFailure
    );

});
</script>

</body>
</html>
