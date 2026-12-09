<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAuthenticationSecurityFields extends Migration
{
    public function up()
    {
        // Menambahkan metadata akun tanpa menghapus atau membuat ulang tabel users.
        $this->forge->addColumn('users', [
            'phone' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'last_login_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'phone');
        $this->forge->dropColumn('users', 'is_active');
        $this->forge->dropColumn('users', 'last_login_at');
    }
}
