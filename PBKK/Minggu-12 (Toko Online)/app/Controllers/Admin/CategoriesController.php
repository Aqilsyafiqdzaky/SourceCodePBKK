<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;

class CategoriesController extends BaseController
{
    public function index()
    {
        $categories = model(CategoryModel::class)->orderBy('name', 'ASC')->findAll();
        return $this->render('admin/categories/index', ['title' => 'Kelola Kategori', 'categories' => $categories]);
    }

    public function create()
    {
        return $this->render('admin/categories/form', [
            'title' => 'Tambah Kategori', 'category' => null,
            'action' => site_url('admin/kategori'),
        ]);
    }

    public function store()
    {
        $rules = ['name' => 'required|min_length[2]|max_length[120]', 'description' => 'permit_empty'];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $name = trim((string) $this->request->getPost('name'));
        model(CategoryModel::class)->insert([
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
            'description' => trim((string) $this->request->getPost('description')),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        return redirect()->to(site_url('admin/kategori'))->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $category = model(CategoryModel::class)->find($id);
        if (!$category) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }
        return $this->render('admin/categories/form', [
            'title' => 'Edit Kategori', 'category' => $category,
            'action' => site_url('admin/kategori/' . $id),
        ]);
    }

    public function update(int $id)
    {
        $category = model(CategoryModel::class)->find($id);
        if (!$category) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kategori tidak ditemukan.');
        }
        $rules = ['name' => 'required|min_length[2]|max_length[120]', 'description' => 'permit_empty'];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $name = trim((string) $this->request->getPost('name'));
        model(CategoryModel::class)->update($id, [
            'name' => $name,
            'slug' => $this->uniqueSlug($name, $id),
            'description' => trim((string) $this->request->getPost('description')),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ]);
        return redirect()->to(site_url('admin/kategori'))->with('success', 'Kategori berhasil diperbarui. Produk dalam kategori nonaktif tidak akan ditampilkan di toko.');
    }

    public function delete(int $id)
    {
        db_connect()->table('products')->where('category_id', $id)->update(['category_id' => null]);
        model(CategoryModel::class)->delete($id);
        return redirect()->to(site_url('admin/kategori'))->with('success', 'Kategori berhasil dihapus.');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = $this->slugify($name);
        $slug = $base;
        $counter = 1;
        $model = model(CategoryModel::class);
        while ($model->where('slug', $slug)->where('id !=', $ignoreId ?? 0)->first()) {
            $slug = $base . '-' . $counter++;
        }
        return $slug;
    }
}
