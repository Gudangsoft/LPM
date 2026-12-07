<?php

namespace Tests\Feature;

use App\Models\AuditButir;
use App\Models\ButirInstrumen;
use App\Models\KerangkaInstrumen;
use App\Services\InstrumenImporter;
use App\Services\LkLamExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\Support\BuildsAmiData;
use Tests\TestCase;

class LkExportTest extends TestCase
{
    use RefreshDatabase, BuildsAmiData;

    private string $dir;
    private KerangkaInstrumen $lam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();

        // Template LK uji diberi nama berkas preset LAM PTIP D3, di folder sementara (bukan data/ asli).
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'lk-dir-' . uniqid();
        mkdir($this->dir);
        $berkas = collect(config('instrumen_preset.presets'))->firstWhere('kode', 'LAM-PTIP-D3')['file'];
        copy($this->fixtureLk(), $this->dir . DIRECTORY_SEPARATOR . $berkas);

        $this->app->instance(LkLamExporter::class, new LkLamExporter($this->dir));

        $this->lam = KerangkaInstrumen::create([
            'kode' => 'LAM-PTIP-D3', 'nama' => 'LAM PTIP D3', 'lembaga' => 'LAM PTIP', 'jenjang' => 'D3',
            'tipe_penilaian' => 'skala', 'skala_min' => 0, 'skala_max' => 4,
        ]);
        app(InstrumenImporter::class)->import($this->lam, $this->dir . DIRECTORY_SEPARATOR . $berkas);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->dir);
        parent::tearDown();
    }

    /** Baris judul butir di sheet LK berdasarkan nomor butir (kolom A). */
    private function barisButir($sheet, int $no): int
    {
        for ($i = 1; $i <= $sheet->getHighestRow(); $i++) {
            if ($sheet->getCell("A$i")->getValue() == $no) {
                return $i;
            }
        }
        $this->fail("Butir $no tidak ditemukan di LK.");
    }

    private function isiAudit($jadwal): void
    {
        $id = ButirInstrumen::where('kerangka_instrumen_id', $this->lam->id)->pluck('id', 'kode');
        AuditButir::create(['jadwal_ami_id' => $jadwal->id, 'butir_instrumen_id' => $id['1'], 'nilai_auditor' => 4, 'catatan_auditor' => 'Lengkap dan berfungsi']);
        AuditButir::create(['jadwal_ami_id' => $jadwal->id, 'butir_instrumen_id' => $id['2'], 'nilai_auditor' => 3]);
        AuditButir::create(['jadwal_ami_id' => $jadwal->id, 'butir_instrumen_id' => $id['3'], 'nilai_auditor' => 2]);   // majemuk
    }

    public function test_ekspor_mengisi_skor_dan_catatan_serta_mempertahankan_rumus(): void
    {
        $jadwal = $this->jadwal($this->lam);
        $this->isiAudit($jadwal);

        $hasil = app(LkLamExporter::class)->make($jadwal);

        $this->assertSame(2, $hasil['terisi']);
        $this->assertSame(1, $hasil['majemuk_dilewati']);

        $sheet = IOFactory::load($hasil['path'])->getActiveSheet();
        $r1 = $this->barisButir($sheet, 1);
        $r2 = $this->barisButir($sheet, 2);
        $r3 = $this->barisButir($sheet, 3);

        $this->assertEquals(4, $sheet->getCell("F$r1")->getValue());
        $this->assertSame('Lengkap dan berfungsi', $sheet->getCell("H$r1")->getValue());
        $this->assertEquals(3, $sheet->getCell("F$r2")->getValue());
        $this->assertNull($sheet->getCell("F$r3")->getValue(), 'Butir majemuk dibiarkan kosong untuk asesor.');
        $this->assertStringStartsWith('=IF(ISBLANK(F', $sheet->getCell("G$r1")->getValue(), 'Rumus bawaan LK harus tetap ada.');

        // Identitas di kepala LK: label B5:C5 digabung -> nilai di kolom D.
        $this->assertSame('Teknik Informatika', $sheet->getCell('D7')->getValue());

        @unlink($hasil['path']);
    }

    public function test_unduhan_lk_lewat_web_dan_penolakan_bila_template_tidak_ada(): void
    {
        $jadwal = $this->jadwal($this->lam);
        $this->isiAudit($jadwal);
        $admin = $this->admin();

        $this->actingAs($admin)->get("/admin/laporan/ami/{$jadwal->id}/lk")->assertOk()->assertDownload();
        $this->actingAs($admin)->get('/admin/laporan')->assertOk()->assertSee('LK LAM');

        // Jadwal ber-instrumen internal / tanpa template LK: tombol tidak ada dan unduhan 404.
        $internal = $this->jadwal(null);
        $this->actingAs($admin)->get("/admin/laporan/ami/{$internal->id}/lk")->assertNotFound();

        $this->app->instance(LkLamExporter::class, new LkLamExporter($this->dir . '-kosong'));
        $this->actingAs($admin)->get("/admin/laporan/ami/{$jadwal->id}/lk")->assertNotFound();
    }

    public function test_peran_tanpa_izin_ekspor_ditolak(): void
    {
        $jadwal = $this->jadwal($this->lam);

        $this->actingAs($this->userWithRole('viewer'))->get("/admin/laporan/ami/{$jadwal->id}/lk")->assertForbidden();
    }

    public function test_kerangka_kualitatif_dan_internal_tidak_punya_ekspor_lk(): void
    {
        $exporter = app(LkLamExporter::class);

        $this->assertFalse($exporter->canExport(KerangkaInstrumen::internal()));
        $this->assertFalse($exporter->canExport(new KerangkaInstrumen(['kode' => 'LAMEMBA', 'tipe_penilaian' => 'kualitatif'])));
        $this->assertTrue($exporter->canExport($this->lam));
    }
}
