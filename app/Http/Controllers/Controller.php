<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** จำนวนรายการต่อหน้าที่อนุญาต (ตรงกับตัวเลือกใน x-per-page) */
    protected const PER_PAGE_OPTIONS = [10, 20, 50, 100];

    /**
     * อ่านค่า per_page จาก query string แบบปลอดภัย
     * ป้องกันการส่งค่าใหญ่มาก ๆ (เช่น per_page=1000000) ที่ทำให้เซิร์ฟเวอร์ทำงานหนัก
     */
    protected function perPage(Request $request, int $default = 20): int
    {
        $perPage = (int) $request->query('per_page', $default);

        return in_array($perPage, self::PER_PAGE_OPTIONS, true) ? $perPage : $default;
    }
}
