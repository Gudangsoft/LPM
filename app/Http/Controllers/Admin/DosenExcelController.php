<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Prodi;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export / import Data Dosen lewat Excel, kompatibel dengan ekspor SIAKAD.
 *
 * Import membaca kolom berdasarkan JUDUL (bukan urutan), dengan banyak nama
 * alternatif (lihat ALIASES), sehingga file SIAKAD bisa diunggah langsung.
 * Kolom gabungan ala SIAKAD ("Kode / NIDN", "Nama & Kontak", "Alamat & Email",
 * "Golongan / Jabatan") juga dipecah otomatis.
 *
 * Pencocokan data lama: NIDN/NIDK -> Kode Dosen -> Nama + Homebase.
 * Seluruh file divalidasi dulu; bila ada satu baris salah, tidak ada yang disimpan.
 */
class DosenExcelController extends Controller implements HasMiddleware
{
    /** Kolom template/export: field => judul kolom. */
    private const COLUMNS = [
        'kode_dosen' => 'Kode Dosen',
        'nidn_nidk' => 'NIDN/NIDK',
        'nip' => 'NIP',
        'nuptk' => 'NUPTK',
        'nama' => 'Nama Dosen',
        'email' => 'Email',
        'tempat_lahir' => 'Tempat Lahir',
        'tanggal_lahir' => 'Tanggal Lahir',
        'no_hp' => 'No. HP',
        'jenis_kelamin' => 'Jenis Kelamin',
        'agama' => 'Agama',
        'alamat' => 'Alamat',
        'homebase' => 'Homebase',
        'pendidikan_terakhir' => 'Pendidikan Terakhir',
        'lulusan' => 'Lulusan',
        'pendidikan_magister_bidang' => 'Pendidikan S2 (Bidang)',
        'pendidikan_doktor_bidang' => 'Pendidikan S3 (Bidang)',
        'bidang_keahlian' => 'Bidang Keahlian',
        'golongan' => 'Golongan',
        'jabatan_akademik' => 'Jabatan Akademik',
        'no_sertifikat_pendidik' => 'No. Sertifikat Pendidik',
        'aktif' => 'Aktif',
    ];

    /**
     * Judul kolom yang dikenali (sudah dinormalisasi: huruf kecil, hanya a-z0-9).
     * Kunci berawalan "_" adalah kolom gabungan yang dipecah di splitCombined().
     */
    private const ALIASES = [
        'kode_dosen' => ['kodedosen', 'kode', 'iddosen'],
        'nidn_nidk' => ['nidnnidk', 'nidn', 'nidk', 'nidnnidknup', 'nup'],
        'nip' => ['nip', 'nipy', 'nipnipy', 'nik', 'nomorindukpegawai'],
        'nuptk' => ['nuptk'],
        'nama' => ['namadosen', 'nama', 'namalengkap', 'namagelar', 'namadengangelar'],
        'tempat_lahir' => ['tmplahir', 'tempatlahir', 'tmptlahir'],
        'tanggal_lahir' => ['tgllahir', 'tanggallahir', 'tgllhr'],
        'agama' => ['agama'],
        'jenis_kelamin' => ['jeniskelamin', 'jnskel', 'jk', 'kelamin', 'gender', 'lp'],
        'no_hp' => ['nohp', 'hp', 'nohandphone', 'handphone', 'kontak', 'wa', 'nowa', 'nohptelp'],
        '_telp' => ['telp', 'telepon', 'notelp', 'notelepon', 'telprumah'],
        'email' => ['email', 'surel', 'alamatemail'],
        'alamat' => ['alamat', 'alamatrumah', 'alamatlengkap', 'domisili'],
        'homebase' => ['homebase', 'homebasekodeprodi', 'kodeprodi', 'prodi', 'programstudi', 'namaprodi', 'prodihomebase', 'kodeprogdi', 'namaprogdi', 'progdi', 'homebaseprogdi'],
        'pendidikan_terakhir' => ['pendidikanterakhir', 'pendidikan', 'jenjangpendidikan', 'pendidikantertinggi'],
        'lulusan' => ['lulusan', 'lulusanperguruantinggi', 'perguruantinggi', 'almamater', 'asalpt', 'asalperguruantinggi', 'universitas'],
        'pendidikan_magister_bidang' => ['pendidikans2bidang', 'pendidikanmagisters2bidang', 'pendidikanmagister', 'bidangs2', 'magister', 's2'],
        'pendidikan_doktor_bidang' => ['pendidikans3bidang', 'pendidikandoktors3bidang', 'pendidikandoktor', 'bidangs3', 'doktor', 's3'],
        'bidang_keahlian' => ['bidangkeahlian', 'keahlian', 'bidangilmu', 'kepakaran'],
        'golongan' => ['golongan', 'gol', 'pangkatgolongan', 'golonganpangkat', 'golpangkat', 'pangkat'],
        'jabatan_akademik' => ['jabatanakademik', 'jabatanfungsional', 'jabfung', 'jabatan', 'jafung'],
        'no_sertifikat_pendidik' => ['nosertifikatpendidik', 'sertifikatpendidik', 'serdos', 'nosertifikasidosen', 'sertifikasidosen', 'noserdos', 'sertifikasi', 'nosertifikasi'],
        'aktif' => ['aktif', 'status', 'statusaktif', 'statusdosen'],
        '_kode_nidn' => ['kodenidn'],
        '_nama_kontak' => ['namakontak'],
        '_alamat_email' => ['alamatemail2', 'alamatdanemail', 'alamatemailkontak'],
        '_golongan_jabatan' => ['golonganjabatan', 'goljabatan', 'pangkatjabatan'],
    ];

    public static function middleware(): array
    {
        return [
            new Middleware('permission:dosen.view', only: ['export']),
            new Middleware('permission:dosen.manage', only: ['template', 'import']),
        ];
    }

    public function export(Request $request)
    {
        $rows = Dosen::with('prodi')
            ->visibleTo(auth()->user())
            ->when($request->filled('prodi_id'), fn ($q) => $q->where('prodi_id', $request->prodi_id))
            ->orderBy('prodi_id')->orderBy('nama')->get()
            ->map(fn (Dosen $d) => $this->orderedRow(array_merge($d->only(array_keys(self::COLUMNS)), [
                'tanggal_lahir' => $d->tanggal_lahir?->format('Y-m-d'),
                'homebase' => $d->prodi?->kode,
                'jabatan_akademik' => Dosen::JABATAN[$d->jabatan_akademik] ?? null,
                'aktif' => $d->is_active ? 'Ya' : 'Tidak',
            ])))->all();

        return $this->download($this->buildSpreadsheet($rows), 'data-dosen-'.now()->format('Ymd-His').'.xlsx');
    }

    public function template()
    {
        $kodeContoh = $this->allowedProdis()->first()?->kode ?? 'TI';
        $spreadsheet = $this->buildSpreadsheet([$this->orderedRow([
            'kode_dosen' => 'D001', 'nidn_nidk' => '0612345678', 'nama' => 'Dr. Nama Dosen, M.Kom.',
            'email' => 'dosen@unukase.ac.id', 'tempat_lahir' => 'Kebumen', 'tanggal_lahir' => '1985-08-17',
            'no_hp' => '081234567890', 'jenis_kelamin' => 'L', 'agama' => 'Islam',
            'alamat' => 'Jl. Contoh No. 1, Kebumen', 'homebase' => $kodeContoh, 'pendidikan_terakhir' => 'S3',
            'lulusan' => 'Universitas Gadjah Mada', 'pendidikan_magister_bidang' => 'Ilmu Komputer',
            'pendidikan_doktor_bidang' => 'Ilmu Komputer', 'bidang_keahlian' => 'Rekayasa Perangkat Lunak',
            'golongan' => 'III/c', 'jabatan_akademik' => 'Lektor', 'aktif' => 'Ya',
        ])]);

        $info = $spreadsheet->createSheet();
        $info->setTitle('Petunjuk');
        $info->fromArray([
            ['PETUNJUK PENGISIAN'],
            [''],
            ['Nama Dosen', 'WAJIB. Lengkap dengan gelar.'],
            ['Homebase', 'WAJIB. Kode prodi (lihat daftar di bawah) atau nama prodi, misalnya "Teknik Informatika".'],
            ['NIDN/NIDK', 'Disarankan. Dipakai untuk mencocokkan data lama (lalu Kode Dosen, lalu Nama + Homebase).'],
            ['Jenis Kelamin', 'L / P (atau Laki-laki / Perempuan).'],
            ['Pendidikan Terakhir', implode(' / ', Dosen::PENDIDIKAN)],
            ['Jabatan Akademik', implode(' / ', Dosen::JABATAN)],
            ['Golongan', 'Bebas, misalnya III/b.'],
            ['Tanggal Lahir', 'Format tanggal Excel, atau teks YYYY-MM-DD / DD-MM-YYYY.'],
            ['Aktif', 'Ya / Tidak (atau status SIAKAD: Aktif, Cuti, Pensiun, Keluar, ...). Dikosongkan = Ya.'],
            [''],
            ['IMPORT DARI SIAKAD', 'File ekspor SIAKAD bisa langsung diunggah. Kolom dibaca berdasarkan judul kolom (urutan bebas),'],
            ['', 'kolom yang tidak dikenal diabaikan. Kolom gabungan seperti "Kode / NIDN", "Nama & Kontak",'],
            ['', '"Alamat & Email", dan "Golongan / Jabatan" dipecah otomatis.'],
            [''],
            ['Kode Prodi', 'Nama Program Studi'],
        ]);
        $info->fromArray($this->allowedProdis()->map(fn ($p) => [$p->kode, "{$p->jenjang} {$p->nama}"])->all(), null, 'A18');
        $info->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $info->getStyle('A3:A13')->getFont()->setBold(true);
        $info->getStyle('A17:B17')->getFont()->setBold(true);
        $info->getColumnDimension('A')->setWidth(22);
        $info->getColumnDimension('B')->setWidth(110);
        $info->getStyle('A:A')->getNumberFormat()->setFormatCode('@');
        $spreadsheet->setActiveSheetIndex(0);

        return $this->download($spreadsheet, 'template-import-dosen.xlsx');
    }

    public function import(Request $request)
    {
        // Sengaja tidak memakai aturan "mimes": banyak SIAKAD mengekspor ".xls" yang isinya
        // tabel HTML (mime text/html), sehingga akan tertolak. Isi file diperiksa saat dibaca.
        $request->validate([
            'file' => 'required|file|max:10240',
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $defaultProdi = $request->filled('prodi_default')
            ? $this->allowedProdis()->firstWhere('id', (int) $request->prodi_default)
            : null;
        if ($request->filled('prodi_default') && ! $defaultProdi) {
            return back()->with('error', 'Homebase default tidak valid.');
        }

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv', 'ods', 'htm', 'html', 'txt'], true)) {
            return back()->with('error', 'Format file harus Excel (.xlsx/.xls), .csv, atau .ods.');
        }

        $spreadsheet = $this->loadSpreadsheet($file->getRealPath(), $ext);
        if (! $spreadsheet) {
            return back()->with('error', 'File tidak dapat dibaca. Bila file berasal dari SIAKAD, coba buka di Excel lalu "Save As" ke format .xlsx, kemudian unggah ulang.');
        }

        // Pilih sheet pertama yang judul kolomnya dikenali (ekspor SIAKAD kadang punya beberapa sheet).
        $data = [];
        $firstHeaders = [];
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheetData = $sheet->toArray(null, true, true, false);
            if ($this->detectHeader($sheetData, $defaultProdi !== null)[1] !== null) {
                $data = $sheetData;
                break;
            }
            $firstHeaders = $firstHeaders ?: $this->firstNonEmptyRow($sheetData);
        }
        if (! $data) {
            return back()
                ->with('error', 'Kolom "Nama" dan "Homebase/Prodi" tidak ditemukan di file. Bila file memang tidak punya kolom Homebase, pilih "Homebase default" saat import. Bila masih gagal, kirimkan daftar judul kolom di bawah ke pengelola sistem.')
                ->with('import_errors', ['Judul kolom yang terbaca: '.($firstHeaders ? implode(' | ', $firstHeaders) : '(kosong)')]);
        }

        $result = $this->importData($data, $defaultProdi);
        if ($result['status'] === 'error') {
            $redirect = back()->with('error', $result['message']);

            return $result['errors'] ? $redirect->with('import_errors', array_slice($result['errors'], 0, 100)) : $redirect;
        }

        $redirect = redirect()->route('admin.dosen.index')
            ->with('success', "Import selesai: {$result['created']} dosen ditambahkan, {$result['updated']} dosen diperbarui."
                .($result['warnings'] ? ' Ada '.count($result['warnings']).' isian yang tidak dikenali dan dikosongkan (lihat daftar).' : ''));

        return $result['warnings'] ? $redirect->with('import_warnings', array_slice($result['warnings'], 0, 100)) : $redirect;
    }

    /**
     * Inti import: $data = tabel (baris judul + baris data), dari Excel maupun API SIAKAD.
     *
     * @param  bool  $skipInvalid  false = satu baris salah membatalkan semua (upload Excel);
     *                             true  = baris salah dilewati & dilaporkan (sinkron otomatis).
     * @return array{status:string,message:string,created:int,updated:int,skipped:int,errors:array,warnings:array}
     */
    public function importData(array $data, ?Prodi $defaultProdi = null, bool $skipInvalid = false): array
    {
        $fail = fn (string $msg, array $errors = []) => ['status' => 'error', 'message' => $msg, 'created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => $errors, 'warnings' => []];

        [$headerRow, $map] = $this->detectHeader($data, $defaultProdi !== null);
        if ($map === null) {
            return $fail('Kolom "Nama" dan "Homebase/Prodi" tidak ditemukan.', ['Judul kolom yang terbaca: '.implode(' | ', $this->firstNonEmptyRow($data))]);
        }

        $prodiLookup = $this->prodiLookup();
        $allowedProdiIds = $this->allowedProdis()->pluck('id')->all();
        $dateOrder = $this->guessDateOrder($data, $headerRow, $map);
        $body = array_slice($data, $headerRow + 1, null, true);

        // Kolom Homebase ada tetapi kosong semua (umum pada ekspor SIAKAD) -> minta Homebase default.
        $homebaseCol = array_search('homebase', $map, true);
        if (! $defaultProdi) {
            $anyHomebase = $homebaseCol === false ? false : collect($body)->contains(fn ($r) => $this->cleanCell($r[$homebaseCol] ?? '') !== '');
            if (! $anyHomebase) {
                return $fail('Kolom Homebase kosong. Pilih "Homebase default" (program studi), lalu ulangi.');
            }
        }
        $errors = [];
        $warnings = [];
        $rows = [];
        $seen = [];

        foreach ($body as $idx => $raw) {
            $line = $idx + 1;
            $v = $this->extractRow($raw, $map);
            if (implode('', array_diff_key($v, ['_present' => 1])) === '') {
                continue;
            }

            $e = [];   // kesalahan yang membatalkan import
            $w = [];   // isian tidak dikenal: dikosongkan, import tetap jalan

            if ($v['homebase'] === '' && $defaultProdi) {
                $v['homebase'] = $defaultProdi->kode;
                $v['_present'][] = 'prodi_id';
            }
            $prodi = $this->matchProdi($v['homebase'], $prodiLookup);
            if ($v['homebase'] === '') {
                $e[] = 'Homebase kosong (pilih "Homebase default" saat import)';
            } elseif (! $prodi) {
                $e[] = "Homebase \"{$v['homebase']}\" tidak dikenal atau bukan prodi Anda";
            }
            if ($v['nama'] === '') {
                $e[] = 'Nama Dosen wajib diisi';
            }

            // Teks terlalu panjang dipotong, bukan ditolak.
            $limits = ['nama' => 255, 'kode_dosen' => 30, 'nidn_nidk' => 50, 'nip' => 30, 'nuptk' => 50, 'email' => 255, 'no_hp' => 30,
                'tempat_lahir' => 100, 'agama' => 30, 'alamat' => 1000, 'lulusan' => 255, 'pendidikan_magister_bidang' => 255,
                'pendidikan_doktor_bidang' => 255, 'bidang_keahlian' => 255, 'golongan' => 30, 'no_sertifikat_pendidik' => 100];
            foreach ($limits as $f => $max) {
                if (mb_strlen($v[$f]) > $max) {
                    $v[$f] = mb_substr($v[$f], 0, $max);
                }
            }

            if ($v['email'] !== '' && ! filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
                $w[] = "email \"{$v['email']}\" tidak valid";
                $v['email'] = '';
            }
            $jk = $this->normalizeGender($v['jenis_kelamin']);
            if ($v['jenis_kelamin'] !== '' && $jk === null) {
                $w[] = "jenis kelamin \"{$v['jenis_kelamin']}\"";
            }
            $pendidikan = $this->normalizePendidikan($v['pendidikan_terakhir'] !== '' ? $v['pendidikan_terakhir'] : $v['lulusan']);
            if ($v['pendidikan_terakhir'] !== '' && $pendidikan === null) {
                $w[] = "pendidikan \"{$v['pendidikan_terakhir']}\"";
            }
            $jabatanKey = $this->normalizeJabatan($v['jabatan_akademik']);
            if ($v['jabatan_akademik'] !== '' && $jabatanKey === null && ! preg_match('/^(belum|tidak|tanpa)/i', $v['jabatan_akademik'])) {
                $w[] = "jabatan \"{$v['jabatan_akademik']}\"";
            }
            $tglLahir = $this->parseDate($v['tanggal_lahir'], $dateOrder);
            if ($v['tanggal_lahir'] !== '' && $tglLahir === null) {
                $w[] = "tanggal lahir \"{$v['tanggal_lahir']}\"";
            }
            if ($w) {
                $warnings[] = "Baris {$line} ({$v['nama']}): ".implode(', ', $w).' tidak dikenali, dikosongkan';
            }

            // Status SIAKAD bisa beragam (Aktif, Tidak Aktif, Cuti, Pensiun, Keluar, ...).
            $isActive = ! preg_match('/tidak|non|keluar|pensiun|berhenti|meninggal|resign|mutasi|^0$|^t$|^n$/i', trim($v['aktif']));
            if ($pendidikan !== null && ! in_array('pendidikan_terakhir', $v['_present'], true)) {
                $v['_present'][] = 'pendidikan_terakhir'; // diturunkan dari kolom Lulusan
            }

            $key = $v['nidn_nidk'] !== '' ? 'nidn:'.$v['nidn_nidk']
                : ($v['kode_dosen'] !== '' ? 'kode:'.strtolower($v['kode_dosen'])
                : 'nama:'.($prodi?->id).'|'.mb_strtolower($v['nama']));
            if (isset($seen[$key])) {
                $e[] = "Dosen ganda dengan baris {$seen[$key]}";
            }

            if ($v['nidn_nidk'] !== '' && ! $e) {
                $existing = Dosen::where('nidn_nidk', $v['nidn_nidk'])->first();
                if ($existing && ! in_array($existing->prodi_id, $allowedProdiIds, true)) {
                    $e[] = "NIDN/NIDK {$v['nidn_nidk']} sudah terdaftar di prodi lain";
                }
            }

            if ($e) {
                $errors[] = "Baris {$line}".($v['nama'] !== '' ? " ({$v['nama']})" : '').': '.implode('; ', $e);

                continue;
            }

            $seen[$key] = $line;
            $rows[] = [
                'prodi_id' => $prodi->id,
                'kode_dosen' => $v['kode_dosen'] ?: null,
                'nama' => $v['nama'],
                'jenis_kelamin' => $jk,
                'tempat_lahir' => $v['tempat_lahir'] ?: null,
                'tanggal_lahir' => $tglLahir,
                'agama' => $v['agama'] ?: null,
                'nidn_nidk' => $v['nidn_nidk'] ?: null,
                'nip' => $v['nip'] ?: null,
                'nuptk' => $v['nuptk'] ?: null,
                'email' => $v['email'] ?: null,
                'no_hp' => $v['no_hp'] ?: null,
                'alamat' => $v['alamat'] ?: null,
                'pendidikan_terakhir' => $pendidikan,
                'lulusan' => $v['lulusan'] ?: null,
                'pendidikan_magister_bidang' => $v['pendidikan_magister_bidang'] ?: null,
                'pendidikan_doktor_bidang' => $v['pendidikan_doktor_bidang'] ?: null,
                'bidang_keahlian' => $v['bidang_keahlian'] ?: null,
                'golongan' => $v['golongan'] ?: null,
                'jabatan_akademik' => $jabatanKey,
                'no_sertifikat_pendidik' => $v['no_sertifikat_pendidik'] ?: null,
                'is_active' => $isActive,
                '_present' => $v['_present'],
            ];
        }

        if ($errors && ! $skipInvalid) {
            return $fail('Import dibatalkan, tidak ada data yang disimpan. Perbaiki kesalahan berikut lalu unggah ulang.', $errors);
        }
        if (! $rows) {
            return $fail($errors ? 'Tidak ada data yang valid.' : 'File tidak berisi data dosen.', $errors);
        }

        $created = 0;
        $updated = 0;
        DB::transaction(function () use ($rows, &$created, &$updated) {
            foreach ($rows as $row) {
                $present = $row['_present'];
                unset($row['_present']);

                $dosen = null;
                if ($row['nidn_nidk']) {
                    $dosen = Dosen::where('nidn_nidk', $row['nidn_nidk'])->first();
                }
                if (! $dosen && $row['kode_dosen']) {
                    $dosen = Dosen::where('kode_dosen', $row['kode_dosen'])->where('prodi_id', $row['prodi_id'])->first();
                }
                if (! $dosen) {
                    $dosen = Dosen::where('prodi_id', $row['prodi_id'])->where('nama', $row['nama'])->first();
                }

                if ($dosen) {
                    // Kolom yang tidak ada di file, atau sel kosong, tidak menimpa data lama.
                    $changes = array_filter(
                        array_intersect_key($row, array_flip($present)),
                        fn ($val) => $val !== null && $val !== ''
                    );
                    $dosen->update($changes);
                    $updated++;
                } else {
                    Dosen::create($row);
                    $created++;
                }
            }
        });

        return [
            'status' => 'ok',
            'message' => "{$created} dosen ditambahkan, {$updated} dosen diperbarui.",
            'created' => $created,
            'updated' => $updated,
            'skipped' => count($errors),
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    // ---- pembacaan file -------------------------------------------------

    private function norm(?string $s): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower(trim((string) $s)));
    }

    /** @return array{0:int,1:?array<int,string>} index baris judul & peta kolom->field */
    private function detectHeader(array $data, bool $homebaseOptional = false): array
    {
        $lookup = [];
        foreach (self::ALIASES as $field => $aliases) {
            foreach ($aliases as $a) {
                $lookup[$a] ??= $field;
            }
        }
        // "Alamat & Email" -> "alamatemail", yang juga alias kolom email biasa. Bedakan lewat
        // judul aslinya: bila ada "&"/"/"/"dan", anggap kolom gabungan.
        foreach (array_slice($data, 0, 20, true) as $i => $row) {
            $map = [];
            foreach ($row as $col => $title) {
                $raw = strtolower(trim((string) $title));
                $n = $this->norm($raw);
                if ($n === '') {
                    continue;
                }
                $isCombined = (bool) preg_match('/[&\/]|\bdan\b/', $raw);
                $field = match (true) {
                    $isCombined && $n === 'alamatemail' => '_alamat_email',
                    $isCombined && $n === 'namakontak' => '_nama_kontak',
                    $isCombined && in_array($n, ['kodenidn', 'kodedosennidn'], true) => '_kode_nidn',
                    $isCombined && in_array($n, ['golonganjabatan', 'goljabatan', 'pangkatjabatan', 'golonganjabatanakademik'], true) => '_golongan_jabatan',
                    default => $lookup[$n] ?? null,
                };
                if ($field && ! in_array($field, $map, true)) {
                    $map[$col] = $field;
                }
            }
            $hasNama = array_intersect(['nama', '_nama_kontak'], $map);
            if ($hasNama && ($homebaseOptional || in_array('homebase', $map, true))) {
                return [$i, $map];
            }
        }

        return [0, null];
    }

    /** Ambil nilai baris sesuai peta kolom, pecah kolom gabungan SIAKAD. */
    private function extractRow(array $raw, array $map): array
    {
        $v = array_fill_keys(array_merge(array_keys(self::COLUMNS)), '');
        $present = [];

        $telp = '';

        foreach ($map as $col => $field) {
            $val = $this->cleanCell($raw[$col] ?? '');
            if ($field === '_telp') {
                $telp = $val;

                continue;
            }
            if (! str_starts_with($field, '_')) {
                $v[$field] = $val;
                $present[] = $field;

                continue;
            }

            $parts = array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|\r/', $val))));
            switch ($field) {
                case '_kode_nidn':
                    $parts = count($parts) > 1 ? $parts : array_map('trim', explode('/', $val));
                    $v['kode_dosen'] = $parts[0] ?? '';
                    $v['nidn_nidk'] = $parts[1] ?? '';
                    array_push($present, 'kode_dosen', 'nidn_nidk');
                    break;
                case '_nama_kontak':
                    $v['nama'] = $parts[0] ?? '';
                    $v['no_hp'] = preg_match('/(\+?\d[\d\s\-]{7,})/', implode(' ', array_slice($parts, 1)), $m) ? preg_replace('/[\s\-]/', '', $m[1]) : '';
                    array_push($present, 'nama', 'no_hp');
                    break;
                case '_alamat_email':
                    $v['email'] = preg_match('/[^\s@]+@[^\s@]+\.[^\s@]+/', $val, $m) ? $m[0] : '';
                    $v['alamat'] = trim(str_replace($v['email'], '', implode(', ', $parts)), " ,\t");
                    array_push($present, 'alamat', 'email');
                    break;
                case '_golongan_jabatan':
                    $v['golongan'] = preg_match('/\b(I{1,3}|IV)\s*\/\s*[a-e]\b/i', $val, $m) ? strtoupper(preg_replace('/\s/', '', explode('/', $m[0])[0])).'/'.strtolower(trim(explode('/', $m[0])[1])) : '';
                    $v['jabatan_akademik'] = '';
                    foreach (Dosen::JABATAN as $label) {
                        if (stripos($val, $label) !== false && mb_strlen($label) > mb_strlen($v['jabatan_akademik'])) {
                            $v['jabatan_akademik'] = $label; // "Lektor Kepala" menang atas "Lektor"
                        }
                    }
                    array_push($present, 'golongan', 'jabatan_akademik');
                    break;
            }
        }

        // Nomor yang terbaca sebagai angka oleh Excel: "612345678.0" -> "612345678".
        foreach (['kode_dosen', 'nidn_nidk', 'nip', 'nuptk', 'no_hp'] as $f) {
            if (preg_match('/^\d+\.0+$/', $v[$f])) {
                $v[$f] = explode('.', $v[$f])[0];
            }
        }

        // HP kosong -> pakai Telp. Nomor HP yang kehilangan angka 0 di depan (812...) dipulihkan.
        if ($v['no_hp'] === '' && $telp !== '') {
            $v['no_hp'] = $telp;
            $present[] = 'no_hp';
        }
        $v['no_hp'] = preg_replace('/[\s\-().]/', '', $v['no_hp']);
        if (preg_match('/^8\d{8,12}$/', $v['no_hp'])) {
            $v['no_hp'] = '0'.$v['no_hp'];
        }

        // Kolom "Sertifikasi" SIAKAD bisa berisi Belum/Tidak -> bukan nomor sertifikat.
        if (preg_match('/^(belum|tidak|tdk|no|n|t|0|-)$/i', $v['no_sertifikat_pendidik'])) {
            $v['no_sertifikat_pendidik'] = '';
        }

        $present = array_values(array_unique(array_map(fn ($f) => $f === 'aktif' ? 'is_active' : $f, $present)));
        // Field turunan yang ikut ditimpa bila sumbernya ada di file.
        if (in_array('homebase', $present, true)) {
            $present[] = 'prodi_id';
        }
        $v['_present'] = array_values(array_diff($present, ['homebase']));

        return $v;
    }

    /**
     * Bersihkan isi sel: buang tanda petik pembuka (ekspor SIAKAD menulis '77000260),
     * rapikan spasi (baris baru dipertahankan untuk kolom gabungan), dan anggap
     * isian placeholder ("-", "Tidak diisi", "NULL") sebagai kosong.
     */
    private function cleanCell(mixed $value): string
    {
        $s = (string) $value;
        $s = preg_replace('/[ \t\x{00A0}]+/u', ' ', $s);
        $s = preg_replace("/^\\s*'+/", '', $s);
        $s = preg_replace("/(\r\n|\n|\r)\\s*'+/", '$1', $s);
        $s = trim($s);

        return preg_match('/^(-+|tidak ?diisi|belum ?diisi|null|n\/a|0000-00-00)$/i', $s) ? '' : $s;
    }

    /** Lektor, "Lektor (200)", "LEKTOR KEPALA", "lektor_kepala" -> key; "Belum ada"/"Tidak ada" -> null. */
    private function normalizeJabatan(string $s): ?string
    {
        if ($s === '' || preg_match('/^(belum|tidak|tanpa)/i', $s)) {
            return null;
        }
        $n = $this->norm($s);
        $best = null;
        foreach (Dosen::JABATAN as $key => $label) {
            $l = $this->norm($label);
            if (($n === $l || $n === $this->norm($key) || str_contains($n, $l)) && (! $best || mb_strlen($l) > mb_strlen($this->norm(Dosen::JABATAN[$best])))) {
                $best = $key; // "Lektor Kepala" menang atas "Lektor"
            }
        }
        if (! $best && in_array($n, ['aa', 'tp', 'lk', 'gb', 'l'], true)) {
            $best = ['aa' => 'asisten_ahli', 'tp' => 'tenaga_pengajar', 'lk' => 'lektor_kepala', 'gb' => 'guru_besar', 'l' => 'lektor'][$n];
        }
        if (! $best && str_contains($n, 'profesor')) {
            $best = 'guru_besar';
        }

        return $best;
    }

    /**
     * Tebak urutan tanggal ("d/m" atau "m/d") dari seluruh isi kolom Tanggal Lahir:
     * bila ada angka pertama > 12 berarti d/m, bila angka kedua > 12 berarti m/d.
     */
    private function guessDateOrder(array $data, int $headerRow, array $map): string
    {
        $col = array_search('tanggal_lahir', $map, true);
        if ($col === false) {
            return 'dm';
        }
        foreach (array_slice($data, $headerRow + 1) as $row) {
            if (preg_match('#^\s*\'?(\d{1,2})[/.\-](\d{1,2})[/.\-]\d{2,4}#', (string) ($row[$col] ?? ''), $m)) {
                if ((int) $m[1] > 12) {
                    return 'dm';
                }
                if ((int) $m[2] > 12) {
                    return 'md';
                }
            }
        }

        return 'dm';
    }

    /** Tanggal dari serial Excel, "YYYY-MM-DD", atau "d/m/Y" / "m/d/Y" (sesuai $order). */
    private function parseDate(string $s, string $order): ?string
    {
        if ($s === '') {
            return null;
        }
        try {
            if (is_numeric($s) && (float) $s > 1000 && (float) $s < 80000) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $s)->format('Y-m-d');
            }
            if (preg_match('/^(\d{4})[\/.\-](\d{1,2})[\/.\-](\d{1,2})/', $s, $m)) {
                [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            } elseif (preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{2,4})/', $s, $m)) {
                [$a, $b, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
                $y = $y < 100 ? ($y > (int) date('y') ? 1900 + $y : 2000 + $y) : $y;
                [$d, $mo] = $order === 'md' ? [$b, $a] : [$a, $b];
            } else {
                $ts = strtotime($s);

                return $ts ? date('Y-m-d', $ts) : null;
            }

            return checkdate($mo, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Susun nilai bernama sesuai urutan COLUMNS untuk ditulis ke Excel. */
    private function orderedRow(array $values): array
    {
        return array_map(fn ($field) => $values[$field] ?? '', array_keys(self::COLUMNS));
    }

    private function normalizeGender(string $s): ?string
    {
        $n = $this->norm($s);

        return match (true) {
            $n === '' => null,
            in_array($n, ['l', 'lk', 'laki', 'lakilaki', 'pria', 'm', 'male'], true) => 'L',
            in_array($n, ['p', 'pr', 'perempuan', 'wanita', 'f', 'female', 'w'], true) => 'P',
            default => null,
        };
    }

    /** "S2", "s-2", "Magister", "S2 - Universitas X" -> "S2". */
    private function normalizePendidikan(string $s): ?string
    {
        $n = $this->norm($s);
        if ($n === '') {
            return null;
        }
        foreach (['sp2' => 'Sp-2', 'sp1' => 'Sp-1', 's3' => 'S3', 's2' => 'S2', 's1' => 'S1', 'profesi' => 'Profesi',
            'doktor' => 'S3', 'magister' => 'S2', 'sarjana' => 'S1'] as $needle => $val) {
            if (str_starts_with($n, $needle)) {
                return $val;
            }
        }

        return null;
    }

    /** Prodi yang boleh diisi: semua untuk admin / proses otomatis (tanpa login), prodi sendiri untuk kaprodi. */
    private function allowedProdis()
    {
        $user = auth()->user();

        return Prodi::when($user && ! $user->isAdmin() && $user->isKaprodi(), fn ($q) => $q->where('kaprodi_id', $user->id))
            ->orderBy('kode')->get();
    }

    /**
     * Cocokkan homebase: persis (kode / nama / "jenjang nama"), lalu longgar —
     * nama prodi terkandung di teks homebase, misal "Teknik Informatika (S1)" atau
     * "Prodi S1 Teknik Informatika - Fakultas Teknik". Nama terpanjang yang menang.
     */
    private function matchProdi(string $homebase, array $lookup): ?Prodi
    {
        $n = $this->norm($homebase);
        if ($n === '') {
            return null;
        }
        if (isset($lookup[$n])) {
            return $lookup[$n];
        }

        $best = null;
        $jenjangDikenal = array_values(array_unique(array_merge(Prodi::JENJANG_BAWAAN, $this->allowedProdis()->pluck('jenjang')->all())));
        foreach ($this->allowedProdis() as $p) {
            $nama = $this->norm($p->nama);
            if ($nama !== '' && str_contains($n, $nama) && (! $best || mb_strlen($nama) > mb_strlen($this->norm($best->nama)))) {
                // Bila teks menyebut jenjang lain (mis. "S2 ..." vs prodi S1), jangan dicocokkan.
                $disebut = array_filter($jenjangDikenal, fn ($j) => preg_match('/(?<![a-z0-9])'.preg_quote($j, '/').'(?![a-z0-9])/i', $homebase));
                if ($disebut && ! in_array(strtolower($p->jenjang), array_map('strtolower', $disebut), true)) {
                    continue;
                }
                $best = $p;
            }
        }

        return $best;
    }

    /** Baca file dengan pembaca yang sesuai isinya (xlsx/xls/ods/csv/HTML ber-ekstensi .xls). */
    private function loadSpreadsheet(string $path, string $ext): ?Spreadsheet
    {
        $candidates = [];
        try {
            $candidates[] = IOFactory::identify($path);
        } catch (\Throwable $e) {
            // lanjut ke tebakan berikut
        }
        $candidates = array_merge($candidates, match ($ext) {
            'csv', 'txt' => ['Csv'],
            'htm', 'html' => ['Html'],
            default => ['Xlsx', 'Xls', 'Ods', 'Html', 'Csv'],
        });

        foreach (array_unique($candidates) as $type) {
            try {
                $reader = IOFactory::createReader($type);
                if ($reader instanceof \PhpOffice\PhpSpreadsheet\Reader\Csv) {
                    $reader->setInputEncoding(\PhpOffice\PhpSpreadsheet\Reader\Csv::GUESS_ENCODING);
                }
                if (! $reader->canRead($path)) {
                    continue;
                }
                $reader->setReadDataOnly(true);
                $book = $reader->load($path);
                if ($book->getSheetCount() > 0) {
                    return $book;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return null;
    }

    private function firstNonEmptyRow(array $data): array
    {
        foreach (array_slice($data, 0, 20) as $row) {
            $vals = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $row), fn ($v) => $v !== ''));
            if (count($vals) >= 2) {
                return $vals;
            }
        }

        return [];
    }

    /** Homebase bisa ditulis sebagai kode, nama, atau "jenjang nama" prodi. */
    private function prodiLookup(): array
    {
        $lookup = [];
        foreach ($this->allowedProdis() as $p) {
            // kode_siakad: kode prodi di SIAKAD (diisi saat sinkron prodi), dipakai kolom HomeBase SIAKAD.
            foreach ([$p->kode_siakad, $p->kode, $p->nama, "{$p->jenjang} {$p->nama}", "{$p->nama} {$p->jenjang}", "{$p->jenjang} - {$p->nama}"] as $k) {
                if ($k !== null && $this->norm($k) !== '') {
                    $lookup[$this->norm($k)] ??= $p;
                }
            }
        }

        return $lookup;
    }

    // ---- penulisan file -------------------------------------------------

    private function buildSpreadsheet(array $rows): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Dosen');

        $headers = array_values(self::COLUMNS);
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->fromArray($headers, null, 'A1');
        foreach ($rows as $r => $row) {
            foreach ($row as $c => $value) {
                // Semua sebagai teks agar NIDN/HP yang diawali 0 tidak berubah.
                $sheet->setCellValueExplicit([$c + 1, $r + 2], (string) $value, DataType::TYPE_STRING);
            }
        }

        $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A1:{$lastCol}1")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A8A');
        $sheet->freezePane('A2');
        $widths = [12, 14, 18, 34, 8, 16, 28, 36, 12, 10, 30, 24, 24, 28, 10, 18, 22, 8];
        foreach ($widths as $i => $w) {
            $sheet->getColumnDimensionByColumn($i + 1)->setWidth($w);
        }
        $sheet->getStyle("A2:{$lastCol}1000")->getNumberFormat()->setFormatCode('@');

        $col = fn (string $field) => \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(array_search($field, array_keys(self::COLUMNS), true) + 1);
        $this->addListValidation($sheet, $col('jenis_kelamin').'2:'.$col('jenis_kelamin').'1000', array_keys(Dosen::JENIS_KELAMIN));
        $this->addListValidation($sheet, $col('pendidikan_terakhir').'2:'.$col('pendidikan_terakhir').'1000', Dosen::PENDIDIKAN);
        $this->addListValidation($sheet, $col('jabatan_akademik').'2:'.$col('jabatan_akademik').'1000', array_values(Dosen::JABATAN));
        $this->addListValidation($sheet, $col('aktif').'2:'.$col('aktif').'1000', ['Ya', 'Tidak']);

        return $spreadsheet;
    }

    private function addListValidation(Worksheet $sheet, string $range, array $options): void
    {
        $v = new DataValidation();
        $v->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_STOP)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setShowErrorMessage(true)
            ->setErrorTitle('Isian tidak valid')
            ->setError('Pilih dari daftar: '.implode(', ', $options))
            ->setFormula1('"'.implode(',', $options).'"');
        $sheet->setDataValidation($range, $v);
    }

    private function download(Spreadsheet $spreadsheet, string $filename)
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
