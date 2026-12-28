@extends('layouts.app')
@section('title', 'Pilih Sub Kegiatan')
@section('content')
@php
    $today = now('Asia/Jakarta')->startOfDay();
@endphp
<div class="container-fluid px-0 petugas-sub-page">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <a class="btn btn-sm btn-outline-primary mb-3" href="{{ route('petugas.dashboard') }}"><i class="bi bi-arrow-left me-1"></i>Kembali ke Kegiatan</a>
            <div class="text-uppercase small fw-semibold text-secondary mb-1">{{ $kegiatan->nama_kegiatan }} / {{ $role }}</div>
            <h2 class="fw-bold mb-1">Pilih Sub Kegiatan</h2>
            <p class="text-secondary mb-0">Pilih sub kegiatan yang ditugaskan kepada Anda sebelum membuka input progress.</p>
        </div>
        <span class="badge rounded-pill text-bg-light border px-3 py-2">{{ $assignments->count() }} penugasan</span>
    </div>

    <div class="row g-3">
        @foreach($assignments as $assignment)
            @php
                $sub = $assignment->subKegiatan;
                $start = $sub->tanggal_mulai ?: $kegiatan->tanggal_mulai;
                $end = $sub->tanggal_selesai ?: $kegiatan->tanggal_selesai;
                $start = \Illuminate\Support\Carbon::parse($start, 'Asia/Jakarta')->startOfDay();
                $end = \Illuminate\Support\Carbon::parse($end, 'Asia/Jakarta')->startOfDay();
                $isActive = $kegiatan->status === 'aktif' && $sub->status === 'aktif' && !$today->lt($start) && !$today->gt($end);
                $canWrite = $kegiatan->status === 'aktif' && $sub->status === 'aktif';
                $hasHonor = in_array(
                    $sub->jenis_pengaturan,
                    ['honor', 'honor-translok'],
                    true
                );

                $hasTranslok = in_array(
                    $sub->jenis_pengaturan,
                    ['translok', 'honor-translok'],
                    true
                );
            @endphp
            <div class="col-12">
                <article class="card h-100 border-0 shadow-sm petugas-sub-card">
                    <div class="card-body p-3 p-md-4">
                        <div class="petugas-sub-card__header">
                            <div class="min-w-0">
                                <div class="petugas-sub-card__eyebrow">Sub Kegiatan</div>
                                <h4 class="petugas-sub-card__title">{{ $sub->nama_sub_kegiatan }}</h4>
                            </div>
                            <span class="badge rounded-pill {{ $sub->status === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($sub->status) }}</span>
                        </div>

                        <div class="petugas-sub-card__details">
                            <div class="petugas-sub-card__detail">
                                <span class="petugas-sub-card__label">Peran</span>
                                <span class="petugas-sub-card__value">{{ $assignment->role }}</span>
                            </div>
                            <div class="petugas-sub-card__detail">
                                <span class="petugas-sub-card__label">Wilayah</span>
                                <span class="petugas-sub-card__value">{{ $assignment->kecamatan->nama_kecamatan }}</span>
                            </div>
                            <div class="petugas-sub-card__detail">
                                <span class="petugas-sub-card__label">Periode</span>
                                <span class="petugas-sub-card__value">{{ $start->format('d/m/Y') }} – {{ $end->format('d/m/Y') }}</span>
                            </div>
                        </div>

                            {{-- Bagian Translok: daftar wilayah dan akses progress --}}
                            @if($hasTranslok && $assignment->wilayahScopes->isNotEmpty())
                                <div class="petugas-sls-list">
                                    <div class="fw-bold mb-2">
                                        Daftar {{ ($kegiatan->jenis_data_wilayah ?? 'sls') === 'blok_sensus' ? 'Blok Sensus' : 'SLS Penugasan' }}
                                    </div>

                                    @foreach($assignment->wilayahScopes->unique(fn ($item) => $item->desa_kelurahan_id . ':' . ($item->blok_sensus ?? $item->sls_id) . ':' . $item->sub_sls_id) as $scope)
                                        <div class="petugas-sls-row">
                                            <div class="petugas-sls-info">
                                                <span class="petugas-sub-card__label">
                                                    {{ $scope->desaKelurahan?->jenis_wilayah === 'kelurahan' ? 'Kelurahan' : 'Desa' }}
                                                </span>

                                                <strong>{{ $scope->desaKelurahan?->nama_wilayah ?? 'Wilayah belum tersedia' }}</strong>

                                                <span class="text-secondary small">
                                                    {{ $scope->blok_sensus ? 'Blok Sensus ' . $scope->blok_sensus : ($scope->sls?->nmsls ?? 'SLS belum tersedia') }}
                                                </span>
                                            </div>

                                            <a class="btn {{ $canWrite ? 'btn-primary' : 'btn-outline-secondary' }} petugas-sub-card__action"
                                            href="{{ route('petugas.progress.index', ['penugasan' => $assignment->id, 'scope_id' => $scope->id]) }}">
                                                <i class="bi bi-pencil-square me-2"></i>
                                                {{ $canWrite ? 'Input Progress Translok' : 'Lihat Progress Translok' }}
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Bagian Honor --}}
                            @if($hasHonor)
                                @if(!$hasTranslok && $assignment->wilayahScopes->isNotEmpty())
                                    <div class="small text-secondary mb-3">
                                        <strong>Wilayah:</strong>
                                        {{ $assignment->wilayahScopes->map(fn ($s) => ($s->desaKelurahan?->nama_wilayah ?? '') . ' · ' . ($s->blok_sensus ? 'Blok Sensus ' . $s->blok_sensus : ($s->sls?->nmsls ?? '')))->unique()->implode(', ') }}
                                    </div>
                                @endif

                                <div class="petugas-sub-card__footer">
                                    <span class="petugas-sub-card__availability {{ $canWrite ? 'is-writable' : 'is-readonly' }}">
                                        {{ $canWrite ? 'Honor dapat diinput' : 'Hanya dapat melihat data' }}
                                    </span>

                                    <a class="btn {{ $canWrite ? 'btn-primary' : 'btn-outline-secondary' }} petugas-sub-card__action"
                                    href="{{ route('petugas.honor.index', $assignment) }}">
                                        <i class="bi bi-cash-stack me-2"></i>
                                        {{ $canWrite ? 'Input Progress Honor' : 'Lihat Progress Honor' }}
                                    </a>
                                </div>
                            @endif

                            {{-- Translok tanpa wilayah --}}
                            @if($hasTranslok && $assignment->wilayahScopes->isEmpty())
                                <div class="petugas-sub-card__footer">
                                    <span class="petugas-sub-card__availability {{ $canWrite ? 'is-writable' : 'is-readonly' }}"></span>

                                    <a class="btn {{ $canWrite ? 'btn-primary' : 'btn-outline-secondary' }} petugas-sub-card__action"
                                    href="{{ route('petugas.progress.index', $assignment) }}">
                                        {{ $canWrite ? 'Akses Sub Kegiatan Translok' : 'Lihat Sub Kegiatan Translok' }}
                                    </a>
                                </div>
                            @endif

                            @if($assignment->dokumen_perjanjian || $assignment->dokumen_bast)
                                <div class="petugas-sub-documents">
                                    <span class="petugas-sub-card__label">Dokumen administrasi</span>
                                    <div class="d-flex flex-wrap gap-2">
                                        @if($assignment->dokumen_perjanjian)
                                            <a class="btn btn-outline-primary petugas-sub-card__action"
                                               href="{{ route('petugas.perjanjian.download', $assignment) }}">
                                                <i class="bi bi-file-earmark-text me-1"></i>Unduh Perjanjian Kerja
                                            </a>
                                        @endif
                                        @if($assignment->dokumen_bast)
                                            <a class="btn btn-outline-success petugas-sub-card__action"
                                               href="{{ route('petugas.bast.download', $assignment) }}">
                                                <i class="bi bi-file-earmark-check me-1"></i>Unduh BAST
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endif
                    </div>
                </article>
            </div>
        @endforeach
    </div>
</div>
<style>
.petugas-sub-page .petugas-sub-card{width:100%;border:1px solid #e7edf2!important;border-radius:16px;background:#fff;transition:box-shadow .18s ease,border-color .18s ease}
.petugas-sub-page .petugas-sub-card:hover{border-color:#d7e4ed!important;box-shadow:0 8px 24px rgba(24,48,72,.07)!important}
.petugas-sub-page .petugas-sub-card__header{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:1.25rem}
.petugas-sub-page .petugas-sub-card__eyebrow{font-size:.75rem;font-weight:700;letter-spacing:.055em;text-transform:uppercase;color:#7b8794;margin-bottom:.35rem}
.petugas-sub-page .petugas-sub-card__title{font-size:1.3rem;line-height:1.35;font-weight:750;color:#202a34;margin:0;overflow-wrap:anywhere}
.petugas-sub-page .petugas-sub-card__details{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.75rem;margin-bottom:1.25rem}
.petugas-sub-page .petugas-sub-card__detail{display:flex;flex-direction:column;justify-content:center;gap:.35rem;min-width:0;padding:.85rem 1rem;background:#f7f9fb;border:1px solid #edf1f4;border-radius:10px}
.petugas-sub-page .petugas-sub-card__label{font-size:.78rem;color:#778391}
.petugas-sub-page .petugas-sub-card__value{font-size:.94rem;font-weight:650;color:#26323d;line-height:1.45;overflow-wrap:anywhere}
.petugas-sub-page .petugas-sub-card__footer{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding-top:1rem;border-top:1px solid #edf0f2}
.petugas-sub-page .petugas-sub-card__availability{display:inline-flex;align-items:center;gap:.45rem;font-size:.86rem;font-weight:550}
.petugas-sub-page .petugas-sub-card__availability.is-writable{color:#25865a}
.petugas-sub-page .petugas-sub-card__availability.is-readonly{color:#78838e}
.petugas-sub-page .petugas-sub-card__action{flex:0 0 auto;padding:.6rem 1rem;border-radius:9px;font-weight:650}
.petugas-sub-page .petugas-sub-documents{display:grid;gap:.65rem;margin-top:1rem;padding-top:1rem;border-top:1px solid #edf0f2}
.petugas-sub-page .petugas-sls-list{border-top:1px solid #edf0f2;padding-top:1rem;display:grid;gap:.75rem}
.petugas-sub-page .petugas-sls-row{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem;border:1px solid #e8edf1;border-radius:12px;background:#fbfcfd}
.petugas-sub-page .petugas-sls-info{display:flex;flex-direction:column;gap:.2rem;min-width:0}
.petugas-sub-page .petugas-sls-info strong{overflow-wrap:anywhere}
@media(max-width:575.98px){.petugas-sub-page .petugas-sls-row{align-items:stretch;flex-direction:column}.petugas-sub-page .petugas-sls-row .petugas-sub-card__action{width:100%}}
@media(max-width:767.98px){.petugas-sub-page .petugas-sub-card__details{grid-template-columns:repeat(2,minmax(0,1fr))}.petugas-sub-page .petugas-sub-card__detail:last-child{grid-column:1/-1}}
@media(max-width:575.98px){.petugas-sub-page .petugas-sub-card__header{margin-bottom:1rem}.petugas-sub-page .petugas-sub-card__details{grid-template-columns:1fr;gap:.6rem}.petugas-sub-page .petugas-sub-card__detail:last-child{grid-column:auto}.petugas-sub-page .petugas-sub-card__footer{align-items:stretch;flex-direction:column}.petugas-sub-page .petugas-sub-card__action{width:100%}}
</style>
@endsection