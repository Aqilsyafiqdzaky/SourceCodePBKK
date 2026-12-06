<div class="mb-4"><h1 class="h2 fw-bold mb-1">Checkout</h1><p class="text-muted mb-0">Lengkapi alamat penerima untuk membuat pesanan.</p></div>
<div class="row g-4"><div class="col-lg-7">
    <div class="card p-4">
        <h2 class="h5 fw-bold mb-3">Informasi pengiriman</h2>
        <form method="post" action="<?= site_url('checkout') ?>">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Nama penerima</label><input class="form-control" name="recipient_name" value="<?= esc(old('recipient_name', session()->get('name'))) ?>" required></div>
            <div class="mb-3"><label class="form-label">Nomor telepon</label><input class="form-control" name="phone" value="<?= esc(old('phone')) ?>" required></div>
            <div class="mb-3"><label class="form-label">Alamat lengkap</label><textarea class="form-control" name="address" rows="3" required><?= esc(old('address')) ?></textarea></div>
            <div class="row"><div class="col-md-8 mb-3"><label class="form-label">Kota/Kabupaten</label><input class="form-control" name="city" value="<?= esc(old('city')) ?>" required></div><div class="col-md-4 mb-3"><label class="form-label">Kode pos</label><input class="form-control" name="postal_code" value="<?= esc(old('postal_code')) ?>" required></div></div>
            <div class="mb-3"><label class="form-label">Catatan (opsional)</label><textarea class="form-control" name="note" rows="2"><?= esc(old('note')) ?></textarea></div>
            <button class="btn btn-primary w-100">Buat pesanan</button>
        </form>
    </div>
</div><div class="col-lg-5">
    <div class="card p-4"><h2 class="h5 fw-bold mb-3">Ringkasan pesanan</h2>
        <?php foreach ($items as $item): ?><div class="d-flex justify-content-between gap-3 mb-3"><div><div class="fw-semibold"><?= esc($item['product']['name']) ?></div><div class="small text-muted"><?= (int) $item['quantity'] ?> × Rp<?= number_format((float) $item['product']['price'], 0, ',', '.') ?></div></div><div class="fw-semibold text-nowrap">Rp<?= number_format($item['subtotal'], 0, ',', '.') ?></div></div><?php endforeach; ?>
        <hr><div class="d-flex justify-content-between"><span class="text-muted">Subtotal</span><strong>Rp<?= number_format($subtotal, 0, ',', '.') ?></strong></div><div class="d-flex justify-content-between mt-2"><span class="text-muted">Ongkos kirim</span><strong>Gratis</strong></div><hr><div class="d-flex justify-content-between"><span class="fw-bold">Total</span><span class="h5 fw-bold">Rp<?= number_format($subtotal, 0, ',', '.') ?></span></div>
    </div>
</div></div>
