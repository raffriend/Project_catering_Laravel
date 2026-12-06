<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class TestUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tests = [
            ['email' => 'pemilik@kedaiagung.com', 'password' => 'admin123'],
            ['email' => 'kasir@kedaiagung.com', 'password' => 'kasir123'],
            ['email' => 'pelanggan@gmail.com', 'password' => 'pelanggan123'],
        ];
        foreach ($tests as $data) {
            $user = User::where('email', $data['email'])->first();
            if ($user) {
                // Update only if password is not already hashed (simple heuristic: length != 60)
                if (strlen($user->password) !== 60) {
                    $user->password = Hash::make($data['password']);
                    $user->save();
                }
            }
        }
    }
}
