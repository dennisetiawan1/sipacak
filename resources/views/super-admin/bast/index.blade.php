@extends('layouts.app')
@section('title','Kelola BAST · Super Admin')
@section('content')
<div class="sa-page"><a href="{{ route('super-admin.periode.show',$periode) }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Periode {{ $periode->tahun }}</a><h2 class="fw-bold mt-2">Kelola BAST</h2><div class="card border-0 shadow-sm p-4 mt-3"><h5 class="fw-bold">Modul BAST Periode {{ $periode->tahun }}</h5><p class="text-secondary mb-0">Struktur menu telah disiapkan. Pengembangan input dan alur BAST menunggu ketentuan administrasi tahunan. Fitur BAST yang sudah berjalan tidak diubah.</p></div></div>
@endsection
