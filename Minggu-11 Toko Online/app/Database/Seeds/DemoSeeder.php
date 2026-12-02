<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        $this->db->table('users')->insertBatch([
            [
                'name' => 'Administrator', 'email' => 'admin@tokoku.test',
                'password_hash' => password_hash('Admin123!', PASSWORD_DEFAULT), 'role' => 'admin',
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'name' => 'Petugas Gudang', 'email' => 'gudang@tokoku.test',
                'password_hash' => password_hash('Gudang123!', PASSWORD_DEFAULT), 'role' => 'gudang',
                'created_at' => $now, 'updated_at' => $now,
            ],
            [
                'name' => 'Customer Demo', 'email' => 'customer@tokoku.test',
                'password_hash' => password_hash('Customer123!', PASSWORD_DEFAULT), 'role' => 'customer',
                'created_at' => $now, 'updated_at' => $now,
            ],
        ]);

        $this->db->table('categories')->insertBatch([
            ['name' => 'Elektronik', 'slug' => 'elektronik', 'description' => 'Produk elektronik', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Aksesori', 'slug' => 'aksesori', 'description' => 'Aksesori harian', 'created_at' => $now, 'updated_at' => $now],
        ]);

        $this->db->table('products')->insertBatch([
            ['category_id' => 1, 'name' => 'Headphone Wireless', 'slug' => 'headphone-wireless', 'sku' => 'EL-001', 'description' => 'Headphone wireless untuk penggunaan harian.', 'price' => 249000, 'stock' => 15, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['category_id' => 1, 'name' => 'Mouse Wireless', 'slug' => 'mouse-wireless', 'sku' => 'EL-002', 'description' => 'Mouse wireless dengan desain ergonomis.', 'price' => 125000, 'stock' => 24, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['category_id' => 2, 'name' => 'Tas Laptop', 'slug' => 'tas-laptop', 'sku' => 'AK-001', 'description' => 'Tas laptop dengan kompartemen tambahan.', 'price' => 179000, 'stock' => 8, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }
}
