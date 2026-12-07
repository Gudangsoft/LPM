<?php

namespace Tests\Feature;

use App\Models\ButirInstrumen;
use App\Models\KerangkaInstrumen;
use App\Services\InstrumenImporter;
use App\Services\LkLamParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Support\BuildsAmiData;
use Tests\TestCase;

class InstrumenImportTest extends TestCase
{
    use RefreshDatabase, BuildsAmiData;

    private function kerangkaLam(): KerangkaInstrumen
    {
        return KerangkaInstrumen::create([
            'kode' => 'LAM-UJI', 'nama' => 'LAM Uji', 'lembaga' => 'LAM Uji', 'tipe_penilaian' => 'skala',
            'skala_min' => 0, 'skala_max' => 4,
        ]);
    }

    public function test_parser_mengenali_format_lk_dan_membaca_butir_biasa_dan_majemuk(): void
    {
        $sheet = IOFactory::load($this->fixtureLk())->getActiveSheet();
        $this->assertTrue(LkLamParser::isLkFormat($sheet));

        $items = (new LkLamParser())->parse($sheet);

        $this->assertCount(3, $items);
        $this->assertSame(['1', '2', '3'], array_column($items, 'kode'));
        $this->assertSame([2.0, 3.0, 3.5], array_column($items, 'bobot'));
        $this->assertSame('Budaya Mutu', $items[0]['kriteria']);
        $this->assertSame('Masukan', $items[0]['sasaran_mutu']);
        $this->assertStringContainsString('4 = Sangat baik untuk butir 1', $items[0]['indikator']);
        $this->assertStringContainsString('0 = Tidak ada untuk butir 1', $items[0]['indikator']);

        // Butir majemuk membawa sub-butir A dan B beserta rubriknya.
        $this->assertStringContainsString('A. Misi jelas dan spesifik', $items[2]['pertanyaan']);
        $this->assertStringContainsString('B. Renstra jelas', $items[2]['indikator']);
        $this->assertStringContainsString('4 = Lengkap', $items[2]['indikator']);
    }

    public function test_import_lk_membuat_butir_dan_aman_diulang(): void
    {
        $kerangka = $this->kerangkaLam();
        $file = $this->fixtureLk();

        $r1 = app(InstrumenImporter::class)->import($kerangka, $file);
        $this->assertSame(['dibuat' => 3, 'diperbarui' => 0], ['dibuat' => $r1['dibuat'], 'diperbarui' => $r1['diperbarui']]);
        $this->assertSame('LK Asesmen LAM', $r1['format']);

        $r2 = app(InstrumenImporter::class)->import($kerangka, $file);
        $this->assertSame(0, $r2['dibuat']);
        $this->assertSame(3, $r2['diperbarui']);
        $this->assertSame(3, ButirInstrumen::where('kerangka_instrumen_id', $kerangka->id)->count(), 'Impor ulang tidak boleh menggandakan butir.');

        $butir = ButirInstrumen::where('kerangka_instrumen_id', $kerangka->id)->where('kode', '2')->first();
        $this->assertNull($butir->standar_mutu_id);
        $this->assertSame('Budaya Mutu', $butir->kriteria);
        $this->assertEquals(3, $butir->bobot);
    }

    public function test_import_template_sederhana_dengan_kriteria_digabung_dan_kolom_dimensi(): void
    {
        $sh = ($book = new Spreadsheet())->getActiveSheet();
        $sh->fromArray([
            ['Kriteria', 'Kode', 'Butir / Pertanyaan', 'Indikator', 'Bobot', 'Target', 'Jenis Bukti', 'Sasaran / Dimensi (opsional)'],
            ['Kriteria 1. Tata Kelola', '1.1', 'Butir satu', 'Ind', 2, '>= 3', 'Dokumen', 'Tata Pamong'],
            [null, '1.2', 'Butir dua', null, null, null, null, null],
            [null, null, null, null, null, null, null, null],
            ['Kriteria 2. Dosen', '2.1', 'Butir tiga', null, 1, null, null, null],
        ], null, 'A1');
        $path = sys_get_temp_dir() . '/tpl-uji-' . uniqid() . '.xlsx';
        (new Xlsx($book))->save($path);

        $kerangka = $this->kerangkaLam();
        $r = app(InstrumenImporter::class)->import($kerangka, $path);

        $this->assertSame(3, $r['dibuat']);
        $this->assertSame(1, $r['dilewati']);
        $b = ButirInstrumen::where('kerangka_instrumen_id', $kerangka->id)->where('kode', '1.2')->first();
        $this->assertSame('Kriteria 1. Tata Kelola', $b->kriteria, 'Sel kriteria kosong mengikuti baris sebelumnya.');
        $this->assertEquals(1, $b->bobot, 'Bobot kosong = 1.');
        $this->assertSame('Tata Pamong', ButirInstrumen::where('kode', '1.1')->value('sasaran_mutu'));
    }

    public function test_perintah_artisan_dan_form_web_menolak_kerangka_internal(): void
    {
        $this->artisan('instrumen:import', ['kerangka' => 'INTERNAL', 'file' => $this->fixtureLk()])->assertFailed();

        $this->seedRoles();
        $internal = KerangkaInstrumen::internal();
        $this->actingAs($this->admin())->get("/admin/ami/instrumen/kerangka/{$internal->id}/import")->assertNotFound();
    }

    public function test_unggah_lewat_web_mengimpor_butir(): void
    {
        $this->seedRoles();
        $kerangka = $this->kerangkaLam();
        $file = new \Illuminate\Http\UploadedFile($this->fixtureLk(), 'lk.xlsx', null, null, true);

        $this->actingAs($this->admin())
            ->post("/admin/ami/instrumen/kerangka/{$kerangka->id}/import", ['file' => $file])
            ->assertRedirect();

        $this->assertSame(3, $kerangka->butir()->count());
    }
}
