<?php

namespace App\Console\Commands;

use App\Models\Pengaturan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Menyiapkan instalasi baru: data sistem (peran, izin, menu, pengaturan, standar, panduan)
 * dan satu akun administrator. TIDAK membuat akun/data contoh. Jalankan setelah `php artisan migrate`.
 */
class InstallSpmi extends Command
{
    protected $signature = 'spmi:install
        {--name= : Nama administrator}
        {--email= : Email administrator (untuk login)}
        {--password= : Sandi administrator (kosong = ditanyakan, atau dibuat acak bila non-interaktif)}
        {--institusi= : Nama institusi (tampil di kop laporan)}
        {--unit= : Nama unit penjaminan mutu}
        {--alamat= : Alamat (tampil di kop laporan)}';

    protected $description = 'Siapkan instalasi baru: seed data sistem dan buat akun administrator (tanpa data contoh)';

    /** Seeder data sistem, urut. Semua idempoten dan tanpa data dummy. */
    private const SEEDERS = [
        'RolePermissionSeeder', 'MenuSeeder', 'MenuPermissionSeeder', 'JenisDokumenSeeder', 'AmiMenuSeeder', 'StatistikMenuSeeder',
        'PengaturanSeeder', 'KategoriBeritaSeeder', 'HalamanSeeder', 'StandarMutuSeeder', 'PanduanSeeder',
    ];

    public function handle(): int
    {
        if (User::where('role', 'admin')->exists()) {
            $this->error('Instalasi ini sudah memiliki administrator. Perintah dibatalkan agar data tidak tertimpa.');

            return self::FAILURE;
        }

        $email = $this->option('email') ?: $this->ask('Email administrator');
        $name = $this->option('name') ?: ($this->input->isInteractive() ? $this->ask('Nama administrator', 'Administrator') : 'Administrator');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email tidak valid.');

            return self::FAILURE;
        }

        $generated = false;
        $password = $this->option('password');
        if (! $password && $this->input->isInteractive()) {
            $password = $this->secret('Sandi administrator (minimal 10 karakter)');
        }
        if (! $password) {
            $password = Str::password(16, symbols: false);
            $generated = true;
        }
        if (strlen($password) < 10) {
            $this->error('Sandi minimal 10 karakter.');

            return self::FAILURE;
        }

        foreach (self::SEEDERS as $seeder) {
            $this->callSilently('db:seed', ['--class' => "Database\\Seeders\\{$seeder}", '--force' => true]);
            $this->line("  ✓ {$seeder}");
        }

        $admin = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        if ($role = Role::where('slug', 'admin')->first()) {
            $admin->roles()->syncWithoutDetaching($role);
        }

        foreach (['institusi' => 'footer_text', 'unit' => 'site_name', 'alamat' => 'contact_address'] as $opt => $key) {
            if ($this->option($opt)) {
                Pengaturan::set($key, $this->option($opt));
            }
        }

        $this->newLine();
        $this->info("Instalasi selesai. Administrator: {$email}");
        if ($generated) {
            $this->warn("Sandi sementara (catat sekarang, tidak ditampilkan lagi): {$password}");
        }
        $this->line('Langkah berikutnya: login, ganti sandi, lengkapi Pengaturan (nama institusi, logo),');
        $this->line('lalu tambahkan instrumen LAM yang dipakai di Instrumen Audit > Kelola Kerangka > Tambah dari Preset.');

        return self::SUCCESS;
    }
}
