<div class="mb-3"><a href="<?= site_url('/') ?>" class="text-decoration-none">← Kembali ke katalog</a></div>
<div class="row g-4">
    <div class="col-md-5">
        <div class="card p-3">
            <div class="product-thumb" style="height:360px">
                <?php if ($product['image']): ?><img src="<?= base_url($product['image']) ?>" alt="<?= esc($product['name']) ?>"><?php else: ?><span class="text-muted">Foto produk</span><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="small text-primary fw-bold mb-2"><?= esc($category['name'] ?? 'Produk') ?></div>
        <h1 class="fw-bold mb-2"><?= esc($product['name']) ?></h1>
        <div class="text-muted small mb-3">SKU: <?= esc($product['sku']) ?> · Stok tersedia: <?= (int) $product['stock'] ?></div>
        <div class="display-6 price mb-4">Rp<?= number_format((float) $product['price'], 0, ',', '.') ?></div>
        <p class="text-muted" style="white-space:pre-line"><?= esc($product['description'] ?: 'Belum ada deskripsi produk.') ?></p>
        <?php if (session()->get('role') === 'customer'): ?>
            <form method="post" action="<?= site_url('keranjang/tambah/' . $product['id']) ?>" class="d-flex gap-2 mt-4" style="max-width:360px">
                <?= csrf_field() ?>
                <input class="form-control" type="number" name="quantity" value="1" min="1" max="<?= (int) $product['stock'] ?>" style="max-width:100px" <?= $product['stock'] < 1 ? 'disabled' : '' ?>>
                <button class="btn btn-primary flex-grow-1" <?= $product['stock'] < 1 ? 'disabled' : '' ?>>Tambah ke keranjang</button>
            </form>
        <?php elseif (!session()->get('user_id')): ?>
            <a class="btn btn-primary mt-3" href="<?= site_url('login') ?>">Login untuk membeli</a>
        <?php else: ?>
            <div class="alert alert-info mt-3">Akun admin/gudang hanya dapat mengakses panel operasional.</div>
        <?php endif; ?>
    </div>
</div>
