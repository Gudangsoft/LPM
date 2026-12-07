<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Membaca berkas "Lembar Kerja Asesmen Kecukupan" LAM (mis. LAM PTIP IAPS 1.0).
 *
 * Tiap butir berupa blok baris:
 *   NO | KRITERIA | SASARAN MUTU | INDIKATOR          <- baris judul butir
 *        4..0 rubrik skor di kolom D, uraian di kolom E
 *        "SKOR BUTIR n" dengan BOBOT di kolom J       <- penutup butir
 * Butir majemuk punya sub-butir (A., B., ...) dengan rubriknya masing-masing.
 */
class LkLamParser
{
    public static function isLkFormat(Worksheet $sheet): bool
    {
        // cellExists dulu: getCell() pada sel kosong membuatnya, sehingga baris tertinggi sheet ikut membengkak.
        for ($i = 1; $i <= 30; $i++) {
            if (! $sheet->cellExists("A$i") || ! $sheet->cellExists("D$i")) {
                continue;
            }

            if (strtoupper(trim((string) $sheet->getCell("A$i")->getValue())) === 'NO.'
                && stripos((string) $sheet->getCell("D$i")->getValue(), 'INDIKATOR') !== false) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, array<string, mixed>> butir dalam bentuk atribut ButirInstrumen */
    public function parse(Worksheet $sheet): array
    {
        $items = [];
        $cur = null;
        $max = $sheet->getHighestDataRow();

        for ($i = 1; $i <= $max; $i++) {
            $a = $sheet->getCell("A$i")->getValue();
            $b = trim((string) $sheet->getCell("B$i")->getValue());
            $c = trim((string) $sheet->getCell("C$i")->getValue());
            $d = $sheet->getCell("D$i")->getValue();
            $e = trim((string) $sheet->getCell("E$i")->getValue());
            $dStr = is_string($d) ? trim($d) : '';

            // Judul butir baru.
            if (is_numeric($a) && $b !== '' && $dStr !== '' && $cur === null) {
                $cur = [
                    'kode' => (string) (int) $a,
                    'kriteria' => $b,
                    'sasaran_mutu' => $c ?: null,
                    'pertanyaan' => $dStr,
                    'rubrik' => [],
                    'bobot' => null,
                ];
                continue;
            }

            if ($cur === null) {
                continue;
            }

            // Penutup butir: "SKOR BUTIR n" / "Skor butir n = (A x 3 + B x 4) / 7".
            if ($dStr !== '' && preg_match('/^skor butir/i', $dStr)) {
                $bobot = $sheet->getCell("J$i")->getValue();
                $items[] = $this->finish($cur, is_numeric($bobot) ? (float) $bobot : 1.0);
                $cur = null;
                continue;
            }

            // Baris rubrik: skor 0-4 di kolom D, uraian di kolom E.
            if (is_numeric($d) && $e !== '') {
                $cur['rubrik'][] = ((int) $d) . ' = ' . preg_replace('/\s+/', ' ', $e);
                continue;
            }

            // Sub-butir ("A. ...", "B. ...") dalam butir majemuk; baris "Skor"/"Skor A" dilewati.
            if ($dStr !== '' && ! preg_match('/^skor\b/i', $dStr)) {
                $cur['rubrik'][] = '';
                $cur['rubrik'][] = $dStr;
            }
        }

        return $items;
    }

    private function finish(array $cur, float $bobot): array
    {
        return [
            'kode' => $cur['kode'],
            'kriteria' => $cur['kriteria'],
            'sasaran_mutu' => $cur['sasaran_mutu'],
            'pertanyaan' => $cur['pertanyaan'],
            'indikator' => $cur['rubrik'] ? "Rubrik penilaian:\n" . trim(implode("\n", $cur['rubrik'])) : null,
            'bobot' => $bobot > 0 ? $bobot : 1,
            'target' => null,
            'jenis_bukti' => null,
        ];
    }
}
