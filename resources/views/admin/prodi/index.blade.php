@extends('layouts.admin')

@section('title', 'Program Studi')

@push('styles')
    @include('admin.prodi._styles')
@endpush

@section('content')
    <div class="pr-hero">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative">
            <div class="d-flex align-items-center gap-3">
                <div class="pr-hero-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <div>
                    <h1>Program Studi</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item active">Program Studi</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if(auth()->user()->hasPermission('prodi.create'))
                <a href="{{ route('admin.prodi.create') }}" class="btn btn-light">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Prodi
                </a>
                <button type="button" class="btn btn-outline-light" data-bs-toggle="modal" data-bs-target="#importProdiModal">
                    <i class="bi bi-upload me-1"></i>Import Excel
                </button>
                @endif
                <a href="{{ route('admin.prodi.export') }}" class="btn btn-outline-light">
                    <i class="bi bi-file-earmark-excel me-1"></i>Export
                </a>
                @if(auth()->user()->isAdmin())
                <form action="{{ route('admin.siakad.sync.prodi') }}" method="POST" class="d-inline"
                      onsubmit="if (!confirm('Tarik data Program Studi dari SIAKAD? Prodi baru ditambahkan, yang sudah ada diperbarui (kaprodi & kode SPMI tidak diubah).')) return false; this.querySelector('button').disabled = true; this.querySelector('button').innerHTML = '<span class=&quot;spinner-border spinner-border-sm me-1&quot;></span>Menarik data...'; return true;">
                    @csrf
                    <button type="submit" class="btn btn-outline-light" title="Terakhir: {{ \Illuminate\Support\Facades\Cache::get('siakad:last_sync:prodi', 'belum pernah') }}">
                        <i class="bi bi-cloud-download me-1"></i>Tarik dari SIAKAD
                    </button>
                </form>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="pr-stat"><div class="pr-stat-icon ic-blue"><i class="bi bi-collection"></i></div>
                <div><div class="pr-stat-num">{{ $stats['total'] }}</div><div class="pr-stat-label">Total Program Studi</div></div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pr-stat"><div class="pr-stat-icon ic-green"><i class="bi bi-check-circle"></i></div>
                <div><div class="pr-stat-num">{{ $stats['aktif'] }}</div><div class="pr-stat-label">Aktif</div></div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pr-stat"><div class="pr-stat-icon ic-amber"><i class="bi bi-award"></i></div>
                <div><div class="pr-stat-num">{{ $stats['terakreditasi'] }}</div><div class="pr-stat-label">Sudah Terakreditasi</div></div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pr-stat"><div class="pr-stat-icon ic-violet"><i class="bi bi-person-badge"></i></div>
                <div><div class="pr-stat-num">{{ $stats['punya_kaprodi'] }}</div><div class="pr-stat-label">Memiliki Kaprodi</div></div></div>
        </div>
    </div>

    @if(session('import_errors'))
    <div class="alert alert-danger">
        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i>{{ session('import_errors_title', 'Kesalahan pada file import:') }}</div>
        <ul class="mb-0 small">
            @foreach(session('import_errors') as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @if(auth()->user()->hasPermission('prodi.create'))
    <div class="modal fade" id="importProdiModal" tabindex="-1" aria-labelledby="importProdiModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('admin.prodi.import') }}" method="POST" enctype="multipart/form-data" class="modal-content" style="border-radius: 1rem; overflow: hidden;">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="importProdiModalLabel"><i class="bi bi-file-earmark-excel text-success me-2"></i>Import Program Studi dari Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <ol class="small ps-3">
                        <li>Unduh <a href="{{ route('admin.prodi.template') }}">template import</a> (atau gunakan hasil Export Excel).</li>
                        <li>Isi data mulai baris ke-2. Kode yang sudah ada akan <strong>diperbarui</strong>, kode baru akan <strong>ditambahkan</strong>.</li>
                        <li>Kolom Email Kaprodi diisi email akun yang sudah terdaftar di menu Pengguna (boleh dikosongkan).</li>
                    </ol>
                    <label for="importProdiFile" class="form-label">File Excel (.xlsx, .xls, .csv; maks. 5 MB)</label>
                    <input type="file" class="form-control" id="importProdiFile" name="file" accept=".xlsx,.xls,.csv" required>
                    @error('file')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-upload me-1"></i>Import</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <div class="pr-card">
        <div class="pr-card-head">
            <form action="{{ route('admin.prodi.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <div class="pr-search flex-grow-1" style="max-width: 340px;">
                    <i class="bi bi-search"></i>
                    <input type="text" name="search" class="form-control" placeholder="Cari nama atau kode prodi..." value="{{ request('search') }}">
                </div>
                <select name="jenjang" class="form-select w-auto" style="min-width: 160px; border-radius: .7rem;" onchange="this.form.submit()">
                    <option value="">Semua Jenjang</option>
                    @foreach($jenjangOptions as $j)
                    <option value="{{ $j }}" {{ request('jenjang') == $j ? 'selected' : '' }}>{{ $j }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn btn-primary" style="border-radius: .7rem;">Cari</button>
                @if(request('search') || request('jenjang'))
                <a href="{{ route('admin.prodi.index') }}" class="btn btn-link text-decoration-none">Reset</a>
                @endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table pr-table mb-0">
                <thead>
                    <tr>
                        <th style="width: 50px;">#</th>
                        <th>Program Studi</th>
                        <th>Fakultas</th>
                        <th>Kaprodi</th>
                        <th>Akreditasi</th>
                        <th>Status</th>
                        <th class="text-end" style="width: 120px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($prodi as $index => $item)
                    <tr>
                        <td class="text-muted">{{ $prodi->firstItem() + $index }}</td>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="pr-avatar {{ $item->jenjang_class }}">{{ $item->jenjang }}</div>
                                <div>
                                    <a href="{{ route('admin.prodi.show', $item) }}" class="text-decoration-none fw-semibold text-dark">{{ $item->nama }}</a>
                                    <div><span class="pr-kode">{{ $item->kode }}</span></div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $item->fakultas ?: '-' }}</td>
                        <td>
                            @if($item->kaprodi)
                            <i class="bi bi-person-circle text-muted me-1"></i>{{ $item->kaprodi->name }}
                            @else
                            <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            @if($item->latestAkreditasi)
                            <span class="badge rounded-pill bg-{{ $item->latestAkreditasi->status_color }} px-3 py-2"><i class="bi bi-award me-1"></i>{{ $item->latestAkreditasi->peringkat }}</span>
                            @else
                            <span class="badge rounded-pill bg-light text-secondary border px-3 py-2">Belum</span>
                            @endif
                        </td>
                        <td>
                            @if($item->is_active)
                            <span class="pr-pill on"><span class="dot"></span>Aktif</span>
                            @else
                            <span class="pr-pill off"><span class="dot"></span>Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-1">
                                <a href="{{ route('admin.prodi.show', $item) }}" class="btn btn-outline-secondary pr-act" title="Detail"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('admin.prodi.edit', $item) }}" class="btn btn-outline-primary pr-act" title="Edit"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('admin.prodi.destroy', $item) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus prodi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger pr-act" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7">
                            <div class="pr-empty">
                                <i class="bi bi-inbox"></i>
                                <div class="fw-semibold">Belum ada data program studi</div>
                                <div class="small">Tambahkan manual, impor dari Excel, atau tarik dari SIAKAD.</div>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($prodi->hasPages())
        <div class="px-3 py-3 border-top">
            {{ $prodi->links() }}
        </div>
        @endif
    </div>
@endsection
