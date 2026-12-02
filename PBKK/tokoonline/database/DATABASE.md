# Struktur database

Aplikasi membuat enam tabel melalui migration `CreateShopTables`.

| Tabel | Fungsi | Kolom penting |
|---|---|---|
| `users` | Akun dan role | `id`, `name`, `email`, `password_hash`, `role` |
| `categories` | Master kategori | `id`, `name`, `slug`, `description` |
| `products` | Katalog dan stok | `id`, `category_id`, `name`, `sku`, `price`, `stock`, `image`, `is_active` |
| `orders` | Header transaksi/invoice | `id`, `user_id`, `order_number`, alamat, total, status, bukti bayar, resi |
| `order_items` | Detail barang per invoice | `order_id`, `product_id`, snapshot nama/SKU/harga/qty/subtotal |
| `payment_verifications` | Audit keputusan admin | `order_id`, `admin_id`, `decision`, `notes`, `created_at` |

Relasi konseptual:

```text
users (1) -------- (N) orders (1) -------- (N) order_items
                           |
                           +---------------- (N) payment_verifications

categories (1) --- (N) products
products (1) ----- (N) order_items [referensi historis dapat NULL]
```

Detail transaksi menyimpan snapshot nama produk, SKU, harga, dan kuantitas pada saat checkout. Dengan demikian, invoice lama tidak berubah ketika nama atau harga produk diperbarui. Kolom `product_id` pada detail transaksi boleh `NULL` agar riwayat transaksi tetap tersimpan walau produk dihapus.
