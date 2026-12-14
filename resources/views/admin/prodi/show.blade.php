@extends('layouts.admin')

@section('title', 'Detail Program Studi')

@push('styles')
    @include('admin.prodi._styles')
@endpush

@section('content')
    @php $akrTerbaru = $prodi->akreditasi->sortByDesc('tanggal_kadaluarsa')->first(); @endphp

    <div class="pr-hero">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 position-relative">
            <div class="d-flex align-items-center gap-3">
                <div class="pr-avatar {{ $prodi->jenjang_class }}" style="width:64px;height:64px;font-size:1.1rem;border:2px solid rgba(255,255,255,.4);">{{ $prodi->jenjang }}</div>
                <div>
                    <h1>{{ $prodi->nama }}</h1>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('admin.prodi.index') }}">Program Studi</a></li>
                            <li class="breadcrumb-item active">Detail</li>
                        </ol>
                    </nav>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.prodi.index') }}" class="btn btn-outline-light"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
                @if(auth()->user()->hasPermission('prodi.edit'))
                <a href="{{ route('admin.prodi.edit', $prodi) }}" class="btn btn-light"><i class="bi bi-pencil me-1"></i>Edit</a>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="pr-stat"><div class="pr-stat-icon ic-amber"><i class="bi bi-award"></i></div>
                <div><div class="pr-stat-num">{{ $akrTerbaru->peringkat ?? '-' }}</div><div class="pr-stat-label">Akreditasi Terbaru</div></div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pr-stat"><div class="pr-stat-icon ic-blue"><i class="bi bi-patch-check"></i></div>
                <div><div class="pr-stat-num">{{ $prodi->akreditasi->count() }}</div><div class="pr-stat-label">Riwayat Akreditasi</div></div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pr-stat"><div class="pr-stat-icon ic-violet"><i class="bi bi-clipboard-check"></i></div>
                <div><div class="pr-stat-num">{{ $prodi->jadwalAmi->count() }}</div><div class="pr-stat-label">Audit (AMI)</div></div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pr-stat"><div class="pr-stat-icon {{ $prodi->is_active ? 'ic-green' : 'ic-amber' }}"><i class="bi bi-{{ $prodi->is_active ? 'check-circle' : 'pause-circle' }}"></i></div>
                <div><div class="pr-stat-num">{{ $prodi->is_active ? 'Aktif' : 'Nonaktif' }}</div><div class="pr-stat-label">Status</div></div></div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="pr-card">
                <div class="pr-card-head"><h5 class="pr-card-title"><i class="bi bi-info-circle"></i>Informasi Prodi</h5></div>
                <div class="card-body px-4 py-2">
                    <ul class="pr-info">
                        <li><span class="ico"><i class="bi bi-upc-scan"></i></span><div><small>Kode</small><span class="pr-kode">{{ $prodi->kode }}</span></div></li>
                        <li><span class="ico"><i class="bi bi-mortarboard"></i></span><div><small>Jenjang</small><strong>{{ $prodi->jenjang }}</strong></div></li>
                        <li><span class="ico"><i class="bi bi-building"></i></span><div><small>Fakultas / Jurusan</small><strong>{{ $prodi->fakultas ?: '-' }}</strong></div></li>
                        <li><span class="ico"><i class="bi bi-person-badge"></i></span><div><small>Kaprodi</small><strong>{{ $prodi->kaprodi->name ?? '-' }}</strong></div></li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="pr-card mb-4">
                <div class="pr-card-head d-flex justify-content-between align-items-center">
                    <h5 class="pr-card-title"><i class="bi bi-award"></i>Riwayat Akreditasi</h5>
                    <a href="{{ route('admin.akreditasi.create') }}?prodi_id={{ $prodi->id }}" class="btn btn-sm btn-primary"><i class="bi bi-plus"></i> Tambah</a>
                </div>
                <div class="table-responsive">
                    <table class="table pr-table mb-0">
                        <thead>
                            <tr><th>Lembaga</th><th>Peringkat</th><th>No. SK</th><th>Kadaluarsa</th><th>Status</th></tr>
                        </thead>
                        <tbody>
                            @forelse($prodi->akreditasi as $akr)
                            <tr>
                                <td class="fw-semibold">{{ $akr->lembaga }}</td>
                                <td><span class="badge rounded-pill bg-primary px-3">{{ $akr->peringkat }}</span></td>
                                <td>{{ $akr->nomor_sk }}</td>
                                <td>{{ $akr->tanggal_kadaluarsa->format('d M Y') }}</td>
                                <td><span class="badge rounded-pill bg-{{ $akr->status_color }} px-3">{{ ucfirst($akr->status) }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="5"><div class="pr-empty py-4"><i class="bi bi-award"></i>Belum ada data akreditasi</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="pr-card">
                <div class="pr-card-head"><h5 class="pr-card-title"><i class="bi bi-clipboard-check"></i>Riwayat Audit (AMI)</h5></div>
                <div class="table-responsive">
                    <table class="table pr-table mb-0">
                        <thead>
                            <tr><th>Periode</th><th>Tanggal Audit</th><th>Waktu</th><th>Status</th><th class="text-end">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @forelse($prodi->jadwalAmi as $jadwal)
                            <tr>
                                <td class="fw-semibold">{{ $jadwal->periodeAmi->nama ?? '-' }}</td>
                                <td>{{ $jadwal->tanggal_audit->format('d M Y') }}</td>
                                <td>{{ $jadwal->time_range }}</td>
                                <td><span class="badge rounded-pill bg-{{ $jadwal->status_color }} px-3">{{ ucfirst($jadwal->status) }}</span></td>
                                <td class="text-end">
                                    <a href="{{ route('admin.ami.jadwal.show', $jadwal) }}" class="btn btn-outline-primary pr-act"><i class="bi bi-eye"></i></a>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5"><div class="pr-empty py-4"><i class="bi bi-clipboard"></i>Belum ada riwayat audit</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
