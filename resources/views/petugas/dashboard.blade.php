@extends('layouts.app')
@section('title','Dashboard Petugas')

@php
    $today = now('Asia/Jakarta')->startOfDay();
    $namaLengkap = trim((string) (auth()->user()->name ?? 'Petugas'));
    $namaDepan = explode(' ', $namaLengkap)[0] ?: 'Petugas';
    $activityTabs = [
        'semua' => ['title' => 'Semua Kegiatan', 'items' => $displayAssignments, 'empty' => 'Belum ada penugasan untuk ditampilkan.'],
        'aktif' => ['title' => 'Kegiatan Aktif', 'items' => $displayActive, 'empty' => 'Tidak ada kegiatan yang sedang aktif pada periode ini.'],
        'nonaktif' => ['title' => 'Kegiatan Nonaktif', 'items' => $displayInactive, 'empty' => 'Tidak ada kegiatan nonaktif pada periode ini.'],
    ];
@endphp

@section('before_main')
<section class="pt-hero" aria-label="Ringkasan petugas">
    <div class="pt-hero-inner">
        <div class="pt-hero-copy">
            <div class="pt-hero-kicker"><span class="pt-hero-kicker-dot"></span> RUANG KERJA PETUGAS <span class="pt-kicker-divider">/</span> {{ now('Asia/Jakarta')->translatedFormat('l, d F Y') }}</div>
            <h1>Selamat datang, <span>{{ $namaDepan }}</span>.</h1>
            <p>@if($allAssignments->count())Semua penugasan lapangan Anda ada di sini. Pilih kegiatan untuk mencatat progress harian dan melengkapi administrasi.@else Belum ada penugasan untuk akun Anda. Kegiatan akan muncul di sini setelah admin menetapkan wilayah kerja.@endif</p>
            <div class="pt-hero-note"><i class="bi bi-info-circle"></i><span>Catat progress secara berkala agar laporan kegiatan dan dokumen administrasi tetap mutakhir.</span></div>
        </div>
        <div class="pt-hero-summary">
            <div class="pt-summary-heading"><span>RINGKASAN PENUGASAN</span><i class="bi bi-clipboard2-check"></i></div>
            <div class="pt-stats pt-stats-two" role="list">
                <a class="pt-stat pt-stat-clickable pt-stat-total" role="listitem" href="#tab-kegiatan-semua" data-open-activity-tab="semua" aria-label="Lihat seluruh {{ $allAssignments->count() }} kegiatan yang ditugaskan">
                    <span class="pt-stat-head"><span class="pt-stat-label">Jumlah Penugasan</span><span class="pt-stat-icon" aria-hidden="true"><i class="bi bi-collection"></i></span></span>
                    <small class="pt-stat-category">Survey/Sensus</small>
                    <strong>{{ $allAssignments->count() }}</strong>
                    <span class="pt-stat-foot"><span>Lihat semua kegiatan</span><i class="bi bi-arrow-up-right"></i></span>
                </a>
                <a class="pt-stat pt-stat-clickable pt-stat-active" role="listitem" href="#tab-kegiatan-aktif" data-open-activity-tab="aktif" aria-label="Lihat {{ $activeAssignments->count() }} penugasan aktif">
                    <span class="pt-stat-head"><span class="pt-stat-label">Penugasan Aktif</span><span class="pt-stat-icon" aria-hidden="true"><i class="bi bi-activity"></i></span></span>
                    <small class="pt-stat-category pt-stat-category-placeholder" aria-hidden="true">&nbsp;</small>
                    <strong>{{ $activeAssignments->count() }}</strong>
                    <span class="pt-stat-foot"><span>Lihat kegiatan aktif</span><i class="bi bi-arrow-up-right"></i></span>
                </a>
            </div>
        </div>
    </div>
</section>
@endsection

@section('content')
<div class="pt-list-head">
    <div>
        <h2>Kegiatan Anda</h2>
        <p>Penugasan yang diberikan admin ke akun ini.</p>
    </div>
</div>

<form method="GET" action="{{ route('petugas.dashboard') }}" class="pt-filters" role="search">
    <div class="pt-search-wrap">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Cari nama kegiatan, kecamatan, atau peran..." aria-label="Cari kegiatan">
    </div>
    <div class="pt-filter-control">
        <label for="filter-year">Tahun</label>
        <select name="year" id="filter-year" class="form-select">
            <option value="">Semua tahun</option>
            @foreach($years as $year)
                <option value="{{ $year }}" @selected(request('year') == $year)>{{ $year }}</option>
            @endforeach
        </select>
    </div>
    <div class="pt-filter-control">
        <label for="filter-sort">Urutan</label>
        <select name="sort" id="filter-sort" class="form-select">
            <option value="terbaru" @selected($sort === 'terbaru')>Terbaru</option>
            <option value="terlama" @selected($sort === 'terlama')>Terlama</option>
        </select>
    </div>
    <button class="pt-filter-submit" type="submit"><i class="bi bi-funnel"></i> Terapkan</button>
    @if(request()->filled('search') || request()->filled('year') || request('sort') === 'terlama')
        <a class="pt-filter-reset" href="{{ route('petugas.dashboard') }}">Reset</a>
    @endif
</form>

<div class="card pt-activity-card" id="daftar-kegiatan">
    <div class="card-body p-3 p-lg-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h5 class="mb-1">Daftar Kegiatan</h5>
                <p class="text-secondary small mb-0">Pilih kategori untuk melihat penugasan Anda.</p>
            </div>
        </div>
        <ul class="nav nav-tabs dash-tabs pt-activity-tabs mb-3" id="petugasActivityTabs" role="tablist">
            @foreach($activityTabs as $key => $tab)
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $loop->first ? 'active' : '' }}" id="tab-btn-{{ $key }}" data-bs-toggle="tab" data-bs-target="#tab-kegiatan-{{ $key }}" type="button" role="tab" aria-controls="tab-kegiatan-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                        {{ $tab['title'] }} <span class="badge text-bg-light ms-1">{{ $tab['items']->count() }}</span>
                    </button>
                </li>
            @endforeach
        </ul>
        <div class="tab-content" id="petugasActivityTabContent">
            @foreach($activityTabs as $key => $tab)
                <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="tab-kegiatan-{{ $key }}" role="tabpanel" aria-labelledby="tab-btn-{{ $key }}" tabindex="0">
                    <ul class="pt-list">
                        @forelse($tab['items'] as $item)
                            @php
                                $mulai = $item->tanggal_mulai?->copy()->startOfDay();
                                $selesai = $item->tanggal_selesai?->copy()->startOfDay();
                                $total = ($mulai && $selesai) ? max(1, $mulai->diffInDays($selesai)) : 1;
                                $elapsed = (!$mulai || !$selesai) ? 0 : ($today->lt($mulai) ? 0 : ($today->gt($selesai) ? $total : $mulai->diffInDays($today)));
                                $persen = (int) round(min(1, max(0, $elapsed / $total)) * 100);
                                $sisa = $selesai ? (int) $today->diffInDays($selesai, false) : null;
                                $lagi = $mulai ? (int) $today->diffInDays($mulai, false) : null;
                                $belumMulai = $mulai && $today->lt($mulai);
                                $sudahBerakhir = $selesai && $today->gt($selesai);
                                $aktif = $item->periode_aktif;
                                $keterangan = (!$mulai || !$selesai) ? 'Tanggal kegiatan belum ditentukan'
                                    : ($item->type === 'sub_group' ? 'Periode mengikuti Sub Kegiatan'
                                    : ($belumMulai ? 'Mulai '.$lagi.' hari lagi' : ($sudahBerakhir ? 'Periode berakhir' : ($sisa === 0 ? 'Berakhir hari ini' : 'Sisa '.$sisa.' hari'))));
                                $statusLabel = $aktif ? 'Aktif' : ($belumMulai ? 'Belum dimulai' : ($sudahBerakhir ? 'Sudah berakhir' : 'Nonaktif'));
                            @endphp
                            <li class="pt-item" data-role="{{ $item->role }}" data-late="{{ $aktif && $sisa !== null && $sisa >= 0 && $sisa <= 3 ? 1 : 0 }}" style="--p:{{ $persen }}%">
                                <div>
                                    <h3 class="pt-name">{{ $item->kegiatan->nama_kegiatan }}</h3>
                                    <div class="pt-meta">
                                        <span class="pt-role">{{ $item->role }}</span>
                                        @if($item->type === 'sub_group')
                                            <span><i class="bi bi-diagram-3"></i>{{ $item->assignments->count() }} Sub Kegiatan ditugaskan</span>
                                        @else
                                            <span><i class="bi bi-geo-alt"></i>{{ $item->assignment->kecamatan?->nama_kecamatan ?? 'Kecamatan belum tersedia' }}</span>
                                            @if($item->assignment->wilayahScopes->isNotEmpty())
                                                <span title="Wilayah penugasan"><i class="bi bi-map"></i>{{ $item->assignment->wilayahScopes->map(fn($scope) => ($scope->desaKelurahan?->nama_wilayah ?? 'Wilayah') . ' · ' . ($scope->blok_sensus ? 'BS '.$scope->blok_sensus : ($scope->subSls ? 'Sub-SLS '.$scope->subSls->nmsubsls : 'SLS '.($scope->sls?->nmsls ?? ''))))->unique()->implode(', ') }}</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                                <div>
                                    <div class="pt-period">
                                        @if($item->type === 'sub_group')
                                            <b>Periode Sub Kegiatan</b>
                                        @else
                                            <b>{{ $mulai && $selesai ? $mulai->format('d/m/Y').' – '.$selesai->format('d/m/Y') : 'Tanggal belum ditentukan' }}</b>
                                        @endif
                                        <span>{{ $keterangan }}</span>
                                    </div>
                                    <div class="pt-bar" role="img" aria-label="Periode berjalan {{ $persen }} persen"><i></i></div>
                                </div>
                                <div class="pt-action">
                                    <span class="pt-status {{ $aktif ? '' : 'is-off' }}">{{ $statusLabel }}</span>
                                    @if($item->type === 'sub_group')
                                        <a class="pt-btn" href="{{ route('petugas.sub-kegiatan.index', ['kegiatan' => $item->kegiatan->id, 'role' => $item->role]) }}"><i class="bi bi-diagram-3"></i>Pilih Sub Kegiatan</a>
                                    @else
                                        <a class="pt-btn" href="{{ $item->assignment->isHonorOnly() ? route('petugas.honor.index', $item->assignment) : route('petugas.progress.index', $item->assignment) }}"><i class="bi bi-folder2-open"></i>Akses Kegiatan</a>
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="pt-empty">
                                <i class="bi bi-clipboard2-x"></i>
                                <strong>{{ $allAssignments->isEmpty() ? 'Belum ada penugasan' : ($key === 'semua' ? 'Kegiatan tidak ditemukan' : 'Belum ada '.$tab['title']) }}</strong>
                                <p>{{ $allAssignments->isEmpty() ? 'Kegiatan yang ditugaskan admin akan muncul di sini. Hubungi admin jika Anda sudah seharusnya mendapat tugas.' : ($key === 'semua' ? 'Coba ubah kata kunci atau filter tahun yang digunakan.' : $tab['empty']) }}</p>
                            </li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Kedua kartu ringkasan harus bisa berpindah tab secara dua arah.
document.querySelectorAll('[data-open-activity-tab]').forEach(link => {
    link.addEventListener('click', event => {
        event.preventDefault();
        const targetTab = link.getAttribute('data-open-activity-tab');
        const tabButton = document.getElementById(`tab-btn-${targetTab}`);

        if (tabButton && window.bootstrap?.Tab) {
            window.bootstrap.Tab.getOrCreateInstance(tabButton).show();
            document.getElementById('daftar-kegiatan')?.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});
</script>
@endpush
