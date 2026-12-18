@extends('layouts.app')
@section('title', 'Dashboard Super Admin · SIPACAK')
@section('content')
<div class="container-fluid px-0 sa-page">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div><div class="text-uppercase small fw-bold text-secondary">SIPACAK · Super Admin</div><h2 class="fw-bold mb-1">Dashboard Pengelolaan Akun</h2><p class="text-secondary mb-0">Kelola akun petugas dan proses onboarding. Fitur kegiatan tetap dikelola Admin.</p></div>
        <a href="{{ route('super-admin.periode.index') }}" class="btn btn-warning fw-semibold"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Kelola Periode Tahunan</a>
    </div>
    <div class="row g-3 mb-4">
        @foreach([['Total akun petugas',$total,'people'],['Petugas Mitra',$mitra,'person-badge'],['Petugas Organik BPS',$organik,'building'],['Biodata belum lengkap',$profilBelum,'clipboard'],['Belum ganti password',$passwordDefault,'key']] as [$label,$value,$icon])
        <div class="col-6 col-xl">
            <div class="card border-0 shadow-sm h-100 p-3">
                <div class="d-flex align-items-center justify-content-between gap-2"><div><div class="small text-secondary mb-1">{{ $label }}</div><div class="fs-3 fw-bold">{{ number_format($value) }}</div></div><span class="rounded-3 bg-warning-subtle text-warning-emphasis d-flex align-items-center justify-content-center" style="width:44px;height:44px"><i class="bi bi-{{ $icon }} fs-4"></i></span></div>
            </div>
        </div>
        @endforeach
    </div>
    <div class="row g-3">
        <div class="col-md-6"><a href="{{ route('super-admin.petugas.index') }}" class="card border-0 shadow-sm p-4 h-100 text-decoration-none text-dark"><div class="d-flex gap-3"><span class="sa-action-icon"><i class="bi bi-people"></i></span><div><h5 class="fw-bold mb-1">Daftar Akun Petugas</h5><p class="text-secondary mb-0">Cari akun, lihat ID Sobat, jenis petugas, status biodata, dan status password.</p></div></div></a></div>
        <div class="col-md-6"><a href="{{ route('super-admin.periode.index') }}" class="card border-0 shadow-sm p-4 h-100 text-decoration-none text-dark"><div class="d-flex gap-3"><span class="sa-action-icon"><i class="bi bi-calendar-range"></i></span><div><h5 class="fw-bold mb-1">Periode Tahunan</h5><p class="text-secondary mb-0">Buat periode dan import daftar petugas Mitra maupun Organik secara terpisah.</p></div></div></a></div>
    </div>
</div>
<style>
.sa-page .card{border-radius:16px}.sa-action-icon{width:48px;height:48px;flex:0 0 48px;border-radius:14px;background:#fff2df;color:#df8414;display:grid;place-items:center;font-size:1.35rem}
</style>
@endsection
