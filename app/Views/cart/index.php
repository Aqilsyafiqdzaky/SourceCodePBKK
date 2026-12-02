<div class="d-flex justify-content-between align-items-center mb-4"><div><h1 class="h2 fw-bold mb-1">Keranjang belanja</h1><p class="text-muted mb-0">Periksa produk dan jumlah sebelum checkout.</p></div><a href="<?= site_url('/') ?>" class="btn btn-outline-secondary">Lanjut belanja</a></div>
<?php if (!$items): ?>
    <div class="card p-5 text-center"><div class="h5">Keranjang masih kosong</div><p class="text-muted">Tambahkan produk dari katalog untuk memulai pesanan.</p><a class="btn btn-primary mx-auto" href="<?= site_url('/') ?>">Lihat katalog</a></div>
<?php else: ?>
    <div class="card p-3 p-lg-4">
        <form method="post" action="<?= site_url('keranjang/perbarui') ?>">
            <?= csrf_field() ?>
            <div class="table-responsive"><table class="table"><thead><tr><th>Produk</th><th>Harga</th><th style="width:130px">Jumlah</th><th>Subtotal</th><th></th></tr></thead><tbody>
            <?php $total = 0; foreach ($items as $item): $total += $item['subtotal']; ?>
                <tr><td><div class="fw-semibold"><?= esc($item['product']['name']) ?></div><div class="small text-muted"><?= esc($item['product']['sku']) ?></div></td><td>Rp<?= number_format((float) $item['product']['price'], 0, ',', '.') ?></td><td><input class="form-control form-control-sm" type="number" min="1" max="<?= (int) $item['product']['stock'] ?>" name="quantities[<?= (int) $item['product']['id'] ?>]" value="<?= (int) $item['quantity'] ?>"></td><td class="fw-semibold">Rp<?= number_format($item['subtotal'], 0, ',', '.') ?></td><td><button class="btn btn-sm btn-outline-danger" type="submit" formaction="<?= site_url('keranjang/hapus/' . $item['product']['id']) ?>" formmethod="post" formnovalidate onclick="return confirm('Hapus produk ini?')">Hapus</button></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mt-3"><button class="btn btn-outline-secondary btn-sm">Perbarui keranjang</button><div class="text-end"><div class="text-muted small">Total sementara</div><div class="h4 fw-bold">Rp<?= number_format($total, 0, ',', '.') ?></div><a class="btn btn-primary" href="<?= site_url('checkout') ?>">Lanjut checkout</a></div></div>
        </form>
    </div>
<?php endif; ?>
