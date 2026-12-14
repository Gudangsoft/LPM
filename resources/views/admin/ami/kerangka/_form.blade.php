@csrf
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">Kode <span class="text-danger">*</span></label>
        <input type="text" name="kode" value="{{ old('kode', $kerangka->kode) }}" class="form-control @error('kode') is-invalid @enderror" placeholder="LAM-TEKNIK-D3" required>
        @error('kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-8 mb-3">
        <label class="form-label">Nama Instrumen <span class="text-danger">*</span></label>
        <input type="text" name="nama" value="{{ old('nama', $kerangka->nama) }}" class="form-control @error('nama') is-invalid @enderror" required>
        @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label">Lembaga <span class="text-danger">*</span></label>
        <input type="text" name="lembaga" list="lembagaList" value="{{ old('lembaga', $kerangka->lembaga) }}" class="form-control @error('lembaga') is-invalid @enderror" required>
        <datalist id="lembagaList">
            @foreach(['Internal SPMI', 'LAM PTIP', 'LAM Teknik', 'LAMEMBA'] as $l)<option value="{{ $l }}">@endforeach
        </datalist>
        @error('lembaga')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label">Jenjang</label>
        <input type="text" name="jenjang" list="jenjangList" value="{{ old('jenjang', $kerangka->jenjang) }}" class="form-control" placeholder="Kosongkan bila berlaku untuk semua jenjang">
        <datalist id="jenjangList">
            @foreach(array_values(array_unique(array_merge(\App\Models\Prodi::jenjangOptions(), ['Magister Terapan']))) as $j)<option value="{{ $j }}">@endforeach
        </datalist>
    </div>
</div>
<div class="row">
    <div class="col-md-4 mb-3">
        <label class="form-label">Tipe Penilaian</label>
        <select name="tipe_penilaian" id="tipePenilaian" class="form-select">
            <option value="skala" {{ old('tipe_penilaian', $kerangka->tipe_penilaian) === 'skala' ? 'selected' : '' }}>Skala angka</option>
            <option value="kualitatif" {{ old('tipe_penilaian', $kerangka->tipe_penilaian) === 'kualitatif' ? 'selected' : '' }}>Kualitatif (tanpa skor)</option>
        </select>
    </div>
    <div class="col-md-4 mb-3 skala-field">
        <label class="form-label">Skala Minimum</label>
        <input type="number" step="0.01" min="0" name="skala_min" value="{{ old('skala_min', $kerangka->skala_min) }}" class="form-control @error('skala_min') is-invalid @enderror">
        @error('skala_min')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4 mb-3 skala-field">
        <label class="form-label">Skala Maksimum</label>
        <input type="number" step="0.01" min="0" name="skala_max" value="{{ old('skala_max', $kerangka->skala_max) }}" class="form-control @error('skala_max') is-invalid @enderror">
        @error('skala_max')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="mb-3">
    <label class="form-label">Deskripsi</label>
    <textarea name="deskripsi" rows="2" class="form-control">{{ old('deskripsi', $kerangka->deskripsi) }}</textarea>
</div>
<div class="row align-items-end">
    <div class="col-md-3 mb-3">
        <label class="form-label">{{ __('admin.order') }}</label>
        <input type="number" min="0" name="urutan" value="{{ old('urutan', $kerangka->urutan ?? 0) }}" class="form-control">
    </div>
    <div class="col-md-9 mb-3 form-check ps-5">
        <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" {{ old('is_active', $kerangka->is_active ?? true) ? 'checked' : '' }} {{ $kerangka->is_internal ? 'disabled' : '' }}>
        <label class="form-check-label" for="is_active">{{ __('admin.active') }}</label>
    </div>
</div>
<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>{{ __('admin.save') }}</button>
    <a href="{{ route('admin.ami.kerangka.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>{{ __('admin.back') }}</a>
</div>
<script>
    (function () {
        var sel = document.getElementById('tipePenilaian');
        function sync() {
            document.querySelectorAll('.skala-field').forEach(function (el) {
                el.style.display = sel.value === 'kualitatif' ? 'none' : '';
            });
        }
        sel.addEventListener('change', sync);
        sync();
    })();
</script>
