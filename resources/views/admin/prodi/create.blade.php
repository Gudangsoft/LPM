@extends('layouts.admin')

@section('title', 'Tambah Program Studi')

@push('styles')
    @include('admin.prodi._styles')
@endpush

@section('content')
    <div class="pr-hero d-flex align-items-center gap-3">
        <div class="pr-hero-icon"><i class="bi bi-plus-lg"></i></div>
        <div>
            <h1>Tambah Program Studi</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('admin.prodi.index') }}">Program Studi</a></li>
                    <li class="breadcrumb-item active">Tambah</li>
                </ol>
            </nav>
        </div>
    </div>

    @include('admin.prodi._form', [
        'action' => route('admin.prodi.store'),
        'method' => 'POST',
        'submitLabel' => 'Simpan',
    ])
@endsection
