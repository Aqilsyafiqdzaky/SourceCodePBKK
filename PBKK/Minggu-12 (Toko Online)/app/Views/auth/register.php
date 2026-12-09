<?php $oldRegister = session()->getFlashdata('old_register') ?? []; ?>
<div class="row justify-content-center"><div class="col-md-7 col-lg-6">
    <div class="card p-4 p-lg-5">
        <div class="small text-primary fw-bold mb-2">MEMBER BARU</div>
        <h1 class="h3 fw-bold">Buat akun customer</h1><p class="text-muted">Akun yang didaftarkan melalui halaman ini otomatis memiliki role customer.</p>
        <form method="post" action="<?= site_url('register') ?>">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label">Nama lengkap</label><input type="text" name="name" class="form-control" minlength="3" maxlength="120" value="<?= esc($oldRegister['name'] ?? '') ?>" required autocomplete="name"></div>
            <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" maxlength="190" value="<?= esc($oldRegister['email'] ?? '') ?>" required autocomplete="email"></div>
            <div class="mb-3"><label class="form-label">Nomor HP (opsional)</label><input type="text" name="phone" class="form-control" value="<?= esc($oldRegister['phone'] ?? '') ?>" placeholder="08xxxxxxxxxx atau +628xxxxxxxxxx" autocomplete="tel"></div>
            <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" minlength="8" maxlength="72" required autocomplete="new-password"><div class="form-text">Minimal 8 karakter, mengandung huruf dan angka.</div></div><div class="col-md-6 mb-3"><label class="form-label">Ulangi password</label><input type="password" name="password_confirm" class="form-control" minlength="8" maxlength="72" required autocomplete="new-password"></div></div>
            <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="agree" value="1" id="agree" <?= ! empty($oldRegister['agree']) ? 'checked' : '' ?> required><label class="form-check-label" for="agree">Saya menyetujui ketentuan pendaftaran dan penggunaan akun.</label></div>
            <button class="btn btn-primary w-100">Daftar</button>
        </form>
        <div class="text-muted small mt-3">Sudah punya akun? <a href="<?= site_url('login') ?>">Login</a>.</div>
    </div>
</div></div>
