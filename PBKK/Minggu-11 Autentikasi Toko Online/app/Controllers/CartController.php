<?php

namespace App\Controllers;

use App\Models\ProductModel;

class CartController extends BaseController
{
    public function index()
    {
        return $this->render('cart/index', [
            'title' => 'Keranjang Belanja',
            'items' => $this->cartItems(),
        ]);
    }

    public function add(int $productId)
    {
        $product = model(ProductModel::class)->where('is_active', 1)->find($productId);
        if (!$product || (int) $product['stock'] < 1) {
            return redirect()->back()->with('error', 'Produk tidak tersedia atau stok habis.');
        }

        $cart = session()->get('cart') ?? [];
        $qty = max(1, (int) ($cart[$productId] ?? 0)) + max(1, (int) $this->request->getPost('quantity'));
        $cart[$productId] = min($qty, (int) $product['stock']);
        session()->set('cart', $cart);

        return redirect()->to(site_url('keranjang'))->with('success', 'Produk ditambahkan ke keranjang.');
    }

    public function update()
    {
        $cart = session()->get('cart') ?? [];
        $quantities = $this->request->getPost('quantities') ?? [];
        $products = model(ProductModel::class);

        foreach ($cart as $id => $oldQty) {
            $qty = (int) ($quantities[$id] ?? $oldQty);
            $product = $products->find((int) $id);
            if (!$product || (int) $product['is_active'] !== 1 || $qty < 1) {
                unset($cart[$id]);
                continue;
            }
            $cart[$id] = min($qty, (int) $product['stock']);
            if ($cart[$id] < 1) {
                unset($cart[$id]);
            }
        }

        session()->set('cart', $cart);
        return redirect()->to(site_url('keranjang'))->with('success', 'Keranjang berhasil diperbarui.');
    }

    public function remove(int $productId)
    {
        $cart = session()->get('cart') ?? [];
        unset($cart[$productId]);
        session()->set('cart', $cart);
        return redirect()->to(site_url('keranjang'))->with('success', 'Produk dihapus dari keranjang.');
    }

    private function cartItems(): array
    {
        $cart = session()->get('cart') ?? [];
        $products = model(ProductModel::class);
        $items = [];

        foreach ($cart as $id => $qty) {
            $product = $products->where('is_active', 1)->find((int) $id);
            if (!$product || (int) $product['stock'] < 1) {
                continue;
            }
            $quantity = min((int) $qty, (int) $product['stock']);
            $items[] = [
                'product' => $product,
                'quantity' => $quantity,
                'subtotal' => (float) $product['price'] * $quantity,
            ];
        }
        return $items;
    }
}
