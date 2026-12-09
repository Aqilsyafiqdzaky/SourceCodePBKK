<div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-4">
    <div><div class="small fw-bold text-primary">AKUN SAYA</div><h1 class="h2 fw-bold mb-1">Profil Pengguna</h1><p class="text-muted mb-0">Kelola informasi akun dan keamanan password.</p></div>
    <span class="badge text-bg-primary text-uppercase"><?= esc($user['role']) ?></span>
</div>
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card p-4">
            <h2 class="h5 fw-bold mb-3">Informasi profil</h2>
            <form method="post" action="<?= site_url('profil') ?>">
                <?= csrf_field() ?>
                <div class="mb-3"><label class="form-label">Nama lengkap</label><input type="text" name="name" class="form-control" minlength="3" maxlength="120" value="<?= esc(old('name', $user['name'])) ?>" required></div>
                <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" maxlength="190" value="<?= esc(old('email', $user['email'])) ?>" required></div>
                <div class="mb-3"><label class="form-label">Nomor HP</label><input type="text" name="phone" class="form-control" value="<?= esc(old('phone', $user['phone'] ?? '')) ?>" placeholder="08xxxxxxxxxx atau +628xxxxxxxxxx"><div class="form-text">Nomor HP bersifat opsional.</div></div>
                <button class="btn btn-primary">Simpan perubahan</button>
            </form>
        </div>
        <div class="card p-4 mt-4" id="password">
            <h2 class="h5 fw-bold mb-3">Ganti password</h2>
            <form method="post" action="<?= site_url('profil/password') ?>">
                <?= csrf_field() ?>
                <div class="mb-3"><label class="form-label">Password saat ini</label><input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div>
                <div class="mb-3"><label class="form-label">Password baru</label><input type="password" name="new_password" class="form-control" minlength="8" maxlength="72" required autocomplete="new-password"><div class="form-text">Minimal 8 karakter dan mengandung huruf serta angka.</div></div>
                <div class="mb-3"><label class="form-label">Konfirmasi password baru</label><input type="password" name="new_confirm" class="form-control" minlength="8" maxlength="72" required autocomplete="new-password"></div>
                <button class="btn btn-outline-primary">Ubah password</button>
            </form>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card p-4">
            <h2 class="h5 fw-bold mb-3">Ringkasan akun</h2>
            <dl class="row mb-0">
                <dt class="col-5 text-muted">ID Pengguna</dt><dd class="col-7">#<?= esc($user['id']) ?></dd>
                <dt class="col-5 text-muted">Role</dt><dd class="col-7 text-capitalize"><?= esc($user['role']) ?></dd>
                <dt class="col-5 text-muted">Status</dt><dd class="col-7"><span class="badge text-bg-success">Aktif</span></dd>
                <dt class="col-5 text-muted">Terdaftar</dt><dd class="col-7"><?= esc(date('d/m/Y', strtotime($user['created_at']))) ?></dd>
                <dt class="col-5 text-muted">Login terakhir</dt><dd class="col-7"><?= ! empty($user['last_login_at']) ? esc(date('d/m/Y H:i', strtotime($user['last_login_at']))) : 'Belum tersedia' ?></dd>
            </dl>
        </div>
    </div>
</div>
