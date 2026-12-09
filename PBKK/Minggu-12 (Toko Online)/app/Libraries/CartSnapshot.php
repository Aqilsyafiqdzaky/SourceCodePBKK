<?php

namespace App\Libraries;

/** Keeps the existing session cart shape while adding a price snapshot per product. */
class CartSnapshot
{
    public const CART_KEY = 'cart';
    public const PRICE_KEY = 'cart_price_snapshots';

    public function items(): array
    {
        $cart = session()->get(self::CART_KEY) ?? [];
        $snapshots = session()->get(self::PRICE_KEY) ?? [];
        $items = [];
        // Discard price snapshots for products that are no longer in the session cart.
        $newSnapshots = array_intersect_key($snapshots, $cart);
        $db = db_connect();

        foreach ($cart as $productId => $quantity) {
            $product = $db->table('products p')
                ->select('p.*, c.is_active AS category_is_active, c.name AS category_name')
                ->join('categories c', 'c.id = p.category_id', 'left')
                ->where('p.id', (int) $productId)
                ->get()->getRowArray();

            if (! $product) {
                $items[] = [
                    'product' => ['id' => (int) $productId, 'name' => 'Produk tidak ditemukan', 'sku' => '-', 'price' => 0, 'stock' => 0],
                    'quantity' => (int) $quantity,
                    'old_price' => 0,
                    'subtotal' => 0,
                    'price_changed' => false,
                    'available' => false,
                    'problem' => 'Produk sudah tidak tersedia.',
                ];
                continue;
            }

            $available = (int) $product['is_active'] === 1
                && ($product['category_id'] === null || (int) ($product['category_is_active'] ?? 1) === 1)
                && (int) $product['stock'] > 0;

            $currentPrice = (float) $product['price'];
            if (! array_key_exists($productId, $newSnapshots)) {
                $newSnapshots[$productId] = $currentPrice;
            }
            $oldPrice = (float) $newSnapshots[$productId];
            $priceChanged = abs($oldPrice - $currentPrice) > 0.009;
            $qty = max(1, min((int) $quantity, max(1, (int) $product['stock'])));

            $problem = null;
            if ((int) $product['is_active'] !== 1 || ($product['category_id'] !== null && (int) ($product['category_is_active'] ?? 0) !== 1)) {
                $problem = 'Produk atau kategorinya sedang nonaktif.';
            } elseif ((int) $product['stock'] < 1) {
                $problem = 'Stok produk habis.';
            } elseif ((int) $quantity > (int) $product['stock']) {
                $problem = 'Jumlah melebihi stok tersedia. Perbarui kuantitas.';
            } elseif ($priceChanged) {
                $problem = 'Harga berubah. Periksa dan setujui harga terbaru sebelum checkout.';
            }

            $items[] = [
                'product' => $product,
                'quantity' => $qty,
                'old_price' => $oldPrice,
                'subtotal' => $currentPrice * $qty,
                'price_changed' => $priceChanged,
                'available' => $available,
                'problem' => $problem,
            ];
        }

        if ($newSnapshots !== $snapshots) {
            session()->set(self::PRICE_KEY, $newSnapshots);
        }

        return $items;
    }

    public function acceptCurrentPrices(): int
    {
        $cart = session()->get(self::CART_KEY) ?? [];
        $snapshots = session()->get(self::PRICE_KEY) ?? [];
        $snapshots = array_intersect_key($snapshots, $cart);
        $accepted = 0;
        foreach ($cart as $productId => $quantity) {
            $product = db_connect()->table('products p')
                ->select('p.price, p.is_active, p.stock, c.is_active AS category_is_active, p.category_id')
                ->join('categories c', 'c.id = p.category_id', 'left')
                ->where('p.id', (int) $productId)->get()->getRowArray();
            if (! $product || (int) $product['is_active'] !== 1 || (int) $product['stock'] < (int) $quantity
                || ($product['category_id'] !== null && (int) ($product['category_is_active'] ?? 0) !== 1)) {
                continue;
            }
            $snapshots[$productId] = (float) $product['price'];
            $accepted++;
        }
        session()->set(self::PRICE_KEY, $snapshots);
        return $accepted;
    }

    public function hasBlockingIssues(array $items): bool
    {
        foreach ($items as $item) {
            if (! $item['available'] || $item['problem'] !== null) {
                return true;
            }
        }
        return false;
    }

    public function clear(): void
    {
        session()->remove([self::CART_KEY, self::PRICE_KEY]);
    }
}
