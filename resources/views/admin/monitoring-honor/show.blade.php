@extends('layouts.app')
@section('title', 'Laporan Kegiatan Petugas')
@section('content')
@php $satuan = $honor?->satuan ?: 'satuan'; @endphp

<div class="mb-3">
    <a class="back-link" href="{{ route('admin.monitoring-honor.index', $kegiatan) }}@if($penugasan->sub_kegiatan_id)?sub_kegiatan_id={{ $penugasan->sub_kegiatan_id }}@endif"><i class="bi bi-arrow-left"></i> Kembali ke Monitoring</a>
</div>
<div class="page-heading">
    <div>
        <div class="page-eyebrow">{{ $penugasan->subKegiatan?->nama_sub_kegiatan ?? $kegiatan->nama_kegiatan }}</div>
        <h2>{{ $penugasan->petugas->nama_lengkap }}</h2>
        <p class="mb-0">{{ $penugasan->role }} · {{ $penugasan->kecamatan->nama_kecamatan }}</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-4"><div class="card p-3 h-100"><span class="muted-label">TARGET</span><strong class="fs-4">{{ number_format($target, 0, ',', '.') }}</strong><small class="text-secondary">{{ $satuan }}</small></div></div>
    <div class="col-6 col-lg-4"><div class="card p-3 h-100"><span class="muted-label">SUDAH DIKERJAKAN</span><strong class="fs-4">{{ number_format($tercapai, 0, ',', '.') }}</strong><small class="text-secondary">{{ $persen !== null ? $persen . '% dari target' : 'tanpa target' }}</small></div></div>
    <div class="col-12 col-lg-4"><div class="card p-3 h-100"><span class="muted-label">JUMLAH LAPORAN</span><strong class="fs-4">{{ number_format($riwayat->total(), 0, ',', '.') }}</strong><small class="text-secondary">laporan harian</small></div></div>
</div>

<div class="card p-3">
    <h5 class="mb-3">Riwayat Laporan</h5>
    <form class="d-flex flex-wrap align-items-end gap-2 mb-3" method="GET" action="{{ route('admin.monitoring-honor.show', [$kegiatan, $penugasan]) }}">
    <div>
        <label class="form-label small mb-1" for="s-tanggal">Tanggal laporan</label>
        <input id="s-tanggal" type="date" name="tanggal" class="form-control form-control-sm" value="{{ request('tanggal') }}">
    </div>
    <button class="btn btn-sm btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
    @if(request('tanggal'))
        <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.monitoring-honor.show', [$kegiatan, $penugasan]) }}"><i class="bi bi-x-lg me-1"></i>Semua tanggal</a>
    @endif
</form>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Tanggal</th><th>Laporan</th><th class="text-end">Jumlah</th><th>Foto</th></tr></thead>
            <tbody>
            @forelse($riwayat as $r)
                <tr>
                    <td class="text-nowrap">{{ $r->tanggal->locale('id')->translatedFormat('l') }}<div class="small text-secondary">{{ $r->tanggal->format('d/m/Y') }}</div></td>
                    <td style="min-width:240px;max-width:420px;white-space:normal;overflow-wrap:anywhere;word-break:break-word">{!! nl2br(e($r->laporan)) !!}</td>
                    <td class="text-end text-nowrap">{{ number_format($r->jumlah, 0, ',', '.') }} {{ $satuan }}</td>
                    <td style="min-width:170px">
                        <div class="d-flex flex-wrap gap-2">
                            @forelse($r->foto as $f)
                                <div>
                                    <a href="{{ route('admin.monitoring-honor.foto', [$kegiatan, $f]) }}" target="_blank" rel="noopener">
                                        <img src="{{ route('admin.monitoring-honor.foto', [$kegiatan, $f]) }}" alt="{{ $f->nama_file }}" loading="lazy" style="width:76px;height:56px;object-fit:cover;border-radius:8px;border:1px solid #e5ddd4">
                                    </a>
                                    @if($f->latitude !== null && $f->longitude !== null)
                                        <a class="d-block small" href="https://www.google.com/maps?q={{ $f->latitude }},{{ $f->longitude }}" target="_blank" rel="noopener noreferrer">Lokasi</a>
                                    @endif
                                </div>
                            @empty
                                <span class="text-secondary small">Tanpa foto</span>
                            @endforelse
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-secondary py-4">Petugas ini belum membuat laporan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($riwayat->hasPages())<div class="mt-3">{{ $riwayat->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection