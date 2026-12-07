<?php

namespace App\Services;

use App\Models\JadwalAmi;
use App\Models\Pengaturan;

/**
 * Menyusun data Laporan AMI (satu jadwal audit = satu prodi pada satu periode)
 * dalam bentuk array netral, dipakai bersama oleh generator PDF dan Word.
 */
class LaporanAmiBuilder
{
    public const STATUS_VERIFIKASI = [
        'belum' => 'Belum diverifikasi',
        'sesuai' => 'Sesuai',
        'perlu_perbaikan' => 'Perlu perbaikan',
        'tidak_sesuai' => 'Tidak sesuai',
    ];

    public const KATEGORI = [
        'mayor' => 'Mayor',
        'minor' => 'Minor',
        'observasi' => 'Observasi',
        'rekomendasi' => 'Rekomendasi',
    ];

    public const STATUS_TEMUAN = [
        'open' => 'Open',
        'in_progress' => 'Dalam proses',
        'closed' => 'Closed',
        'verified' => 'Terverifikasi',
    ];

    public function build(JadwalAmi $jadwal): array
    {
        $jadwal->load([
            'prodi.kaprodi',
            'periodeAmi',
            'penugasan.auditor.user',
            'temuan.auditor.user',
            'temuan.standarMutu',
            'temuan.tindakLanjut',
            'auditButir.butir.standarMutu',
        ]);

        $kerangka = $jadwal->kerangkaAktif();

        // Ringkasan per standar mutu dari butir instrumen yang terisi.
        $perStandar = $jadwal->auditButir
            ->filter(fn ($ab) => $ab->butir && $ab->butir->kerangka_instrumen_id === $kerangka?->id)
            ->groupBy(fn ($ab) => $ab->butir->kelompok)
            ->map(function ($rows, $kelompok) {
                $standar = $rows->first()->butir->standarMutu;
                $bobotTotal = $rows->sum(fn ($r) => (float) $r->butir->bobot) ?: $rows->count();

                $rata = fn (string $field) => $this->weighted($rows, $field, $bobotTotal);

                return [
                    'kode' => '',
                    'nama' => $kelompok,
                    'urutan' => $standar?->urutan ?? 999,
                    'jumlah_butir' => $rows->count(),
                    'nilai_mandiri' => $rata('nilai_mandiri'),
                    'nilai_auditor' => $rata('nilai_auditor'),
                    'sesuai' => $rows->where('status_verifikasi', 'sesuai')->count(),
                    'perlu_perbaikan' => $rows->where('status_verifikasi', 'perlu_perbaikan')->count(),
                    'tidak_sesuai' => $rows->where('status_verifikasi', 'tidak_sesuai')->count(),
                    'butir' => $rows->sortBy(fn ($r) => $r->butir->urutan)->map(fn ($r) => [
                        'kode' => $r->butir->kode,
                        'pertanyaan' => $r->butir->pertanyaan,
                        'target' => $r->butir->target,
                        'nilai_mandiri' => $r->nilai_mandiri,
                        'nilai_auditor' => $r->nilai_auditor,
                        'catatan' => $r->catatan_auditor,
                        'status' => self::STATUS_VERIFIKASI[$r->status_verifikasi] ?? $r->status_verifikasi,
                    ])->values()->all(),
                ];
            })
            ->sortBy('urutan')
            ->values();

        $temuan = $jadwal->temuan->map(fn ($t) => [
            'standar' => $t->standarMutu?->nama ?? $t->standar ?? '-',
            'kategori' => self::KATEGORI[$t->kategori] ?? $t->kategori,
            'deskripsi' => $t->deskripsi,
            'bukti' => $t->bukti,
            'akar_masalah' => $t->akar_masalah,
            'rekomendasi' => $t->rekomendasi,
            'batas' => $t->batas_tindak_lanjut?->translatedFormat('d F Y'),
            'status' => self::STATUS_TEMUAN[$t->status] ?? $t->status,
            'tindak_lanjut' => $t->tindakLanjut->map(fn ($tl) => [
                'deskripsi' => $tl->deskripsi,
                'tanggal' => $tl->tanggal_submit?->translatedFormat('d F Y'),
                'status' => $tl->status,
                'catatan_reviewer' => $tl->catatan_reviewer,
            ])->all(),
        ])->values();

        $auditors = $jadwal->penugasan->map(fn ($p) => [
            'nama' => $p->auditor?->user?->name ?? '-',
            'peran' => $p->peran === 'ketua' ? 'Ketua Auditor' : 'Anggota Auditor',
            'nip' => $p->auditor?->nip,
        ])->sortBy(fn ($a) => $a['peran'] === 'Ketua Auditor' ? 0 : 1)->values();

        $semuaButir = $jadwal->auditButir->filter(fn ($ab) => $ab->butir && $ab->butir->kerangka_instrumen_id === $kerangka?->id);

        return [
            'institusi' => Pengaturan::get('footer_text', config('app.name')),
            'kerangka' => $kerangka?->nama,
            'skala' => $kerangka?->skala_label,
            'kualitatif' => $kerangka?->isKualitatif() ?? false,
            'unit' => Pengaturan::get('site_name', 'Lembaga Penjaminan Mutu'),
            'alamat' => Pengaturan::get('contact_address'),
            'logo' => $this->logoPath('site_logo'),
            'logo2' => $this->logoPath('site_logo_2'),
            'prodi' => $jadwal->prodi?->nama ?? '-',
            'jenjang' => $jadwal->prodi?->jenjang,
            'fakultas' => $jadwal->prodi?->fakultas,
            'kaprodi' => $jadwal->prodi?->kaprodi?->name,
            'periode' => $jadwal->periodeAmi?->nama ?? '-',
            'tahun_akademik' => $jadwal->periodeAmi?->tahun_akademik,
            'tanggal_audit' => $jadwal->tanggal_audit?->translatedFormat('d F Y'),
            'waktu' => $jadwal->waktu_mulai ? $jadwal->time_range : null,
            'tempat' => $jadwal->tempat,
            'tanggal_cetak' => now()->translatedFormat('d F Y'),
            'auditors' => $auditors->all(),
            'per_standar' => $perStandar->all(),
            'nilai_mandiri_total' => $this->weighted($semuaButir, 'nilai_mandiri', $semuaButir->sum(fn ($r) => (float) $r->butir->bobot) ?: $semuaButir->count()),
            'nilai_auditor_total' => $this->weighted($semuaButir, 'nilai_auditor', $semuaButir->sum(fn ($r) => (float) $r->butir->bobot) ?: $semuaButir->count()),
            'akreditasi' => $this->akreditasi($kerangka, $semuaButir),
            'temuan' => $temuan->all(),
            'rekap_temuan' => [
                'total' => $temuan->count(),
                'mayor' => $temuan->where('kategori', 'Mayor')->count(),
                'minor' => $temuan->where('kategori', 'Minor')->count(),
                'observasi' => $temuan->where('kategori', 'Observasi')->count(),
                'rekomendasi' => $temuan->where('kategori', 'Rekomendasi')->count(),
                'selesai' => $jadwal->temuan->whereIn('status', ['closed', 'verified'])->count(),
            ],
            'kesimpulan' => $this->kesimpulan($jadwal, $temuan->count(), $perStandar),
        ];
    }

    /** Path lokal logo dari Pengaturan; hanya PNG/JPG/GIF (didukung PDF dan Word), null bila tidak ada. */
    private function logoPath(string $key): ?string
    {
        $rel = Pengaturan::get($key);
        if (! $rel) {
            return null;
        }

        $path = \Illuminate\Support\Facades\Storage::disk('public')->path($rel);

        return is_file($path) && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg', 'gif'], true) ? $path : null;
    }

    /** Total skor x bobot terhadap nilai maksimum (bobot x skala maks), khusus kerangka berskala. */
    private function akreditasi(?\App\Models\KerangkaInstrumen $kerangka, $rows): ?array
    {
        if (! $kerangka || $kerangka->isKualitatif() || $kerangka->is_internal) {
            return null;
        }

        $maks = \App\Models\ButirInstrumen::where('kerangka_instrumen_id', $kerangka->id)->where('is_active', true)->sum('bobot') * $kerangka->skala_max;
        $terisi = $rows->filter(fn ($r) => $r->nilai_auditor !== null);
        $nilai = $terisi->sum(fn ($r) => (float) $r->nilai_auditor * (float) $r->butir->bobot);

        return [
            'nilai' => round($nilai, 2),
            'maks' => round($maks, 2),
            'persen' => $maks > 0 ? round($nilai / $maks * 100, 1) : null,
            'butir_terisi' => $terisi->count(),
            'butir_total' => \App\Models\ButirInstrumen::where('kerangka_instrumen_id', $kerangka->id)->where('is_active', true)->count(),
        ];
    }

    /** Rata-rata tertimbang bobot; null bila belum ada nilai sama sekali. */
    private function weighted($rows, string $field, float $bobotTotal): ?float
    {
        $terisi = $rows->filter(fn ($r) => $r->{$field} !== null);
        if ($terisi->isEmpty() || $bobotTotal <= 0) {
            return null;
        }

        $sum = $terisi->sum(fn ($r) => (float) $r->{$field} * ((float) ($r->butir->bobot ?: 1)));
        $bobotTerisi = $terisi->sum(fn ($r) => (float) ($r->butir->bobot ?: 1));

        return round($sum / $bobotTerisi, 2);
    }

    private function kesimpulan(JadwalAmi $jadwal, int $jumlahTemuan, $perStandar): string
    {
        $prodi = $jadwal->prodi?->nama ?? 'program studi';
        $periode = $jadwal->periodeAmi?->nama ?? 'periode ini';
        $teks = "Audit Mutu Internal pada {$prodi} periode {$periode} telah dilaksanakan";

        if ($jadwal->tanggal_audit) {
            $teks .= ' pada tanggal ' . $jadwal->tanggal_audit->translatedFormat('d F Y');
        }
        $teks .= '. ';

        $teks .= $jumlahTemuan > 0
            ? "Auditor mencatat {$jumlahTemuan} temuan yang perlu ditindaklanjuti oleh auditee sesuai batas waktu yang ditetapkan."
            : 'Auditor tidak mencatat temuan pada pelaksanaan audit ini.';

        return $teks;
    }
}
