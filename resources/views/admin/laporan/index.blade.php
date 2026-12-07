@extends('layouts.admin')

@section('title', 'Laporan')

@section('content')
    <div class="page-header">
        <h1 class="page-title">Laporan</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item active">Laporan</li>
            </ol>
        </nav>
    </div>

    @if(auth()->user()->hasPermission('laporan.export'))
    <div class="card mb-4">
        <div class="card-header"><i class="bi bi-file-earmark-text me-1"></i>Laporan Hasil AMI (PDF / Word)</div>
        <div class="card-body">
            <p class="text-muted small">Laporan lengkap per program studi: identitas audit, tim auditor, skor per standar, hasil verifikasi butir, temuan, tindak lanjut, dan kesimpulan. Dibuat otomatis dari data audit.</p>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Program Studi</th><th>Periode</th><th>Tanggal Audit</th><th>Status</th><th class="text-end">Unduh</th></tr></thead>
                    <tbody>
                    @forelse($jadwals as $j)
                        <tr>
                            <td>{{ $j->prodi->nama ?? '-' }}</td>
                            <td>{{ $j->periodeAmi->nama ?? '-' }}</td>
                            <td>{{ optional($j->tanggal_audit)->format('d M Y') }}</td>
                            <td><span class="badge bg-{{ $j->status_color }}">{{ ucfirst($j->status) }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.laporan.ami.pdf', $j) }}" class="btn btn-sm btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a>
                                <a href="{{ route('admin.laporan.ami.word', $j) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-word me-1"></i>Word</a>
                                @if($bisaLk[$j->id] ?? false)
                                <a href="{{ route('admin.laporan.ami.lk', $j) }}" class="btn btn-sm btn-outline-success" title="Format LK asli LAM, terisi hasil audit"><i class="bi bi-file-earmark-excel me-1"></i>LK LAM</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Belum ada jadwal audit.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body text-center d-flex flex-column">
                    <i class="bi bi-search fs-1 text-primary mb-3"></i>
                    <h5 class="card-title">Laporan Temuan AMI</h5>
                    <p class="card-text text-muted small flex-grow-1">Daftar seluruh temuan audit mutu internal beserta status dan penanggung jawabnya.</p>
                    <a href="{{ route('admin.laporan.temuan.export') }}" class="btn btn-primary">
                        <i class="bi bi-download me-1"></i>Export CSV
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body text-center d-flex flex-column">
                    <i class="bi bi-clipboard-check fs-1 text-info mb-3"></i>
                    <h5 class="card-title">Laporan Tindak Lanjut</h5>
                    <p class="card-text text-muted small flex-grow-1">Status pengajuan dan review tindak lanjut atas temuan audit.</p>
                    <a href="{{ route('admin.laporan.tindak-lanjut.export') }}" class="btn btn-primary">
                        <i class="bi bi-download me-1"></i>Export CSV
                    </a>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100">
                <div class="card-body text-center d-flex flex-column">
                    <i class="bi bi-award fs-1 text-warning mb-3"></i>
                    <h5 class="card-title">Laporan Akreditasi</h5>
                    <p class="card-text text-muted small flex-grow-1">Status akreditasi seluruh program studi beserta masa berlakunya.</p>
                    <a href="{{ route('admin.laporan.akreditasi.export') }}" class="btn btn-primary">
                        <i class="bi bi-download me-1"></i>Export CSV
                    </a>
                </div>
            </div>
        </div>
    </div>
@endsection
