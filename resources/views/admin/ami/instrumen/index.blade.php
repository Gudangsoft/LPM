@extends('layouts.admin')

@section('title', 'Instrumen Audit')

@section('content')
    <div class="page-header d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h1 class="page-title">Instrumen Audit</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item">SPMI</li>
                    <li class="breadcrumb-item active">Instrumen Audit</li>
                </ol>
            </nav>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.ami.kerangka.index') }}" class="btn btn-outline-secondary"><i class="bi bi-collection me-1"></i>Kelola Kerangka</a>
            @if(auth()->user()->hasPermission('standar-mutu.manage'))
            @if($kerangka && ! $kerangka->is_internal)
            <a href="{{ route('admin.ami.instrumen.import', $kerangka) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Import Excel</a>
            @endif
            <a href="{{ route('admin.ami.instrumen.create', ['kerangka_id' => $kerangka?->id]) }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i>Tambah Butir
            </a>
            @endif
        </div>
    </div>

    @foreach(['success', 'error'] as $f)
        @if(session($f))<div class="alert alert-{{ $f === 'error' ? 'danger' : 'success' }}">{{ session($f) }}</div>@endif
    @endforeach

    <div class="card mb-3">
        <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2">
            <span class="small text-muted me-1">Instrumen:</span>
            @foreach($kerangkas as $k)
            <a href="{{ route('admin.ami.instrumen.index', ['kerangka_id' => $k->id]) }}"
               class="btn btn-sm {{ $kerangka && $kerangka->id === $k->id ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $k->is_internal ? 'Internal SPMI' : $k->nama }}</a>
            @endforeach
        </div>
        @if($kerangka)
        <div class="card-footer small text-muted">
            {{ $kerangka->lembaga }}@if($kerangka->jenjang) &middot; Jenjang {{ $kerangka->jenjang }}@endif &middot; Skala: <strong>{{ $kerangka->skala_label }}</strong>
            @if($kerangka->deskripsi) &middot; {{ $kerangka->deskripsi }}@endif
        </div>
        @endif
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <input type="hidden" name="kerangka_id" value="{{ $kerangka?->id }}">
                @if($kerangka?->is_internal)
                <div class="col-md-5">
                    <label class="form-label small mb-1">Standar Mutu</label>
                    <select name="standar_mutu_id" class="form-select form-select-sm">
                        <option value="">Semua Standar</option>
                        @foreach($standarMutus as $s)
                        <option value="{{ $s->id }}" {{ request('standar_mutu_id') == $s->id ? 'selected' : '' }}>
                            {{ $s->kode ? $s->kode.' — ' : '' }}{{ $s->nama }}
                        </option>
                        @endforeach
                    </select>
                </div>
                @endif
                <div class="col-md-4">
                    <label class="form-label small mb-1">Cari pertanyaan</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
                    <a href="{{ route('admin.ami.instrumen.index', ['kerangka_id' => $kerangka?->id]) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="70">Kode</th>
                            <th>Pertanyaan / Indikator</th>
                            <th>{{ $kerangka?->is_internal ? 'Standar' : 'Kriteria' }}</th>
                            <th width="70">Bobot</th>
                            <th width="110">Target</th>
                            <th width="120">Jenis Bukti</th>
                            <th width="80">Status</th>
                            <th width="110">{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($butir as $b)
                        <tr>
                            <td>{{ $b->kode ?? '-' }}</td>
                            <td>
                                <div>@if($b->sasaran_mutu)<span class="badge bg-light text-dark border me-1">{{ $b->sasaran_mutu }}</span>@endif{{ \Illuminate\Support\Str::limit($b->pertanyaan, 260) }}</div>
                                @if($b->indikator)
                                <small class="text-muted">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $b->indikator), 140) }}</small>
                                @endif
                            </td>
                            <td><small>{{ $b->kelompok }}</small></td>
                            <td>{{ rtrim(rtrim(number_format($b->bobot, 2), '0'), '.') }}</td>
                            <td>{{ $b->target ?? '-' }}</td>
                            <td>{{ $b->jenis_bukti ?? '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $b->is_active ? 'success' : 'secondary' }}">
                                    {{ $b->is_active ? __('admin.active') : __('admin.inactive') }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('admin.ami.instrumen.edit', $b) }}" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                <form action="{{ route('admin.ami.instrumen.destroy', $b) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('admin.confirm_delete') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada butir instrumen.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($butir->hasPages())
        <div class="card-footer">{{ $butir->links() }}</div>
        @endif
    </div>
@endsection
