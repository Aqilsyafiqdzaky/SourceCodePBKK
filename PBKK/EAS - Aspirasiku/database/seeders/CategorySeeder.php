<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Infrastruktur',
            'Kebersihan dan Lingkungan',
            'Pelayanan',
            'Keamanan',
            'Fasilitas Umum',
            'Lainnya',
        ];

        foreach ($names as $name) {
            Category::firstOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name), 'description' => 'Kategori '.$name, 'is_active' => true],
            );
        }
    }
}
