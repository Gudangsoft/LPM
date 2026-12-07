<?php

namespace App\Services;

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\Style\Language;

/** Membuat berkas .docx Laporan AMI dari array hasil LaporanAmiBuilder. */
class LaporanAmiWord
{
    private const BORDER = ['borderSize' => 6, 'borderColor' => 'BBBBBB', 'cellMargin' => 60];
    private const HEAD = ['bgColor' => 'E8EEF7'];

    public function make(array $d): string
    {
        $w = new PhpWord();
        $w->getSettings()->setThemeFontLang(new Language('id-ID'));
        $w->setDefaultFontName('Calibri');
        $w->setDefaultFontSize(11);
        $w->addTitleStyle(1, ['bold' => true, 'size' => 13, 'color' => '1A3C6E'], ['spaceBefore' => 240, 'spaceAfter' => 100]);

        $sec = $w->addSection(['marginTop' => 1000, 'marginBottom' => 900, 'marginLeft' => 1100, 'marginRight' => 1100]);
        $sec->addFooter()->addPreserveText(
            "Laporan AMI {$d['prodi']} · {$d['periode']} · Halaman {PAGE} dari {NUMPAGES}",
            ['size' => 8, 'color' => '888888'],
            ['alignment' => Jc::CENTER]
        );

        // Kop: logo kiri | teks | logo kanan
        $center = ['alignment' => Jc::CENTER, 'spaceAfter' => 0];
        $kop = $sec->addTable();
        $kop->addRow();
        $kiri = $kop->addCell(1300);
        if ($d['logo']) {
            $kiri->addImage($d['logo'], ['height' => 55, 'wrappingStyle' => 'inline']);
        }
        $tengah = $kop->addCell(6700);
        $tengah->addText($d['institusi'], ['bold' => true, 'size' => 12], $center);
        $tengah->addText(strtoupper($d['unit']), ['bold' => true, 'size' => 15, 'color' => '1A3C6E'], $center);
        if ($d['alamat']) {
            $tengah->addText($d['alamat'], ['size' => 9, 'color' => '555555'], $center);
        }
        $kanan = $kop->addCell(1300);
        if ($d['logo2']) {
            $kanan->addImage($d['logo2'], ['height' => 55, 'wrappingStyle' => 'inline', 'alignment' => Jc::END]);
        }
        $sec->addLine(['weight' => 2, 'width' => 450, 'height' => 0, 'color' => '1A3C6E']);

        $sec->addTextBreak(1);
        $sec->addText('LAPORAN AUDIT MUTU INTERNAL', ['bold' => true, 'size' => 16], $center);
        $sec->addText($d['prodi'] . ($d['jenjang'] ? " ({$d['jenjang']})" : ''), ['size' => 12], $center);
        $sec->addText($d['periode'] . ($d['tahun_akademik'] ? " · TA {$d['tahun_akademik']}" : ''), ['size' => 11, 'color' => '555555'], $center);

        // A. Identitas
        $sec->addTitle('A. Identitas Audit', 1);
        $info = $sec->addTable(['cellMargin' => 40]);
        $rows = [
            'Program Studi' => $d['prodi'],
            'Fakultas' => $d['fakultas'],
            'Periode' => $d['periode'],
            'Instrumen' => $d['kerangka'] ? "{$d['kerangka']} (skala {$d['skala']})" : null,
            'Tanggal Audit' => trim(($d['tanggal_audit'] ?? '-') . ($d['waktu'] ? " ({$d['waktu']})" : '')),
            'Tempat' => $d['tempat'] ?: '-',
            'Ketua Program Studi' => $d['kaprodi'] ?: '-',
        ];
        foreach ($rows as $k => $v) {
            if ($v === null || $v === '') {
                continue;
            }
            $info->addRow();
            $info->addCell(2800)->addText($k, ['bold' => true]);
            $info->addCell(6500)->addText(': ' . $v);
        }

        // B. Auditor
        $sec->addTitle('B. Tim Auditor', 1);
        if ($d['auditors']) {
            $t = $this->table($sec, [600, 3800, 2300, 2600], ['No', 'Nama', 'NIP/NIDN', 'Peran']);
            foreach ($d['auditors'] as $i => $a) {
                $t->addRow();
                $this->cell($t, 600, (string) ($i + 1), true);
                $this->cell($t, 3800, $a['nama']);
                $this->cell($t, 2300, $a['nip'] ?: '-');
                $this->cell($t, 2600, $a['peran']);
            }
        } else {
            $sec->addText('Belum ada auditor yang ditugaskan.', ['italic' => true, 'color' => '777777']);
        }

        // C. Ringkasan
        $sec->addTitle('C. Ringkasan Hasil Penilaian per Standar', 1);
        if ($d['per_standar']) {
            $t = $this->table($sec, [450, 2900, 650, 900, 900, 700, 900, 900], ['No', 'Standar Mutu', 'Butir', 'Nilai Mandiri', 'Nilai Auditor', 'Sesuai', 'Perlu Perbaikan', 'Tidak Sesuai'], 9);
            foreach ($d['per_standar'] as $i => $s) {
                $t->addRow();
                $this->cell($t, 450, (string) ($i + 1), true, 9);
                $this->cell($t, 2900, $s['nama'], false, 9);
                $this->cell($t, 650, (string) $s['jumlah_butir'], true, 9);
                $this->cell($t, 900, (string) ($s['nilai_mandiri'] ?? '-'), true, 9);
                $this->cell($t, 900, (string) ($s['nilai_auditor'] ?? '-'), true, 9);
                $this->cell($t, 700, (string) $s['sesuai'], true, 9);
                $this->cell($t, 900, (string) $s['perlu_perbaikan'], true, 9);
                $this->cell($t, 900, (string) $s['tidak_sesuai'], true, 9);
            }
            $t->addRow();
            $c = $t->addCell(4000, self::HEAD + ['gridSpan' => 3]);
            $c->addText('Rata-rata Keseluruhan (tertimbang bobot)', ['bold' => true, 'size' => 9]);
            $this->cell($t, 900, (string) ($d['nilai_mandiri_total'] ?? '-'), true, 9, true);
            $this->cell($t, 900, (string) ($d['nilai_auditor_total'] ?? '-'), true, 9, true);
            $t->addCell(2500, self::HEAD + ['gridSpan' => 3])->addText('');
            if ($d['akreditasi']) {
                $ak = $d['akreditasi'];
                $sec->addText("Nilai akreditasi (skor × bobot): {$ak['nilai']} dari {$ak['maks']} ({$ak['persen']}%) · butir terisi {$ak['butir_terisi']} dari {$ak['butir_total']}.", ['bold' => true, 'size' => 10], ['spaceBefore' => 80]);
            }
        } else {
            $sec->addText('Instrumen audit belum diisi untuk jadwal ini.', ['italic' => true, 'color' => '777777']);
        }

        // D. Per butir
        if ($d['per_standar']) {
            $sec->addPageBreak();
            $sec->addTitle('D. Hasil Verifikasi per Butir Instrumen', 1);
            foreach ($d['per_standar'] as $s) {
                $sec->addText($s['nama'], ['bold' => true], ['spaceBefore' => 160, 'spaceAfter' => 60]);
                $t = $this->table($sec, [800, 3300, 700, 700, 1200, 2600], ['Kode', 'Butir', 'Mandiri', 'Auditor', 'Status', 'Catatan Auditor'], 9);
                foreach ($s['butir'] as $b) {
                    $t->addRow();
                    $this->cell($t, 800, (string) $b['kode'], false, 9);
                    $this->cell($t, 3300, (string) $b['pertanyaan'], false, 9);
                    $this->cell($t, 700, (string) ($b['nilai_mandiri'] ?? '-'), true, 9);
                    $this->cell($t, 700, (string) ($b['nilai_auditor'] ?? '-'), true, 9);
                    $this->cell($t, 1200, (string) $b['status'], false, 9);
                    $this->cell($t, 2600, $b['catatan'] ?: '-', false, 9);
                }
            }
        }

        // E. Temuan
        $sec->addTitle('E. Temuan Audit', 1);
        $r = $d['rekap_temuan'];
        $sec->addText("Total temuan: {$r['total']} (Mayor {$r['mayor']}, Minor {$r['minor']}, Observasi {$r['observasi']}, Rekomendasi {$r['rekomendasi']}); sudah selesai: {$r['selesai']}.");
        if (!$d['temuan']) {
            $sec->addText('Tidak ada temuan.', ['italic' => true, 'color' => '777777']);
        }
        foreach ($d['temuan'] as $i => $tm) {
            $t = $sec->addTable(self::BORDER);
            $t->addRow();
            $t->addCell(9300, self::HEAD + ['gridSpan' => 2])->addText('Temuan ' . ($i + 1) . " · {$tm['kategori']} · {$tm['standar']}", ['bold' => true]);
            $detail = [
                'Deskripsi' => $tm['deskripsi'], 'Bukti' => $tm['bukti'], 'Akar Masalah' => $tm['akar_masalah'],
                'Rekomendasi' => $tm['rekomendasi'], 'Batas Tindak Lanjut' => $tm['batas'] ?? '-', 'Status' => $tm['status'],
            ];
            foreach ($detail as $k => $v) {
                if ($v === null || $v === '') {
                    continue;
                }
                $t->addRow();
                $t->addCell(2200)->addText($k, ['bold' => true, 'size' => 10]);
                $t->addCell(7100)->addText((string) $v, ['size' => 10]);
            }
            foreach ($tm['tindak_lanjut'] as $tl) {
                $t->addRow();
                $t->addCell(2200)->addText('Tindak Lanjut', ['bold' => true, 'size' => 10]);
                $cell = $t->addCell(7100);
                $cell->addText((string) $tl['deskripsi'], ['size' => 10]);
                $cell->addText(trim("{$tl['tanggal']} · {$tl['status']}" . ($tl['catatan_reviewer'] ? " · Catatan: {$tl['catatan_reviewer']}" : '')), ['size' => 9, 'color' => '777777']);
            }
            $sec->addTextBreak(1);
        }

        // F. Kesimpulan
        $sec->addTitle('F. Kesimpulan', 1);
        $sec->addText($d['kesimpulan'], null, ['alignment' => Jc::BOTH]);

        // TTD
        $sec->addTextBreak(1);
        $ttd = $sec->addTable();
        $ttd->addRow();
        $ttd->addCell(4650)->addText("Mengetahui,\nKetua Program Studi", null, ['alignment' => Jc::CENTER]);
        $ttd->addCell(4650)->addText("{$d['tanggal_cetak']}\nKetua Tim Auditor", null, ['alignment' => Jc::CENTER]);
        $ttd->addRow(1100);
        $ttd->addCell(4650)->addText('');
        $ttd->addCell(4650)->addText('');
        $ttd->addRow();
        $ttd->addCell(4650)->addText($d['kaprodi'] ?: '........................', ['bold' => true], ['alignment' => Jc::CENTER]);
        $ttd->addCell(4650)->addText($d['auditors'][0]['nama'] ?? '........................', ['bold' => true], ['alignment' => Jc::CENTER]);

        $path = tempnam(sys_get_temp_dir(), 'ami') . '.docx';
        $w->save($path);

        return $path;
    }

    private function table($sec, array $widths, array $heads, int $size = 10)
    {
        $t = $sec->addTable(self::BORDER);
        $t->addRow(null, ['tblHeader' => true]);
        foreach ($heads as $i => $h) {
            $t->addCell($widths[$i], self::HEAD)->addText($h, ['bold' => true, 'size' => $size], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }

        return $t;
    }

    private function cell($t, int $width, string $text, bool $center = false, int $size = 10, bool $head = false): void
    {
        $t->addCell($width, $head ? self::HEAD : [])->addText(
            $text,
            ['size' => $size, 'bold' => $head],
            ['alignment' => $center ? Jc::CENTER : Jc::LEFT, 'spaceAfter' => 0]
        );
    }
}
