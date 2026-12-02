<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>

<h3 class="fw-bold mb-1">Buat Akun</h3>

<p class="text-secondary mb-4">
    Daftar untuk mulai memesan tiket acara.
</p>

<?php if (isset($validation) && $validation->getErrors()): ?>
    <div class="alert alert-danger">
        <?php foreach ($validation->getErrors() as $error): ?>
            <div><?= esc($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form action="<?= site_url('register') ?>" method="post">

    <?= csrf_field() ?>

    <div class="mb-3">
        <label class="form-label fw-semibold">Nama Lengkap</label>

        <input
            type="text"
            name="name"
            class="form-control"
            placeholder="Nama lengkap"
            value="<?= esc(old('name')) ?>"
            required
        >
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Email</label>

        <input
            type="email"
            name="email"
            class="form-control"
            placeholder="nama@email.com"
            value="<?= esc(old('email')) ?>"
            required
        >
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Nomor Telepon</label>

        <input
            type="tel"
            name="phone"
            class="form-control"
            placeholder="08xxxxxxxxxx"
            value="<?= esc(old('phone')) ?>"
        >
    </div>

    <div class="mb-3">
        <label class="form-label fw-semibold">Password</label>

        <input
            type="password"
            name="password"
            class="form-control"
            placeholder="Minimal 8 karakter"
            required
        >
    </div>

    <div class="mb-4">
        <label class="form-label fw-semibold">Konfirmasi Password</label>

        <input
            type="password"
            name="password_confirm"
            class="form-control"
            placeholder="Ulangi password"
            required
        >
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
        Daftar Sekarang
    </button>

</form>

<div class="text-center mt-4">
    <span class="text-secondary">Sudah punya akun?</span>
    <a href="<?= site_url('login') ?>"
       class="text-decoration-none fw-semibold">
        Login
    </a>
</div>

<?= $this->endSection() ?>