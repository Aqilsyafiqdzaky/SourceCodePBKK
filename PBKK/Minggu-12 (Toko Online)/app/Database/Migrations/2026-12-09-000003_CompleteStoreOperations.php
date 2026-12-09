<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CompleteStoreOperations extends Migration
{
    public function up()
    {
        // Existing rows remain valid: new category/product flags default to visible/not featured.
        $this->forge->addColumn('categories', [
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1, 'after' => 'description'],
        ]);
        $this->forge->addColumn('products', [
            'is_featured' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'is_active'],
        ]);
        $this->forge->addColumn('orders', [
            'address_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'user_id'],
            'province'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'city'],
        ]);

        $this->forge->addField([
            'setting_key' => ['type' => 'VARCHAR', 'constraint' => 60],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('setting_key', true);
        $this->forge->createTable('store_settings', true);

        $this->db->table('store_settings')->insertBatch([
            ['setting_key' => 'shipping_fee', 'setting_value' => '15000', 'updated_at' => date('Y-m-d H:i:s')],
            ['setting_key' => 'free_shipping_threshold', 'setting_value' => '300000', 'updated_at' => date('Y-m-d H:i:s')],
            ['setting_key' => 'payment_accounts', 'setting_value' => '', 'updated_at' => date('Y-m-d H:i:s')],
            ['setting_key' => 'payment_instructions', 'setting_value' => 'Silakan transfer sesuai total pesanan dan unggah bukti pembayaran pada halaman pesanan.', 'updated_at' => date('Y-m-d H:i:s')],
            ['setting_key' => 'store_email', 'setting_value' => '', 'updated_at' => date('Y-m-d H:i:s')],
            ['setting_key' => 'store_whatsapp', 'setting_value' => '', 'updated_at' => date('Y-m-d H:i:s')],
        ]);

        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'label'          => ['type' => 'VARCHAR', 'constraint' => 60],
            'recipient_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'phone'          => ['type' => 'VARCHAR', 'constraint' => 40],
            'address'        => ['type' => 'TEXT'],
            'city'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'province'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'postal_code'    => ['type' => 'VARCHAR', 'constraint' => 15],
            'is_default'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('addresses', true);
        $this->db->query('ALTER TABLE orders ADD CONSTRAINT fk_orders_address_id FOREIGN KEY (address_id) REFERENCES addresses(id) ON DELETE SET NULL ON UPDATE CASCADE');

        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'order_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'from_status' => ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true],
            'to_status'   => ['type' => 'VARCHAR', 'constraint' => 32],
            'changed_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'note'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('order_id');
        $this->forge->addKey('changed_by');
        $this->forge->addForeignKey('order_id', 'orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('changed_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('order_status_history', true);
    }

    public function down()
    {
        $this->forge->dropTable('order_status_history', true);
        $this->db->query('ALTER TABLE orders DROP FOREIGN KEY fk_orders_address_id');
        $this->forge->dropTable('addresses', true);
        $this->forge->dropTable('store_settings', true);
        $this->forge->dropColumn('orders', ['address_id', 'province']);
        $this->forge->dropColumn('products', 'is_featured');
        $this->forge->dropColumn('categories', 'is_active');
    }
}
