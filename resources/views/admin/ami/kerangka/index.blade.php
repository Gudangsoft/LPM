@extends('layouts.admin')

@section('title', 'Kerangka Instrumen')

@section('content')
    <div class="page-header d-flex flex-wrap justify-content-between align-items-start gap-2">
        <div>
            <h1 class="page-title">Kerangka Instrumen</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.ami.instrumen.index') }}">Instrumen Audit</a></li>
                    <li class="breadcrumb-item active">Kerangka</li>
                </ol>
            </nav>
        </div>
        @if(auth()->user()->hasPermission('standar-mutu.manage'))
        <div class="d-flex gap-2">
            <a href="{{ route('admin.ami.kerangka.preset') }}" class="btn btn-outline-primary"><i class="bi bi-box-arrow-in-down me-1"></i>Tambah dari Preset LAM</a>
            <a href="{{ route('admin.ami.kerangka.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Kerangka</a>
        </div>
        @endif
    </div>

    @foreach(['success', 'error'] as $f)
        @if(session($f))<div class="alert alert-{{ $f === 'error' ? 'danger' : 'success' }}">{{ session($f) }}</div>@endif
    @endforeach

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Instrumen</th><th>Lembaga</th><th>Jenjang</th><th>Skala</th>
                            <th class="text-center">Butir</th><th class="text-center">Jadwal</th><th>Status</th><th width="190">{{ __('admin.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($kerangkas as $k)
                        <tr>
                            <td><div class="fw-semibold">{{ $k->nama }}</div><small class="text-muted">{{ $k->kode }}</small></td>
                            <td>{{ $k->lembaga }}</td>
                            <td>{{ $k->jenjang ?: 'Semua' }}</td>
                            <td>{{ $k->skala_label }}</td>
                            <td class="text-center">{{ $k->butir_count }}</td>
                            <td class="text-center">{{ $k->jadwal_count }}</td>
                            <td><span class="badge bg-{{ $k->is_active ? 'success' : 'secondary' }}">{{ $k->is_active ? __('admin.active') : __('admin.inactive') }}</span></td>
                            <td class="text-nowrap">
                                <a href="{{ route('admin.ami.instrumen.index', ['kerangka_id' => $k->id]) }}" class="btn btn-sm btn-outline-primary" title="Lihat butir"><i class="bi bi-list-check"></i></a>
                                @if(auth()->user()->hasPermission('standar-mutu.manage'))
                                @unless($k->is_internal)
                                <a href="{{ route('admin.ami.instrumen.import', $k) }}" class="btn btn-sm btn-outline-success" title="Import butir dari Excel"><i class="bi bi-file-earmark-excel"></i></a>
                                @endunless
                                <a href="{{ route('admin.ami.kerangka.edit', $k) }}" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                                @unless($k->is_internal)
                                <form action="{{ route('admin.ami.kerangka.destroy', $k) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('admin.confirm_delete') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></button>
                                </form>
                                @endunless
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
