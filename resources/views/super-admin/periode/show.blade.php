@extends('layouts.app')
@section('title','Petugas Periode '.$periode->tahun.' · Super Admin')
@section('content')
<div class="sa-page container-fluid px-0"><div class="mb-3"><a href="{{ route('super-admin.periode.index') }}" class="small text-decoration-none">← Daftar Periode</a><h2 class="fw-bold mt-2 mb-1">Periode {{ $periode->tahun }}</h2><p class="text-secondary">Import dapat dilakukan berulang kali. Data petugas yang sudah ada diperbarui berdasarkan email; petugas lain yang tidak ada di file tidak dihapus.</p></div>
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if(session('import_report'))
@php($r=session('import_report'))
<div class="card border-0 shadow-sm p-3 p-lg-4 mb-3">
    <strong class="fs-5">Ringkasan import</strong>
    <div class="d-flex flex-wrap gap-3 mt-2 mb-3">
        <span>Akun baru: <b>{{ $r['created'] }}</b></span>
        <span>Diperbarui: <b>{{ $r['updated'] }}</b></span>
        <span>Tidak valid: <b>{{ $r['invalid'] }}</b></span>
    </div>
    @if(!empty($r['default_password']))
        <div class="alert alert-warning mb-3">
            <div class="fw-bold mb-1">Password login untuk {{ $r['created'] + $r['updated'] }} akun yang berhasil diproses</div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <code class="fs-6 user-select-all">{{ $r['default_password'] }}</code>
            </div>
            <small class="d-block mt-2">Password ini diterapkan pada seluruh akun yang berhasil diproses dalam import ini, baik akun baru maupun akun yang diperbarui. Username setiap akun tercantum pada tabel di bawah. Bagikan kredensial secara pribadi dan minta petugas mengganti password saat login pertama.</small>
        </div>
    @endif
    @if(!empty($r['credentials']))
        <h6 class="fw-bold mb-2">Informasi akun petugas</h6>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-2">
                <thead><tr><th>Nama</th><th>Email</th><th>Username</th><th>Status akun</th><th>Password login</th></tr></thead>
                <tbody>
                @foreach($r['credentials'] as $account)
                    <tr>
                        <td>{{ $account['name'] }}</td>
                        <td>{{ $account['email'] }}</td>
                        <td><code>{{ $account['username'] ?: '—' }}</code></td>
                        <td>{{ $account['account_status'] }}</td>
                        <td><code>{{ $r['default_password'] ?? '—' }}</code><div class="small text-secondary">Wajib diganti saat login pertama</div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
    @if(count($r['skipped']))
        <ul class="small text-danger mt-2 mb-0">@foreach($r['skipped'] as $msg)<li>{{ $msg }}</li>@endforeach</ul>
    @endif
</div>
@endif
<style>
.sa-import-btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:44px;border:1px solid transparent!important;border-radius:10px!important;color:#fff!important;font-weight:700!important;text-decoration:none!important;box-shadow:0 3px 8px rgba(0,0,0,.12);transition:filter .15s ease,transform .15s ease}
.sa-import-btn:hover,.sa-import-btn:focus{color:#fff!important;filter:brightness(.94);transform:translateY(-1px)}
.sa-import-btn-mitra{background:#e88719!important;border-color:#e88719!important}
.sa-import-btn-organik{background:#278a55!important;border-color:#278a55!important}
</style>
<div class="row g-3 mb-4"><div class="col-md-6"><div class="card border-0 shadow-sm p-4 h-100"><div class="text-secondary small">Petugas Mitra</div><div class="fs-2 fw-bold">{{ $counts['mitra'] ?? 0 }}</div><a class="sa-import-btn sa-import-btn-mitra mt-3" href="{{ route('super-admin.import.create',[$periode,'mitra']) }}">Import Petugas Mitra</a></div></div><div class="col-md-6"><div class="card border-0 shadow-sm p-4 h-100"><div class="text-secondary small">Petugas Organik BPS</div><div class="fs-2 fw-bold">{{ $counts['organik_bps'] ?? 0 }}</div><a class="sa-import-btn sa-import-btn-organik mt-3" href="{{ route('super-admin.import.create',[$periode,'organik']) }}">Import Petugas Organik</a></div></div></div>
<div class="card border-0 shadow-sm p-3 p-lg-4 mb-3"><h5 class="fw-bold">Daftar Petugas Periode {{ $periode->tahun }}</h5><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Nama</th><th>Email</th><th>Jenis</th><th>ID Sobat / NIP</th><th class="text-end">Aksi</th></tr></thead><tbody>@forelse($petugas as $item)<tr><td>{{ $item->nama_lengkap }}</td><td>{{ $item->user?->email ?? '—' }}</td><td>{{ $item->pivot->jenis_petugas === 'mitra' ? 'Mitra' : 'Organik BPS' }}</td><td>{{ $item->pivot->identitas_import ?: '—' }}</td><td class="text-end text-nowrap"><a href="{{ route('super-admin.periode.petugas.edit', [$periode, $item]) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square me-1"></i>Edit</a> <form method="POST" action="{{ route('super-admin.periode.petugas.destroy', [$periode, $item]) }}" class="d-inline" onsubmit="return confirm('Hapus petugas ini dari periode {{ $periode->tahun }}? Akun global dan riwayat penugasan tetap dipertahankan.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Hapus</button></form></td></tr>@empty<tr><td colspan="5" class="text-center text-secondary py-4">Belum ada petugas pada periode ini.</td></tr>@endforelse</tbody></table></div></div>
<div class="alert alert-info small">Akun petugas disimpan satu kali secara global. Keanggotaan periode dicatat terpisah. Admin tetap dapat memilih seluruh akun petugas, termasuk akun dari tahun-tahun sebelumnya, saat membuat penugasan.</div></div>
@endsection
