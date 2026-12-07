<?php

namespace Tests\Feature;

use App\Models\AuditButir;
use App\Models\ButirInstrumen;
use App\Models\KerangkaInstrumen;
use App\Services\InstrumenImporter;
use App\Services\LaporanAmiBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsAmiData;
use Tests\TestCase;

/** Alur inti AMI: jadwal -> evaluasi diri -> lembar audit -> laporan, untuk instrumen skala LAM dan kualitatif. */
class AmiFlowTest extends TestCase
{
    use RefreshDatabase, BuildsAmiData;

    private KerangkaInstrumen $lam;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();

        $this->lam = KerangkaInstrumen::create([
            'kode' => 'LAM-UJI', 'nama' => 'LAM Uji D3', 'lembaga' => 'LAM Uji', 'jenjang' => 'D3',
            'tipe_penilaian' => 'skala', 'skala_min' => 0, 'skala_max' => 4,
        ]);
        app(InstrumenImporter::class)->import($this->lam, $this->fixtureLk());
    }

    private function butirIds(KerangkaInstrumen $k): array
    {
        return ButirInstrumen::where('kerangka_instrumen_id', $k->id)->orderBy('kode')->pluck('id', 'kode')->all();
    }

    public function test_lembar_audit_hanya_memuat_butir_dari_instrumen_jadwal(): void
    {
        // Butir internal juga ada, tetapi tidak boleh ikut ke jadwal ber-instrumen LAM.
        $standar = \App\Models\StandarMutu::create(['kode' => 'S1', 'nama' => 'Standar Satu', 'urutan' => 1, 'is_active' => true]);
        ButirInstrumen::create(['kerangka_instrumen_id' => KerangkaInstrumen::internal()->id, 'standar_mutu_id' => $standar->id, 'pertanyaan' => 'Butir internal', 'is_active' => true]);

        $jadwal = $this->jadwal($this->lam);

        $this->actingAs($this->admin())->get("/admin/ami/lembar-audit/{$jadwal->id}")
            ->assertOk()->assertSee('Budaya Mutu')->assertDontSee('Butir internal');

        $this->assertSame(3, AuditButir::where('jadwal_ami_id', $jadwal->id)->count());
    }

    public function test_jadwal_tanpa_instrumen_memakai_internal(): void
    {
        $standar = \App\Models\StandarMutu::create(['kode' => 'S1', 'nama' => 'Standar Satu', 'urutan' => 1, 'is_active' => true]);
        ButirInstrumen::create(['kerangka_instrumen_id' => KerangkaInstrumen::internal()->id, 'standar_mutu_id' => $standar->id, 'pertanyaan' => 'Butir internal', 'is_active' => true]);
        $jadwal = $this->jadwal(null);

        $this->actingAs($this->admin())->get("/admin/ami/lembar-audit/{$jadwal->id}")->assertOk()->assertSee('Butir internal');
        $this->assertSame(1, AuditButir::where('jadwal_ami_id', $jadwal->id)->count());
    }

    public function test_nilai_di_luar_skala_instrumen_ditolak_dan_nilai_valid_tersimpan(): void
    {
        $admin = $this->admin();
        $jadwal = $this->jadwal($this->lam);
        $this->actingAs($admin)->get("/admin/ami/lembar-audit/{$jadwal->id}");
        $baris = AuditButir::where('jadwal_ami_id', $jadwal->id)->first();

        // Evaluasi diri dan lembar audit sama-sama dibatasi skala 0-4.
        $this->put("/admin/ami/lembar-audit/{$jadwal->id}", ['butir' => [$baris->id => ['nilai_auditor' => 50]]])
            ->assertSessionHasErrors("butir.{$baris->id}.nilai_auditor");
        $this->put("/admin/ami/evaluasi-diri/{$jadwal->id}", ['butir' => [$baris->id => ['nilai_mandiri' => 5]]])
            ->assertSessionHasErrors("butir.{$baris->id}.nilai_mandiri");

        $this->put("/admin/ami/evaluasi-diri/{$jadwal->id}", ['butir' => [$baris->id => ['nilai_mandiri' => 3, 'deskripsi_capaian' => 'Tersedia']]])
            ->assertSessionHasNoErrors();
        $this->put("/admin/ami/lembar-audit/{$jadwal->id}", ['butir' => [$baris->id => ['nilai_auditor' => 3.5, 'status_verifikasi' => 'sesuai', 'catatan_auditor' => 'Baik']]])
            ->assertSessionHasNoErrors();

        $baris->refresh();
        $this->assertEquals(3, $baris->nilai_mandiri);
        $this->assertEquals(3.5, $baris->nilai_auditor);
        $this->assertSame('sesuai', $baris->status_verifikasi);
    }

    public function test_instrumen_kualitatif_menyimpan_status_dan_catatan_tanpa_skor(): void
    {
        $kual = KerangkaInstrumen::create(['kode' => 'KUAL', 'nama' => 'Kualitatif Uji', 'lembaga' => 'LAM Uji', 'tipe_penilaian' => 'kualitatif', 'skala_min' => 0, 'skala_max' => 0]);
        ButirInstrumen::create(['kerangka_instrumen_id' => $kual->id, 'kriteria' => 'Kriteria 1', 'kode' => '1.1.1', 'pertanyaan' => 'Bukti tata kelola', 'bobot' => 1, 'is_active' => true]);
        $jadwal = $this->jadwal($kual);

        $this->actingAs($this->admin())->get("/admin/ami/lembar-audit/{$jadwal->id}")->assertOk()->assertDontSee('Nilai Auditor');
        $baris = AuditButir::where('jadwal_ami_id', $jadwal->id)->firstOrFail();

        $this->put("/admin/ami/lembar-audit/{$jadwal->id}", ['butir' => [$baris->id => ['nilai_auditor' => 3, 'status_verifikasi' => 'perlu_perbaikan', 'catatan_auditor' => 'Lengkapi bukti']]]);

        $baris->refresh();
        $this->assertNull($baris->nilai_auditor, 'Skor diabaikan pada instrumen kualitatif.');
        $this->assertSame('perlu_perbaikan', $baris->status_verifikasi);
        $this->assertSame('Lengkapi bukti', $baris->catatan_auditor);

        $d = app(LaporanAmiBuilder::class)->build($jadwal);
        $this->assertTrue($d['kualitatif']);
        $this->assertNull($d['akreditasi']);
    }

    public function test_laporan_menghitung_nilai_akreditasi_terbobot_dan_dapat_diunduh(): void
    {
        $jadwal = $this->jadwal($this->lam);
        $ids = $this->butirIds($this->lam);
        // bobot 2, 3, 3.5 -> skor 4, 3, 2
        foreach (['1' => 4, '2' => 3, '3' => 2] as $kode => $skor) {
            AuditButir::create([
                'jadwal_ami_id' => $jadwal->id, 'butir_instrumen_id' => $ids[$kode],
                'nilai_auditor' => $skor, 'status_verifikasi' => 'sesuai',
            ]);
        }

        $d = app(LaporanAmiBuilder::class)->build($jadwal);

        $this->assertEquals(24.0, $d['akreditasi']['nilai']);   // 4*2 + 3*3 + 2*3.5
        $this->assertEquals(34.0, $d['akreditasi']['maks']);    // (2+3+3.5) * 4
        $this->assertEquals(70.6, $d['akreditasi']['persen']);
        $this->assertSame(3, $d['akreditasi']['butir_terisi']);
        $this->assertSame('LAM Uji D3', $d['kerangka']);
        $this->assertCount(2, $d['per_standar'], 'Dikelompokkan per kriteria.');

        $admin = $this->admin();
        $pdf = $this->actingAs($admin)->get("/admin/laporan/ami/{$jadwal->id}/pdf");
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->baseResponse->getContent());

        $word = $this->actingAs($admin)->get("/admin/laporan/ami/{$jadwal->id}/word");
        $word->assertOk()->assertDownload();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($word->baseResponse->getFile()->getPathname()) === true, 'Berkas Word harus berupa paket docx yang valid.');
        $this->assertStringContainsString('Teknik Informatika', $zip->getFromName('word/document.xml'));
    }

    public function test_instrumen_tidak_dapat_diganti_setelah_penilaian_terisi(): void
    {
        $jadwal = $this->jadwal($this->lam);
        AuditButir::create(['jadwal_ami_id' => $jadwal->id, 'butir_instrumen_id' => $this->butirIds($this->lam)['1'], 'nilai_auditor' => 3]);

        $this->actingAs($this->admin())->put("/admin/ami/jadwal/{$jadwal->id}", [
            'periode_ami_id' => $jadwal->periode_ami_id, 'prodi_id' => $jadwal->prodi_id, 'kerangka_instrumen_id' => '',
            'tanggal_audit' => '2026-12-20', 'waktu_mulai' => '09:00', 'waktu_selesai' => '11:00', 'status' => 'terjadwal',
        ])->assertSessionHasErrors('kerangka_instrumen_id');

        $this->assertSame($this->lam->id, $jadwal->fresh()->kerangka_instrumen_id);
    }

    public function test_analitik_menormalkan_nilai_skala_lam_ke_0_100(): void
    {
        $jadwal = $this->jadwal($this->lam);
        $ids = $this->butirIds($this->lam);
        foreach (['1' => 4, '2' => 3, '3' => 2] as $kode => $skor) {
            AuditButir::create(['jadwal_ami_id' => $jadwal->id, 'butir_instrumen_id' => $ids[$kode], 'nilai_auditor' => $skor]);
        }

        $this->actingAs($this->admin())->get('/admin/ami/analitik')
            ->assertOk()
            ->assertViewHas('nilaiPerPeriode', fn ($nilai) => (float) $nilai->first() === 75.0); // (100+75+50)/3
    }
}
