<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * เดิม inspections.user_id เป็น cascadeOnDelete ทำให้ลบผู้ใช้แล้วใบตรวจทั้งหมดของผู้ใช้นั้นหายไปด้วย
 * เปลี่ยนเป็น restrict เพื่อป้องกันข้อมูลประวัติการตรวจสูญหายในระดับฐานข้อมูล
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return; // SQLite (ใช้ตอนรันเทสต์) แก้ foreign key แบบนี้ไม่ได้
        }

        Schema::table('inspections', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        Schema::table('inspections', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
