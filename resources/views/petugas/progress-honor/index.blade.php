@extends('layouts.app')
@section('title', 'Laporan Kegiatan')
@section('content')
@php $satuan = $honor?->satuan ?: 'satuan'; @endphp

<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <a class="btn btn-sm btn-outline-primary mb-3" href="{{ $penugasan->subKegiatan ? route('petugas.sub-kegiatan.index', ['kegiatan' => $penugasan->kegiatan_id, 'role' => $penugasan->role]) : route('petugas.dashboard') }}">
            <i class="bi bi-arrow-left me-1"></i>{{ $penugasan->subKegiatan ? 'Kembali ke Sub Kegiatan' : 'Kembali ke Kegiatan' }}
        </a>
        <span class="page-eyebrow d-block">LAPORAN KEGIATAN</span>
        <h2 class="mb-1">{{ $penugasan->kegiatan->nama_kegiatan }}</h2>
        <div class="fw-semibold text-primary mb-1"><i class="bi bi-diagram-3 me-1"></i>{{ $penugasan->subKegiatan?->nama_sub_kegiatan ?? $penugasan->kegiatan->nama_kegiatan }}</div>
        <div class="text-secondary small"><i class="bi bi-person-badge me-1"></i>{{ $penugasan->role }} · {{ $penugasan->kecamatan->nama_kecamatan ?? '' }}</div>
    </div>
    @if($canWrite)
        <a class="btn btn-success" href="{{ route('petugas.honor.create', $penugasan) }}"><i class="bi bi-plus-lg me-1"></i>Tambah Laporan</a>
    @else
        <span class="badge text-bg-secondary p-2"><i class="bi bi-eye me-1"></i>Mode lihat saja — kegiatan nonaktif</span>
    @endif
</div>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4"><div class="card p-3 h-100"><span class="muted-label">TARGET</span><strong class="fs-4">{{ number_format($ringkasan['target'], 0, ',', '.') }}</strong><small class="text-secondary">{{ $satuan }}</small></div></div>
    <div class="col-6 col-md-4"><div class="card p-3 h-100"><span class="muted-label">SUDAH DIKERJAKAN</span><strong class="fs-4">{{ number_format($ringkasan['tercapai'], 0, ',', '.') }}</strong><small class="text-secondary">{{ $satuan }}</small></div></div>
    <div class="col-6 col-md-4"><div class="card p-3 h-100"><span class="muted-label">SISA TARGET</span><strong class="fs-4">{{ $ringkasan['sisa'] !== null ? number_format($ringkasan['sisa'], 0, ',', '.') : '-' }}</strong><small class="text-secondary">{{ $ringkasan['sisa'] !== null ? $satuan : 'tanpa batas target' }}</small></div></div>
</div>

<div class="card mb-4">
    <div class="p-3 p-lg-4 pb-0"><span class="muted-label">CATATAN KEGIATAN</span><h5 class="mb-1">Riwayat Laporan</h5></div>
    <div class="table-responsive">
        <table class="table align-middle mb-0" style="table-layout:auto">
            <thead><tr><th>Tanggal</th><th>Laporan</th><th class="text-end">Jumlah</th><th class="text-center">Foto</th><th class="text-center">Aksi</th></tr></thead>
            <tbody>
            @forelse($riwayat as $r)
                <tr>
                    <td class="text-nowrap">{{ $r->tanggal->locale('id')->translatedFormat('l, d/m/Y') }}</td>
                    <td style="min-width:240px;max-width:420px;white-space:normal;overflow-wrap:anywhere;word-break:break-word">{!! nl2br(e($r->laporan)) !!}</td>
                    <td class="text-end text-nowrap">{{ number_format($r->jumlah, 0, ',', '.') }} {{ $satuan }}</td>
                    <td class="text-center">{{ $r->foto_count }}</td>
                    <td class="text-center text-nowrap">
                        @if($canWrite)
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('petugas.honor.edit', [$penugasan, $r]) }}"><i class="bi bi-pencil-square me-1"></i>Edit</a>
                            <form class="d-inline" method="POST" action="{{ route('petugas.honor.destroy', [$penugasan, $r]) }}" onsubmit="return confirm('Hapus laporan tanggal ini?')">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash3"></i></button>
                            </form>
                        @else <span class="text-secondary small">Lihat saja</span> @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5"><div class="empty-state py-4 text-center"><strong>Belum ada laporan</strong><p class="mb-0 text-secondary">Laporan yang kamu simpan akan tampil di sini.</p></div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($riwayat->hasPages())<div class="p-3">{{ $riwayat->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection