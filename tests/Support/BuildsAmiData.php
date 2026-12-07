<?php

namespace Tests\Support;

use App\Models\JadwalAmi;
use App\Models\KerangkaInstrumen;
use App\Models\PeriodeAmi;
use App\Models\Prodi;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Pembantu pembuatan data uji alur AMI. */
trait BuildsAmiData
{
    protected function seedRoles(): void
    {
        $this->seed(RolePermissionSeeder::class);
    }

    protected function userWithRole(string $slug, array $attrs = []): User
    {
        $user = User::create($attrs + [
            'name' => ucfirst($slug),
            'email' => "{$slug}-" . uniqid() . '@uji.test',
            'password' => Hash::make('password-uji-123'),
            'role' => $slug === 'admin' ? 'admin' : 'user',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $user->roles()->syncWithoutDetaching(Role::where('slug', $slug)->firstOrFail());

        return $user;
    }

    protected function admin(): User
    {
        return $this->userWithRole('admin');
    }

    protected function jadwal(?KerangkaInstrumen $kerangka = null): JadwalAmi
    {
        $prodi = Prodi::first() ?? Prodi::create(['kode' => 'TI', 'nama' => 'Teknik Informatika', 'jenjang' => 'D3', 'fakultas' => 'Teknik', 'is_active' => true]);
        $periode = PeriodeAmi::first() ?? PeriodeAmi::create([
            'nama' => 'AMI Ganjil 2025/2026', 'tahun_akademik' => '2025/2026', 'semester' => 'Ganjil',
            'tanggal_mulai' => now()->subWeek(), 'tanggal_selesai' => now()->addMonth(), 'status' => 'aktif',
        ]);

        return JadwalAmi::create([
            'periode_ami_id' => $periode->id, 'prodi_id' => $prodi->id, 'kerangka_instrumen_id' => $kerangka?->id,
            'tanggal_audit' => now()->addDay(), 'waktu_mulai' => '09:00', 'waktu_selesai' => '12:00', 'status' => 'berlangsung',
        ]);
    }

    /**
     * Berkas Excel format LK asesmen LAM minimal: 2 butir biasa dan 1 butir majemuk (sub-butir A/B).
     * Mengembalikan path berkas sementara.
     */
    protected function fixtureLk(): string
    {
        $sh = ($book = new Spreadsheet())->getActiveSheet();
        $sh->fromArray(['PENILAIAN AKREDITASI PROGRAM STUDI'], null, 'A1');
        foreach ([5 => 'Nama Perguruan Tinggi', 6 => 'Nama Unit Pengelola (UPPS)', 7 => 'Nama Program Studi', 8 => 'Nama Asesor', 9 => 'Kode Panel', 10 => 'Tanggal Penilaian'] as $br => $lbl) {
            $sh->setCellValue("B$br", $lbl);
            $sh->mergeCells("B$br:C$br");
        }
        $sh->fromArray(['NO.', 'KRITERIA', 'SASARAN MUTU', 'INDIKATOR DAN PENILAIAN', null, 'SKOR', 'CEK ISIAN', 'DESKRIPSI PENILAIAN ASESOR', null, 'BOBOT', 'SKOR x BOBOT'], null, 'A14');

        $r = 15;
        $butir = function (int $no, string $krit, string $sasaran, string $teks, float $bobot) use ($sh, &$r) {
            $sh->setCellValue("A$r", $no); $sh->setCellValue("B$r", $krit); $sh->setCellValue("C$r", $sasaran); $sh->setCellValue("D$r", $teks);
            $sh->setCellValue("G$r", '=IF(ISBLANK(F' . $r . '),"Belum diisi","OK")');
            $head = $r;
            foreach ([4 => 'Sangat baik', 3 => 'Baik', 2 => 'Cukup', 1 => 'Kurang', 0 => 'Tidak ada'] as $skor => $uraian) {
                $r++; $sh->setCellValue("D$r", $skor); $sh->setCellValue("E$r", "$uraian untuk butir $no");
            }
            $r++; $sh->setCellValue("D$r", 'Skor');
            $r++; $sh->setCellValue("D$r", "SKOR BUTIR $no"); $sh->setCellValue("J$r", $bobot);
            $r += 2;

            return $head;
        };

        $butir(1, 'Budaya Mutu', 'Masukan', "Tata kelola mutu.\n1. Organ tersedia", 2);
        $butir(2, 'Budaya Mutu', 'Proses', 'Siklus PPEPP terlaksana', 3);

        // Butir majemuk: dua sub-butir.
        $sh->setCellValue("A$r", 3); $sh->setCellValue("B$r", 'Relevansi Pendidikan'); $sh->setCellValue("C$r", 'Luaran'); $sh->setCellValue("D$r", 'A. Misi jelas dan spesifik');
        foreach ([4 => 'Tiga aspek', 3 => 'Dua aspek'] as $skor => $u) { $r++; $sh->setCellValue("D$r", $skor); $sh->setCellValue("E$r", $u); }
        $r++; $sh->setCellValue("D$r", 'Skor A');
        $r++; $sh->setCellValue("D$r", 'B. Renstra jelas');
        foreach ([4 => 'Lengkap', 3 => 'Cukup'] as $skor => $u) { $r++; $sh->setCellValue("D$r", $skor); $sh->setCellValue("E$r", $u); }
        $r++; $sh->setCellValue("D$r", 'Skor B');
        $r++; $sh->setCellValue("D$r", 'Skor butir 3 = (A x 3 + B x 4) / 7'); $sh->setCellValue("J$r", 3.5);

        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'lk-uji-' . uniqid() . '.xlsx';
        (new Xlsx($book))->save($path);

        return $path;
    }
}
