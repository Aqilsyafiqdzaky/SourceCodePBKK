<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InitialDataSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // ==========================================
        // CREATE DEFAULT ADMIN
        // ==========================================

        $adminEmail = 'admin@tiketin.local';

        $adminExists = $this->db
            ->table('users')
            ->where('email', $adminEmail)
            ->get()
            ->getRowArray();

        if (!$adminExists) {
            $this->db->table('users')->insert([
                'name' => 'Administrator TIKETIN',
                'email' => $adminEmail,
                'phone' => null,
                'password' => password_hash(
                    'Admin123!',
                    PASSWORD_DEFAULT
                ),
                'role' => 'admin',
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // ==========================================
        // CREATE DEFAULT EVENT CATEGORIES
        // ==========================================

        $categories = [
            [
                'name' => 'Seminar dan Workshop',
                'slug' => 'seminar-workshop',
                'description' => 'Acara seminar, pelatihan, dan workshop.',
            ],
            [
                'name' => 'Konser dan Pertunjukan',
                'slug' => 'konser-pertunjukan',
                'description' => 'Acara musik, konser, dan pertunjukan.',
            ],
            [
                'name' => 'Pendidikan',
                'slug' => 'pendidikan',
                'description' => 'Acara pendidikan dan kegiatan akademik.',
            ],
            [
                'name' => 'Festival dan Pameran',
                'slug' => 'festival-pameran',
                'description' => 'Acara festival, expo, dan pameran.',
            ],
            [
                'name' => 'Komunitas',
                'slug' => 'komunitas',
                'description' => 'Acara dan kegiatan komunitas.',
            ],
        ];

        $categoryTable = $this->db->table('event_categories');

        foreach ($categories as $category) {

            $exists = $categoryTable
                ->where('slug', $category['slug'])
                ->get()
                ->getRowArray();

            if (!$exists) {
                $categoryTable->insert([
                    'name' => $category['name'],
                    'slug' => $category['slug'],
                    'description' => $category['description'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}