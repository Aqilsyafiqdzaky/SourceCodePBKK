<?php

namespace App\Controllers;

use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\ProductModel;

class CheckoutController extends BaseController
{
    public function index()
    {
        $items = $this->cartItems();
        if ($items === []) {
            return redirect()->to(site_url('keranjang'))->with('error', 'Keranjang masih kosong.');
        }

        return $this->render('checkout/index', [
            'title' => 'Checkout',
            'items' => $items,
            'subtotal' => array_sum(array_column($items, 'subtotal')),
        ]);
    }

    public function placeOrder()
    {
        $rules = [
            'recipient_name' => 'required|min_length[3]|max_length[120]',
            'phone' => 'required|min_length[8]|max_length[40]',
            'address' => 'required|min_length[10]',
            'city' => 'required|max_length[100]',
            'postal_code' => 'required|max_length[15]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $cart = session()->get('cart') ?? [];
        if ($cart === []) {
            return redirect()->to(site_url('keranjang'))->with('error', 'Keranjang masih kosong.');
        }

        $db = db_connect();
        $db->transBegin();
        $lineItems = [];
        $subtotal = 0.0;

        foreach ($cart as $productId => $qty) {
            // Lock each product row to avoid overselling when simultaneous checkouts occur.
            $product = $db->query(
                'SELECT id, name, sku, price, stock FROM products WHERE id = ? AND is_active = 1 FOR UPDATE',
                [(int) $productId]
            )->getRowArray();

            $quantity = (int) $qty;
            if (!$product || $quantity < 1 || (int) $product['stock'] < $quantity) {
                $db->transRollback();
                return redirect()->to(site_url('keranjang'))->with('error', 'Stok salah satu produk tidak mencukupi. Periksa kembali keranjang.');
            }

            $updated = $db->query(
                'UPDATE products SET stock = stock - ?, updated_at = ? WHERE id = ? AND stock >= ?',
                [$quantity, date('Y-m-d H:i:s'), (int) $productId, $quantity]
            );
            if (!$updated || $db->affectedRows() < 1) {
                $db->transRollback();
                return redirect()->to(site_url('keranjang'))->with('error', 'Stok berubah saat checkout. Silakan coba lagi.');
            }

            $lineSubtotal = (float) $product['price'] * $quantity;
            $subtotal += $lineSubtotal;
            $lineItems[] = [
                'product_id' => (int) $product['id'],
                'product_name' => $product['name'],
                'sku' => $product['sku'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'subtotal' => $lineSubtotal,
            ];
        }

        $shippingCost = 0;
        $orders = model(OrderModel::class);
        $orders->insert([
            'user_id' => (int) session()->get('user_id'),
            'order_number' => 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
            'recipient_name' => trim((string) $this->request->getPost('recipient_name')),
            'phone' => trim((string) $this->request->getPost('phone')),
            'address' => trim((string) $this->request->getPost('address')),
            'city' => trim((string) $this->request->getPost('city')),
            'postal_code' => trim((string) $this->request->getPost('postal_code')),
            'note' => trim((string) $this->request->getPost('note')),
            'subtotal' => $subtotal,
            'shipping_cost' => $shippingCost,
            'grand_total' => $subtotal + $shippingCost,
            'status' => 'pending_payment',
            'payment_status' => 'pending',
        ]);
        $orderId = (int) $orders->getInsertID();

        $itemsModel = model(OrderItemModel::class);
        foreach ($lineItems as $line) {
            $line['order_id'] = $orderId;
            $itemsModel->insert($line);
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to(site_url('keranjang'))->with('error', 'Pesanan gagal dibuat. Silakan coba kembali.');
        }

        $db->transCommit();
        session()->remove('cart');

        return redirect()->to(site_url('pesanan/' . $orderId))
            ->with('success', 'Pesanan berhasil dibuat. Silakan unggah bukti pembayaran.');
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
            $items[] = ['product' => $product, 'quantity' => $quantity, 'subtotal' => (float) $product['price'] * $quantity];
        }
        return $items;
    }
}
