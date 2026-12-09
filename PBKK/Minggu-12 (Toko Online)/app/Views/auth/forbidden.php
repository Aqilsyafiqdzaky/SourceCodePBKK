<div class="row justify-content-center py-4">
    <div class="col-md-8 col-lg-6">
        <div class="card p-4 p-lg-5 text-center">
            <div class="display-4 fw-bold text-danger mb-2">403</div>
            <div class="small fw-bold text-uppercase text-danger mb-2">Akses Ditolak</div>
            <h1 class="h3 fw-bold">Kamu tidak memiliki izin untuk membuka halaman ini.</h1>
            <p class="text-muted mb-3">Role akunmu adalah <strong><?= esc($currentRole) ?></strong>. Halaman ini hanya tersedia untuk role: <strong><?= esc(implode(', ', $allowedRoles)) ?></strong>.</p>
            <div><a href="<?= site_url() ?>" class="btn btn-primary">Kembali ke halaman utama</a></div>
        </div>
    </div>
</div>
