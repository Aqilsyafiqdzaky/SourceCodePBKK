<div class="mb-4"><h1 class="h2 fw-bold mb-1">Pesanan saya</h1><p class="text-muted mb-0">Riwayat transaksi dan status pesanan akunmu.</p></div>
<div class="card p-3 p-lg-4"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>No. Pesanan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Pembayaran</th><th></th></tr></thead><tbody>
<?php foreach ($orders as $order): ?>
<tr><td class="fw-semibold"><?= esc($order['order_number']) ?></td><td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td><td>Rp<?= number_format((float) $order['grand_total'], 0, ',', '.') ?></td><td><span class="badge badge-status"><?= esc(str_replace('_', ' ', $order['status'])) ?></span></td><td><?= esc($order['payment_status']) ?></td><td><a class="btn btn-sm btn-outline-primary" href="<?= site_url('pesanan/' . $order['id']) ?>">Detail</a></td></tr>
<?php endforeach; ?>
<?php if (!$orders): ?><tr><td colspan="6" class="text-center text-muted py-5">Belum ada pesanan.</td></tr><?php endif; ?>
</tbody></table></div></div>
