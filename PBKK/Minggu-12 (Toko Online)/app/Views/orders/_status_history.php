<?php
$statusLabels = [
    'pending_payment' => 'Menunggu Pembayaran',
    'waiting_verification' => 'Menunggu Verifikasi',
    'processing' => 'Diproses',
    'shipped' => 'Dikirim',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan',
];
?>
<div class="card p-3 p-lg-4 mt-4"><h2 class="h5 fw-bold mb-3">Riwayat status pesanan</h2>
<?php if (empty($statusHistory)): ?><p class="text-muted mb-0">Belum ada catatan riwayat status.</p><?php else: ?><div class="list-group list-group-flush"><?php foreach ($statusHistory as $entry): ?><div class="list-group-item px-0"><div class="d-flex justify-content-between align-items-start flex-wrap gap-2"><div><div class="fw-semibold"><?php if ($entry['from_status']): ?><?= esc($statusLabels[$entry['from_status']] ?? $entry['from_status']) ?> → <?php else: ?>Pesanan dibuat → <?php endif; ?><?= esc($statusLabels[$entry['to_status']] ?? $entry['to_status']) ?></div><div class="small text-muted"><?= esc($entry['actor_name'] ?: 'Sistem') ?><?= $entry['actor_role'] ? ' · ' . esc(ucfirst($entry['actor_role'])) : '' ?></div><?php if ($entry['note']): ?><div class="small mt-1"><?= esc($entry['note']) ?></div><?php endif; ?></div><time class="small text-muted text-nowrap"><?= date('d/m/Y H:i', strtotime($entry['created_at'])) ?></time></div></div><?php endforeach; ?></div><?php endif; ?></div>
