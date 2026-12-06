<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Akun Admin Utama
        User::firstOrCreate(
            ['email' => 'adminalfazza@gmail.com'],
            [
                'name' => 'Admin Al-Fazza',
                'password' => Hash::make('password123'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        // 2. Akun Kasir Toko
        User::firstOrCreate(
            ['email' => 'kasiralfazza@gmail.com'],
            [
                'name' => 'Kasir Al-Fazza',
                'password' => Hash::make('password123'),
                'role' => 'kasir',
                'phone' => '081221315946',
                'is_active' => true,
            ]
        );

        // 3. Akun Kurir Internal Toko
        User::firstOrCreate(
            ['email' => 'kuriralfazza@gmail.com'],
            [
                'name' => 'Kang Budi (Kurir)',
                'password' => Hash::make('password123'),
                'role' => 'kurir',
                'phone' => '081221315946',
                'is_active' => true,
            ]
        );
    }
}
