<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $seedAccount = function (array $attributes): User {
            $existing = User::where('email', $attributes['email'])->first();

            $payload = [
                'name' => $attributes['name'],
                'phone' => $attributes['phone'],
                'address' => $attributes['address'],
                'role' => $attributes['role'],
                'is_active' => $existing ? $existing->isActive() : true,
            ];

            // Jangan menimpa password akun yang sudah ada saat seeder dijalankan ulang
            if (!$existing) {
                $payload['password'] = Hash::make($attributes['default_password']);
            }

            return User::updateOrCreate(
                ['email' => $attributes['email']],
                $payload
            );
        };

        // 1. Akun Pemilik (Owner) - Full Fitur
        $seedAccount([
            'email' => 'pemilik@kedaiagung.com',
            'name' => 'H. Agung (Pemilik)',
            'default_password' => 'admin123',
            'phone' => '081234567890',
            'address' => 'Jl. Kedai Agung No. 1, Kota',
            'role' => 'owner',
        ]);

        // Akun Admin
        $seedAccount([
            'email' => 'admin@kedaiagung.com',
            'name' => 'Administrator Kedai Agung',
            'default_password' => 'admin123',
            'phone' => '081234567891',
            'address' => 'Jl. Kedai Agung No. 1, Kota',
            'role' => 'admin',
        ]);

        // 2. Akun Kasir / Karyawan Kasir
        $seedAccount([
            'email' => 'kasir@kedaiagung.com',
            'name' => 'Siti Rahma (Kasir)',
            'default_password' => 'kasir123',
            'phone' => '081299887766',
            'address' => 'Jl. Mawar No. 4, Kota',
            'role' => 'cashier',
        ]);

        // 3. Akun Pelanggan
        $customerUser = $seedAccount([
            'email' => 'pelanggan@gmail.com',
            'name' => 'Budi Santoso',
            'default_password' => 'pelanggan123',
            'phone' => '089876543210',
            'address' => 'Jl. Melati No. 15, Komp. Griya Indah, Kota',
            'role' => 'customer',
        ]);

        // Pastikan customer profile terbuat
        Customer::updateOrCreate(
            ['phone' => '089876543210'],
            [
                'user_id' => $customerUser->id,
                'name' => 'Budi Santoso',
                'email' => 'pelanggan@gmail.com',
                'address' => 'Jl. Melati No. 15, Komp. Griya Indah, Kota',
                'customer_type' => 'individual',
                'is_regular' => true,
            ]
        );

        // 4. Akun Staf Pengujian (hanya lingkungan non-production)
        if (!app()->isProduction()) {
            $seedAccount([
                'email' => 'cook@kedaiagung.com',
                'name' => 'Rudi Hartono (Cook)',
                'default_password' => 'cook1234',
                'phone' => '081277001122',
                'address' => 'Jl. Dapur Raya No. 2, Kota',
                'role' => 'cook',
            ]);

            $seedAccount([
                'email' => 'delivery@kedaiagung.com',
                'name' => 'Andi Pratama (Delivery)',
                'default_password' => 'delivery1234',
                'phone' => '081277003344',
                'address' => 'Jl. Kurir No. 7, Kota',
                'role' => 'delivery',
            ]);

            $seedAccount([
                'email' => 'instansi@kedaiagung.com',
                'name' => 'Dewi Lestari (Admin Instansi)',
                'default_password' => 'instansi1234',
                'phone' => '081277005566',
                'address' => 'Jl. Perkantoran No. 12, Kota',
                'role' => 'instansi_admin',
            ]);
        }
    }
}
