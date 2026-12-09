<div class="mb-4"><div class="small fw-bold text-primary">KONFIGURASI TOKO</div><h1 class="h2 fw-bold mb-1">Pengaturan Toko</h1><p class="text-muted mb-0">Atur biaya pengiriman, rekening pembayaran, dan informasi kontak yang ditampilkan kepada customer.</p></div>
<div class="row g-4"><div class="col-lg-8"><div class="card p-4"><form method="post" action="<?= site_url('admin/pengaturan') ?>">
    <?= csrf_field() ?>
    <h2 class="h5 fw-bold">Pengiriman</h2>
    <div class="row g-3 mb-4">
        <div class="col-md-6"><label class="form-label">Ongkos kirim tetap (Rp)</label><input class="form-control" type="number" min="0" step="1" name="shipping_fee" value="<?= esc(old('shipping_fee', $settings['shipping_fee'])) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Gratis ongkir mulai subtotal (Rp)</label><input class="form-control" type="number" min="0" step="1" name="free_shipping_threshold" value="<?= esc(old('free_shipping_threshold', $settings['free_shipping_threshold'])) ?>"><div class="form-text">Isi 0 jika tidak menggunakan gratis ongkir.</div></div>
    </div>
    <hr>
    <h2 class="h5 fw-bold mt-3">Rekening pembayaran</h2>
    <p class="small text-muted">Satu rekening per baris dengan format <code>Bank | Nomor rekening | Nama pemilik</code>.</p>
    <div class="mb-4"><textarea class="form-control" name="payment_accounts" rows="4" placeholder="BCA | 1234567890 | Nama Pemilik"><?= esc(old('payment_accounts', $settings['payment_accounts'])) ?></textarea></div>
    <div class="mb-4"><label class="form-label">Instruksi pembayaran</label><textarea class="form-control" name="payment_instructions" rows="3"><?= esc(old('payment_instructions', $settings['payment_instructions'])) ?></textarea></div>
    <hr>
    <h2 class="h5 fw-bold mt-3">Kontak toko</h2>
    <div class="row g-3 mb-4"><div class="col-md-6"><label class="form-label">Email toko</label><input class="form-control" type="email" name="store_email" value="<?= esc(old('store_email', $settings['store_email'])) ?>"></div><div class="col-md-6"><label class="form-label">WhatsApp</label><input class="form-control" name="store_whatsapp" value="<?= esc(old('store_whatsapp', $settings['store_whatsapp'])) ?>"></div></div>
    <button class="btn btn-primary">Simpan pengaturan</button>
</form></div></div>
<div class="col-lg-4"><div class="card p-4"><h2 class="h5 fw-bold">Status checkout</h2><?php if ($checkoutReady): ?><div class="alert alert-success mb-2">Checkout aktif. Rekening pembayaran sudah tersedia.</div><?php else: ?><div class="alert alert-warning mb-2">Checkout ditutup. Tambahkan minimal satu rekening pembayaran untuk mengaktifkan checkout.</div><?php endif; ?><p class="small text-muted mb-0">Customer tidak dapat membuat pesanan baru jika toko belum memiliki rekening tujuan pembayaran.</p></div></div></div>
