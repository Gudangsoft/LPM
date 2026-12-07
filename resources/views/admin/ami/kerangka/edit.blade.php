@extends('layouts.admin')

@section('title', 'Edit Kerangka Instrumen')

@section('content')
    <div class="page-header">
        <h1 class="page-title">Edit Kerangka Instrumen</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.ami.instrumen.index') }}">Instrumen Audit</a></li>
                <li class="breadcrumb-item"><a href="{{ route('admin.ami.kerangka.index') }}">Kerangka Instrumen</a></li>
                <li class="breadcrumb-item active">Edit Kerangka Instrumen</li>
            </ol>
        </nav>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('admin.ami.kerangka.update', $kerangka) }}" method="POST">
                        @method('PUT')
                        @include('admin.ami.kerangka._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
