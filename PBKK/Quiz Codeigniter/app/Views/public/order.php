
<?= $this->extend('public/layout') ?>

<?= $this->section('content') ?>

<?php
$statuses = [
    'awaiting_payment' => [
        'label' => 'Menunggu Pembayaran',
        'color' => 'warning',
    ],
    'payment_submitted' => [
        'label' => 'Menunggu Verifikasi Pembayaran',
        'color' => 'info',
    ],
    'paid' => [
        'label' => 'Pembayaran Berhasil',
        'color' => 'success',
    ],
    'cancelled' => [
        'label' => 'Dibatalkan',
        'color' => 'secondary',
    ],
    'expired' => [
        'label' => 'Kedaluwarsa',
        'color' => 'danger',
    ],

    'payment_submitted' => [
    'label' => 'Menunggu Verifikasi',
    'color' => 'info',
    ],

    'payment_rejected' => [
        'label' => 'Pembayaran Ditolak',
        'color' => 'danger',
    ],
];

$status = $statuses[$order['status']] ?? [
    'label' => $order['status'],
    'color' => 'secondary',
];

$timezone = new DateTimeZone('Asia/Jakarta');

$expiresTimestamp = $order['expires_at']
    ? (new DateTimeImmutable($order['expires_at'], $timezone))->getTimestamp()
    : 0;
?>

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

    <div class="mb-4">
        <a href="<?= site_url('/') ?>"
           class="text-decoration-none"
           style="color:#4935a8">
            &larr; Kembali ke Beranda
        </a>
    </div>

    <div class="row justify-content-center">

        <div class="col-lg-8">

            <div class="bg-white rounded-4 shadow-sm p-4 p-md-5">

                <div class="text-center mb-4">

                    <div style="font-size:55px">🎫</div>

                    <h2 class="fw-bold mt-2">
                        Pesanan Berhasil Dibuat!
                    </h2>

                    <p class="text-muted">
                        Berikut adalah ringkasan pemesanan tiketmu.
                    </p>

                    <span class="badge bg-<?= $status['color'] ?> fs-6">
                        <?= esc($status['label']) ?>
                    </span>

                </div>

                <hr>

                <div class="mb-4">

                    <div class="text-muted small mb-1">
                        Kode Pesanan
                    </div>

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">

                        <h4 class="fw-bold mb-0">
                            <?= esc($order['order_code']) ?>
                        </h4>

                        <button
                            class="btn btn-outline-secondary btn-sm"
                            type="button"
                            onclick="navigator.clipboard.writeText('<?= esc($order['order_code'], 'js') ?>')">
                            Salin Kode
                        </button>

                    </div>

                </div>

                <div class="row g-3 mb-4">

                    <div class="col-md-6">

                        <div class="ticket-card h-100">

                            <div class="text-muted small">
                                Tanggal Pemesanan
                            </div>

                            <div class="fw-semibold mt-2">
                                <?= date(
                                    'd F Y, H:i',
                                    strtotime($order['created_at'])
                                ) ?> WIB
                            </div>

                        </div>

                    </div>

                    <div class="col-md-6">

                        <div class="ticket-card h-100">

                            <div class="text-muted small">
                                Batas Waktu Pembayaran
                            </div>

                            <div class="fw-semibold mt-2">

                                <?php if ($order['expires_at']): ?>

                                    <?= date(
                                        'd F Y, H:i',
                                        $expiresTimestamp
                                    ) ?> WIB

                                <?php else: ?>

                                    Tidak tersedia

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                </div>

                <h5 class="fw-bold mb-3">
                    Detail Pesanan
                </h5>

                <?php foreach ($items as $item): ?>

                    <div class="ticket-card mb-3">

                        <div class="d-flex justify-content-between gap-3">

                            <div>

                                <div class="fw-bold">
                                    <?= esc($item['event_title']) ?>
                                </div>

                                <div class="text-muted small mt-1">
                                    <?= esc($item['ticket_name']) ?>
                                </div>

                                <div class="small text-muted mt-2">
                                    <?= (int) $item['quantity'] ?> tiket
                                    × Rp<?= number_format(
                                        (float) $item['unit_price'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </div>

                            </div>

                            <div class="fw-bold text-end">
                                Rp<?= number_format(
                                    (float) $item['subtotal'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </div>

                        </div>

                    </div>

                <?php endforeach; ?>

                <div class="d-flex justify-content-between align-items-center py-3">

                    <h5 class="fw-bold mb-0">
                        Total Pembayaran
                    </h5>

                    <h4 class="fw-bold mb-0" style="color:#4935a8">
                        Rp<?= number_format(
                            (float) $order['total_amount'],
                            0,
                            ',',
                            '.'
                        ) ?>
                    </h4>

                </div>

                <?php if (!empty($paymentHistory)): ?>

                <div class="mt-4">

                    <h5 class="fw-bold mb-3">
                        Riwayat Pembayaran
                    </h5>

                    <?php foreach ($paymentHistory as $payment): ?>

                        <div class="ticket-card mb-2">

                            <div class="d-flex justify-content-between align-items-center">

                                <strong>
                                    <?= date(
                                        'd M Y, H:i',
                                        strtotime($payment['created_at'])
                                    ) ?>
                                </strong>

                                <?php
                                $paymentBadge = [
                                    'pending' => 'warning',
                                    'verified' => 'success',
                                    'rejected' => 'danger',
                                ][$payment['status']] ?? 'secondary';
                                ?>

                                <span class="badge bg-<?= $paymentBadge ?>">
                                    <?= ucfirst(esc($payment['status'])) ?>
                                </span>

                            </div>

                            <div class="small text-muted mt-2">
                                Nominal:
                                Rp<?= number_format(
                                    (float) $payment['amount'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </div>

                            <?php if ($payment['notes']): ?>

                                <div class="alert alert-light border mt-2 mb-0 small">
                                    **Catatan admin:**
                                    <?= esc($payment['notes']) ?>
                                </div>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                </div>

<?php endif; ?>

                
<?php if (
    in_array(
        $order['status'],
        ['awaiting_payment', 'payment_rejected'],
        true
    )
): ?>

    <div class="alert alert-warning mt-3">

        <div class="fw-bold mb-1">
            <?= $order['status'] === 'payment_rejected'
                ? 'Pembayaran Sebelumnya Ditolak'
                : 'Selesaikan Pembayaran' ?>
        </div>

        <?php if ($order['status'] === 'payment_rejected'): ?>

            Bukti pembayaran sebelumnya ditolak.
            Silakan periksa catatan penolakan pada riwayat pembayaran
            dan unggah bukti baru.

        <?php else: ?>

            Silakan lakukan transfer sesuai total pesanan
            ke rekening tujuan berikut.

        <?php endif; ?>

        <?php if ($order['expires_at']): ?>

            <div class="mt-3">

                <div class="small fw-semibold">
                    Batas waktu pembayaran:
                </div>

                <div>
                    <?= date(
                        'd F Y, H:i',
                        $expiresTimestamp
                    ) ?> WIB
                </div>

                <div class="small fw-semibold mt-2">
                    Sisa waktu:
                </div>

                <div class="fs-4 fw-bold" id="countdown">
                    --:--:--
                </div>

            </div>

        <?php endif; ?>
            </div>

            <!-- REKENING TUJUAN -->

            <div class="ticket-card mt-3">

                <h5 class="fw-bold mb-3">
                    Informasi Rekening Tujuan
                </h5>

                <div class="mb-2">

                    <div class="small text-muted">
                        Bank
                    </div>

                    <strong>
                        <?= esc(env('TIKETIN_BANK_NAME', 'Belum dikonfigurasi')) ?>
                    </strong>

                </div>

                <div class="mb-2">

                    <div class="small text-muted">
                        Nomor Rekening
                    </div>

                    <strong>
                        <?= esc(env('TIKETIN_BANK_ACCOUNT', 'Belum dikonfigurasi')) ?>
                    </strong>

                </div>

                <div class="mb-3">

                    <div class="small text-muted">
                        Atas Nama
                    </div>

                    <strong>
                        <?= esc(env('TIKETIN_BANK_HOLDER', 'Belum dikonfigurasi')) ?>
                    </strong>

                </div>

                <hr>

                <div class="small text-muted">
                    Jumlah yang harus ditransfer
                </div>

                <div class="fs-3 fw-bold" style="color:#4935a8">

                    Rp<?= number_format(
                        (float) $order['total_amount'],
                        0,
                        ',',
                        '.'
                    ) ?>

                </div>

            </div>

            <!-- UPLOAD BUKTI -->

            <form
                action="<?= site_url('orders/' . $order['order_code'] . '/payment') ?>"
                method="post"
                enctype="multipart/form-data"
                class="mt-4"
            >

                <?= csrf_field() ?>

                <label class="form-label fw-semibold">
                    Upload Bukti Transfer
                </label>

                <input
                    type="file"
                    name="proof"
                    class="form-control"
                    accept=".jpg,.jpeg,.png,.webp"
                    required
                >

                <div class="small text-muted mt-2">
                    Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                </div>

                <button type="submit"
                        class="btn btn-tiketin w-100 mt-3"
                        onclick="return confirm('Kirim bukti pembayaran sekarang?')">

                    Kirim Bukti Pembayaran

                </button>

            </form>

            <form
                action="<?= site_url('orders/' . $order['order_code'] . '/cancel') ?>"
                method="post"
                class="mt-2"
                onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?')"
            >

                <?= csrf_field() ?>

                <button type="submit"
                        class="btn btn-outline-danger w-100">
                    Batalkan Pesanan
                </button>

            </form>

        <?php elseif ($order['status'] === 'payment_submitted'): ?>

            <div class="alert alert-info mt-3">

                <h5 class="fw-bold">
                    Bukti Pembayaran Berhasil Dikirim
                </h5>

                <p class="mb-0">
                    Pembayaranmu sedang diperiksa oleh admin.
                    Reservasi tiket tetap dipertahankan selama proses verifikasi.
                    Kamu dapat memeriksa kembali halaman ini untuk melihat hasilnya.
                </p>

            </div>

        <?php elseif ($order['status'] === 'expired'): ?>

            <div class="alert alert-danger mt-3">

                <strong>Pesanan Kedaluwarsa.</strong>

                Waktu pembayaran sudah habis dan kuota tiket
                telah dikembalikan.

            </div>

        <?php elseif ($order['status'] === 'cancelled'): ?>

            <div class="alert alert-secondary mt-3">

                Pesanan ini sudah dibatalkan.

            </div>

            <?php elseif ($order['status'] === 'paid'): ?>

                <div class="alert alert-success mt-3">

                    <h5 class="fw-bold">
                        Pembayaran Berhasil!
                    </h5>

                    <p class="mb-3">
                        Pembayaran sudah diverifikasi oleh admin.
                        E-ticket kamu sudah diterbitkan dan siap digunakan.
                    </p>

                    <a href="<?= site_url('my-tickets') ?>"
                    class="btn btn-success">

                        Lihat E-ticket Saya

                    </a>

                </div>

            <?php endif; ?>
                <a href="<?= site_url('/') ?>"
                   class="btn btn-tiketin w-100 mt-3">
                    Kembali ke Beranda
                </a>

            </div>

        </div>

    </div>

</div>

<?= $this->section('scripts') ?>

<script>
    const expiresAt = <?= (int) $expiresTimestamp ?>;
    const countdown = document.getElementById('countdown');

    if (countdown && expiresAt > 0) {

        function updateCountdown() {

            const now = Math.floor(Date.now() / 1000);
            const difference = expiresAt - now;

            if (difference <= 0) {
                countdown.textContent = '00:00:00';
                countdown.classList.add('text-danger');
                return;
            }

            const hours = Math.floor(difference / 3600);
            const minutes = Math.floor((difference % 3600) / 60);
            const seconds = difference % 60;

            countdown.textContent =
                String(hours).padStart(2, '0') + ':' +
                String(minutes).padStart(2, '0') + ':' +
                String(seconds).padStart(2, '0');
        }

        updateCountdown();
        setInterval(updateCountdown, 1000);
    }
</script>

<?= $this->endSection() ?>

<?= $this->endSection() ?>
