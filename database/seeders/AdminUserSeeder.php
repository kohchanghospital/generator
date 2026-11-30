<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * สร้างผู้ดูแลระบบเริ่มต้น
     * ตั้งรหัสผ่านผ่าน ADMIN_PASSWORD ใน .env ถ้าไม่ตั้งจะสุ่มให้และแสดงครั้งเดียวในคอนโซล
     */
    public function run(): void
    {
        $password = env('ADMIN_PASSWORD') ?: Str::password(16);

        $user = User::firstOrCreate(
            ['email' => 'admin@kohchang.go.th'],
            [
                'name' => 'kohchang',
                'username' => 'admin',
                'password' => Hash::make($password),
            ]
        );

        if ($user->wasRecentlyCreated && ! env('ADMIN_PASSWORD')) {
            $this->command?->warn("สร้างผู้ใช้ admin แล้ว รหัสผ่านชั่วคราว: {$password} (กรุณาเปลี่ยนหลังเข้าสู่ระบบ)");
        }
    }
}
