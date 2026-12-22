@extends('layouts.app')
@section('title', 'Kelola SK · '.$kegiatan->nama_kegiatan)
@section('content')
<div class="container-fluid px-0" style="max-width:1180px">
    <a class="small text-decoration-none" href="{{ route('admin.kegiatan.show', $kegiatan) }}"><i class="bi bi-arrow-left me-1"></i>Kembali ke Kegiatan</a>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 my-3">
        <div><div class="text-uppercase small fw-bold text-secondary">Administrasi Kegiatan</div><h2 class="fw-bold mb-1">Kelola Surat Keputusan (SK)</h2><p class="text-secondary mb-0">{{ $kegiatan->nama_kegiatan }} · {{ $kegiatan->tanggal_mulai?->format('Y') ?? now()->year }}</p></div>
        <span class="badge text-bg-light border px-3 py-2">{{ $skAktif->count() }} SK kegiatan</span>
    </div>
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    @if(!$periode)
        <div class="alert alert-warning"><strong>Periode tahunan belum tersedia.</strong><br>Super Admin perlu membuat Periode Tahunan {{ $kegiatan->tanggal_mulai?->year ?? now()->year }} dan menyiapkan materi SK terlebih dahulu.</div>
    @else
        <section class="card border-0 shadow-sm p-3 p-lg-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h5 class="fw-bold mb-1">SK yang sudah digunakan</h5><p class="small text-secondary mb-0">Data administratif dan lampiran petugas yang dilengkapi Admin.</p></div></div>
            @forelse($skAktif as $sk)
                <div class="border rounded-3 p-3 mb-2 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div><div class="fw-semibold">{{ $sk->nama_kegiatan }}</div><div class="small text-secondary">Nomor {{ $sk->nomor_sk }} Tahun {{ $sk->tahun_sk }} · {{ $sk->petugasLampiran->count() }} petugas lampiran · {{ $sk->tanggal_penetapan?->format('d/m/Y') ?? 'Belum ditetapkan' }}</div></div>
                    <div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.kegiatan.sk.edit', [$kegiatan,$sk]) }}"><i class="bi bi-pencil me-1"></i>Lengkapi / Edit</a><a class="btn btn-sm btn-success" target="_blank" href="{{ route('admin.kegiatan.sk.pdf', [$kegiatan,$sk]) }}"><i class="bi bi-file-pdf me-1"></i>Preview PDF</a></div>
                </div>
            @empty
                <div class="text-center text-secondary py-4">Belum ada SK yang digunakan untuk kegiatan ini.</div>
            @endforelse
        </section>
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <div class="mb-3"><h5 class="fw-bold mb-1">Materi SK dari Super Admin</h5><p class="small text-secondary mb-0">Pilih materi yang sesuai. Bagian konsiderans, dasar hukum, dan diktum akan disalin dari Super Admin dan tetap menjadi acuan.</p></div>
            @forelse($templateList as $template)
                <div class="border rounded-3 p-3 mb-2 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div><div class="fw-semibold">{{ $template->nama_kegiatan }}</div><div class="small text-secondary">Nomor {{ $template->nomor_sk }} Tahun {{ $template->tahun_sk }} · Anggaran {{ $template->tahun_anggaran }}</div></div>
                    <form method="POST" action="{{ route('admin.kegiatan.sk.use-template', [$kegiatan,$template]) }}" onsubmit="return confirm('Gunakan materi SK ini untuk kegiatan {{ addslashes($kegiatan->nama_kegiatan) }}?')">@csrf<button class="btn btn-sm btn-outline-success"><i class="bi bi-check2-circle me-1"></i>Gunakan Materi SK</button></form>
                </div>
            @empty
                <div class="text-center text-secondary py-4">Belum ada materi SK untuk Periode Tahunan {{ $periode->tahun }}. Minta Super Admin menyiapkannya terlebih dahulu.</div>
            @endforelse
        </section>
    @endif
</div>
@endsection
