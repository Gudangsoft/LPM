<?php

namespace App\Services;

use App\Models\ButirInstrumen;
use App\Models\KerangkaInstrumen;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/** Mengimpor butir ke sebuah kerangka dari template sederhana atau dari LK asesmen LAM. */
class InstrumenImporter
{
    /** @return array{dibuat:int, diperbarui:int, dilewati:int, format:string} */
    public function import(KerangkaInstrumen $kerangka, string $path): array
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $sheet = $reader->load($path)->getActiveSheet();

        if (LkLamParser::isLkFormat($sheet)) {
            $items = (new LkLamParser())->parse($sheet);
            $format = 'LK Asesmen LAM';
            $dilewati = 0;
        } else {
            [$items, $dilewati] = $this->readTemplate($sheet->toArray(null, true, true, false));
            $format = 'Template';
        }

        $dibuat = $diperbarui = 0;

        DB::transaction(function () use ($items, $kerangka, &$dibuat, &$diperbarui) {
            $urutan = (int) ButirInstrumen::where('kerangka_instrumen_id', $kerangka->id)->max('urutan');

            foreach ($items as $it) {
                $attrs = [
                    'kriteria' => $it['kriteria'] ?? null,
                    'sasaran_mutu' => $it['sasaran_mutu'] ?? null,
                    'pertanyaan' => $it['pertanyaan'],
                    'indikator' => $it['indikator'] ?? null,
                    'bobot' => $it['bobot'],
                    'target' => $it['target'] ?? null,
                    'jenis_bukti' => $it['jenis_bukti'] ?? null,
                    'is_active' => true,
                ];
                $kode = $it['kode'] ?? null;

                // Kode yang sama dalam satu kerangka = perbarui (aman diimport ulang).
                $existing = ($kode !== null && $kode !== '')
                    ? ButirInstrumen::where('kerangka_instrumen_id', $kerangka->id)->where('kode', $kode)->first()
                    : null;

                if ($existing) {
                    $existing->update($attrs);
                    $diperbarui++;
                } else {
                    ButirInstrumen::create($attrs + [
                        'kerangka_instrumen_id' => $kerangka->id,
                        'standar_mutu_id' => null,
                        'kode' => $kode !== '' ? $kode : null,
                        'urutan' => ++$urutan,
                    ]);
                    $dibuat++;
                }
            }
        });

        return compact('dibuat', 'diperbarui', 'dilewati', 'format');
    }

    /** Template: Kriteria | Kode | Butir | Indikator | Bobot | Target | Jenis Bukti | Sasaran/Dimensi (opsional). @return array{0:array,1:int} */
    private function readTemplate(array $rows): array
    {
        array_shift($rows);
        $items = [];
        $dilewati = 0;
        $kriteria = null;

        foreach ($rows as $r) {
            [$krit, $kode, $pertanyaan, $indikator, $bobot, $target, $bukti, $sasaran] = array_pad(array_map(fn ($v) => is_string($v) ? trim($v) : $v, $r), 8, null);

            // Sel kriteria kosong = ikut baris sebelumnya (sel digabung di Excel).
            $kriteria = ($krit !== null && $krit !== '') ? $krit : $kriteria;

            if ($pertanyaan === null || $pertanyaan === '') {
                $dilewati++;
                continue;
            }

            $items[] = [
                'kode' => ($kode !== null && $kode !== '') ? (string) $kode : null,
                'kriteria' => $kriteria,
                'pertanyaan' => $pertanyaan,
                'indikator' => $indikator ?: null,
                'bobot' => is_numeric($bobot) && $bobot > 0 ? $bobot : 1,
                'target' => ($target !== null && $target !== '') ? (string) $target : null,
                'jenis_bukti' => $bukti ?: null,
                'sasaran_mutu' => $sasaran ?: null,
            ];
        }

        return [$items, $dilewati];
    }
}
