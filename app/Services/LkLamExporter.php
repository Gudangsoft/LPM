<?php

namespace App\Services;

use App\Models\JadwalAmi;
use App\Models\KerangkaInstrumen;
use App\Models\Pengaturan;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Mengisi berkas "LK Asesmen Kecukupan" LAM asli (template di folder data/) dengan hasil audit:
 * skor auditor di kolom SKOR (F) dan catatan di kolom DESKRIPSI PENILAIAN (H). Rumus bawaan
 * (cek isian, skor x bobot, rekapitulasi, syarat perlu) tetap hidup sehingga langsung terhitung di Excel.
 *
 * Butir majemuk (sub-butir A/B dengan rumus gabungan) tidak diisi: skornya per sub-butir,
 * bukan satu skor butir, sehingga dibiarkan kosong untuk diisi asesor.
 */
class LkLamExporter
{
    /** @param string|null $dir folder template; null = folder data/ proyek (diubah hanya oleh pengujian) */
    public function __construct(private ?string $dir = null)
    {
    }

    /** Path template LK untuk kerangka ini, atau null bila tidak ada / bukan format LK. */
    public function templatePath(?KerangkaInstrumen $kerangka): ?string
    {
        if (! $kerangka || $kerangka->is_internal || $kerangka->isKualitatif()) {
            return null;
        }

        $preset = collect(config('instrumen_preset.presets'))->firstWhere('kode', $kerangka->kode);
        if (! $preset || empty($preset['file'])) {
            return null;
        }

        $path = rtrim($this->dir ?? base_path('data'), '/\\') . DIRECTORY_SEPARATOR . $preset['file'];

        return is_file($path) ? $path : null;
    }

    public function canExport(?KerangkaInstrumen $kerangka): bool
    {
        return $this->templatePath($kerangka) !== null;
    }

    /** @return array{path:string, terisi:int, majemuk_dilewati:int, tanpa_nilai:int} */
    public function make(JadwalAmi $jadwal): array
    {
        $kerangka = $jadwal->kerangkaAktif();
        $template = $this->templatePath($kerangka);
        abort_if($template === null, 404, 'Template LK untuk instrumen ini tidak tersedia.');

        $jadwal->load(['prodi', 'periodeAmi', 'auditButir.butir']);

        $book = IOFactory::load($template);   // bukan data-only: rumus dipertahankan
        $sheet = $book->getActiveSheet();
        $baris = $this->petaButir($sheet);

        $terisi = $majemuk = $tanpaNilai = 0;
        foreach ($jadwal->auditButir as $ab) {
            if (! $ab->butir || $ab->butir->kerangka_instrumen_id !== $kerangka->id) {
                continue;
            }

            $info = $baris[(string) $ab->butir->kode] ?? null;
            if ($info === null) {
                continue;
            }
            if ($info['majemuk']) {
                $majemuk++;
                continue;
            }
            if ($ab->nilai_auditor === null) {
                $tanpaNilai++;
                continue;
            }

            $sheet->setCellValue("F{$info['row']}", (float) $ab->nilai_auditor);
            if (filled($ab->catatan_auditor)) {
                $lama = trim((string) $sheet->getCell("H{$info['row']}")->getValue());
                $sheet->setCellValue("H{$info['row']}", $lama !== '' ? $lama . "\n" . $ab->catatan_auditor : $ab->catatan_auditor);
            }
            $terisi++;
        }

        $this->isiIdentitas($sheet, $jadwal);

        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'lk-' . uniqid() . '.xlsx';
        (new Xlsx($book))->save($path);

        return ['path' => $path, 'terisi' => $terisi, 'majemuk_dilewati' => $majemuk, 'tanpa_nilai' => $tanpaNilai];
    }

    /** Peta nomor butir -> baris judul dan penanda butir majemuk. @return array<string, array{row:int, majemuk:bool}> */
    private function petaButir(Worksheet $sheet): array
    {
        $peta = [];
        $cur = null;

        for ($i = 1, $max = $sheet->getHighestDataRow(); $i <= $max; $i++) {
            $a = $sheet->cellExists("A$i") ? $sheet->getCell("A$i")->getValue() : null;
            $b = $sheet->cellExists("B$i") ? trim((string) $sheet->getCell("B$i")->getValue()) : '';
            $d = $sheet->cellExists("D$i") ? $sheet->getCell("D$i")->getValue() : null;
            $dStr = is_string($d) ? trim($d) : '';

            if ($cur === null && is_numeric($a) && $b !== '' && $dStr !== '') {
                $cur = ['kode' => (string) (int) $a, 'row' => $i];
                continue;
            }

            if ($cur !== null && $dStr !== '' && preg_match('/^skor butir/i', $dStr)) {
                // "SKOR BUTIR n" = butir tunggal; "Skor butir n = (A x 3 + B x 4) / 7" = majemuk.
                $peta[$cur['kode']] = ['row' => $cur['row'], 'majemuk' => str_contains($dStr, '=')];
                $cur = null;
            }
        }

        return $peta;
    }

    /** Mengisi kotak identitas di kepala LK (label di kolom B, nilai di kolom setelah label), hanya bila masih kosong. */
    private function isiIdentitas(Worksheet $sheet, JadwalAmi $jadwal): void
    {
        $ketua = $jadwal->penugasan()->where('peran', 'ketua')->first()?->auditor?->user?->name;

        $isi = [
            'Nama Perguruan Tinggi' => Pengaturan::get('footer_text'),
            'Nama Unit Pengelola (UPPS)' => Pengaturan::get('site_name'),
            'Nama Program Studi' => $jadwal->prodi?->nama,
            'Nama Asesor' => $ketua,
            'Tanggal Penilaian' => $jadwal->tanggal_audit?->translatedFormat('d F Y'),
        ];

        for ($r = 1; $r <= 12; $r++) {
            if (! $sheet->cellExists("B$r")) {
                continue;
            }

            $label = trim((string) $sheet->getCell("B$r")->getValue());
            $nilai = $isi[$label] ?? null;
            if ($nilai === null || $nilai === '') {
                continue;
            }

            $kolom = $this->kolomSetelahLabel($sheet, "B$r");
            if ($kolom !== null && trim((string) $sheet->getCell("{$kolom}{$r}")->getValue()) === '') {
                $sheet->setCellValue("{$kolom}{$r}", $nilai);
            }
        }
    }

    /** Kolom tepat setelah sel label (memperhitungkan sel yang digabung), mis. B5:C5 -> D. */
    private function kolomSetelahLabel(Worksheet $sheet, string $sel): ?string
    {
        $akhir = $sel;
        foreach ($sheet->getMergeCells() as $range) {
            if (str_starts_with($range, $sel . ':')) {
                $akhir = explode(':', $range)[1];
                break;
            }
        }

        $kolomAkhir = preg_replace('/\d+/', '', $akhir);

        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
            \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($kolomAkhir) + 1
        );
    }
}
