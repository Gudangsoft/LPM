<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAmiData;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase, BuildsAmiData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_tamu_diarahkan_ke_login_untuk_halaman_admin(): void
    {
        foreach (['/admin/ami/instrumen', '/admin/ami/lembar-audit', '/admin/laporan', '/admin/ami/kerangka-instrumen'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_admin_dapat_membuka_halaman_instrumen_dan_kerangka(): void
    {
        $this->actingAs($this->admin());

        foreach (['/admin/ami/instrumen', '/admin/ami/kerangka-instrumen', '/admin/ami/kerangka-instrumen/preset', '/admin/laporan'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_peran_tanpa_izin_kelola_tidak_dapat_mengubah_instrumen(): void
    {
        foreach (['viewer', 'asesor', 'dosen'] as $peran) {
            $this->actingAs($this->userWithRole($peran));

            $this->get('/admin/ami/instrumen/create')->assertForbidden();
            $this->post('/admin/ami/kerangka-instrumen/preset', ['kode' => ['LAMEMBA']])->assertForbidden();
            $this->post('/admin/ami/kerangka-instrumen', ['kode' => 'X'])->assertForbidden();
        }
    }

    public function test_peran_tanpa_izin_ekspor_tidak_dapat_mengunduh_laporan_ami(): void
    {
        $jadwal = $this->jadwal();

        $this->actingAs($this->userWithRole('viewer'));
        $this->get("/admin/laporan/ami/{$jadwal->id}/pdf")->assertForbidden();
        $this->get("/admin/laporan/ami/{$jadwal->id}/word")->assertForbidden();
    }
}
