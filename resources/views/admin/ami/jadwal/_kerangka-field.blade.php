@php
    $kerangkaOptions = \App\Models\KerangkaInstrumen::active()->ordered()->get();
    $kerangkaSelected = old('kerangka_instrumen_id', $jadwal->kerangka_instrumen_id ?? null);
@endphp
<div class="row">
    <div class="col-md-12 mb-3">
        <label for="kerangka_instrumen_id" class="form-label">Instrumen Audit</label>
        <select class="form-select @error('kerangka_instrumen_id') is-invalid @enderror" id="kerangka_instrumen_id" name="kerangka_instrumen_id">
            <option value="">Instrumen Internal SPMI (bawaan)</option>
            @foreach($kerangkaOptions->where('is_internal', false)->groupBy('lembaga') as $lembaga => $items)
            <optgroup label="{{ $lembaga }}">
                @foreach($items as $k)
                <option value="{{ $k->id }}" {{ (string) $kerangkaSelected === (string) $k->id ? 'selected' : '' }}>
                    {{ $k->nama }}@if($k->jenjang) &middot; Jenjang {{ $k->jenjang }}@endif (skala {{ $k->skala_label }})
                </option>
                @endforeach
            </optgroup>
            @endforeach
        </select>
        <div class="form-text">Pilih instrumen LAM bila audit ini mengacu pada kriteria akreditasi. Tidak dapat diubah setelah penilaian mulai diisi.</div>
        @error('kerangka_instrumen_id')
        <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

