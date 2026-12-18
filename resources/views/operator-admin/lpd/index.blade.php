@extends('layouts.app')
@section('title', 'Pemeriksaan LPD · SIPACAK')
@section('content')
<div class="oa-page">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
        <div>
            <a href="{{ route('operator-admin.dashboard') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Dashboard Operator Admin</a>
            <h2 class="fw-bold mt-2 mb-1">Pemeriksaan LPD</h2>
            <p class="text-secondary mb-0">{{ $kegiatan->nama_kegiatan }} @if($subId) · {{ $kegiatan->subKegiatan->firstWhere('id', (int)$subId)?->nama_sub_kegiatan }} @endif</p>
        </div>
        <span class="oa-role"><i class="bi bi-eye"></i> Read Only</span>
    </div>
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="p-3 border-bottom d-flex justify-content-between align-items-center"><strong>Daftar Progress dan Dokumen LPD</strong><span class="small text-secondary">{{ $rows->count() }} data</span></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Tanggal</th><th>Nama Petugas</th><th>Kecamatan</th><th>Detail</th><th>Status LPD</th><th class="text-end">Pemeriksaan</th></tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td class="text-nowrap fw-semibold">{{ $row['progress']->tanggal->format('d/m/Y') }}</td>
                        <td>{{ $row['penugasan']->petugas->nama_lengkap }}</td>
                        <td>{{ $row['penugasan']->kecamatan->nama_kecamatan }}</td>
                        <td>{{ $row['progress']->details_count }} lokasi</td>
                        <td>
                            @if($row['available'])<span class="badge text-bg-success">Tersedia</span>
                            @elseif($row['doc']?->is_deleted)<span class="badge text-bg-secondary">Dihapus</span>
                            @else<span class="badge text-bg-warning">Belum tersedia</span>@endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('operator-admin.lpd.progress.show', ['kegiatan'=>$kegiatan->id,'progress'=>$row['progress']->id] + ($subId ? ['sub_kegiatan_id'=>$subId] : [])) }}"><i class="bi bi-eye me-1"></i>Periksa</a>
                            @if($row['available'])
                                <a class="btn btn-sm btn-primary" href="{{ route('operator-admin.lpd.download', ['kegiatan'=>$kegiatan->id,'document'=>$row['doc']->id] + ($subId ? ['sub_kegiatan_id'=>$subId] : [])) }}"><i class="bi bi-download me-1"></i>Unduh</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada data progress pada kegiatan ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
