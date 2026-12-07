<?php

namespace Tests\Feature;

use App\Models\KerangkaInstrumen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAmiData;
use Tests\TestCase;

class PresetKerangkaTest extends TestCase
{
    use RefreshDatabase, BuildsAmiData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->actingAs($this->admin());
    }

    public function test_instalasi_baru_hanya_punya_instrumen_internal(): void
    {
        $this->assertSame(['INTERNAL'], KerangkaInstrumen::pluck('kode')->all());
        $this->get('/admin/ami/kerangka-instrumen/preset')->assertOk()->assertSee('LAM Teknik')->assertSee('LAMEMBA');
    }

    public function test_preset_ditambahkan_sesuai_pilihan_tanpa_menggandakan(): void
    {
        $this->post('/admin/ami/kerangka-instrumen/preset', ['kode' => ['LAM-PTIP-D3', 'LAMEMBA', 'LAM-PTIP-D3'], 'impor_butir' => '0'])
            ->assertRedirect();
        $this->post('/admin/ami/kerangka-instrumen/preset', ['kode' => ['LAM-PTIP-D3', 'KODE-NGAWUR'], 'impor_butir' => '0']);

        $this->assertEqualsCanonicalizing(['INTERNAL', 'LAM-PTIP-D3', 'LAMEMBA'], KerangkaInstrumen::pluck('kode')->all());

        $ptip = KerangkaInstrumen::where('kode', 'LAM-PTIP-D3')->first();
        $this->assertSame('0–4', $ptip->skala_label);
        $this->assertSame('D3', $ptip->jenjang);
        $this->assertTrue(KerangkaInstrumen::where('kode', 'LAMEMBA')->first()->isKualitatif());
    }

    public function test_preset_mengimpor_butir_bila_berkas_data_tersedia(): void
    {
        $file = base_path('data/Instrumen_LAMEMBA_Terakreditasi_Kualitatif.xlsx');
        if (! is_file($file)) {
            $this->markTestSkipped('Berkas data LAMEMBA tidak ada di folder data/.');
        }

        $this->post('/admin/ami/kerangka-instrumen/preset', ['kode' => ['LAMEMBA'], 'impor_butir' => '1']);

        $this->assertSame(29, KerangkaInstrumen::where('kode', 'LAMEMBA')->first()->butir()->count());
    }

    public function test_kerangka_internal_dan_yang_dipakai_tidak_dapat_dihapus(): void
    {
        $internal = KerangkaInstrumen::internal();
        $this->delete("/admin/ami/kerangka-instrumen/{$internal->id}")->assertSessionHas('error');
        $this->assertNotNull($internal->fresh());

        $lam = KerangkaInstrumen::create(['kode' => 'X', 'nama' => 'X', 'lembaga' => 'X', 'tipe_penilaian' => 'skala', 'skala_min' => 0, 'skala_max' => 4]);
        $this->jadwal($lam);
        $this->delete("/admin/ami/kerangka-instrumen/{$lam->id}")->assertSessionHas('error');
        $this->assertNotNull($lam->fresh());
    }
}
