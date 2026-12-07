<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Laporan AMI - {{ $d['prodi'] }}</title>
<style>
    @page { margin: 70px 55px 60px 55px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #222; }
    .kop { text-align: center; border-bottom: 3px double #1a3c6e; padding-bottom: 8px; margin-bottom: 14px; }
    .kop .inst { font-size: 13px; font-weight: bold; }
    .kop .unit { font-size: 15px; font-weight: bold; color: #1a3c6e; }
    .kop .alamat { font-size: 9px; color: #555; }
    .judul { text-align: center; margin: 24px 0 18px; }
    .judul h1 { font-size: 17px; margin: 0 0 4px; }
    .judul p { margin: 0; color: #555; }
    h2 { font-size: 12.5px; color: #1a3c6e; border-bottom: 1.5px solid #1a3c6e; padding-bottom: 3px; margin: 20px 0 8px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
    th, td { border: 1px solid #bbb; padding: 4px 6px; vertical-align: top; text-align: left; }
    th { background: #e8eef7; }
    table.info td { border: none; padding: 2px 4px; }
    table.info td:first-child { width: 26%; font-weight: bold; }
    .c { text-align: center; }
    .muted { color: #777; }
    .page-break { page-break-before: always; }
    .ttd { margin-top: 30px; }
    .ttd td { border: none; text-align: center; width: 50%; padding-top: 4px; }
    .ttd .ruang { height: 60px; }
    .footer { position: fixed; bottom: -35px; left: 0; right: 0; font-size: 8.5px; color: #888; text-align: center; }
</style>
</head>
<body>
<div class="footer">Laporan AMI {{ $d['prodi'] }} &middot; {{ $d['periode'] }} &middot; Dicetak {{ $d['tanggal_cetak'] }}</div>

<div class="kop">
    <table style="width:100%; border:none; margin:0">
        <tr>
            <td style="border:none; width:70px; padding:0; text-align:left">@if($d['logo'])<img src="{{ $d['logo'] }}" style="max-height:60px; max-width:65px">@endif</td>
            <td style="border:none; padding:0; text-align:center">
                <div class="inst">{{ $d['institusi'] }}</div>
                <div class="unit">{{ strtoupper($d['unit']) }}</div>
                @if($d['alamat'])<div class="alamat">{{ $d['alamat'] }}</div>@endif
            </td>
            <td style="border:none; width:70px; padding:0; text-align:right">@if($d['logo2'])<img src="{{ $d['logo2'] }}" style="max-height:60px; max-width:65px">@endif</td>
        </tr>
    </table>
</div>

<div class="judul">
    <h1>LAPORAN AUDIT MUTU INTERNAL</h1>
    <p>{{ $d['prodi'] }}@if($d['jenjang']) ({{ $d['jenjang'] }})@endif</p>
    <p>{{ $d['periode'] }}@if($d['tahun_akademik']) &middot; TA {{ $d['tahun_akademik'] }}@endif</p>
</div>

<h2>A. Identitas Audit</h2>
<table class="info">
    <tr><td>Program Studi</td><td>: {{ $d['prodi'] }}</td></tr>
    @if($d['fakultas'])<tr><td>Fakultas</td><td>: {{ $d['fakultas'] }}</td></tr>@endif
    <tr><td>Periode</td><td>: {{ $d['periode'] }}</td></tr>
    @if($d['kerangka'])<tr><td>Instrumen</td><td>: {{ $d['kerangka'] }} (skala {{ $d['skala'] }})</td></tr>@endif
    <tr><td>Tanggal Audit</td><td>: {{ $d['tanggal_audit'] ?? '-' }}@if($d['waktu']) ({{ $d['waktu'] }})@endif</td></tr>
    <tr><td>Tempat</td><td>: {{ $d['tempat'] ?: '-' }}</td></tr>
    <tr><td>Ketua Program Studi</td><td>: {{ $d['kaprodi'] ?: '-' }}</td></tr>
</table>

<h2>B. Tim Auditor</h2>
@if(count($d['auditors']))
<table>
    <tr><th class="c" style="width:30px">No</th><th>Nama</th><th>NIP/NIDN</th><th>Peran</th></tr>
    @foreach($d['auditors'] as $i => $a)
    <tr><td class="c">{{ $i + 1 }}</td><td>{{ $a['nama'] }}</td><td>{{ $a['nip'] ?: '-' }}</td><td>{{ $a['peran'] }}</td></tr>
    @endforeach
</table>
@else
<p class="muted">Belum ada auditor yang ditugaskan.</p>
@endif

<h2>C. Ringkasan Hasil Penilaian per Standar</h2>
@if(count($d['per_standar']))
<table>
    <tr>
        <th class="c" style="width:30px">No</th><th>Standar Mutu</th><th class="c">Butir</th>
        <th class="c">Nilai Mandiri</th><th class="c">Nilai Auditor</th>
        <th class="c">Sesuai</th><th class="c">Perlu Perbaikan</th><th class="c">Tidak Sesuai</th>
    </tr>
    @foreach($d['per_standar'] as $i => $s)
    <tr>
        <td class="c">{{ $i + 1 }}</td><td>{{ $s['nama'] }}</td><td class="c">{{ $s['jumlah_butir'] }}</td>
        <td class="c">{{ $s['nilai_mandiri'] ?? '-' }}</td><td class="c">{{ $s['nilai_auditor'] ?? '-' }}</td>
        <td class="c">{{ $s['sesuai'] }}</td><td class="c">{{ $s['perlu_perbaikan'] }}</td><td class="c">{{ $s['tidak_sesuai'] }}</td>
    </tr>
    @endforeach
    <tr>
        <th colspan="3">Rata-rata Keseluruhan (tertimbang bobot)</th>
        <th class="c">{{ $d['nilai_mandiri_total'] ?? '-' }}</th><th class="c">{{ $d['nilai_auditor_total'] ?? '-' }}</th>
        <th colspan="3"></th>
    </tr>
</table>
@if($d['akreditasi'])
<p><strong>Nilai akreditasi (skor × bobot):</strong> {{ $d['akreditasi']['nilai'] }} dari {{ $d['akreditasi']['maks'] }} ({{ $d['akreditasi']['persen'] }}%) &middot; butir terisi {{ $d['akreditasi']['butir_terisi'] }} dari {{ $d['akreditasi']['butir_total'] }}.</p>
@endif
@else
<p class="muted">Instrumen audit belum diisi untuk jadwal ini.</p>
@endif

@if(count($d['per_standar']))
<div class="page-break"></div>
<h2>D. Hasil Verifikasi per Butir Instrumen</h2>
@foreach($d['per_standar'] as $s)
<p style="margin:10px 0 4px"><strong>{{ $s['nama'] }}</strong></p>
<table>
    <tr><th style="width:55px">Kode</th><th>Butir</th><th class="c" style="width:42px">Mandiri</th><th class="c" style="width:42px">Auditor</th><th style="width:80px">Status</th><th>Catatan Auditor</th></tr>
    @foreach($s['butir'] as $b)
    <tr>
        <td>{{ $b['kode'] }}</td><td>{{ $b['pertanyaan'] }}</td>
        <td class="c">{{ $b['nilai_mandiri'] ?? '-' }}</td><td class="c">{{ $b['nilai_auditor'] ?? '-' }}</td>
        <td>{{ $b['status'] }}</td><td>{{ $b['catatan'] ?: '-' }}</td>
    </tr>
    @endforeach
</table>
@endforeach
@endif

<h2>E. Temuan Audit</h2>
<p>Total temuan: <strong>{{ $d['rekap_temuan']['total'] }}</strong>
    (Mayor {{ $d['rekap_temuan']['mayor'] }}, Minor {{ $d['rekap_temuan']['minor'] }},
    Observasi {{ $d['rekap_temuan']['observasi'] }}, Rekomendasi {{ $d['rekap_temuan']['rekomendasi'] }});
    sudah selesai: {{ $d['rekap_temuan']['selesai'] }}.</p>
@forelse($d['temuan'] as $i => $t)
<table>
    <tr><th colspan="2">Temuan {{ $i + 1 }} &middot; {{ $t['kategori'] }} &middot; {{ $t['standar'] }}</th></tr>
    <tr><td style="width:24%"><strong>Deskripsi</strong></td><td>{{ $t['deskripsi'] }}</td></tr>
    @if($t['bukti'])<tr><td><strong>Bukti</strong></td><td>{{ $t['bukti'] }}</td></tr>@endif
    @if($t['akar_masalah'])<tr><td><strong>Akar Masalah</strong></td><td>{{ $t['akar_masalah'] }}</td></tr>@endif
    @if($t['rekomendasi'])<tr><td><strong>Rekomendasi</strong></td><td>{{ $t['rekomendasi'] }}</td></tr>@endif
    <tr><td><strong>Batas Tindak Lanjut</strong></td><td>{{ $t['batas'] ?? '-' }}</td></tr>
    <tr><td><strong>Status</strong></td><td>{{ $t['status'] }}</td></tr>
    @foreach($t['tindak_lanjut'] as $tl)
    <tr><td><strong>Tindak Lanjut</strong></td><td>{{ $tl['deskripsi'] }}<br><span class="muted">{{ $tl['tanggal'] }} &middot; {{ $tl['status'] }}@if($tl['catatan_reviewer']) &middot; Catatan: {{ $tl['catatan_reviewer'] }}@endif</span></td></tr>
    @endforeach
</table>
@empty
<p class="muted">Tidak ada temuan.</p>
@endforelse

<h2>F. Kesimpulan</h2>
<p style="text-align:justify">{{ $d['kesimpulan'] }}</p>

<table class="ttd">
    <tr><td>Mengetahui,<br>Ketua Program Studi</td><td>{{ $d['tanggal_cetak'] }}<br>Ketua Tim Auditor</td></tr>
    <tr><td class="ruang"></td><td class="ruang"></td></tr>
    <tr><td><strong>{{ $d['kaprodi'] ?: '........................' }}</strong></td><td><strong>{{ $d['auditors'][0]['nama'] ?? '........................' }}</strong></td></tr>
</table>
</body>
</html>
