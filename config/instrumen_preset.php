<?php

/*
 * Preset kerangka instrumen akreditasi (LAM). Tidak terpasang otomatis:
 * kampus menambahkannya lewat Instrumen Audit > Kelola Kerangka > Tambah dari Preset.
 * 'file' (opsional) = berkas butir di folder data/ yang bisa langsung diimpor.
 */
$ptip = fn (string $kode, string $jenjang, ?string $file) => [
    'kode' => "LAM-PTIP-{$kode}", 'nama' => "Instrumen LAM PTIP {$jenjang}", 'lembaga' => 'LAM PTIP', 'jenjang' => $jenjang,
    'tipe_penilaian' => 'skala', 'skala_min' => 0, 'skala_max' => 4,
    'deskripsi' => 'LK Asesmen Kecukupan LAM PTIP IAPS 1.0 (skor 0-4 berbobot).', 'file' => $file,
];
$teknik = fn (string $kode, string $jenjang, ?string $file) => [
    'kode' => "LAM-TEKNIK-{$kode}", 'nama' => "Instrumen LAM Teknik {$jenjang}", 'lembaga' => 'LAM Teknik', 'jenjang' => $jenjang,
    'tipe_penilaian' => 'skala', 'skala_min' => 0, 'skala_max' => 4,
    'deskripsi' => 'LK Asesmen Kecukupan LAM Teknik IAPS-AV 2025 (skor 0-4 berbobot).', 'file' => $file,
];

return [
    'presets' => [
        $ptip('D3', 'D3', 'LK_Asesmen_Kecukupan_Diploma_Tiga_LAM_PTIP.xlsx'),
        $ptip('D4', 'D4', 'LK_Asesmen_Kecukupan_Sarjana_Terapan_LAM_PTIP.xlsx'),
        $ptip('MT', 'Magister Terapan', 'LK_Asesmen_Kecukupan_Magister_Terapan_LAM_PTIP.xlsx'),
        $teknik('D3', 'D3', 'LK_Asesmen_Kecukupan_Diploma_Tiga_LAM_Teknik.xlsx'),
        $teknik('D4', 'D4', 'LK_Asesmen_Kecukupan_Sarjana_Terapan_LAM_Teknik.xlsx'),
        $teknik('MT', 'Magister Terapan', null),
        [
            'kode' => 'LAMEMBA', 'nama' => 'Instrumen LAMEMBA', 'lembaga' => 'LAMEMBA', 'jenjang' => null,
            'tipe_penilaian' => 'kualitatif', 'skala_min' => 0, 'skala_max' => 0,
            'deskripsi' => 'Instrumen LAMEMBA Status Terakreditasi: penilaian kualitatif (narasi dan status verifikasi, tanpa skor).',
            'file' => 'Instrumen_LAMEMBA_Terakreditasi_Kualitatif.xlsx',
        ],
    ],
];
