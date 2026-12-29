@extends('layouts.app')
@section('title','Progress Harian')
@section('content')
@php
    $scope = $scope ?? null;
    $scopeQuery = $scope ? ['scope_id' => $scope->id] : [];
    $isHonorOnly = $penugasan->isHonorOnly();
    $hasHonor = $penugasan->hasHonor();
    $tanggalMulaiUnduh = ($penugasan->subKegiatan?->tanggal_mulai ?: $penugasan->kegiatan->tanggal_mulai)->format('Y-m-d');
    $tanggalSelesaiUnduh = ($penugasan->subKegiatan?->tanggal_selesai ?: $penugasan->kegiatan->tanggal_selesai)->format('Y-m-d');
    $tanggalDefaultUnduh = now()->toDateString();
    if ($tanggalDefaultUnduh < $tanggalMulaiUnduh) $tanggalDefaultUnduh = $tanggalMulaiUnduh;
    if ($tanggalDefaultUnduh > $tanggalSelesaiUnduh) $tanggalDefaultUnduh = $tanggalSelesaiUnduh;
@endphp
<div class="progress-overview-heading d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div class="progress-overview-copy">
        <a class="btn btn-sm btn-outline-primary progress-back-button mb-3" href="{{ $penugasan->subKegiatan ? route('petugas.sub-kegiatan.index', ['kegiatan' => $penugasan->kegiatan_id, 'role' => $penugasan->role]) : route('petugas.dashboard') }}">
            <i class="bi bi-arrow-left me-1"></i>{{ $penugasan->subKegiatan ? 'Kembali ke Sub Kegiatan' : 'Kembali ke Kegiatan' }}
        </a>
        <span class="page-eyebrow d-block">RINGKASAN PENUGASAN</span>
        <h2 class="mb-1">{{ $penugasan->kegiatan->nama_kegiatan }}</h2>
        @if($scope)<div class="fw-semibold text-dark mb-2">{{ $scope->desaKelurahan?->nama_wilayah }} · {{ $scope->blok_sensus ? 'Blok Sensus ' . $scope->blok_sensus : ($scope->sls?->nmsls ?? '') }}</div>@endif
        <div class="fw-semibold text-primary mb-2">
            @if($penugasan->subKegiatan)
                <i class="bi bi-diagram-3 me-1"></i>{{ $penugasan->subKegiatan->nama_sub_kegiatan }}
            @else
                <i class="bi bi-gear me-1"></i>Pengaturan kegiatan utama
            @endif
            <span class="badge ms-2 {{ $isHonorOnly ? 'text-bg-success' : ($hasHonor ? 'text-bg-warning' : 'text-bg-info') }}">{{ $isHonorOnly ? 'Honor' : ($hasHonor ? 'Honor & Translok' : 'Translok') }}</span>
        </div>
        <div class="progress-assignment-meta">
            <span><i class="bi bi-geo-alt"></i>{{ $penugasan->kecamatan->nama_kecamatan }}</span>
            <span class="progress-meta-divider"></span>
            <span><i class="bi bi-person-badge"></i>{{ $penugasan->role }}</span>
        </div>
    </div>
    @if($hasHonor)
        <a class="btn btn-outline-success progress-create-button" href="{{ route('petugas.honor.index', $penugasan) }}">
            <i class="bi bi-cash-stack me-1"></i>Lihat Progress Honor
        </a>
    @endif
    @if($canWrite)
        @if(!$isHonorOnly && $scope)
            <a class="btn btn-success progress-create-button" href="{{ route('petugas.progress.create', $penugasan) }}?scope_id={{ $scope->id }}">
                <i class="bi bi-plus-lg me-1"></i>Input Progress Harian
            </a>
        @elseif(!$isHonorOnly && isset($assignedScopes) && $assignedScopes->count() === 1)
            <a class="btn btn-success progress-create-button" href="{{ route('petugas.progress.create', $penugasan) }}?scope_id={{ $assignedScopes->first()->id }}">
                <i class="bi bi-plus-lg me-1"></i>Input Progress Harian
            </a>
        @elseif(!$isHonorOnly && isset($assignedScopes) && $assignedScopes->isNotEmpty())
            <a class="btn btn-success progress-create-button" href="#assigned-region-card">
                <i class="bi bi-plus-lg me-1"></i>Pilih Wilayah untuk Input Progress
            </a>
        @elseif(!$isHonorOnly)
            <span class="badge text-bg-warning p-2">Wilayah penugasan belum tersedia. Hubungi admin.</span>
        @endif
    @else
        <span class="badge text-bg-secondary p-2"><i class="bi bi-eye me-1"></i>Mode lihat saja — kegiatan nonaktif</span>
    @endif
</div>

@if(!$isHonorOnly && !$scope && isset($assignedScopes) && $assignedScopes->isNotEmpty())
    <section id="assigned-region-card" class="card p-3 p-lg-4 mb-4 assigned-region-card">
        <div class="mb-3"><h5 class="mb-1">Daftar {{ ($penugasan->kegiatan->jenis_data_wilayah ?? 'sls') === 'blok_sensus' ? 'Blok Sensus' : 'SLS' }} Penugasan</h5><p class="text-secondary mb-0">Pilih satu {{ ($penugasan->kegiatan->jenis_data_wilayah ?? 'sls') === 'blok_sensus' ? 'Blok Sensus' : 'SLS' }} untuk membuka form progress khusus wilayah tersebut.</p></div>
        <div class="assigned-region-list">
            @foreach($assignedScopes as $assignedScope)
                <div class="assigned-region-item">
                    <div><span class="small text-secondary">{{ $assignedScope->desaKelurahan?->jenis_wilayah === 'kelurahan' ? 'Kelurahan' : 'Desa' }}</span><strong>{{ $assignedScope->desaKelurahan?->nama_wilayah ?? 'Wilayah' }}</strong><span class="text-secondary small">{{ $assignedScope->blok_sensus ? 'Blok Sensus ' . $assignedScope->blok_sensus : ($assignedScope->sls?->nmsls ?? 'SLS') }}</span></div>
                    <a class="btn {{ $canWrite ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('petugas.progress.index', ['penugasan' => $penugasan->id, 'scope_id' => $assignedScope->id]) }}"><i class="bi bi-{{ $canWrite ? 'plus-lg' : 'eye' }} me-1"></i>{{ $canWrite ? 'Input Progress' : 'Lihat Progress' }}</a>
                </div>
            @endforeach
        </div>
    </section>
@endif

<div class="card progress-history-card mb-4">
    <div class="progress-history-heading">
        <div>
            <span class="muted-label">CATATAN KEGIATAN</span>
            <h5 class="mb-1">Riwayat Progress Harian</h5>
            <p class="text-secondary mb-0">Daftar progress yang sudah dicatat untuk penugasan ini.</p>
        </div>
        <span class="progress-history-icon"><i class="bi bi-calendar2-check"></i></span>
    </div>
    <div class="table-scroll-hint d-none"><i class="bi bi-arrow-left-right"></i><span>Geser tabel ke samping untuk melihat seluruh informasi.</span></div>
    <div class="table-responsive progress-history-table-wrap d-none d-md-block" tabindex="0" aria-label="Tabel riwayat progress. Geser secara horizontal untuk melihat seluruh kolom.">
        <table class="table align-middle progress-history-table">
            <thead>
                <tr>
                    <th>Hari</th>
                    <th>Tanggal</th>
                    <th class="text-center">Jam Mulai</th>
                    <th class="text-center">Jam Selesai</th>
                    <th class="col-desa">Desa</th>
                    <th class="col-sls">{{ ($penugasan->kegiatan->jenis_data_wilayah ?? 'sls') === 'blok_sensus' ? 'Blok Sensus' : 'SLS' }}</th>
                    <th class="text-center col-aksi">Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($progress as $p)
                @php $detailRows = $p->details; $rowCount = max(1, $detailRows->count()); @endphp
                @forelse($detailRows as $detailIndex => $d)
                    <tr>
                        @if($detailIndex === 0)
                            <td rowspan="{{ $rowCount }}"><span class="progress-date-value">{{ $p->tanggal->locale('id')->translatedFormat('l') }}</span></td>
                            <td rowspan="{{ $rowCount }}"><span class="progress-date-value">{{ $p->tanggal->format('d/m/Y') }}</span></td>
                        @endif
                        <td class="text-center text-nowrap">{{ substr($d->jam_mulai,0,5) }}</td>
                        <td class="text-center text-nowrap">{{ substr($d->jam_selesai,0,5) }}</td>
                        <td class="col-desa">{{ $d->desa }}</td>
                        <td class="col-sls">{{ $d->sls }}</td>
                        @if($detailIndex === 0)
                            <td class="text-center col-aksi" rowspan="{{ $rowCount }}">
                                @if($canWrite)<div class="progress-row-actions">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('petugas.progress.edit',[$penugasan,$p]).($scope ? '?scope_id='.$scope->id : '') }}"><i class="bi bi-pencil-square me-1"></i>Edit</a>
                                    @unless($scope)<form class="m-0" method="POST" action="{{ route('petugas.progress.destroy',[$penugasan,$p]) }}" onsubmit="return confirm('Hapus seluruh progress tanggal ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash3 me-1"></i>Hapus</button>
                                    </form>@endunless
                                </div>@else<span class="text-secondary small">Lihat saja</span>@endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td>{{ $p->tanggal->locale('id')->translatedFormat('l') }}</td>
                        <td><span class="progress-date-value">{{ $p->tanggal->format('d/m/Y') }}</span></td>
                        <td colspan="4" class="text-secondary">Belum ada detail lokasi.</td>
                        <td class="text-center col-aksi">
                            @if($canWrite)
                                <div class="progress-row-actions">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('petugas.progress.edit',[$penugasan,$p]).($scope ? '?scope_id='.$scope->id : '') }}">Edit</a>
                                    @unless($scope)<form class="m-0" method="POST" action="{{ route('petugas.progress.destroy',[$penugasan,$p]) }}" onsubmit="return confirm('Hapus seluruh progress tanggal ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>@endunless
                                </div>
                            @else
                                <span class="text-secondary small">Lihat saja</span>
                            @endif
                        </td>
                    </tr>
                @endforelse
            @empty
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <div class="empty-state-icon"><i class="bi bi-journal-x"></i></div>
                            <strong>Belum ada progress harian</strong>
                            <p class="mb-0">Progress yang kamu simpan akan tampil di sini.</p>
                        </div>
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{-- Tampilan dropdown per tanggal untuk layar HP --}}
    <div class="progress-card-list d-md-none">
        @forelse($progress as $p)
            <details class="progress-day-dropdown">
                <summary class="progress-day-summary">
                    <span class="progress-day-summary-date">
                        <strong>{{ $p->tanggal->locale('id')->translatedFormat('l') }}</strong>
                        <span>{{ $p->tanggal->format('d/m/Y') }}</span>
                    </span>
                    <span class="progress-day-summary-meta">{{ $p->details->count() }} lokasi</span>
                    <i class="bi bi-chevron-down progress-day-chevron" aria-hidden="true"></i>
                </summary>
                <div class="progress-day-dropdown-content">
                    @forelse($p->details as $d)
                        <div class="progress-day-detail">
                            <div class="progress-day-time">{{ substr($d->jam_mulai,0,5) }}–{{ substr($d->jam_selesai,0,5) }}</div>
                            <div class="progress-day-place">
                                <span class="progress-day-village">{{ $d->desa }}</span>
                                <b class="progress-sls-chip">{{ $d->sls }}</b>
                            </div>
                        </div>
                    @empty
                        <div class="progress-day-detail is-empty">Belum ada detail lokasi.</div>
                    @endforelse
                    @if($canWrite)<div class="progress-day-dropdown-actions">
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('petugas.progress.edit',[$penugasan,$p]).($scope ? '?scope_id='.$scope->id : '') }}">
                            <i class="bi bi-pencil-square me-1"></i>Edit
                        </a>
                        @unless($scope)<form class="m-0" method="POST" action="{{ route('petugas.progress.destroy',[$penugasan,$p]) }}" onsubmit="return confirm('Hapus seluruh progress tanggal ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash3 me-1"></i>Hapus</button>
                        </form>@endunless
                    </div>@else<div class="small text-secondary mt-2">Mode lihat saja</div>@endif
                </div>
            </details>
        @empty
            <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-journal-x"></i></div>
                <strong>Belum ada progress harian</strong>
                <p class="mb-0">Progress yang kamu simpan akan tampil di sini.</p>
            </div>
        @endforelse
    </div>
    @if($progress->hasPages())
        <div class="progress-history-pagination">{{ $progress->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

@php
    $jenisKegiatan = $penugasan->subKegiatan?->jenis_pengaturan ?? $penugasan->kegiatan->jenis_pengaturan;
@endphp
@if(in_array($jenisKegiatan, ['translok', 'honor-translok'], true) && in_array($penugasan->kegiatan->tujuan_akhir,['kwitansi','lpd','keduanya']))
<div class="progress-download-area">
    <div class="progress-download-intro">
        <span class="muted-label">DOKUMEN PENUGASAN</span>
        <strong>Unduh dokumen</strong>
        <small>Pilih tanggal tertentu atau unduh seluruh dokumen dalam periode penugasan.</small>
    </div>
    <div class="progress-download-actions">
        @if(in_array($penugasan->kegiatan->tujuan_akhir,['kwitansi','keduanya']))
        <details class="download-menu download-menu-kwitansi">
            <summary class="btn btn-download-kwitansi"><i class="bi bi-receipt me-2"></i>Download Kwitansi <i class="bi bi-chevron-down ms-2"></i></summary>
            <div class="download-menu-panel">
                <form method="GET" data-no-loading="true" action="{{ route('petugas.documents.download',[$penugasan,'kwitansi']) }}">
                    <label class="form-label">Download berdasarkan tanggal</label>
                    <input class="form-control mb-2 date-download-input" type="date" name="tanggal"
                           min="{{ $tanggalMulaiUnduh }}" max="{{ $tanggalSelesaiUnduh }}"
                           value="{{ $tanggalDefaultUnduh }}" aria-label="Pilih tanggal dokumen" required>
                    <button class="btn btn-sm btn-download-kwitansi w-100" type="submit">Download tanggal terpilih <i class="bi bi-download ms-1"></i></button>
                </form>
                <div class="dropdown-divider my-3"></div>
                <a class="btn btn-sm btn-outline-warning w-100" href="{{ route('petugas.documents.download',[$penugasan,'kwitansi']) }}">Download seluruh periode (ZIP) <i class="bi bi-download ms-1"></i></a>
                <a class="btn btn-sm btn-download-pdf w-100 mt-2" href="{{ route('petugas.documents.download',[$penugasan,'kwitansi']) }}?format=pdf"><i class="bi bi-file-earmark-pdf me-1"></i>Download Seluruh Dalam 1 PDF</a>
            </div>
        </details>
        @endif

        @if(in_array($penugasan->kegiatan->tujuan_akhir,['lpd','keduanya']))
        <details class="download-menu download-menu-lpd">
            <summary class="btn btn-download-lpd"><i class="bi bi-file-earmark-pdf me-2"></i>Download LPD <i class="bi bi-chevron-down ms-2"></i></summary>
            <div class="download-menu-panel">
                <form method="GET" data-no-loading="true" action="{{ route('petugas.documents.download',[$penugasan,'lpd']) }}">
                    <label class="form-label">Download berdasarkan tanggal</label>
                    <input class="form-control mb-2 date-download-input" type="date" name="tanggal"
                           min="{{ $tanggalMulaiUnduh }}" max="{{ $tanggalSelesaiUnduh }}"
                           value="{{ $tanggalDefaultUnduh }}" aria-label="Pilih tanggal dokumen" required>
                    <button class="btn btn-sm btn-download-lpd w-100" type="submit">Download tanggal terpilih <i class="bi bi-download ms-1"></i></button>
                </form>
                <div class="dropdown-divider my-3"></div>
                <a class="btn btn-sm btn-outline-primary w-100" href="{{ route('petugas.documents.download',[$penugasan,'lpd']) }}">Download seluruh periode (ZIP) <i class="bi bi-download ms-1"></i></a>
                <a class="btn btn-sm btn-download-pdf w-100 mt-2" href="{{ route('petugas.documents.download',[$penugasan,'lpd']) }}?format=pdf"><i class="bi bi-file-earmark-pdf me-1"></i>Download Seluruh Dalam 1 PDF</a>
            </div>
        </details>
        @endif
    </div>
</div>
@endif
@endsection

<style>.assigned-region-list{display:grid;gap:10px}.assigned-region-item{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 16px;border:1px solid #eee5dc;border-radius:12px;background:#fffdfb}.assigned-region-item>div{display:flex;flex-direction:column;gap:3px;min-width:0}.assigned-region-item strong{color:#342d26}.assigned-region-item .btn{white-space:nowrap}@media(max-width:575px){.assigned-region-item{align-items:stretch;flex-direction:column}.assigned-region-item .btn{width:100%}}</style>

<style>
/* FINAL MOBILE POLISH — progress history and document downloads */
@media(max-width:767.98px){
 .progress-overview-heading{gap:14px!important;margin-bottom:18px!important}
 .progress-overview-copy{width:100%;min-width:0}
 .progress-overview-copy h2{font-size:1.35rem;line-height:1.3;overflow-wrap:anywhere}
 .progress-assignment-meta{display:flex;flex-wrap:wrap;gap:8px 10px}
 .progress-create-button{width:100%;min-height:46px;display:flex;align-items:center;justify-content:center}
 .progress-card-list{display:grid;gap:10px;margin:12px 12px 0;padding:0 0 12px;box-sizing:border-box}
 .progress-day-dropdown{min-width:0;border:1px solid #e9e2da;border-radius:12px;background:#fff;overflow:hidden}
 .progress-day-summary{display:grid;grid-template-columns:minmax(0,1fr) auto 18px;align-items:center;gap:10px;padding:13px;min-height:62px}
 .progress-day-summary-date{display:flex;flex-direction:column;gap:3px;min-width:0}
 .progress-day-summary-meta{font-size:.76rem;white-space:nowrap}
 .progress-day-dropdown-content{padding:0 12px 12px}
 .progress-day-detail{display:grid;grid-template-columns:90px minmax(0,1fr);gap:8px;padding:10px 0;border-top:1px solid #f0ece7}
 .progress-day-place{display:flex;flex-direction:column;gap:4px;min-width:0}
 .progress-day-village,.progress-sls-chip{overflow-wrap:anywhere}
 .progress-day-dropdown-actions{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:10px}
 .progress-day-dropdown-actions .btn{min-height:42px}
 .progress-download-area{display:flex;flex-direction:column;gap:14px;margin-top:18px;padding:14px;border-radius:14px}
 .progress-download-actions{display:grid;grid-template-columns:1fr;gap:10px;width:100%}
 .progress-download-actions .download-menu,.progress-download-actions .download-menu>summary{width:100%}
 .download-menu-panel{left:0;right:0;max-width:100%;box-sizing:border-box}
}
@media(max-width:390px){.progress-day-detail{grid-template-columns:1fr;gap:4px}.progress-day-dropdown-actions{grid-template-columns:1fr}}
</style>