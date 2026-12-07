<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ButirInstrumen;
use App\Models\KerangkaInstrumen;
use App\Models\StandarMutu;
use App\Services\InstrumenImporter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ButirInstrumenController extends Controller implements HasMiddleware
{
    /** Kolom template import Excel (urutan = urutan kolom). */
    private const IMPORT_HEADERS = ['Kriteria', 'Kode', 'Butir / Pertanyaan', 'Indikator', 'Bobot', 'Target', 'Jenis Bukti', 'Sasaran / Dimensi (opsional)'];

    public static function middleware(): array
    {
        return [
            new Middleware('permission:standar-mutu.view', only: ['index']),
            new Middleware('permission:standar-mutu.manage', only: ['create', 'store', 'edit', 'update', 'destroy', 'importForm', 'import', 'template']),
        ];
    }

    public function index(Request $request)
    {
        $kerangkas = KerangkaInstrumen::active()->ordered()->get();
        $kerangka = $request->filled('kerangka_id')
            ? $kerangkas->firstWhere('id', (int) $request->kerangka_id)
            : KerangkaInstrumen::internal();
        $kerangka ??= $kerangkas->first();

        $standarMutus = StandarMutu::ordered()->get();

        $query = ButirInstrumen::with(['standarMutu', 'kerangka'])
            ->leftJoin('standar_mutu', 'butir_instrumen.standar_mutu_id', '=', 'standar_mutu.id')
            ->where('butir_instrumen.kerangka_instrumen_id', $kerangka?->id)
            ->orderBy('standar_mutu.urutan')
            ->orderBy('butir_instrumen.kriteria')
            ->orderBy('butir_instrumen.urutan')
            ->orderBy('butir_instrumen.id')
            ->select('butir_instrumen.*');

        if ($request->filled('standar_mutu_id')) {
            $query->where('butir_instrumen.standar_mutu_id', $request->standar_mutu_id);
        }

        if ($request->filled('search')) {
            $query->where('butir_instrumen.pertanyaan', 'like', "%{$request->search}%");
        }

        $butir = $query->paginate(20)->withQueryString();

        return view('admin.ami.instrumen.index', compact('butir', 'standarMutus', 'kerangkas', 'kerangka'));
    }

    public function create(Request $request)
    {
        return view('admin.ami.instrumen.create', $this->formData($request->integer('kerangka_id') ?: null));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        ButirInstrumen::create($data);

        return redirect()->route('admin.ami.instrumen.index', ['kerangka_id' => $data['kerangka_instrumen_id']])
            ->with('success', 'Butir instrumen berhasil ditambahkan.');
    }

    public function edit(ButirInstrumen $instrumen)
    {
        return view('admin.ami.instrumen.edit', ['butir' => $instrumen] + $this->formData($instrumen->kerangka_instrumen_id));
    }

    public function update(Request $request, ButirInstrumen $instrumen)
    {
        $data = $this->validated($request);

        // Butir yang sudah dinilai tidak boleh pindah kerangka (nilainya beda skala).
        if ((int) $data['kerangka_instrumen_id'] !== (int) $instrumen->kerangka_instrumen_id
            && \App\Models\AuditButir::where('butir_instrumen_id', $instrumen->id)->exists()) {
            return back()->withInput()->withErrors(['kerangka_instrumen_id' => 'Butir sudah dipakai dalam audit, tidak dapat dipindah ke kerangka lain.']);
        }

        $instrumen->update($data);

        return redirect()->route('admin.ami.instrumen.index', ['kerangka_id' => $instrumen->kerangka_instrumen_id])
            ->with('success', 'Butir instrumen berhasil diperbarui.');
    }

    public function destroy(ButirInstrumen $instrumen)
    {
        $kerangkaId = $instrumen->kerangka_instrumen_id;
        $instrumen->delete();

        return redirect()->route('admin.ami.instrumen.index', ['kerangka_id' => $kerangkaId])
            ->with('success', 'Butir instrumen berhasil dihapus.');
    }

    // --- Import Excel (khusus kerangka LAM) -------------------------------

    public function importForm(KerangkaInstrumen $kerangka)
    {
        abort_if($kerangka->is_internal, 404);

        return view('admin.ami.instrumen.import', compact('kerangka'));
    }

    public function template(KerangkaInstrumen $kerangka)
    {
        abort_if($kerangka->is_internal, 404);

        $sheet = ($book = new Spreadsheet())->getActiveSheet();
        $sheet->setTitle('Butir');
        $sheet->fromArray(self::IMPORT_HEADERS, null, 'A1');
        $sheet->fromArray([
            ['Kriteria 1. Visi, Misi, Tujuan dan Strategi', '1.1', 'Contoh butir penilaian', 'Indikator / deskripsi penilaian', 1, $kerangka->isKualitatif() ? '' : '>= 3', 'Dokumen', 'Masukan'],
        ], null, 'A2');
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        foreach (['A' => 38, 'B' => 8, 'C' => 60, 'D' => 50, 'E' => 8, 'F' => 12, 'G' => 18, 'H' => 24] as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $path = tempnam(sys_get_temp_dir(), 'tpl') . '.xlsx';
        (new Xlsx($book))->save($path);

        return response()->download($path, 'template-butir-' . strtolower($kerangka->kode) . '.xlsx')->deleteFileAfterSend(true);
    }

    public function import(Request $request, KerangkaInstrumen $kerangka, InstrumenImporter $importer)
    {
        abort_if($kerangka->is_internal, 404);
        $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:10240']);

        $r = $importer->import($kerangka, $request->file('file')->getRealPath());

        return redirect()->route('admin.ami.instrumen.index', ['kerangka_id' => $kerangka->id])
            ->with('success', "Import {$r['format']} selesai: {$r['dibuat']} butir baru, {$r['diperbarui']} diperbarui, {$r['dilewati']} baris kosong dilewati.");
    }

    // ---------------------------------------------------------------------

    private function formData(?int $kerangkaId): array
    {
        return [
            'kerangkas' => KerangkaInstrumen::active()->ordered()->get(),
            'standarMutus' => StandarMutu::ordered()->get(),
            'kerangkaId' => $kerangkaId ?? KerangkaInstrumen::internal()?->id,
        ];
    }

    private function validated(Request $request): array
    {
        $kerangka = KerangkaInstrumen::findOrFail($request->input('kerangka_instrumen_id'));

        $data = $request->validate([
            'kerangka_instrumen_id' => 'required|exists:kerangka_instrumen,id',
            // Internal: dikelompokkan per Standar Mutu. LAM: per Kriteria (teks bebas).
            'standar_mutu_id' => [$kerangka->is_internal ? 'required' : 'nullable', 'exists:standar_mutu,id'],
            'kriteria' => [$kerangka->is_internal ? 'nullable' : 'required', 'string', 'max:255'],
            'kode' => 'nullable|string|max:20',
            'pertanyaan' => 'required|string',
            'indikator' => 'nullable|string',
            'bobot' => 'nullable|numeric|min:0|max:999.99',
            'target' => 'nullable|string|max:255',
            'jenis_bukti' => 'nullable|string|max:255',
            'urutan' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        if ($kerangka->is_internal) {
            $data['kriteria'] = null;
        } else {
            $data['standar_mutu_id'] = null;
        }

        $data['bobot'] = $data['bobot'] ?? 1;
        $data['urutan'] = $data['urutan'] ?? 0;
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
