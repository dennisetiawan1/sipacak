@extends('layouts.app')
@section('title', 'Kelola SK · '.$kegiatan->nama_kegiatan)
@section('content')
<div class="container-fluid px-0" style="max-width:1180px">
    <a class="small text-decoration-none" href="{{ route('admin.kegiatan.show',$kegiatan) }}"><i class="bi bi-arrow-left me-1"></i>Kembali ke Kegiatan</a>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 my-3">
        <div><div class="text-uppercase small fw-bold text-secondary">Administrasi Kegiatan</div><h2 class="fw-bold mb-1">Surat Keputusan per Subkegiatan</h2><p class="text-secondary mb-0">{{ $kegiatan->nama_kegiatan }} · {{ $kegiatan->tanggal_mulai?->format('Y') ?? now()->year }}</p></div>
    </div>
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    <div class="alert alert-info small">Setiap subkegiatan memiliki SK tersendiri. Lampiran hanya mengambil petugas yang ditugaskan pada subkegiatan tersebut.</div>
    <div class="d-grid gap-3">
    @forelse($subKegiatans as $sub)
        @php($sk=$sub->skPelaksanaan)
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="min-w-0"><div class="small text-uppercase text-secondary fw-bold">Subkegiatan</div><h5 class="fw-bold mb-1">{{ $sub->nama_sub_kegiatan }}</h5>
                    <div class="small text-secondary">{{ $sk ? $sk->petugasLampiran->count().' petugas pada snapshot SK' : $sub->penugasan->count().' penugasan terdaftar' }} ·
                    @if($sk) Nomor {{ $sk->nomor_sk ?: 'Belum diisi' }} @else SK belum dibuat @endif</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if($sk)
                        <span class="badge {{ $sk->status==='diterbitkan'?'text-bg-success':'text-bg-warning' }}">{{ ucfirst($sk->status ?? 'draft') }}</span>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.kegiatan.sub-kegiatan.sk.edit',[$kegiatan,$sub,$sk]) }}"><i class="bi bi-pencil me-1"></i>Edit SK</a>
                        <a class="btn btn-sm btn-success" target="_blank" href="{{ route('admin.kegiatan.sub-kegiatan.sk.pdf',[$kegiatan,$sub,$sk]) }}"><i class="bi bi-file-pdf me-1"></i>Preview / PDF</a>
                    @else
                        <a class="btn btn-sm btn-primary" href="{{ route('admin.kegiatan.sub-kegiatan.sk.create',[$kegiatan,$sub]) }}"><i class="bi bi-plus-lg me-1"></i>Buat SK</a>
                    @endif
                </div>
            </div>
        </section>
    @empty
        <div class="card border-0 shadow-sm p-5 text-center text-secondary">Kegiatan ini belum memiliki subkegiatan. Tambahkan subkegiatan terlebih dahulu agar SK dapat dibuat secara terpisah.</div>
    @endforelse
    </div>
</div>
@endsection
