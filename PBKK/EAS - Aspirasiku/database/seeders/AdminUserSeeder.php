<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('ASPIRASIKU_ADMIN_EMAIL', 'admin@aspirasiku.test')],
            [
                'name' => env('ASPIRASIKU_ADMIN_NAME', 'Administrator Aspirasiku'),
                'role' => User::ROLE_ADMIN,
                'password' => env('ASPIRASIKU_ADMIN_PASSWORD', 'password123'),
            ],
        );
    }
}
