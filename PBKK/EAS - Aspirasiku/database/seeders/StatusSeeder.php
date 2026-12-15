<?php

namespace Database\Seeders;

use App\Models\Status;
use Illuminate\Database\Seeder;

class StatusSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = [
            ['code' => 'submitted', 'name' => 'Dikirim', 'color' => 'secondary', 'position' => 1],
            ['code' => 'verified', 'name' => 'Diverifikasi', 'color' => 'info', 'position' => 2],
            ['code' => 'processing', 'name' => 'Diproses', 'color' => 'warning', 'position' => 3],
            ['code' => 'completed', 'name' => 'Selesai', 'color' => 'success', 'position' => 4],
            ['code' => 'rejected', 'name' => 'Ditolak', 'color' => 'danger', 'position' => 5],
        ];

        foreach ($statuses as $status) {
            Status::updateOrCreate(['code' => $status['code']], $status);
        }
    }
}
