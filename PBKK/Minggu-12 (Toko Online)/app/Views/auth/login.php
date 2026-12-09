<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
    <div class="card p-4 p-lg-5">
        <div class="small text-primary fw-bold mb-2">AKUN TOKOKITA</div>
        <h1 class="h3 fw-bold">Login</h1><p class="text-muted">Masuk untuk mengelola atau memantau aktivitas toko.</p>
        <form method="post" action="<?= site_url('login') ?>">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= esc(session()->getFlashdata('old_login_email') ?? '') ?>" required autofocus autocomplete="username"></div>
            <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required autocomplete="current-password"></div>
            <button class="btn btn-primary w-100">Login</button>
        </form>
        <div class="text-muted small mt-3">Belum punya akun? <a href="<?= site_url('register') ?>">Daftar sebagai customer</a>.</div>
    </div>
</div></div>
