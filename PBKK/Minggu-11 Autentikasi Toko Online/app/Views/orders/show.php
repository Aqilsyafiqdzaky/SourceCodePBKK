<div class="d-flex justify-content-between align-items-center mb-3 no-print"><a href="<?= site_url('pesanan') ?>" class="text-decoration-none">← Kembali ke pesanan</a><button class="btn btn-outline-secondary btn-sm" onclick="window.print()">Cetak invoice</button></div>
<div class="invoice-box">
    <div class="d-flex justify-content-between flex-wrap gap-3 mb-4"><div><div class="text-primary fw-bold">TOKOKITA.</div><h1 class="h3 fw-bold mt-2">Invoice</h1><div class="text-muted small">No. <?= esc($order['order_number']) ?></div></div><div class="text-md-end"><span class="badge badge-status text-uppercase"><?= esc(str_replace('_', ' ', $order['status'])) ?></span><div class="small text-muted mt-2">Tanggal: <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></div></div></div>
    <div class="row mb-4"><div class="col-md-6"><div class="small text-muted mb-1">Penerima</div><div class="fw-bold"><?= esc($order['recipient_name']) ?></div><div><?= esc($order['phone']) ?></div><div><?= esc($order['address']) ?>, <?= esc($order['city']) ?> <?= esc($order['postal_code']) ?></div></div><div class="col-md-6 mt-3 mt-md-0"><div class="small text-muted mb-1">Status pembayaran</div><div class="fw-bold text-capitalize"><?= esc($order['payment_status']) ?></div><?php if ($order['payment_note']): ?><div class="small text-danger mt-1">Catatan: <?= esc($order['payment_note']) ?></div><?php endif; ?></div></div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Produk</th><th>Harga</th><th>Qty</th><th class="text-end">Subtotal</th></tr></thead><tbody>
    <?php foreach ($items as $item): ?><tr><td><?= esc($item['product_name']) ?><div class="small text-muted"><?= esc($item['sku']) ?></div></td><td>Rp<?= number_format((float) $item['price'], 0, ',', '.') ?></td><td><?= (int) $item['quantity'] ?></td><td class="text-end">Rp<?= number_format((float) $item['subtotal'], 0, ',', '.') ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="row justify-content-end"><div class="col-md-5"><div class="d-flex justify-content-between py-1"><span class="text-muted">Subtotal</span><span>Rp<?= number_format((float) $order['subtotal'], 0, ',', '.') ?></span></div><div class="d-flex justify-content-between py-1"><span class="text-muted">Ongkos kirim</span><span>Rp<?= number_format((float) $order['shipping_cost'], 0, ',', '.') ?></span></div><hr><div class="d-flex justify-content-between"><strong>Total</strong><strong class="h5">Rp<?= number_format((float) $order['grand_total'], 0, ',', '.') ?></strong></div></div></div>
    <?php if ($order['tracking_number']): ?><div class="alert alert-info mt-4 mb-0"><strong>Nomor resi:</strong> <?= esc($order['tracking_number']) ?><?php if ($order['shipped_at']): ?><span class="small"> · Dikirim <?= date('d/m/Y H:i', strtotime($order['shipped_at'])) ?></span><?php endif; ?></div><?php endif; ?>
</div>
<?php if (in_array($order['status'], ['pending_payment'], true)): ?>
    <div class="card p-4 mt-4 no-print"><h2 class="h5 fw-bold">Unggah bukti pembayaran</h2><p class="text-muted small">File JPG, PNG, atau PDF; ukuran maksimal 2 MB. Untuk demo, proses pembayaran dilakukan secara manual.</p>
        <?php if ($order['payment_proof']): ?><p class="small">Bukti terakhir: <a href="<?= base_url($order['payment_proof']) ?>" target="_blank" rel="noopener">Lihat file</a></p><?php endif; ?>
        <form method="post" enctype="multipart/form-data" action="<?= site_url('pesanan/' . $order['id'] . '/bukti') ?>">
            <?= csrf_field() ?><div class="mb-3"><input class="form-control" type="file" name="payment_proof" accept=".jpg,.jpeg,.png,.pdf" required></div><button class="btn btn-primary">Kirim bukti pembayaran</button>
        </form>
    </div>
<?php elseif ($order['payment_proof']): ?>
    <div class="mt-3 small text-muted no-print">Bukti pembayaran: <a href="<?= base_url($order['payment_proof']) ?>" target="_blank" rel="noopener">Lihat file</a></div>
<?php endif; ?>
