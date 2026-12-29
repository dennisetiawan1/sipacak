@extends('layouts.app')
@section('title', 'Monitoring Progress Honor')
@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $satuan = $honor?->satuan ?: 'satuan';
    $medal = [1 => 'text-warning', 2 => 'text-secondary', 3 => 'text-danger'];
    $persenTotal = ($ringkasan['target'] ?? 0) > 0
        ? min(100, round($ringkasan['jumlah'] / $ringkasan['target'] * 100))
        : null;
@endphp

<div class="mb-3">
    <a class="back-link" href="{{ $subKegiatan ? route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $subKegiatan]) : route('admin.kegiatan.show', $kegiatan) }}"><i class="bi bi-arrow-left"></i> Kembali ke {{ $subKegiatan?->nama_sub_kegiatan ?? $kegiatan->nama_kegiatan }}</a>
</div>
<div class="page-heading">
    <div>
        <div class="page-eyebrow">Monitoring progress honor</div>
        <h2>{{ $subKegiatan?->nama_sub_kegiatan ?? $kegiatan->nama_kegiatan }}</h2>
        <p class="mb-0">{{ $kegiatan->nama_kegiatan }}</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card p-3 h-100 d-flex flex-column gap-1">
            <span class="muted-label">PETUGAS SUDAH LAPOR</span>
            <strong class="fs-4">{{ $ringkasan['sudah_lapor'] }} / {{ $ringkasan['petugas'] }}</strong>
            <small class="text-secondary">petugas pada lingkup ini</small>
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

{{-- FILTER --}}
<form class="mon-filter card" method="GET" action="{{ route('admin.monitoring-honor.index', $kegiatan) }}">
    @if($subKegiatan)<input type="hidden" name="sub_kegiatan_id" value="{{ $subKegiatan->id }}">@endif
    <div class="mon-filter-field mon-grow">
        <label class="form-label" for="f-petugas">Nama petugas</label>
        <input id="f-petugas" name="petugas" class="form-control" placeholder="Cari nama petugas" value="{{ request('petugas') }}">
    </div>
    <div class="mon-filter-field">
        <label class="form-label" for="f-role">Role</label>
        <select id="f-role" name="role" class="form-select">
            <option value="">Semua role</option>
            @foreach($roles as $role)<option value="{{ $role }}" @selected(request('role') === $role)>{{ $role }}</option>@endforeach
        </select>
    </div>
    <div class="mon-filter-actions">
        <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i>Terapkan</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.monitoring-honor.index', $kegiatan) }}@if($subKegiatan)?sub_kegiatan_id={{ $subKegiatan->id }}@endif"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset</a>
    </div>
</form>

{{-- RANKING --}}
<section class="card mon-card">
    <div class="mon-card-head">
        <div class="mon-card-title">
            <span class="mon-role-icon"><i class="bi bi-trophy"></i></span>
            <div><h5>Ranking Capaian Petugas</h5><small>Diurutkan dari capaian {{ $satuan }} terbanyak</small></div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th style="width:70px">#</th><th>Petugas</th><th>Role</th><th>Kecamatan</th><th style="min-width:190px">Capaian</th><th class="text-center">Laporan</th><th>Terakhir Lapor</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse($assignments as $a)
                @php
                    $target = (int) $a->volume;
                    $tercapai = (int) $a->total_jumlah;
                    $persen = $target > 0 ? min(100, round($tercapai / $target * 100)) : null;
                @endphp
                <tr>
                    <td>
                        @if($a->rank <= 3 && $tercapai > 0)<i class="bi bi-trophy-fill {{ $medal[$a->rank] }} me-1"></i>@endif<strong>{{ $a->rank }}</strong>
                    </td>
                    <td><strong>{{ $a->petugas->nama_lengkap }}</strong><div class="small text-secondary">{{ $a->petugas->user->email ?? '' }}</div></td>
                    <td>{{ $a->role }}</td>
                    <td>{{ $a->kecamatan->nama_kecamatan ?? '-' }}</td>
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
                <tr><td colspan="8" class="text-center text-secondary py-4">Tidak ada petugas yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($assignments->hasPages())<div class="p-3 pt-2">{{ $assignments->links('pagination::bootstrap-5') }}</div>@endif
</section>

{{-- PROGRESS HARIAN --}}
<section class="card mon-card">
    <div class="mon-card-head">
        <div class="mon-card-title">
            <span class="mon-role-icon"><i class="bi bi-calendar-check"></i></span>
            <div><h5>Progress Harian Petugas</h5><small>Angka = jumlah {{ $satuan }} yang dikerjakan pada hari itu. Klik angka untuk melihat laporan hari tersebut.</small></div>
        </div>
    </div>
    <div class="mon-legend px-3">
        <span><i class="bi bi-square mon-ico-miss"></i> Belum lapor</span>
        <span><i class="mon-ico-future"></i> Belum waktunya</span>
    </div>
    @php
        $idx = $bulanList->search(fn ($b) => $b['key'] === $bulan);
        $prevB = $bulanList[$idx - 1] ?? null;
        $nextB = $bulanList[$idx + 1] ?? null;
        $urlBulan = fn ($key) => request()->fullUrlWithQuery(['bulan' => $key, 'page' => null]);
    @endphp
    @if($bulanList->count() > 1)
    <div class="d-flex flex-wrap align-items-center gap-2 px-3 pb-2">
        <a class="btn btn-sm btn-outline-secondary {{ $prevB ? '' : 'disabled' }}" href="{{ $prevB ? $urlBulan($prevB['key']) : '#' }}"><i class="bi bi-chevron-left"></i></a>
        <select class="form-select form-select-sm w-auto" onchange="location.href=this.value">
            @foreach($bulanList as $b)
                <option value="{{ $urlBulan($b['key']) }}" @selected($b['key'] === $bulan)>{{ $b['label'] }}</option>
            @endforeach
        </select>
        <a class="btn btn-sm btn-outline-secondary {{ $nextB ? '' : 'disabled' }}" href="{{ $nextB ? $urlBulan($nextB['key']) : '#' }}"><i class="bi bi-chevron-right"></i></a>
        <small class="text-secondary ms-2">Kolom Total = seluruh periode, bukan hanya bulan ini</small>
    </div>
    @endif
    <div class="mon-scroll">
        <table class="mon-matrix">
            <thead>
                @if($months->count() > 1)
                <tr class="mon-month-row">
                    <th class="mon-c-no" rowspan="2">#</th>
                    <th class="mon-c-name" rowspan="2">Nama</th>
                    @foreach($months as $m)<th colspan="{{ $m['count'] }}" class="mon-month">{{ $m['label'] }}</th>@endforeach
                    <th rowspan="2" class="mon-c-total">Total</th>
                </tr>
                <tr>
                    @foreach($dates as $d)<th class="mon-day {{ $d->isSunday() ? 'is-off' : '' }} {{ $d->toDateString() === $today ? 'is-today' : '' }}"><b>{{ $d->format('j') }}</b><small>{{ $d->translatedFormat('D') }}</small></th>@endforeach
                </tr>
                @else
                <tr>
                    <th class="mon-c-no">#</th>
                    <th class="mon-c-name">Nama</th>
                    @foreach($dates as $d)<th class="mon-day {{ $d->isSunday() ? 'is-off' : '' }} {{ $d->toDateString() === $today ? 'is-today' : '' }}"><b>{{ $d->format('j') }}</b><small>{{ $d->translatedFormat('D') }}</small></th>@endforeach
                    <th class="mon-c-total">Total</th>
                </tr>
                @endif
            </thead>
            <tbody>
            @forelse($assignments as $a)
                <tr>
                    <td class="mon-c-no">{{ $a->rank }}</td>
                    <td class="mon-c-name"><strong>{{ $a->petugas->nama_lengkap }}</strong><small>{{ $a->kecamatan->nama_kecamatan ?? '-' }}</small></td>
                    @foreach($dates as $d)
                        @php $key = $d->toDateString(); $val = $a->harian->get($key); @endphp
                        <td class="mon-cell {{ $key === $today ? 'is-today' : '' }}">
                            @if($val !== null)
                                <a href="{{ route('admin.monitoring-honor.show', [$kegiatan, $a, 'tanggal' => $key]) }}" class="mon-ico-done fw-bold text-decoration-none" title="{{ $d->translatedFormat('d F Y') }}: {{ number_format($val, 0, ',', '.') }} {{ $satuan }}">{{ number_format($val, 0, ',', '.') }}</a>
                            @elseif($key <= $today)
                                <i class="bi bi-square mon-ico-miss" title="Belum lapor {{ $d->translatedFormat('d F Y') }}"></i>
                            @else
                                <i class="mon-ico-future"></i>
                            @endif
                        </td>
                    @endforeach
                    <td class="mon-c-total"><span class="mon-total {{ (int) $a->total_jumlah === 0 ? 'is-zero' : '' }}">{{ number_format((int) $a->total_jumlah, 0, ',', '.') }}</span></td>
                </tr>
            @empty
                <tr><td colspan="{{ $dates->count() + 3 }}" class="mon-empty">Tidak ada petugas yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($assignments->hasPages())<div class="p-3 pt-2">{{ $assignments->links('pagination::bootstrap-5') }}</div>@endif
</section>
@endsection