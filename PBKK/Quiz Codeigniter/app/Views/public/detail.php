
<?= $this->extend('public/layout') ?>

<?= $this->section('content') ?>

<div class="container py-5">

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger">
            <?= esc(session()->getFlashdata('error')) ?>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success">
            <?= esc(session()->getFlashdata('success')) ?>
        </div>
    <?php endif; ?>

    <div class="mb-4">
        <a href="<?= site_url('/') ?>"
           class="text-decoration-none"
           style="color:#4935a8">
            &larr; Kembali ke daftar acara
        </a>
    </div>

    <div class="row g-4">

        <!-- EVENT INFORMATION -->
        <div class="col-lg-8">

            <div class="bg-white rounded-4 overflow-hidden shadow-sm">

                <?php if ($event['banner']): ?>

                    <img
                        src="<?= base_url('uploads/events/' . $event['banner']) ?>"
                        alt="<?= esc($event['title']) ?>"
                        style="
                            width:100%;
                            height:380px;
                            object-fit:cover;
                        "
                    >

                <?php else: ?>

                    <div class="event-placeholder"
                         style="height:380px;font-size:80px">
                        🎟️
                    </div>

                <?php endif; ?>

                <div class="p-4 p-md-5">

                    <span class="category-badge">
                        <?= esc($event['category_name']) ?>
                    </span>

                    <h1 class="fw-bold mt-3 mb-4">
                        <?= esc($event['title']) ?>
                    </h1>

                    <div class="row g-3 mb-4">

                        <div class="col-md-6">

                            <div class="ticket-card h-100">
                                <div class="text-muted-custom small mb-2">
                                    Tanggal dan Waktu
                                </div>

                                <div class="fw-semibold">
                                    📅
                                    <?= date('d F Y', strtotime($event['start_at'])) ?>
                                </div>

                                <div class="small text-muted-custom mt-1">
                                    <?= date('H:i', strtotime($event['start_at'])) ?>
                                    –
                                    <?= date('H:i', strtotime($event['end_at'])) ?>
                                    WIB
                                </div>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="ticket-card h-100">
                                <div class="text-muted-custom small mb-2">
                                    Lokasi Acara
                                </div>

                                <div class="fw-semibold">
                                    📍 <?= esc($event['venue']) ?>
                                </div>

                                <?php if ($event['address']): ?>
                                    <div class="small text-muted-custom mt-1">
                                        <?= esc($event['address']) ?>
                                    </div>
                                <?php endif; ?>

                            </div>

                        </div>

                    </div>

                    <hr>

                    <h4 class="fw-bold mb-3">
                        Tentang Acara
                    </h4>

                    <div style="line-height:1.8;white-space:pre-line">
                        <?= esc($event['description']) ?>
                    </div>

                </div>

            </div>

        </div>

        
        <!-- TICKET CART -->
        <div class="col-lg-4">

            <?php $canOrder = session()->get('isLoggedIn'); ?>

            <div class="bg-white rounded-4 p-4 shadow-sm">

                <h4 class="fw-bold mb-1">
                    Keranjang Tiket
                </h4>

                <p class="text-muted-custom small mb-4">
                    Pilih satu atau beberapa jenis tiket sekaligus.
                </p>

                <?php if (empty($ticketTypes)): ?>

                    <div class="text-center py-4">
                        <div class="fs-1 mb-2">🎫</div>

                        <div class="fw-semibold">
                            Tiket Belum Tersedia
                        </div>

                        <p class="small text-muted-custom mb-0">
                            Pengelola belum menyediakan tiket aktif.
                        </p>
                    </div>

                <?php else: ?>

                    <?php if ($canOrder): ?>

                        <form
                            action="<?= site_url('orders/create') ?>"
                            method="post"
                            id="ticket-cart-form"
                        >

                            <?= csrf_field() ?>

                            <input
                                type="hidden"
                                name="event_id"
                                value="<?= (int) $event['id'] ?>"
                            >

                    <?php endif; ?>

                    <?php foreach ($ticketTypes as $ticket): ?>

                        <div class="ticket-card mb-3">

                            <div class="d-flex justify-content-between align-items-start gap-2">

                                <div>

                                    <h5 class="fw-bold mb-1">
                                        <?= esc($ticket['name']) ?>
                                    </h5>

                                    <?php if ($ticket['description']): ?>
                                        <p class="small text-muted-custom mb-2">
                                            <?= esc($ticket['description']) ?>
                                        </p>
                                    <?php endif; ?>

                                </div>

                                <?php if ($ticket['sales_state'] === 'available'): ?>

                                    <span class="badge bg-success">
                                        Tersedia
                                    </span>

                                <?php elseif ($ticket['sales_state'] === 'sold_out'): ?>

                                    <span class="badge bg-danger">
                                        Habis
                                    </span>

                                <?php elseif ($ticket['sales_state'] === 'upcoming'): ?>

                                    <span class="badge bg-primary">
                                        Segera Dibuka
                                    </span>

                                <?php else: ?>

                                    <span class="badge bg-secondary">
                                        Ditutup
                                    </span>

                                <?php endif; ?>

                            </div>

                            <div class="fs-4 fw-bold mt-3"
                                style="color:#4935a8">

                                Rp<?= number_format(
                                    (float) $ticket['price'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>

                            </div>

                            <div class="small text-muted-custom mt-2">

                                <?php if ($ticket['sales_start_at']): ?>
                                    Mulai:
                                    <?= date(
                                        'd M Y, H:i',
                                        strtotime($ticket['sales_start_at'])
                                    ) ?>
                                    <br>
                                <?php endif; ?>

                                <?php if ($ticket['sales_end_at']): ?>
                                    Berakhir:
                                    <?= date(
                                        'd M Y, H:i',
                                        strtotime($ticket['sales_end_at'])
                                    ) ?>
                                    <br>
                                <?php endif; ?>

                                <?php if ($ticket['sales_state'] === 'available'): ?>

                                    <?= number_format($ticket['available']) ?>
                                    tiket tersisa

                                <?php endif; ?>

                            </div>

                            <?php if ($ticket['sales_state'] === 'available'): ?>

                                <div class="mt-3">

                                    <?php if ($canOrder): ?>

                                        <label class="form-label fw-semibold small">
                                            Jumlah Tiket
                                        </label>

                                        <input
                                            type="number"
                                            name="tickets[<?= (int) $ticket['id'] ?>]"
                                            class="form-control ticket-quantity"
                                            value="0"
                                            min="0"
                                            max="<?= min(10, (int) $ticket['available']) ?>"
                                            step="1"
                                            data-price="<?= esc($ticket['price'], 'attr') ?>"
                                            data-available="<?= (int) $ticket['available'] ?>"
                                        >

                                    <?php else: ?>

                                        <a
                                            href="<?= site_url('login') ?>"
                                            class="btn btn-outline-primary w-100 mt-2"
                                        >
                                            Login untuk Memesan
                                        </a>

                                    <?php endif; ?>

                                </div>

                            <?php else: ?>

                                <button
                                    class="btn btn-secondary w-100 mt-3"
                                    disabled
                                >
                                    Tidak Tersedia
                                </button>

                            <?php endif; ?>

                        </div>

                    <?php endforeach; ?>

                    <?php if ($canOrder): ?>

                        <!-- CART SUMMARY -->

                        <div class="rounded-3 p-3 mt-4"
                            style="background:#f5f2ff">

                            <h6 class="fw-bold mb-3">
                                Ringkasan Keranjang
                            </h6>

                            <div class="d-flex justify-content-between mb-2">

                                <span class="text-muted-custom">
                                    Jumlah Tiket
                                </span>

                                <strong id="cart-quantity">
                                    0 tiket
                                </strong>

                            </div>

                            <div class="d-flex justify-content-between align-items-center">

                                <span class="text-muted-custom">
                                    Total Harga
                                </span>

                                <strong class="fs-5" id="cart-total"
                                        style="color:#4935a8">
                                    Rp0
                                </strong>

                            </div>

                            <div class="small text-muted-custom mt-2">
                                Maksimal 10 tiket dalam satu pesanan.
                            </div>

                        </div>

                        <div id="cart-validation"
                            class="alert alert-warning mt-3 py-2 small"
                            style="display:none">

                            Pilih minimal satu tiket untuk melanjutkan.

                        </div>

                        <button
                            type="submit"
                            class="btn btn-tiketin w-100 mt-3 py-3"
                        >
                            Lanjutkan ke Checkout
                        </button>

                        </form>

                    <?php endif; ?>

                <?php endif; ?>

                <div class="alert alert-light border small mt-3 mb-0">
                    Semua pilihan jenis tiket akan digabungkan
                    menjadi satu kode pesanan.
                </div>

            </div>

        </div>

    </div>

</div>
<?= $this->section('scripts') ?>

<?php if (session()->get('isLoggedIn') && !empty($ticketTypes)): ?>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('ticket-cart-form');

    if (!form) {
        return;
    }

    const inputs = Array.from(
        document.querySelectorAll('.ticket-quantity')
    );

    const quantityDisplay = document.getElementById('cart-quantity');
    const totalDisplay = document.getElementById('cart-total');
    const validationMessage = document.getElementById('cart-validation');

    const MAX_ORDER_QUANTITY = 10;

    function getQuantity(input) {
        return Math.max(0, parseInt(input.value, 10) || 0);
    }

    function calculateTotalQuantity() {
        return inputs.reduce(
            (total, input) => total + getQuantity(input),
            0
        );
    }

    function updateCart(changedInput = null) {

        // Batasi input yang baru diubah agar total tidak lebih dari 10.
        if (changedInput) {

            const otherQuantity = inputs
                .filter(input => input !== changedInput)
                .reduce(
                    (total, input) => total + getQuantity(input),
                    0
                );

            const available = Number(
                changedInput.dataset.available
            );

            const allowed = Math.max(
                0,
                Math.min(
                    available,
                    MAX_ORDER_QUANTITY - otherQuantity
                )
            );

            if (getQuantity(changedInput) > allowed) {
                changedInput.value = allowed;
            }
        }

        // Perbarui maksimal setiap input berdasarkan pilihan lain.
        inputs.forEach(input => {

            const otherQuantity = inputs
                .filter(item => item !== input)
                .reduce(
                    (total, item) => total + getQuantity(item),
                    0
                );

            const available = Number(input.dataset.available);

            const allowed = Math.max(
                0,
                Math.min(
                    available,
                    MAX_ORDER_QUANTITY - otherQuantity
                )
            );

            input.max = allowed;

            if (getQuantity(input) > allowed) {
                input.value = allowed;
            }
        });

        // Hitung total tiket dan total harga.
        let totalQuantity = 0;
        let totalPrice = 0;

        inputs.forEach(input => {

            const quantity = getQuantity(input);
            const price = Number(input.dataset.price);

            totalQuantity += quantity;
            totalPrice += quantity * price;

        });

        quantityDisplay.textContent = totalQuantity + ' tiket';

        totalDisplay.textContent = new Intl.NumberFormat(
            'id-ID',
            {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }
        ).format(totalPrice);

    }

    inputs.forEach(input => {
        input.addEventListener('input', function () {
            updateCart(this);
            validationMessage.style.display = 'none';
        });

        input.addEventListener('change', function () {
            updateCart(this);
        });
    });

    form.addEventListener('submit', function (event) {

        const totalQuantity = calculateTotalQuantity();

        if (totalQuantity === 0) {

            event.preventDefault();

            validationMessage.style.display = 'block';

            validationMessage.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

            return;
        }

        if (totalQuantity > MAX_ORDER_QUANTITY) {

            event.preventDefault();

            alert('Maksimal 10 tiket dalam satu pesanan.');

        }

    });

    updateCart();

});
</script>

<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->endSection() ?>
