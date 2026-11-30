<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
        ]);

        // ผู้ใช้ทดลองรหัสผ่านง่าย สร้างเฉพาะเครื่อง dev เท่านั้น ห้ามมีบน production
        if (app()->environment('local')) {
            User::firstOrCreate(
                ['email' => 'demo@example.com'],
                ['name' => 'Demo User', 'username' => 'demo1', 'password' => 'demo1234']
            );
        }
    }
}
