<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Akun contoh ber-sandi 'password' tidak boleh pernah ada di produksi; gunakan `php artisan spmi:install`.
        if (app()->isProduction()) {
            $this->command?->warn('UserSeeder dilewati di produksi. Gunakan: php artisan spmi:install');

            return;
        }

        User::create([
            'name' => 'Administrator',
            'email' => 'admin@lpm.ac.id',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'User Demo',
            'email' => 'user@lpm.ac.id',
            'password' => Hash::make('password'),
            'role' => 'user',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }
}