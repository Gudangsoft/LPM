@extends('layouts.admin')

@section('title', 'Tambah dari Preset LAM')

@section('content')
    <div class="page-header">
        <h1 class="page-title">Tambah dari Preset LAM</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.ami.instrumen.index') }}">Instrumen Audit</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.ami.kerangka.index') }}">Kerangka Instrumen</a></li>
                <li class="breadcrumb-item active">Preset LAM</li>
            </ol>
        </nav>
    </div>

    <form action="{{ route('admin.ami.kerangka.preset.store') }}" method="POST">
        @csrf
        <p class="text-muted small">Pilih instrumen akreditasi yang dipakai kampus ini. Yang tidak dipilih tidak akan muncul di pilihan jadwal AMI.</p>

        @foreach($presets as $lembaga => $items)
        <div class="card mb-3">
            <div class="card-header fw-semibold">{{ $lembaga }}</div>
            <ul class="list-group list-group-flush">
                @foreach($items as $p)
                <li class="list-group-item d-flex align-items-start gap-2">
                    <input type="checkbox" class="form-check-input mt-1" name="kode[]" value="{{ $p['kode'] }}" id="p-{{ $p['kode'] }}" {{ $p['terpasang'] ? 'disabled checked' : '' }}>
                    <label for="p-{{ $p['kode'] }}" class="flex-grow-1">
                        <div>{{ $p['nama'] }} <span class="text-muted small">(skala {{ $p['tipe_penilaian'] === 'kualitatif' ? 'kualitatif' : rtrim(rtrim((string) $p['skala_min'], '0'), '.') . '–' . $p['skala_max'] }})</span></div>
                        <div class="small text-muted">{{ $p['deskripsi'] }}</div>
                        <div class="small">
                            @if($p['terpasang'])<span class="badge bg-success">Sudah terpasang</span>
                            @elseif($p['file_ada'])<span class="badge bg-info text-dark">Butir siap diimpor</span>
                            @else<span class="badge bg-secondary">Tanpa butir bawaan, import Excel setelah ditambahkan</span>@endif
                        </div>
                    </label>
                </li>
                @endforeach
            </ul>
        </div>
        @endforeach

        <div class="form-check mb-3">
            <input type="checkbox" class="form-check-input" id="imporButir" name="impor_butir" value="1" checked>
            <label class="form-check-label" for="imporButir">Impor butir sekaligus bila berkasnya tersedia di folder <code>data/</code></label>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambahkan yang Dipilih</button>
            <a href="{{ route('admin.ami.kerangka.index') }}" class="btn btn-outline-secondary">{{ __('admin.back') }}</a>
        </div>
    </form>
@endsection
