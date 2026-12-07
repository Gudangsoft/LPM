<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KerangkaInstrumen;
use App\Services\InstrumenImporter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

/** Kelola kerangka instrumen: Internal SPMI dan instrumen LAM (per lembaga & jenjang). */
class KerangkaInstrumenController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:standar-mutu.view', only: ['index']),
            new Middleware('permission:standar-mutu.manage', only: ['create', 'store', 'edit', 'update', 'destroy', 'preset', 'storePreset']),
        ];
    }

    public function index()
    {
        $kerangkas = KerangkaInstrumen::withCount(['butir', 'jadwal'])->ordered()->get();

        return view('admin.ami.kerangka.index', compact('kerangkas'));
    }

    /** Daftar preset LAM yang belum dipasang di instalasi ini. */
    public function preset()
    {
        $terpasang = KerangkaInstrumen::pluck('kode')->all();

        $presets = collect(config('instrumen_preset.presets'))
            ->map(function ($p) use ($terpasang) {
                $p['terpasang'] = in_array($p['kode'], $terpasang, true);
                $p['file_ada'] = $p['file'] && is_file(base_path('data/' . $p['file']));

                return $p;
            })
            ->groupBy('lembaga');

        return view('admin.ami.kerangka.preset', compact('presets'));
    }

    public function storePreset(Request $request, InstrumenImporter $importer)
    {
        $data = $request->validate(['kode' => 'required|array|min:1', 'kode.*' => 'string']);
        $impor = $request->boolean('impor_butir', true);

        $katalog = collect(config('instrumen_preset.presets'))->keyBy('kode');
        $ringkas = [];

        foreach ($data['kode'] as $kode) {
            $p = $katalog->get($kode);
            if (! $p || KerangkaInstrumen::where('kode', $kode)->exists()) {
                continue;
            }

            $kerangka = KerangkaInstrumen::create([
                'kode' => $p['kode'], 'nama' => $p['nama'], 'lembaga' => $p['lembaga'], 'jenjang' => $p['jenjang'],
                'tipe_penilaian' => $p['tipe_penilaian'], 'skala_min' => $p['skala_min'], 'skala_max' => $p['skala_max'],
                'deskripsi' => $p['deskripsi'], 'is_active' => true,
                'urutan' => (int) KerangkaInstrumen::max('urutan') + 1,
            ]);

            $teks = $p['nama'];
            $file = $p['file'] ? base_path('data/' . $p['file']) : null;
            if ($impor && $file && is_file($file)) {
                $r = $importer->import($kerangka, $file);
                $teks .= " ({$r['dibuat']} butir)";
            }
            $ringkas[] = $teks;
        }

        return redirect()->route('admin.ami.kerangka.index')
            ->with('success', $ringkas ? 'Ditambahkan: ' . implode(', ', $ringkas) . '.' : 'Tidak ada preset baru yang ditambahkan.');
    }

    public function create()
    {
        return view('admin.ami.kerangka.create', ['kerangka' => new KerangkaInstrumen([
            'tipe_penilaian' => 'skala', 'skala_min' => 1, 'skala_max' => 4, 'is_active' => true,
        ])]);
    }

    public function store(Request $request)
    {
        KerangkaInstrumen::create($this->validated($request));

        return redirect()->route('admin.ami.kerangka.index')->with('success', 'Kerangka instrumen ditambahkan.');
    }

    public function edit(KerangkaInstrumen $kerangka)
    {
        return view('admin.ami.kerangka.edit', compact('kerangka'));
    }

    public function update(Request $request, KerangkaInstrumen $kerangka)
    {
        $data = $this->validated($request, $kerangka);

        // Mengubah skala setelah ada nilai tersimpan membuat nilai lama tidak sebanding.
        $skalaBerubah = ! $kerangka->isKualitatif() && (
            (float) $data['skala_min'] !== $kerangka->skala_min || (float) $data['skala_max'] !== $kerangka->skala_max
        );
        if ($skalaBerubah && $this->punyaNilai($kerangka)) {
            return back()->withInput()->withErrors(['skala_max' => 'Skala tidak dapat diubah karena sudah ada nilai audit yang tersimpan.']);
        }

        $kerangka->update($data);

        return redirect()->route('admin.ami.kerangka.index')->with('success', 'Kerangka instrumen diperbarui.');
    }

    public function destroy(KerangkaInstrumen $kerangka)
    {
        if ($kerangka->is_internal) {
            return back()->with('error', 'Instrumen internal tidak dapat dihapus.');
        }
        if ($kerangka->butir()->exists() || $kerangka->jadwal()->exists()) {
            return back()->with('error', 'Kerangka masih memiliki butir atau dipakai jadwal AMI. Nonaktifkan saja bila tidak dipakai lagi.');
        }

        $kerangka->delete();

        return redirect()->route('admin.ami.kerangka.index')->with('success', 'Kerangka instrumen dihapus.');
    }

    private function validated(Request $request, ?KerangkaInstrumen $kerangka = null): array
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:50', Rule::unique('kerangka_instrumen', 'kode')->ignore($kerangka?->id)],
            'nama' => 'required|string|max:255',
            'lembaga' => 'required|string|max:100',
            'jenjang' => 'nullable|string|max:50',
            'tipe_penilaian' => 'required|in:skala,kualitatif',
            'skala_min' => 'nullable|numeric|min:0',
            'skala_max' => 'nullable|numeric|gt:skala_min',
            'deskripsi' => 'nullable|string',
            'urutan' => 'nullable|integer|min:0',
        ]);

        if ($data['tipe_penilaian'] === 'kualitatif') {
            $data['skala_min'] = 0;
            $data['skala_max'] = 0;
        } else {
            $data['skala_min'] = $data['skala_min'] ?? 1;
            abort_if(! isset($data['skala_max']), 422, 'Skala maksimum wajib diisi.');
        }

        $data['urutan'] = $data['urutan'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);

        // Kerangka internal selalu aktif.
        if ($kerangka?->is_internal) {
            $data['is_active'] = true;
        }

        return $data;
    }

    private function punyaNilai(KerangkaInstrumen $kerangka): bool
    {
        return \App\Models\AuditButir::whereHas('butir', fn ($q) => $q->where('kerangka_instrumen_id', $kerangka->id))
            ->where(fn ($q) => $q->whereNotNull('nilai_mandiri')->orWhereNotNull('nilai_auditor'))
            ->exists();
    }
}
