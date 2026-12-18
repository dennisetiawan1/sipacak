@extends('layouts.app')
@section('title', 'Monitoring Progress Honor')
@section('content')
@php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); $satuan = $honor?->satuan ?: 'satuan'; @endphp

<div class="mb-3">
    <a class="back-link" href="{{ route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $subKegiatan]) }}"><i class="bi bi-arrow-left"></i> Kembali ke {{ $subKegiatan->nama_sub_kegiatan }}</a>
</div>
<div class="page-heading">
    <div>
        <div class="page-eyebrow">Monitoring progress honor</div>
        <h2>{{ $subKegiatan->nama_sub_kegiatan }}</h2>
        <p class="mb-0">{{ $kegiatan->nama_kegiatan }}</p>
    </div>
</div>

@php
    $persenTotal = ($ringkasan['target'] ?? 0) > 0
        ? min(100, round($ringkasan['jumlah'] / $ringkasan['target'] * 100))
        : null;
@endphp
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card p-3 h-100 d-flex flex-column gap-1">
            <span class="muted-label">PETUGAS SUDAH LAPOR</span>
            <strong class="fs-4">{{ $ringkasan['sudah_lapor'] }} / {{ $ringkasan['petugas'] }}</strong>
            <small class="text-secondary">petugas pada sub kegiatan ini</small>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card p-3 h-100 d-flex flex-column gap-1">
            <span class="muted-label">TOTAL LAPORAN</span>
            <strong class="fs-4">{{ number_format($ringkasan['laporan'], 0, ',', '.') }}</strong>
            <small class="text-secondary">laporan harian tersimpan</small>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card p-3 h-100 d-flex flex-column gap-1">
            <span class="muted-label">CAPAIAN</span>
            <strong class="fs-4">{{ number_format($ringkasan['jumlah'], 0, ',', '.') }}</strong>
            <small class="text-secondary">dari {{ number_format($ringkasan['target'], 0, ',', '.') }} {{ $satuan }}@if($persenTotal !== null) · {{ $persenTotal }}%@endif</small>
        </div>
    </div>
</div>

<div class="card p-3">
    <h5 class="mb-3">Progress per Petugas</h5>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Petugas</th><th>Role</th><th>Kecamatan</th><th style="min-width:170px">Capaian</th><th class="text-center">Laporan</th><th>Terakhir Lapor</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse($assignments as $a)
                @php $target = (int) $a->volume; $tercapai = (int) $a->total_jumlah; $persen = $target > 0 ? min(100, round($tercapai / $target * 100)) : null; @endphp
                <tr>
                    <td><strong>{{ $a->petugas->nama_lengkap }}</strong><div class="small text-secondary">{{ $a->petugas->user->email ?? '' }}</div></td>
                    <td>{{ $a->role }}</td>
                    <td>{{ $a->kecamatan->nama_kecamatan }}</td>
                    <td>
                        {{ number_format($tercapai, 0, ',', '.') }} / {{ number_format($target, 0, ',', '.') }} {{ $satuan }}
                        @if($persen !== null)
                            <div class="progress mt-1" style="height:6px"><div class="progress-bar bg-success" style="width:{{ $persen }}%"></div></div>
                            <small class="text-secondary">{{ $persen }}%</small>
                        @endif
                    </td>
                    <td class="text-center">{{ $a->progress_honor_count }}</td>
                    <td class="text-nowrap">{{ $a->laporan_terakhir ? \Illuminate\Support\Carbon::parse($a->laporan_terakhir)->format('d/m/Y') : '—' }}</td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.monitoring-honor.show', [$kegiatan, $a]) }}"><i class="bi bi-eye me-1"></i>Lihat</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada petugas pada sub kegiatan ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection