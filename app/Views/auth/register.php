<div class="row justify-content-center"><div class="col-md-7 col-lg-6">
    <div class="card p-4 p-lg-5">
        <div class="small text-primary fw-bold mb-2">MEMBER BARU</div>
        <h1 class="h3 fw-bold">Buat akun customer</h1><p class="text-muted">Akun yang didaftarkan melalui halaman ini otomatis memiliki role customer.</p>
        <form method="post" action="<?= site_url('register') ?>">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Nama lengkap</label><input type="text" name="name" class="form-control" value="<?= esc(old('name')) ?>" required></div>
            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= esc(old('email')) ?>" required></div>
            <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" minlength="8" required></div><div class="col-md-6 mb-3"><label class="form-label">Ulangi password</label><input type="password" name="password_confirm" class="form-control" minlength="8" required></div></div>
            <button class="btn btn-primary w-100">Daftar</button>
        </form>
        <div class="text-muted small mt-3">Sudah punya akun? <a href="<?= site_url('login') ?>">Login</a>.</div>
    </div>
</div></div>
