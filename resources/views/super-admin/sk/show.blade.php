@extends('layouts.app')
@section('title','Materi Dasar Hukum · SIPACAK')
@section('content')
<div class="container-fluid px-0 sa-page">
<a class="small text-decoration-none" href="{{ route('super-admin.periode.sk.index',$periode) }}">← Daftar Materi Dasar Hukum</a>
<div class="d-flex flex-wrap justify-content-between gap-2 align-items-center my-3"><div><h2 class="fw-bold mb-1">Dasar Hukum SK Tahun {{ $periode->tahun }}</h2><div class="text-secondary">Materi ini akan menjadi pilihan pada akun Admin ketika membuat SK kegiatan.</div></div><a class="btn btn-outline-primary" href="{{ route('super-admin.periode.sk.edit',[$periode,$sk]) }}">Edit Dasar Hukum</a></div>
<div class="card border-0 shadow-sm p-3 p-lg-4"><h5 class="fw-bold">Mengingat</h5><ol class="mb-0">@forelse($sk->dasar_hukum ?? [] as $law)<li class="mb-3">{{ $law }}</li>@empty<p class="text-secondary">Belum ada dasar hukum.</p>@endforelse</ol></div>
</div>
@endsection
