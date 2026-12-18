<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        // Gabungkan role lama menjadi 3 role utama: owner, employee, customer
        DB::table('users')
            ->where('role', 'admin')
            ->update(['role' => 'owner']);

        DB::table('users')
            ->whereIn('role', ['cashier', 'cook', 'delivery'])
            ->update(['role' => 'employee']);

        DB::table('users')
            ->where('role', 'instansi_admin')
            ->update(['role' => 'customer']);
    }

    public function down(): void
    {
        // Tidak membalikkan penyederhanaan role secara paksa agar akses akun tetap aman.
    }
};
