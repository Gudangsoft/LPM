<?php

namespace Tests\Feature;

use App\Models\Prodi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Support\BuildsAmiData;
use Tests\TestCase;

class ProdiImportTest extends TestCase
{
    use RefreshDatabase, BuildsAmiData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /** @param array<int, array<int, string>> $rows */
    private function xlsx(array $rows): UploadedFile
    {
        $sheet = new Spreadsheet();
        $sheet->getActiveSheet()->fromArray($rows);
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'prodi-' . uniqid() . '.xlsx';
        (new Xlsx($sheet))->save($path);

        return new UploadedFile($path, 'prodi.xlsx', null, null, true);
    }

    private const HEADER = ['Kode', 'Jenjang', 'Nama Program Studi', 'Fakultas', 'Email Kaprodi', 'Aktif'];

    public function test_impor_template_standar_berhasil(): void
    {
        $file = $this->xlsx([self::HEADER, ['TI', 'D3', 'Teknik Informatika', 'Fakultas Teknik', '', 'Ya']]);

        $this->actingAs($this->admin())->post(route('admin.prodi.import'), ['file' => $file])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('prodi', ['kode' => 'TI', 'jenjang' => 'D3', 'nama' => 'Teknik Informatika']);
    }

    public function test_judul_kolom_dengan_huruf_dan_spasi_berbeda_tetap_terbaca_dan_baris_judul_boleh_turun(): void
    {
        $file = $this->xlsx([
            ['Data Program Studi'],
            [],
            ['  KODE ', 'jenjang', 'Nama  Program Studi', 'FAKULTAS', 'email kaprodi', 'aktif'],
            ['AGR', 'D4', 'Agribisnis', '', '', 'Tidak'],
        ]);

        $this->actingAs($this->admin())->post(route('admin.prodi.import'), ['file' => $file]);

        $this->assertDatabaseHas('prodi', ['kode' => 'AGR', 'nama' => 'Agribisnis', 'is_active' => 0]);
    }

    public function test_jenjang_custom_diterima_saat_impor(): void
    {
        $file = $this->xlsx([self::HEADER, ['PPG', 'Profesi', 'Pendidikan Profesi Guru', '', '', 'Ya']]);

        $this->actingAs($this->admin())->post(route('admin.prodi.import'), ['file' => $file])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('prodi', ['kode' => 'PPG', 'jenjang' => 'Profesi']);
    }

    public function test_jenjang_ditulis_dengan_variasi_umum_diseragamkan(): void
    {
        $file = $this->xlsx([
            self::HEADER,
            ['A', 'D-III', 'Prodi A', '', '', 'Ya'],
            ['B', 'Sarjana Terapan', 'Prodi B', '', '', 'Ya'],
            ['C', 'D-IV', 'Prodi C', '', '', 'Ya'],
            ['D', 'Magister Terapan', 'Prodi D', '', '', 'Ya'],
        ]);

        $this->actingAs($this->admin())->post(route('admin.prodi.import'), ['file' => $file]);

        $this->assertSame(
            ['A' => 'D3', 'B' => 'D4', 'C' => 'D4', 'D' => 'S2'],
            Prodi::orderBy('kode')->pluck('jenjang', 'kode')->all()
        );
    }

    public function test_pesan_galat_judul_menyebut_judul_yang_terbaca(): void
    {
        $file = $this->xlsx([['No', 'Kode Prodi', 'Nama'], ['1', 'TI', 'Teknik Informatika']]);

        $response = $this->actingAs($this->admin())->post(route('admin.prodi.import'), ['file' => $file]);

        $response->assertSessionHas('error', fn ($m) => str_contains($m, 'Kode Prodi') || str_contains($m, 'kode prodi'));
        $this->assertSame(0, Prodi::count());
    }
}
