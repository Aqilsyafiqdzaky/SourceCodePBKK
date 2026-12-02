<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;

class StoreController extends BaseController
{
    public function index()
    {
        $products = model(ProductModel::class)
            ->where('is_active', 1)
            ->orderBy('created_at', 'DESC')
            ->findAll();

        $categories = model(CategoryModel::class)->orderBy('name', 'ASC')->findAll();

        return $this->render('store/index', [
            'title' => 'Katalog Produk',
            'products' => $products,
            'categories' => $categories,
        ]);
    }

    public function detail(string $slug)
    {
        $product = model(ProductModel::class)->where('slug', $slug)->where('is_active', 1)->first();
        if (!$product) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Produk tidak ditemukan.');
        }

        $category = null;
        if ($product['category_id']) {
            $category = model(CategoryModel::class)->find($product['category_id']);
        }

        return $this->render('store/detail', [
            'title' => $product['name'],
            'product' => $product,
            'category' => $category,
        ]);
    }
}
