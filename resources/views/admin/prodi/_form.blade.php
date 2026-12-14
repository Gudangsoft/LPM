@php
    $p = $prodi ?? null;
    $jj = old('jenjang', $p->jenjang ?? '');
@endphp
<form action="{{ $action }}" method="POST" class="pr-form">
    @csrf
    @if(($method ?? 'POST') !== 'POST') @method($method) @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="pr-card">
                <div class="pr-card-head"><h5 class="pr-card-title"><i class="bi bi-mortarboard"></i>Data Program Studi</h5></div>
                <div class="card-body p-4">
                    <div class="pr-section"><span class="num">1</span>Identitas</div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="kode" class="form-label">Kode Prodi <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('kode') is-invalid @enderror" id="kode" name="kode" value="{{ old('kode', $p->kode ?? '') }}" placeholder="mis. TI-D3" required>
                            @error('kode')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="jenjang" class="form-label">Jenjang <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('jenjang') is-invalid @enderror" id="jenjang" name="jenjang" value="{{ $jj }}" list="jenjang-list" maxlength="20" placeholder="Pilih atau ketik jenjang, mis. Profesi" autocomplete="off" required>
                            <datalist id="jenjang-list">
                                @foreach($jenjangOptions as $j)
                                <option value="{{ $j }}"></option>
                                @endforeach
                            </datalist>
                            <div class="form-text">Pilih dari daftar atau ketik jenjang baru.</div>
                            @error('jenjang')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="nama" class="form-label">Nama Program Studi <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('nama') is-invalid @enderror" id="nama" name="nama" value="{{ old('nama', $p->nama ?? '') }}" placeholder="mis. Teknik Informatika" required>
                        @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-4">
                        <label for="fakultas" class="form-label">Fakultas / Jurusan</label>
                        <input type="text" class="form-control @error('fakultas') is-invalid @enderror" id="fakultas" name="fakultas" value="{{ old('fakultas', $p->fakultas ?? '') }}" placeholder="Unit induk prodi (boleh dikosongkan)">
                        @error('fakultas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div class="pr-section"><span class="num">2</span>Pengelola</div>
                    <div class="mb-4">
                        <label for="kaprodi_id" class="form-label">Kepala Program Studi</label>
                        <select class="form-select @error('kaprodi_id') is-invalid @enderror" id="kaprodi_id" name="kaprodi_id">
                            <option value="">Pilih Kaprodi</option>
                            @foreach($users as $user)
                            <option value="{{ $user->id }}" {{ old('kaprodi_id', $p->kaprodi_id ?? '') == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                            @endforeach
                        </select>
                        @error('kaprodi_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Pengguna yang dipilih otomatis mendapat peran Kaprodi.</div>
                    </div>

                    <div class="pr-section"><span class="num">3</span>Status</div>
                    <div class="pr-toggle">
                        <div>
                            <div class="fw-semibold">Program studi aktif</div>
                            <small class="text-muted">Nonaktifkan bila prodi sudah ditutup atau tidak lagi diaudit.</small>
                        </div>
                        <div class="form-check form-switch fs-4 m-0">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $p->is_active ?? true) ? 'checked' : '' }}>
                        </div>
                    </div>
                </div>
                <div class="px-4 py-3 border-top bg-light d-flex gap-2">
                    <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>{{ $submitLabel }}</button>
                    <a href="{{ route('admin.prodi.index') }}" class="btn btn-outline-secondary">Batal</a>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="pr-card mb-4">
                <div class="pr-card-head"><h5 class="pr-card-title"><i class="bi bi-eye"></i>Pratinjau</h5></div>
                <div class="pr-preview">
                    <div class="pr-avatar {{ in_array($jj, \App\Models\Prodi::JENJANG_BAWAAN, true) ? 'jj-'.$jj : ($jj ? 'jj-custom' : 'jj-D3') }}" id="prPreviewAvatar">{{ $jj ?: '?' }}</div>
                    <div class="fw-bold" id="prPreviewNama">{{ old('nama', $p->nama ?? '') ?: 'Nama Program Studi' }}</div>
                    <div class="mt-1"><span class="pr-kode" id="prPreviewKode">{{ old('kode', $p->kode ?? '') ?: 'KODE' }}</span></div>
                </div>
            </div>
            <div class="pr-card">
                <div class="card-body p-4 small text-muted">
                    <div class="fw-semibold text-dark mb-2"><i class="bi bi-lightbulb text-warning me-1"></i>Tips</div>
                    <ul class="ps-3 mb-0">
                        <li class="mb-1">Kode harus unik dan dipakai pada impor Excel.</li>
                        <li class="mb-1">Jenjang menentukan kerangka instrumen akreditasi.</li>
                        <li>Banyak prodi sekaligus? Gunakan <em>Import Excel</em> di halaman daftar.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
    (function () {
        const $ = id => document.getElementById(id);
        const av = $('prPreviewAvatar');
        function sync() {
            $('prPreviewNama').textContent = $('nama').value || 'Nama Program Studi';
            $('prPreviewKode').textContent = $('kode').value || 'KODE';
            const j = $('jenjang').value;
            av.textContent = j || '?';
            av.className = 'pr-avatar ' + (['D3', 'D4', 'S1', 'S2', 'S3'].includes(j) ? 'jj-' + j : (j ? 'jj-custom' : 'jj-D3'));
        }
        ['nama', 'kode', 'jenjang'].forEach(id => $(id).addEventListener('input', sync));
    })();
</script>
@endpush
