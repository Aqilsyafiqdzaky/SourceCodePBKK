<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\ProductModel;

class ProductsController extends BaseController
{
    public function index()
    {
        $products = db_connect()->table('products p')
            ->select('p.*, c.name AS category_name')
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->orderBy('p.created_at', 'DESC')->get()->getResultArray();

        return $this->render('admin/products/index', ['title' => 'Kelola Produk', 'products' => $products]);
    }

    public function create()
    {
        return $this->render('admin/products/form', [
            'title' => 'Tambah Produk', 'product' => null,
            'categories' => model(CategoryModel::class)->where('is_active', 1)->orderBy('name')->findAll(),
            'action' => site_url('admin/produk'),
        ]);
    }

    public function store()
    {
        $rules = [
            'name' => 'required|min_length[2]|max_length[180]',
            'sku' => 'required|max_length[80]|is_unique[products.sku]',
            'category_id' => 'permit_empty|integer',
            'price' => 'required|decimal|greater_than_equal_to[0]',
            'stock' => 'required|integer|greater_than_equal_to[0]',
            'description' => 'permit_empty',
            'image' => 'permit_empty|max_size[image,2048]|is_image[image]|mime_in[image,image/jpg,image/jpeg,image/png,image/webp]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        $productModel = model(ProductModel::class);
        $productModel->insert([
            'category_id' => $this->request->getPost('category_id') ?: null,
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
            'sku' => strtoupper(trim((string) $this->request->getPost('sku'))),
            'description' => trim((string) $this->request->getPost('description')),
            'price' => (float) $this->request->getPost('price'),
            'stock' => (int) $this->request->getPost('stock'),
            'image' => $this->saveImage(),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
            'is_featured' => $this->request->getPost('is_featured') ? 1 : 0,
        ]);

        return redirect()->to(site_url('admin/produk'))->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $product = model(ProductModel::class)->find($id);
        if (!$product) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }
        return $this->render('admin/products/form', [
            'title' => 'Edit Produk', 'product' => $product,
            'categories' => model(CategoryModel::class)->orderBy('name')->findAll(),
            'action' => site_url('admin/produk/' . $id),
        ]);
    }

    public function update(int $id)
    {
        $product = model(ProductModel::class)->find($id);
        if (!$product) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }

        $rules = [
            'name' => 'required|min_length[2]|max_length[180]',
            'sku' => 'required|max_length[80]|is_unique[products.sku,id,' . $id . ']',
            'category_id' => 'permit_empty|integer',
            'price' => 'required|decimal|greater_than_equal_to[0]',
            'stock' => 'required|integer|greater_than_equal_to[0]',
            'description' => 'permit_empty',
            'image' => 'permit_empty|max_size[image,2048]|is_image[image]|mime_in[image,image/jpg,image/jpeg,image/png,image/webp]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        $data = [
            'category_id' => $this->request->getPost('category_id') ?: null,
            'name' => $name,
            'slug' => $this->uniqueSlug($name, $id),
            'sku' => strtoupper(trim((string) $this->request->getPost('sku'))),
            'description' => trim((string) $this->request->getPost('description')),
            'price' => (float) $this->request->getPost('price'),
            'stock' => (int) $this->request->getPost('stock'),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
            'is_featured' => $this->request->getPost('is_featured') ? 1 : 0,
        ];
        $image = $this->saveImage();
        if ($image) {
            $data['image'] = $image;
        }
        model(ProductModel::class)->update($id, $data);

        return redirect()->to(site_url('admin/produk'))->with('success', 'Produk berhasil diperbarui.');
    }

    public function delete(int $id)
    {
        model(ProductModel::class)->delete($id);
        return redirect()->to(site_url('admin/produk'))->with('success', 'Produk berhasil dihapus.');
    }

    private function saveImage(): ?string
    {
        $file = $this->request->getFile('image');
        if (!$file || !$file->isValid() || $file->hasMoved()) {
            return null;
        }
        $directory = FCPATH . 'uploads/products';
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
        $name = $file->getRandomName();
        $file->move($directory, $name);
        return 'uploads/products/' . $name;
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = $this->slugify($name);
        $slug = $base;
        $counter = 1;
        $model = model(ProductModel::class);
        while ($model->where('slug', $slug)->where('id !=', $ignoreId ?? 0)->first()) {
            $slug = $base . '-' . $counter++;
        }
        return $slug;
    }
}
