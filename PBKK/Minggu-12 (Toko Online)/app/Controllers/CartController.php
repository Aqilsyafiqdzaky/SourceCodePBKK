<?php

namespace App\Controllers;

use App\Libraries\CartSnapshot;
use App\Models\ProductModel;

class CartController extends BaseController
{
    public function index()
    {
        $settings = model(\App\Models\StoreSettingModel::class);
        return $this->render('cart/index', [
            'title' => 'Keranjang Belanja',
            'items' => (new CartSnapshot())->items(),
            'checkoutReady' => $settings->checkoutReady(),
            'shippingFee' => (int) $settings->setting('shipping_fee'),
            'freeShippingThreshold' => (int) $settings->setting('free_shipping_threshold'),
        ]);
    }

    public function add(int $productId)
    {
        $product = db_connect()->table('products p')
            ->select('p.* , c.is_active AS category_is_active')
            ->join('categories c', 'c.id = p.category_id', 'left')
            ->where('p.id', $productId)->get()->getRowArray();
        if (! $product || (int) $product['is_active'] !== 1
            || ($product['category_id'] !== null && (int) ($product['category_is_active'] ?? 0) !== 1)
            || (int) $product['stock'] < 1) {
            return redirect()->back()->with('error', 'Produk tidak tersedia atau stok habis.');
        }

        $cart = session()->get(CartSnapshot::CART_KEY) ?? [];
        $snapshots = session()->get(CartSnapshot::PRICE_KEY) ?? [];
        $oldQty = (int) ($cart[$productId] ?? 0);
        $cart[$productId] = min($oldQty + max(1, (int) $this->request->getPost('quantity')), (int) $product['stock']);
        if (! array_key_exists($productId, $snapshots)) {
            $snapshots[$productId] = (float) $product['price'];
        }
        session()->set([CartSnapshot::CART_KEY => $cart, CartSnapshot::PRICE_KEY => $snapshots]);

        return redirect()->to(site_url('keranjang'))->with('success', 'Produk ditambahkan ke keranjang. Harga disimpan sebagai referensi sampai checkout.');
    }

    public function update()
    {
        $cart = session()->get(CartSnapshot::CART_KEY) ?? [];
        $quantities = $this->request->getPost('quantities') ?? [];
        $products = model(ProductModel::class);
        $snapshots = session()->get(CartSnapshot::PRICE_KEY) ?? [];
        foreach ($cart as $id => $oldQty) {
            $product = $products->find((int) $id);
            $qty = (int) ($quantities[$id] ?? $oldQty);
            if (! $product || (int) $product['is_active'] !== 1 || $qty < 1) {
                unset($cart[$id], $snapshots[$id]);
                continue;
            }
            $cart[$id] = min($qty, (int) $product['stock']);
            if ($cart[$id] < 1) {
                unset($cart[$id], $snapshots[$id]);
            }
        }
        foreach (array_keys($snapshots) as $id) {
            if (! array_key_exists($id, $cart)) {
                unset($snapshots[$id]);
            }
        }
        session()->set([CartSnapshot::CART_KEY => $cart, CartSnapshot::PRICE_KEY => $snapshots]);
        return redirect()->to(site_url('keranjang'))->with('success', 'Kuantitas keranjang berhasil diperbarui.');
    }

    public function acceptPrices()
    {
        $count = (new CartSnapshot())->acceptCurrentPrices();
        return redirect()->to(site_url('keranjang'))->with('success', $count . ' harga produk telah diperbarui dan disetujui. Periksa kembali total sebelum checkout.');
    }

    public function remove(int $productId)
    {
        $cart = session()->get(CartSnapshot::CART_KEY) ?? [];
        $snapshots = session()->get(CartSnapshot::PRICE_KEY) ?? [];
        unset($cart[$productId], $snapshots[$productId]);
        session()->set([CartSnapshot::CART_KEY => $cart, CartSnapshot::PRICE_KEY => $snapshots]);
        return redirect()->to(site_url('keranjang'))->with('success', 'Produk dihapus dari keranjang.');
    }
}
