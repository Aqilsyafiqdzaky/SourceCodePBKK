
<?= $this->extend('public/layout') ?>

<?= $this->section('content') ?>

<div class="container py-5">

    <div class="mb-4">
        <a href="<?= site_url('my-tickets') ?>"
           class="text-decoration-none"
           style="color:#4935a8">
            &larr; Kembali ke Tiket Saya
        </a>
    </div>

    <div class="row justify-content-center">

        <div class="col-lg-7">

            <div class="bg-white rounded-4 shadow-sm overflow-hidden">

                <div class="p-4 text-center"
                     style="background:#251d4a;color:white">

                    <h3 class="fw-bold mb-1">
                        TIKETIN
                    </h3>

                    <p class="mb-0 small">
                        ELECTRONIC EVENT TICKET
                    </p>

                </div>

                <div class="p-4 p-md-5">

                    <div class="text-center mb-4">

                        <?php if ($ticket['status'] === 'valid'): ?>

                            <span class="badge bg-success fs-6">
                                TIKET VALID
                            </span>

                        <?php else: ?>

                            <span class="badge bg-secondary fs-6">
                                TIKET SUDAH DIGUNAKAN
                            </span>

                        <?php endif; ?>

                    </div>

                    <div class="text-center mb-4">

                        <img
                            src="<?= site_url('tickets/' . $ticket['id'] . '/qr') ?>"
                            alt="QR Code E-ticket"
                            width="270"
                            height="270"
                            style="
                                max-width:100%;
                                border:1px solid #eee;
                                border-radius:12px;
                                padding:10px;
                            "
                        >

                        <p class="small text-muted-custom mt-2 mb-0">
                            Tunjukkan QR Code ini kepada petugas acara.
                        </p>

                    </div>

                    <hr>

                    <div class="text-center mb-4">

                        <div class="small text-muted-custom">
                            Nama Acara
                        </div>

                        <h3 class="fw-bold mt-1">
                            <?= esc($ticket['event_title']) ?>
                        </h3>

                        <span class="category-badge">
                            <?= esc($ticket['ticket_name']) ?>
                        </span>

                    </div>

                    <div class="row g-3">

                        <div class="col-6">

                            <div class="ticket-card h-100">

                                <div class="small text-muted-custom">
                                    Tanggal
                                </div>

                                <strong>
                                    <?= date(
                                        'd M Y',
                                        strtotime($ticket['start_at'])
                                    ) ?>
                                </strong>

                            </div>

                        </div>

                        <div class="col-6">

                            <div class="ticket-card h-100">

                                <div class="small text-muted-custom">
                                    Waktu
                                </div>

                                <strong>
                                    <?= date(
                                        'H:i',
                                        strtotime($ticket['start_at'])
                                    ) ?> WIB
                                </strong>

                            </div>

                        </div>

                        <div class="col-12">

                            <div class="ticket-card">

                                <div class="small text-muted-custom">
                                    Lokasi
                                </div>

                                <strong>
                                    <?= esc($ticket['venue']) ?>
                                </strong>

                                <?php if ($ticket['address']): ?>

                                    <div class="small text-muted-custom mt-1">
                                        <?= esc($ticket['address']) ?>
                                    </div>

                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                    <hr class="my-4">

                    <div class="mb-2">

                        <div class="small text-muted-custom">
                            Kode Tiket
                        </div>

                        <h5 class="fw-bold">
                            <?= esc($ticket['ticket_code']) ?>
                        </h5>

                    </div>

                    <div class="mb-2">

                        <div class="small text-muted-custom">
                            Kode Pemesanan
                        </div>

                        <strong>
                            <?= esc($ticket['order_code']) ?>
                        </strong>

                    </div>

                    <div class="mb-2">

                        <div class="small text-muted-custom">
                            ID Tiket
                        </div>

                        <strong>
                            #<?= (int) $ticket['id'] ?>
                        </strong>

                    </div>

                    <?php if ($ticket['checked_in_at']): ?>

                        <div class="alert alert-secondary mt-4 mb-0">

                            Tiket digunakan pada:

                            <strong>
                                <?= date(
                                    'd F Y, H:i:s',
                                    strtotime($ticket['checked_in_at'])
                                ) ?> WIB
                            </strong>

                        </div>

                    <?php endif; ?>

                </div>

                <div class="p-3 text-center"
                     style="background:#f4f3fa">

                    <small class="text-muted">
                        E-ticket resmi TIKETIN. Jangan membagikan
                        QR Code kepada orang lain.
                    </small>

                </div>

            </div>

            <div class="text-center mt-4">

                <button
                    onclick="window.print()"
                    class="btn btn-outline-secondary px-4">
                    Cetak E-ticket
                </button>

            </div>

        </div>

    </div>

</div>

<?= $this->section('styles') ?>
<style>
@media print {
    nav, footer, .btn, .text-decoration-none {
        display: none !important;
    }

    body {
        background: white !important;
    }

    .shadow-sm {
        box-shadow: none !important;
    }
}
</style>
<?= $this->endSection() ?>

<?= $this->endSection() ?>
