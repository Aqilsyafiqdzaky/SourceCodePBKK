<div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
    <div><div class="small fw-bold text-primary">ADMINISTRASI AKUN</div><h1 class="h2 fw-bold mb-1">Manajemen Pengguna</h1><p class="text-muted mb-0">Lihat status akun dan aktifkan atau nonaktifkan pengguna.</p></div>
    <span class="badge text-bg-secondary"><?= count($users) ?> pengguna ditampilkan</span>
</div>
<div class="card p-3 p-lg-4">
    <form method="get" action="<?= site_url('admin/pengguna') ?>" class="row g-2 align-items-end mb-3">
        <div class="col-sm-5 col-md-4"><label class="form-label">Filter role</label><select name="role" class="form-select"><option value="">Semua role</option><?php foreach (['customer', 'admin', 'gudang'] as $role): ?><option value="<?= esc($role) ?>" <?= $selectedRole === $role ? 'selected' : '' ?>><?= esc(ucfirst($role)) ?></option><?php endforeach; ?></select></div>
        <div class="col-auto"><button class="btn btn-primary">Terapkan</button><a href="<?= site_url('admin/pengguna') ?>" class="btn btn-outline-secondary">Reset</a></div>
    </form>
    <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Pengguna</th><th>Kontak</th><th>Role</th><th>Status</th><th>Login terakhir</th><th class="text-end">Aksi</th></tr></thead><tbody>
        <?php foreach ($users as $account): ?>
            <tr>
                <td><div class="fw-semibold"><?= esc($account['name']) ?></div><div class="small text-muted">ID #<?= esc($account['id']) ?></div></td>
                <td><div><?= esc($account['email']) ?></div><div class="small text-muted"><?= esc($account['phone'] ?? '-') ?></div></td>
                <td><span class="badge text-bg-light text-dark text-uppercase"><?= esc($account['role']) ?></span></td>
                <td><?php if ((int) $account['is_active'] === 1): ?><span class="badge text-bg-success">Aktif</span><?php else: ?><span class="badge text-bg-danger">Nonaktif</span><?php endif; ?></td>
                <td class="small"><?= ! empty($account['last_login_at']) ? esc(date('d/m/Y H:i', strtotime($account['last_login_at']))) : '-' ?></td>
                <td class="text-end">
                    <?php if ((int) $account['id'] === (int) session()->get('user_id')): ?>
                        <span class="small text-muted">Akun sendiri</span>
                    <?php else: ?>
                        <form method="post" action="<?= site_url('admin/pengguna/' . $account['id'] . '/status') ?>" class="d-inline" onsubmit="return confirm('Ubah status akun pengguna ini?')">
                            <?= csrf_field() ?>
                            <?php if ((int) $account['is_active'] === 1): ?><button class="btn btn-sm btn-outline-danger">Nonaktifkan</button><?php else: ?><button class="btn btn-sm btn-outline-success">Aktifkan</button><?php endif; ?>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (count($users) === 0): ?><tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pengguna untuk filter ini.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
