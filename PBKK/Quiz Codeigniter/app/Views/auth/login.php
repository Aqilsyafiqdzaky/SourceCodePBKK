<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>

<h3 class="fw-bold mb-1">Selamat Datang!</h3>

<p class="text-secondary mb-4">
    Login ke akun TIKETIN kamu.
</p>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success">
        <?= esc(session()->getFlashdata('success')) ?>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger">
        <?= esc(session()->getFlashdata('error')) ?>
    </div>
<?php endif; ?>

<?php if (isset($validation) && $validation->getErrors()): ?>
    <div class="alert alert-danger">
        <?php foreach ($validation->getErrors() as $error): ?>
            <div><?= esc($error) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form action="<?= site_url('login') ?>" method="post">

    <?= csrf_field() ?>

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

    <div class="mb-4">
        <label class="form-label fw-semibold">Password</label>

        <input
            type="password"
            name="password"
            class="form-control"
            placeholder="Masukkan password"
            required
        >
    </div>

    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
        Login
    </button>

</form>

<div class="text-center mt-4">
    <span class="text-secondary">Belum punya akun?</span>
    <a href="<?= site_url('register') ?>"
       class="text-decoration-none fw-semibold">
        Daftar sekarang
    </a>
</div>

<?= $this->endSection() ?>