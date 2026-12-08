<?php

namespace Tests\Feature;

use App\Models\KerangkaInstrumen;
use App\Models\Pengaturan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallTest extends TestCase
{
    use RefreshDatabase;

    public function test_instalasi_baru_membuat_data_sistem_dan_satu_admin_tanpa_akun_contoh(): void
    {
        $this->artisan('spmi:install', [
            '--email' => 'admin@kampus.test', '--name' => 'Admin Kampus', '--password' => 'sandi-kuat-12345',
            '--institusi' => 'Politeknik Uji', '--unit' => 'LPM Uji',
        ])->assertSuccessful();

        $admin = User::where('email', 'admin@kampus.test')->firstOrFail();
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('sandi-kuat-12345', $admin->password));

        $this->assertSame(1, User::count(), 'Tidak boleh ada akun contoh.');
        $this->assertDatabaseMissing('users', ['email' => 'admin@lpm.ac.id']);
        $this->assertGreaterThanOrEqual(6, Role::count());
        $this->assertSame('Politeknik Uji', Pengaturan::get('footer_text'));
        $this->assertSame('LPM Uji', Pengaturan::get('site_name'));
        $this->assertSame(1, KerangkaInstrumen::count(), 'Hanya Internal SPMI yang terpasang otomatis.');

        // Menu Kebijakan/Manual/Formulir SPMI harus tertaut ke modul Dokumen, bukan "coming soon".
        foreach (['kebijakan-spmi', 'manual-spmi', 'formulir'] as $slug) {
            $this->assertDatabaseHas('jenis_dokumen', ['slug' => $slug]);
        }
        $this->assertDatabaseMissing('menus', ['lokasi' => 'admin', 'url' => '/admin/coming-soon/kebijakan-spmi']);
    }

    public function test_instalasi_ditolak_bila_sandi_pendek_atau_email_tidak_valid(): void
    {
        $this->artisan('spmi:install', ['--email' => 'admin@kampus.test', '--name' => 'A', '--password' => 'pendek'])->assertFailed();
        $this->artisan('spmi:install', ['--email' => 'bukan-email', '--name' => 'A', '--password' => 'sandi-kuat-12345'])->assertFailed();
        $this->assertSame(0, User::count());
    }

    public function test_instalasi_tidak_menimpa_bila_admin_sudah_ada(): void
    {
        $this->artisan('spmi:install', ['--email' => 'a@kampus.test', '--name' => 'A', '--password' => 'sandi-kuat-12345'])->assertSuccessful();
        $this->artisan('spmi:install', ['--email' => 'b@kampus.test', '--name' => 'B', '--password' => 'sandi-kuat-12345'])->assertFailed();

        $this->assertSame(1, User::count());
    }

    public function test_sandi_dibuat_acak_bila_tidak_diberikan_pada_mode_non_interaktif(): void
    {
        $this->artisan('spmi:install', ['--email' => 'a@kampus.test', '--name' => 'A', '--no-interaction' => true])
            ->expectsOutputToContain('Sandi sementara')
            ->assertSuccessful();
    }

    public function test_seeder_akun_contoh_dilewati_di_produksi(): void
    {
        $this->app['env'] = 'production';
        (new \Database\Seeders\UserSeeder())->run();

        $this->assertSame(0, User::count());
    }
}
