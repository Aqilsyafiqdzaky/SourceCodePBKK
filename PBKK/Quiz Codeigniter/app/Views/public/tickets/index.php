
<?= $this->extend('public/layout') ?>

<?= $this->section('content') ?>

<div class="container py-5">

    <div class="mb-5">

        <h2 class="fw-bold mb-1">
            Tiket Saya
        </h2>

        <p class="text-muted-custom">
            Semua tiket acara yang telah berhasil kamu bayar.
        </p>

    </div>

    <?php if (empty($tickets)): ?>

        <div class="bg-white rounded-4 shadow-sm text-center p-5">

            <div style="font-size:60px">🎫</div>

            <h4 class="fw-bold mt-3">
                Belum Ada E-ticket
            </h4>

            <p class="text-muted-custom">
                Tiket elektronik akan muncul setelah pembayaran
                pesanan berhasil diverifikasi.
            </p>

            <a href="<?= site_url('/') ?>"
               class="btn btn-tiketin">
                Cari Acara
            </a>

        </div>

    <?php else: ?>

        <div class="row g-4">

            <?php foreach ($tickets as $ticket): ?>

                <div class="col-md-6 col-lg-4">

                    <div class="bg-white rounded-4 shadow-sm overflow-hidden h-100">

                        <div class="p-4">

                            <div class="d-flex justify-content-between align-items-start">

                                <span class="category-badge">
                                    <?= esc($ticket['ticket_name']) ?>
                                </span>

                                <?php if ($ticket['status'] === 'valid'): ?>

                                    <span class="badge bg-success">
                                        Valid
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-secondary">
                                        Sudah Digunakan
                                    </span>

                                <?php endif; ?>

                            </div>

                            <h5 class="fw-bold mt-3 mb-2">
                                <?= esc($ticket['event_title']) ?>
                            </h5>

                            <div class="small text-muted-custom mb-2">
                                📅
                                <?= date(
                                    'd F Y, H:i',
                                    strtotime($ticket['start_at'])
                                ) ?> WIB
                            </div>

                            <div class="small text-muted-custom mb-3">
                                📍 <?= esc($ticket['venue']) ?>
                            </div>

                            <hr>

                            <div class="small text-muted-custom">
                                Kode Tiket
                            </div>

                            <div class="fw-bold">
                                <?= esc($ticket['ticket_code']) ?>
                            </div>

                        </div>

                        <div class="p-4 pt-0">

                            <a
                                href="<?= site_url('tickets/' . $ticket['id']) ?>"
                                class="btn btn-tiketin w-100"
                            >
                                Lihat E-ticket
                            </a>

                        </div>

                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

<?= $this->endSection() ?>
