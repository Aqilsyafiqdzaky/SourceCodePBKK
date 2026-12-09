<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Models\StoreSettingModel;

class StoreController extends BaseController
{
    public function index()
    {
        $products = model(ProductModel::class)->select('products.*')
            ->join('categories c', 'c.id = products.category_id', 'left')
            ->where('products.is_active', 1)
            ->groupStart()
                ->where('products.category_id', null)
                ->orWhere('c.is_active', 1)
            ->groupEnd()
            ->orderBy('products.created_at', 'DESC')
            ->findAll();

        $featured = model(ProductModel::class)->select('products.*')
            ->join('categories c', 'c.id = products.category_id', 'left')
            ->where('products.is_active', 1)
            ->where('products.is_featured', 1)
            ->groupStart()
                ->where('products.category_id', null)
                ->orWhere('c.is_active', 1)
            ->groupEnd()
            ->orderBy('products.updated_at', 'DESC')
            ->findAll(8);

        $categories = model(CategoryModel::class)->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        return $this->render('store/index', [
            'title' => 'Katalog Produk',
            'products' => $products,
            'featuredProducts' => $featured,
            'categories' => $categories,
        ]);
    }


    public function contact()
    {
        $settings = model(StoreSettingModel::class);
        return $this->render('store/contact', [
            'title' => 'Kontak dan Informasi Toko',
            'settings' => $settings->allSettings(),
            'paymentAccounts' => $settings->paymentAccounts(),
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
            if (!$category || (int) $category['is_active'] !== 1) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Produk tidak tersedia karena kategorinya nonaktif.');
            }
        }

        return $this->render('store/detail', [
            'title' => $product['name'],
            'product' => $product,
            'category' => $category,
        ]);
    }
}
