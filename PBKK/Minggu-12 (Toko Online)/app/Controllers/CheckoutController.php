<?php

namespace App\Controllers;

use App\Libraries\CartSnapshot;
use App\Models\AddressModel;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\OrderStatusHistoryModel;
use App\Models\StoreSettingModel;

class CheckoutController extends BaseController
{
    public function index()
    {
        $settings = model(StoreSettingModel::class);
        if (! $settings->checkoutReady()) {
            return redirect()->to(site_url('keranjang'))->with('error', 'Checkout belum dibuka karena admin belum mengatur rekening pembayaran.');
        }

        $cartManager = new CartSnapshot();
        $items = $cartManager->items();
        if ($items === []) {
            return redirect()->to(site_url('keranjang'))->with('error', 'Keranjang masih kosong.');
        }
        if ($cartManager->hasBlockingIssues($items)) {
            return redirect()->to(site_url('keranjang'))->with('error', 'Periksa ketersediaan produk dan setujui perubahan harga sebelum checkout.');
        }

        $addresses = model(AddressModel::class)->forUser((int) session()->get('user_id'));
        if ($addresses === []) {
            return redirect()->to(site_url('alamat/tambah'))->with('notice', 'Tambahkan alamat pengiriman terlebih dahulu sebelum checkout.');
        }

        $subtotal = array_sum(array_column($items, 'subtotal'));
        $shippingCost = $settings->shippingCost($subtotal);

        return $this->render('checkout/index', [
            'title' => 'Checkout',
            'items' => $items,
            'subtotal' => $subtotal,
            'shippingCost' => $shippingCost,
            'grandTotal' => $subtotal + $shippingCost,
            'addresses' => $addresses,
            'settings' => $settings->allSettings(),
            'paymentAccounts' => $settings->paymentAccounts(),
        ]);
    }

    public function placeOrder()
    {
        $rules = [
            'address_id' => 'required|is_natural_no_zero',
            'note'       => 'permit_empty|max_length[2000]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId = (int) session()->get('user_id');
        $addressId = (int) $this->request->getPost('address_id');
        $settings = model(StoreSettingModel::class);
        if (! $settings->checkoutReady()) {
            return redirect()->to(site_url('keranjang'))->with('error', 'Checkout ditutup karena rekening pembayaran belum diatur admin.');
        }

        $cartManager = new CartSnapshot();
        $cartItems = $cartManager->items();
        if ($cartItems === [] || $cartManager->hasBlockingIssues($cartItems)) {
            return redirect()->to(site_url('keranjang'))->with('error', 'Keranjang memiliki produk tidak tersedia, stok berubah, atau harga yang belum disetujui.');
        }

        $cart = session()->get(CartSnapshot::CART_KEY) ?? [];
        $snapshots = session()->get(CartSnapshot::PRICE_KEY) ?? [];
        if (! is_array($cart) || $cart === []) {
            return redirect()->to(site_url('keranjang'))->with('error', 'Keranjang masih kosong.');
        }

        $db = db_connect();
        $db->transBegin();

        // Lock address and re-check ownership at the moment the order is created.
        $address = $db->query(
            'SELECT * FROM addresses WHERE id = ? AND user_id = ? FOR UPDATE',
            [$addressId, $userId]
        )->getRowArray();
        if (! $address) {
            $db->transRollback();
            return redirect()->to(site_url('alamat'))->with('error', 'Alamat pengiriman tidak ditemukan pada akun ini.');
        }

        // Re-check store readiness inside the transaction to prevent checkout after the admin closes it.
        if (! $settings->checkoutReady()) {
            $db->transRollback();
            return redirect()->to(site_url('keranjang'))->with('error', 'Checkout ditutup karena rekening pembayaran belum diatur admin.');
        }

        $lineItems = [];
        $subtotal = 0.0;

        foreach ($cart as $productId => $qty) {
            $product = $db->query(
                'SELECT p.id, p.name, p.sku, p.price, p.stock, p.category_id, c.is_active AS category_is_active
                 FROM products p
                 LEFT JOIN categories c ON c.id = p.category_id
                 WHERE p.id = ? AND p.is_active = 1
                 FOR UPDATE',
                [(int) $productId]
            )->getRowArray();

            $quantity = (int) $qty;
            if (! $product
                || ($product['category_id'] !== null && (int) ($product['category_is_active'] ?? 0) !== 1)
                || $quantity < 1
                || (int) $product['stock'] < $quantity) {
                $db->transRollback();
                return redirect()->to(site_url('keranjang'))->with('error', 'Produk nonaktif atau stok berubah. Periksa kembali keranjang.');
            }

            $snapshotPrice = (float) ($snapshots[$productId] ?? -1);
            if (abs($snapshotPrice - (float) $product['price']) > 0.009) {
                $db->transRollback();
                return redirect()->to(site_url('keranjang'))->with('error', 'Harga produk berubah sebelum checkout. Setujui harga terbaru terlebih dahulu.');
            }

            $updated = $db->query(
                'UPDATE products SET stock = stock - ?, updated_at = ? WHERE id = ? AND stock >= ?',
                [$quantity, date('Y-m-d H:i:s'), (int) $productId, $quantity]
            );
            if (! $updated || $db->affectedRows() < 1) {
                $db->transRollback();
                return redirect()->to(site_url('keranjang'))->with('error', 'Stok berubah saat checkout. Silakan coba lagi.');
            }

            $lineSubtotal = (float) $product['price'] * $quantity;
            $subtotal += $lineSubtotal;
            $lineItems[] = [
                'product_id'   => (int) $product['id'],
                'product_name' => $product['name'],
                'sku'          => $product['sku'],
                'price'        => $product['price'],
                'quantity'     => $quantity,
                'subtotal'     => $lineSubtotal,
            ];
        }

        if ($lineItems === []) {
            $db->transRollback();
            return redirect()->to(site_url('keranjang'))->with('error', 'Tidak ada produk valid untuk diproses.');
        }

        $shippingCost = $settings->shippingCost($subtotal);
        $orders = model(OrderModel::class);
        $inserted = $orders->insert([
            'user_id'        => $userId,
            'address_id'     => (int) $address['id'],
            'order_number'   => 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
            'recipient_name' => $address['recipient_name'],
            'phone'          => $address['phone'],
            'address'        => $address['address'],
            'city'           => $address['city'],
            'province'       => $address['province'],
            'postal_code'    => $address['postal_code'],
            'note'           => trim((string) $this->request->getPost('note')),
            'subtotal'       => $subtotal,
            'shipping_cost'  => $shippingCost,
            'grand_total'    => $subtotal + $shippingCost,
            'status'         => 'pending_payment',
            'payment_status' => 'pending',
        ]);

        $orderId = (int) $orders->getInsertID();
        if ($inserted === false || $orderId < 1) {
            $db->transRollback();
            return redirect()->to(site_url('keranjang'))->with('error', 'Pesanan gagal dibuat. Silakan coba kembali.');
        }

        $itemsModel = model(OrderItemModel::class);
        foreach ($lineItems as $line) {
            $line['order_id'] = $orderId;
            if ($itemsModel->insert($line) === false) {
                $db->transRollback();
                return redirect()->to(site_url('keranjang'))->with('error', 'Detail pesanan gagal disimpan. Stok telah dikembalikan melalui rollback.');
            }
        }

        if (! model(OrderStatusHistoryModel::class)->record(
            $orderId,
            null,
            'pending_payment',
            $userId,
            'Pesanan dibuat oleh customer.'
        )) {
            $db->transRollback();
            return redirect()->to(site_url('keranjang'))->with('error', 'Riwayat pesanan gagal disimpan. Silakan coba kembali.');
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->to(site_url('keranjang'))->with('error', 'Pesanan gagal dibuat. Silakan coba kembali.');
        }

        $db->transCommit();
        $cartManager->clear();

        return redirect()->to(site_url('pesanan/' . $orderId))
            ->with('success', 'Pesanan berhasil dibuat. Silakan transfer ke rekening toko dan unggah bukti pembayaran.');
    }
}
