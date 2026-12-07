@extends('layouts.admin')

@section('title', 'Import Butir — ' . $kerangka->nama)

@section('content')
    <div class="page-header">
        <h1 class="page-title">Import Butir dari Excel</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.ami.instrumen.index', ['kerangka_id' => $kerangka->id]) }}">Instrumen Audit</a></li>
                <li class="breadcrumb-item active">Import</li>
            </ol>
        </nav>
    </div>

    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">{{ $kerangka->nama }} <span class="text-muted small">({{ $kerangka->skala_label }})</span></div>
                <div class="card-body">
                    <ol class="small">
                        <li>Unduh template, lalu isi satu butir per baris.</li>
                        <li>Kolom <strong>Kriteria</strong> boleh dikosongkan pada baris berikutnya; baris tersebut ikut kriteria di atasnya.</li>
                        <li>Kolom <strong>Kode</strong> yang sama dalam satu instrumen akan <em>memperbarui</em> butir, jadi berkas aman diimport ulang.</li>
                    </ol>
                    <a href="{{ route('admin.ami.instrumen.template', $kerangka) }}" class="btn btn-outline-success btn-sm mb-3"><i class="bi bi-download me-1"></i>Unduh Template</a>

                    <form action="{{ route('admin.ami.instrumen.import.store', $kerangka) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Berkas Excel (.xlsx / .xls)</label>
                            <input type="file" name="file" accept=".xlsx,.xls" class="form-control" required>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-primary"><i class="bi bi-upload me-1"></i>Import</button>
                            <a href="{{ route('admin.ami.instrumen.index', ['kerangka_id' => $kerangka->id]) }}" class="btn btn-outline-secondary">{{ __('admin.back') }}</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
