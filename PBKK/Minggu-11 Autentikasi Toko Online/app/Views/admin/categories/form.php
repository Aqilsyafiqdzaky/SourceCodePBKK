<div class="mb-3"><a href="<?= site_url('admin/kategori') ?>" class="text-decoration-none">← Kembali ke kategori</a></div>
<div class="row justify-content-center"><div class="col-lg-7"><div class="card p-4"><h1 class="h3 fw-bold mb-3"><?= esc($title) ?></h1><form method="post" action="<?= esc($action) ?>">
    <?= csrf_field() ?>
    <div class="mb-3"><label class="form-label">Nama kategori</label><input class="form-control" name="name" value="<?= esc(old('name', $category['name'] ?? '')) ?>" required></div>
    <div class="mb-4"><label class="form-label">Deskripsi</label><textarea class="form-control" name="description" rows="4"><?= esc(old('description', $category['description'] ?? '')) ?></textarea></div>
    <button class="btn btn-primary">Simpan kategori</button> <a href="<?= site_url('admin/kategori') ?>" class="btn btn-outline-secondary">Batal</a>
</form></div></div></div>
