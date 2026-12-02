<div class="row align-items-end mb-4 g-3">
    <div class="col-md-8">
        <div class="text-uppercase small fw-bold text-primary mb-2">Belanja mudah dan praktis</div>
        <h1 class="display-6 fw-bold mb-2">Temukan produk favoritmu.</h1>
        <p class="text-muted mb-0">Pilih produk, checkout, lalu pantau pesanan melalui akun member.</p>
    </div>
    <div class="col-md-4 text-md-end"><span class="badge text-bg-light border px-3 py-2"><?= count($products) ?> produk tersedia</span></div>
</div>
<?php if ($categories): ?>
    <div class="d-flex flex-wrap gap-2 mb-4">
        <span class="badge rounded-pill text-bg-primary px-3 py-2">Semua produk</span>
        <?php foreach ($categories as $category): ?><span class="badge rounded-pill text-bg-light border text-dark px-3 py-2"><?= esc($category['name']) ?></span><?php endforeach; ?>
    </div>
<?php endif; ?>
<div class="row g-3 g-lg-4">
    <?php foreach ($products as $product): ?>
        <div class="col-6 col-md-4 col-xl-3">
            <div class="card h-100 p-2">
                <a href="<?= site_url('produk/' . $product['slug']) ?>" class="text-decoration-none">
                    <div class="product-thumb">
                        <?php if ($product['image']): ?><img src="<?= base_url($product['image']) ?>" alt="<?= esc($product['name']) ?>"><?php else: ?><span class="text-muted small">Foto produk</span><?php endif; ?>
                    </div>
                </a>
                <div class="p-2 d-flex flex-column flex-grow-1">
                    <div class="small text-muted mb-1">SKU: <?= esc($product['sku']) ?></div>
                    <a class="text-decoration-none text-dark fw-semibold" href="<?= site_url('produk/' . $product['slug']) ?>"><?= esc($product['name']) ?></a>
                    <div class="price mt-2">Rp<?= number_format((float) $product['price'], 0, ',', '.') ?></div>
                    <div class="small text-muted mb-3">Stok: <?= (int) $product['stock'] ?></div>
                    <a class="btn btn-outline-primary btn-sm mt-auto" href="<?= site_url('produk/' . $product['slug']) ?>">Lihat produk</a>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
    <?php if (!$products): ?><div class="col-12"><div class="card p-5 text-center text-muted">Belum ada produk yang ditampilkan.</div></div><?php endif; ?>
</div>
