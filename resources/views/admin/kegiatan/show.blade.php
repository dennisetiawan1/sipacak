@extends('layouts.app')
@section('title', 'Kelola Kegiatan')
@section('page_title', 'Dashboard Kegiatan')
@section('content')
@php $hasHonor = $kegiatan->subKegiatan->contains('jenis_pengaturan', 'honor'); @endphp
<div class="mb-3"><a class="back-link" href="{{ route('admin.kegiatan.index', ['tab' => $kegiatan->status]) }}"><i class="bi bi-arrow-left"></i> Daftar Kegiatan</a></div>
<div class="page-heading">
    <div><div class="page-eyebrow">Dashboard kegiatan</div><h2>{{ $kegiatan->nama_kegiatan }}</h2><p>{{ $kegiatan->tanggal_mulai->translatedFormat('d F Y') }} – {{ $kegiatan->tanggal_selesai->translatedFormat('d F Y') }} · <span class="badge {{ $kegiatan->status === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($kegiatan->status) }}</span> · {{ strtoupper($kegiatan->tujuan_akhir) }}</p></div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" href="{{ route('admin.kegiatan.edit', $kegiatan) }}"><i class="bi bi-pencil me-1"></i>Edit Kegiatan</a>
        <form method="POST" action="{{ route('admin.kegiatan.destroy', $kegiatan) }}" onsubmit="return confirm('Hapus kegiatan &quot;{{ e($kegiatan->nama_kegiatan) }}&quot;?\n\nSeluruh penugasan dan data administrasi kegiatan ini ikut terhapus. Tindakan ini tidak dapat dibatalkan.')">
            @csrf @method('DELETE')
            <button class="btn btn-outline-danger" type="submit" @disabled($kegiatan->status !== 'nonaktif') @if($kegiatan->status !== 'nonaktif') title="Ubah status kegiatan menjadi Nonaktif terlebih dahulu." @endif><i class="bi bi-trash3 me-1"></i>Hapus Kegiatan</button>
        </form>
    </div>
</div>
@if($kegiatan->status !== 'nonaktif')
<div class="alert alert-warning py-2 small"><i class="bi bi-info-circle me-1"></i>Kegiatan hanya dapat dihapus jika statusnya <strong>Nonaktif</strong>. Setelah dinonaktifkan, kegiatan tetap dapat dihapus meskipun sudah memiliki petugas atau progress.</div>
@endif


<section class="kd-stats" aria-label="Ringkasan kegiatan ini">
    <article class="kd-stat"><span class="kd-ico is-blue"><i class="bi bi-people"></i></span><div><strong>{{ $kegiatan->penugasan->count() }}</strong><span>Penugasan petugas</span><small>@forelse($perRole as $role => $n){{ $role }} {{ $n }}{{ $loop->last ? '' : ' · ' }}@empty belum ada @endforelse</small></div></article>
    <article class="kd-stat"><span class="kd-ico is-green"><i class="bi bi-journal-check"></i></span><div><strong>{{ $totalProgress }}</strong><span>Progress harian</span><small>{{ $inputHariIni }} petugas input hari ini</small></div></article>
    <article class="kd-stat"><span class="kd-ico is-orange"><i class="bi bi-file-earmark-pdf"></i></span><div><strong>{{ $totalLpd }}</strong><span>LPD dibuat</span><small>{{ in_array($kegiatan->tujuan_akhir, ['lpd','keduanya'], true) ? 'Tujuan dokumen aktif' : 'Tidak dipakai' }}</small></div></article>
    <article class="kd-stat"><span class="kd-ico is-yellow"><i class="bi bi-receipt"></i></span><div><strong>{{ $totalKwitansi }}</strong><span>Kwitansi dibuat</span><small>{{ in_array($kegiatan->tujuan_akhir, ['kwitansi','keduanya'], true) ? 'Tujuan dokumen aktif' : 'Tidak dipakai' }}</small></div></article>
    @if($hasHonor)
        <article class="kd-stat">
            <span class="kd-ico is-green">
                <i class="bi bi-person-check"></i>
            </span>
            <div>
                <strong>{{ $penugasanHonor }}</strong>
                <span>Penugasan honor</span>
                <small>{{ $petugasHonor }} petugas</small>
            </div>
        </article>


        <article class="kd-stat">
            <span class="kd-ico is-blue">
                <i class="bi bi-clipboard-data"></i>
            </span>
            <div>
                <strong>{{ $totalProgressHonor }}</strong>
                <span>Progress honor</span>
                <small>{{ $honorHariIni }} petugas lapor hari ini</small>
            </div>
        </article>


        <article class="kd-stat">
            <span class="kd-ico is-orange">
                <i class="bi bi-file-earmark-text"></i>
            </span>
            <div>
                <strong>{{ $totalBast }}</strong>
                <span>BAST dibuat</span>
                <small>Khusus sub kegiatan honor</small>
            </div>
        </article>
    @endif
</section>
<section class="kd-period" aria-label="Periode kegiatan">
    <div class="kd-period-top"><strong>Periode kegiatan</strong><span>{{ $sisaHari > 0 ? 'Sisa '.$sisaHari.' hari' : 'Periode berakhir' }} · {{ $durasi }} hari total</span></div>
    <div class="kd-bar" role="progressbar" aria-valuenow="{{ $persenWaktu }}" aria-valuemin="0" aria-valuemax="100"><i style="width:{{ $persenWaktu }}%"></i></div>
</section>
@if($hasHonor)
<div class="kd-menu">
    <a class="kd-card" href="{{ route('admin.bast.index', $kegiatan) }}"><span class="kd-ico is-yellow"><i class="bi bi-file-earmark-text"></i></span><div><strong>Kelola BAST</strong><span>Unggah Excel dan unduh Berita Acara Serah Terima petugas honor.</span></div><i class="bi bi-chevron-right kd-go"></i></a>
</div>
@endif
@if($kegiatan->subKegiatan->isEmpty())
<div class="kd-menu">
    <a class="kd-card" href="{{ route('admin.penugasan.create', $kegiatan) }}"><span class="kd-ico is-green"><i class="bi bi-person-plus"></i></span><div><strong>Assign Petugas</strong><span>Tetapkan petugas, wilayah, dan role.</span></div><i class="bi bi-chevron-right kd-go"></i></a>
    <a class="kd-card" href="{{ route('admin.monitoring.index', $kegiatan) }}"><span class="kd-ico is-blue"><i class="bi bi-clipboard-data"></i></span><div><strong>Monitoring Progress</strong><span>Pantau input harian setiap petugas.</span></div><i class="bi bi-chevron-right kd-go"></i></a>
    @if(in_array($kegiatan->tujuan_akhir, ['lpd', 'keduanya'], true))
    <a class="kd-card" href="{{ route('admin.lpd.index', $kegiatan) }}"><span class="kd-ico is-orange"><i class="bi bi-file-earmark-pdf"></i></span><div><strong>Kelola LPD</strong><span>Buat dan unduh Laporan Perjalanan Dinas.</span></div><i class="bi bi-chevron-right kd-go"></i></a>
    @endif
    @if(in_array($kegiatan->tujuan_akhir, ['kwitansi', 'keduanya'], true))
    <a class="kd-card" href="{{ route('admin.kwitansi.index', $kegiatan) }}"><span class="kd-ico is-yellow"><i class="bi bi-receipt"></i></span><div><strong>Kwitansi</strong><span>Impor data Excel dan buat kwitansi.</span></div><i class="bi bi-chevron-right kd-go"></i></a>
    @endif
</div>
<div class="card p-3 p-lg-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3"><h5 class="mb-0">Petugas yang Ditugaskan</h5><span class="badge text-bg-light">{{ $kegiatan->penugasan->count() }} penugasan</span></div>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nama Petugas</th><th>Email</th><th>Kecamatan</th><th>Role</th><th>Status</th><th class="text-center">Aksi</th></tr></thead><tbody>
    @forelse($kegiatan->penugasan as $p)
        <tr>
            <td class="fw-semibold">{{ $p->petugas->nama_lengkap }}</td>
            <td>{{ $p->petugas->user->email }}</td>
            <td><strong>{{ $p->kecamatan->nama_kecamatan }}</strong>
                @if($p->wilayahScopes->isNotEmpty())
                    <small class="d-block text-secondary mt-1">{{ $p->wilayahScopes->map(fn($scope) => $scope->desaKelurahan?->nama_wilayah . ' · ' . ($scope->blok_sensus ? 'Blok Sensus ' . $scope->blok_sensus : ($scope->subSls ? 'Sub-SLS ' . $scope->subSls->nmsubsls : 'SLS ' . ($scope->sls?->nmsls ?? ''))))->unique()->implode(', ') }}</small>
                @endif
            </td>
            <td>{{ $p->role }}</td>
            <td><span class="badge {{ $p->status_penugasan === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($p->status_penugasan) }}</span></td>
            <td class="text-center text-nowrap">
                <div class="d-inline-flex gap-1">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.penugasan.edit', $p) }}"><i class="bi bi-pencil me-1"></i>Edit</a>
                    <form method="POST" action="{{ route('admin.penugasan.destroy', $p) }}" onsubmit="return confirm('Hapus penugasan ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit" @disabled($p->progress->isNotEmpty()) @if($p->progress->isNotEmpty()) title="Sudah memiliki progress. Nonaktifkan penugasan agar riwayat tetap tersimpan." @endif><i class="bi bi-trash3 me-1"></i>Hapus</button></form>
                </div>
            </td>
        </tr>
    @empty<tr><td colspan="6" class="text-center text-secondary py-4">Belum ada petugas ditugaskan.</td></tr>@endforelse
    </tbody></table></div>
</div>
@endif
<style>
.kd-stats{margin:22px 0 26px!important;gap:16px}
.kd-period{margin:0 0 26px!important;padding:20px 22px!important}
.kd-menu{margin:0 0 26px!important;gap:16px}
.kd-menu+.card{margin-top:0!important;padding:clamp(18px,2.2vw,28px)!important}
.kd-menu .kd-card{min-height:96px;padding:18px 20px!important}
.kd-subsection{width:100%;margin:26px 0 0!important;border:1px solid #e8e4de;border-radius:16px;box-shadow:0 4px 18px rgba(40,35,28,.035);padding:clamp(18px,2.2vw,28px)!important}
.kd-subsection-heading{max-width:900px}
.kd-subsection .kd-sub-form{row-gap:18px!important;margin-top:20px!important;margin-bottom:26px!important}
.kd-subsection .kd-sub-table-wrap{margin-top:6px}
.kd-subsection .table td,.kd-subsection .table th{padding:15px 16px!important}
@media(max-width:767.98px){.kd-stats{margin:16px 0 20px!important;gap:12px}.kd-period{margin-bottom:20px!important;padding:16px!important}.kd-menu{gap:12px;margin-bottom:20px!important}.kd-subsection{margin-top:20px!important}.kd-subsection .kd-sub-form{row-gap:14px!important;margin-bottom:20px!important}}
.kd-subsection-heading{max-width:900px}.kd-subsection-heading h5{font-weight:750;color:#24211e}
.kd-count-badge{white-space:nowrap;padding:.45rem .75rem;border-radius:999px}
.kd-sub-form .form-label{font-size:.88rem;font-weight:650;color:#4b4945;margin-bottom:.45rem}
.kd-sub-form .form-control,.kd-sub-form .form-select{min-height:46px;border-color:#dedbd5;border-radius:10px;width:100%}
.kd-add-sub-btn{min-height:44px;padding:.65rem 1.15rem;border-radius:10px;font-weight:650}
.kd-sub-table-wrap{width:100%;border:1px solid #ece8e2;border-radius:12px;overflow:hidden}
.kd-sub-table-wrap .table{width:100%;min-width:760px;margin:0}
.kd-sub-table-wrap thead th{background:#fbf9f6;color:#817b72;font-size:.75rem;letter-spacing:.045em;text-transform:uppercase;font-weight:750;padding:1rem 1.1rem;border-bottom:1px solid #eee9e2;white-space:nowrap}
.kd-sub-table-wrap tbody td{padding:1rem 1.1rem;border-color:#f0ede8}
.kd-sub-row-actions{display:flex;justify-content:flex-end;align-items:center;gap:.5rem;flex-wrap:nowrap;white-space:nowrap}
.kd-sub-row-actions .btn{min-height:38px;border-radius:9px;padding:.45rem .75rem;font-weight:600}
.kd-sub-row-actions form{margin:0}.kd-subsection .modal-content{border-radius:16px}.kd-subsection .modal-header,.kd-subsection .modal-footer{padding:1rem 1.25rem}.kd-subsection .modal-body{padding:1.25rem}.kd-subsection .modal .form-control,.kd-subsection .modal .form-select{min-height:44px;border-radius:9px}
.kd-manage-sub-btn{background:#c65b08;border-color:#c65b08}.kd-manage-sub-btn:hover{background:#a94d05;border-color:#a94d05}
@media(max-width:767.98px){.kd-subsection{padding:1rem!important}.kd-sub-row-actions{justify-content:flex-start;flex-wrap:wrap;white-space:normal}.kd-sub-table-wrap .table{min-width:700px}}
</style>
<section class="card p-3 p-lg-4 mb-3 kd-subsection">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div class="kd-subsection-heading"><h5 class="mb-1">Sub Kegiatan</h5><p class="text-secondary small mb-0">Opsional: tambahkan Sub Kegiatan untuk memisahkan penugasan dan pengelolaan. Jika tidak digunakan, kegiatan tetap dikelola langsung seperti biasa.</p></div>
        <span class="badge text-bg-light kd-count-badge">{{ $kegiatan->subKegiatan->count() }} sub kegiatan</span>
    </div>


    <form method="POST"
        action="{{ route('admin.kegiatan.sub-kegiatan.store', $kegiatan) }}"
        class="row g-3 align-items-end mb-4 kd-sub-form">


        @csrf


        {{-- PILIH JENIS PENGATURAN --}}
        <div class="col-12">
            <label class="form-label fw-semibold" for="jenis_pengaturan_baru">
                Jenis Pengaturan
            </label>


            <select class="form-select"
                id="jenis_pengaturan_baru"
                name="jenis_pengaturan"
                required>


                <option value="">Pilih Jenis Pengaturan</option>
                <option value="translok">Translok</option>
                <option value="honor">Honor</option>
            </select>
        </div>


        {{-- FORM TRANSlOK --}}
        <div class="col-12 d-none" id="form_translok_baru">


            <div class="border rounded-3 p-3">


                <h6 class="fw-bold mb-3">
                    Pengaturan Translok
                </h6>


                <div class="mb-3">
                    <label class="form-label" for="nama_sub_translok">
                        Nama Sub Kegiatan
                    </label>
                    <input
                        type="text"
                        id="nama_sub_translok"
                        class="form-control"
                        name="nama_sub_kegiatan"
                        maxlength="150"
                        placeholder="Masukkan nama Sub Kegiatan"
                        disabled
                        required
                    >
                </div>


                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="tanggal_mulai_sub">
                            Mulai Sub Kegiatan
                        </label>
                        <input
                            id="tanggal_mulai_sub"
                            type="date"
                            class="form-control"
                            name="tanggal_mulai"
                            disabled
                        >
                    </div>


                    <div class="col-12 col-md-4">
                        <label class="form-label" for="tanggal_selesai_sub">
                            Selesai Sub Kegiatan
                        </label>
                        <input
                            id="tanggal_selesai_sub"
                            type="date"
                            class="form-control"
                            name="tanggal_selesai"
                            disabled
                        >
                    </div>


                    <div class="col-12 col-md-4">
                        <label class="form-label" for="status_sub">
                            Status
                        </label>
                        <select
                            id="status_sub"
                            class="form-select"
                            name="status"
                            disabled
                            required
                        >
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>


        {{-- FORM HONOR --}}
        <div class="col-12 d-none" id="form_honor_baru">


            <div class="border rounded-3 p-3">


                <h6 class="fw-bold mb-3">
                    Pengaturan Honor
                </h6>


                {{-- NAMA SUB KEGIATAN --}}
                <div class="mb-3">
                    <label class="form-label" for="nama_sub_honor">
                        Nama Sub Kegiatan
                    </label>


                    <input
                        type="text"
                        id="nama_sub_honor"
                        class="form-control"
                        name="nama_sub_kegiatan"
                        maxlength="150"
                        placeholder="Masukkan nama Sub Kegiatan"
                        disabled
                        required
                    >
                </div>


                <div class="row g-3">


                    {{-- TANGGAL MULAI --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="honor_tanggal_mulai">Tanggal Mulai Honor</label>
                        <input
                            type="date"
                            id="honor_tanggal_mulai"
                            class="form-control"
                            name="honor[tanggal_mulai]"
                            disabled
                        >
                    </div>


                    {{-- TANGGAL SELESAI --}}
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="honor_tanggal_selesai">Tanggal Selesai Honor</label>
                        <input
                            type="date"
                            id="honor_tanggal_selesai"
                            class="form-control"
                            name="honor[tanggal_selesai]"
                            disabled
                        >
                    </div>


                    {{-- BULAN DAN TAHUN BAYAR --}}
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="honor_bulan_bayar">
                            Bulan dan Tahun Bayar
                        </label>


                        <input
                            type="month"
                            id="honor_bulan_bayar"
                            class="form-control"
                            name="honor[bulan_bayar]"
                            disabled
                        >
                    </div>


                    {{-- SATUAN --}}
                    <div class="col-12 col-md-4">
                        <label class="form-label">
                            Satuan
                        </label>


                        <input
                            type="text"
                            class="form-control"
                            name="honor[satuan]"
                            maxlength="100"
                            placeholder="Contoh: Rumah Tangga"
                            disabled
                        >
                    </div>


                    {{-- HARGA SATUAN --}}
                    <div class="col-12 col-md-4">
                        <label class="form-label">
                            Harga Satuan (Rp)
                        </label>


                        <input
                            type="number"
                            class="form-control"
                            name="honor[harga_satuan]"
                            min="0"
                            step="0.01"
                            placeholder="Masukkan harga satuan"
                            disabled
                        >
                    </div>


                </div>
            </div>
        </div>


        {{-- TOMBOL SIMPAN --}}
        <div class="col-12">
            <button class="btn btn-success kd-add-sub-btn" type="submit">
                <i class="bi bi-plus-lg me-1"></i>
                Tambah Sub Kegiatan
            </button>
        </div>


    </form>
    <div class="table-responsive kd-sub-table-wrap"><table class="table align-middle mb-0"><thead><tr><th>Nama Sub Kegiatan</th><th>Jenis</th><th class="text-end">Total Biaya</th><th>Periode</th><th>Status</th><th class="text-end">Aksi</th></tr></thead><tbody>
    @forelse($kegiatan->subKegiatan as $sub)
        <tr>
            <td class="fw-semibold"><a href="{{ route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $sub]) }}" class="text-decoration-none">{{ $sub->nama_sub_kegiatan }}</a></td>
            <td>
                @if($sub->jenis_pengaturan === 'honor')
                    <span class="badge text-bg-warning">
                        Honor
                    </span>
                @else
                    <span class="badge text-bg-primary">
                        Translok
                    </span>
                @endif
            </td>
            <td class="text-end fw-semibold">
                @if($sub->jenis_pengaturan === 'honor')
                    Rp {{ number_format($sub->total_biaya ?? 0, 0, ',', '.') }}
                @else
                    Rp {{ number_format($sub->total_biaya ?? 0, 0, ',', '.') }}
                @endif
            </td>
            <td>{{ $sub->tanggal_mulai?->format('d/m/Y') ?: $kegiatan->tanggal_mulai->format('d/m/Y') }} – {{ $sub->tanggal_selesai?->format('d/m/Y') ?: $kegiatan->tanggal_selesai->format('d/m/Y') }}</td>
            <td><span class="badge {{ $sub->status === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ ucfirst($sub->status) }}</span></td>
            <td class="text-end">
                <div class="kd-sub-row-actions">
                    <a class="btn btn-sm btn-primary kd-manage-sub-btn" href="{{ route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $sub]) }}"><i class="bi bi-grid me-1"></i>Kelola</a>
                    <button class="btn btn-sm btn-outline-primary text-nowrap" type="button" data-bs-toggle="modal" data-bs-target="#editSubKegiatan{{ $sub->id }}"><i class="bi bi-pencil-square me-1"></i>Edit</button>
                    <form method="POST" action="{{ route('admin.kegiatan.sub-kegiatan.update', [$kegiatan, $sub]) }}" class="m-0">
                        @csrf @method('PUT')
                        <input type="hidden" name="nama_sub_kegiatan" value="{{ $sub->nama_sub_kegiatan }}">
                        <input type="hidden" name="tanggal_mulai" value="{{ $sub->tanggal_mulai?->format('Y-m-d') }}">
                        <input type="hidden" name="tanggal_selesai" value="{{ $sub->tanggal_selesai?->format('Y-m-d') }}">
                        <input type="hidden" name="status" value="{{ $sub->status === 'aktif' ? 'nonaktif' : 'aktif' }}">
                        <button class="btn btn-sm btn-outline-secondary text-nowrap" type="submit"><i class="bi bi-power me-1"></i>{{ $sub->status === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                    <form method="POST" action="{{ route('admin.kegiatan.sub-kegiatan.destroy', [$kegiatan, $sub]) }}" class="m-0" onsubmit="return confirm('Hapus sub kegiatan ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" @disabled($sub->penugasan()->exists()) title="{{ $sub->penugasan()->exists() ? 'Hapus penugasan terlebih dahulu.' : 'Hapus sub kegiatan' }}"><i class="bi bi-trash3 me-1"></i>Hapus</button></form>
                </div>
            </td>
        </tr>
    @empty<tr><td colspan="5" class="text-center text-secondary py-3">Belum ada sub kegiatan.</td></tr>@endforelse
    </tbody></table></div>
    @foreach($kegiatan->subKegiatan as $sub)
        <div class="modal fade" id="editSubKegiatan{{ $sub->id }}" tabindex="-1" aria-labelledby="editSubKegiatanLabel{{ $sub->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <form method="POST" action="{{ route('admin.kegiatan.sub-kegiatan.update', [$kegiatan, $sub]) }}">
                        @csrf @method('PUT')
                        <div class="modal-header">
                            <div><h5 class="modal-title fw-bold" id="editSubKegiatanLabel{{ $sub->id }}">Edit Sub Kegiatan</h5><small class="text-secondary">Perbarui nama, periode, atau status.</small></div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3"><label class="form-label fw-semibold" for="edit_nama_sub_{{ $sub->id }}">Nama Sub Kegiatan</label><input id="edit_nama_sub_{{ $sub->id }}" class="form-control" name="nama_sub_kegiatan" value="{{ $sub->nama_sub_kegiatan }}" maxlength="150" required></div>
                            <div class="row g-3">
                                <div class="col-6"><label class="form-label fw-semibold" for="edit_mulai_sub_{{ $sub->id }}">Tanggal Mulai</label><input id="edit_mulai_sub_{{ $sub->id }}" type="date" class="form-control" name="tanggal_mulai" value="{{ $sub->tanggal_mulai?->format('Y-m-d') }}"></div>
                                <div class="col-6"><label class="form-label fw-semibold" for="edit_selesai_sub_{{ $sub->id }}">Tanggal Selesai</label><input id="edit_selesai_sub_{{ $sub->id }}" type="date" class="form-control" name="tanggal_selesai" value="{{ $sub->tanggal_selesai?->format('Y-m-d') }}"></div>
                                <div class="col-12"><label class="form-label fw-semibold" for="edit_status_sub_{{ $sub->id }}">Status</label><select id="edit_status_sub_{{ $sub->id }}" class="form-select" name="status" required><option value="aktif" @selected($sub->status === 'aktif')>Aktif</option><option value="nonaktif" @selected($sub->status === 'nonaktif')>Nonaktif</option></select></div>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Simpan Perubahan</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
</section>






<script>
document.addEventListener('DOMContentLoaded', function () {


    // ===== Tampilkan form sesuai Jenis Pengaturan =====
    const jenis        = document.getElementById('jenis_pengaturan_baru');
    const formTranslok = document.getElementById('form_translok_baru');
    const formHonor    = document.getElementById('form_honor_baru');


    function setAktif(container, aktif) {
        container.classList.toggle('d-none', !aktif);
        container.querySelectorAll('input, select, textarea').forEach(function (input) {
            input.disabled = !aktif;
        });
    }


    function aturPengaturan() {
        setAktif(formTranslok, jenis.value === 'translok');
        setAktif(formHonor,    jenis.value === 'honor');


        // Pastikan opsi bulan bayar sesuai tanggal saat form Honor ditampilkan
        isiBulanBayar();
    }


    // ===== Bulan & Tahun Bayar mengikuti tahun tanggal honor =====
    const honorMulai   = document.getElementById('honor_tanggal_mulai');
    const honorSelesai = document.getElementById('honor_tanggal_selesai');
    const bulanBayar   = document.getElementById('honor_bulan_bayar');


    const namaBulan = ['Januari','Februari','Maret','April','Mei','Juni',
                       'Juli','Agustus','September','Oktober','November','Desember'];


    function isiBulanBayar() {
        const tahunMulai   = honorMulai.value   ? parseInt(honorMulai.value.substring(0, 4), 10)   : null;
        const tahunSelesai = honorSelesai.value ? parseInt(honorSelesai.value.substring(0, 4), 10) : null;


        const awal  = tahunMulai   ?? tahunSelesai;
        const akhir = tahunSelesai ?? tahunMulai;


        const dipilih = bulanBayar.value;
        bulanBayar.innerHTML = '';


        if (awal === null) {
            bulanBayar.add(new Option('Isi tanggal mulai/selesai dulu', ''));
            return;
        }


        bulanBayar.add(new Option('Pilih Bulan dan Tahun', ''));


        const dari   = Math.min(awal, akhir);
        const sampai = Math.max(awal, akhir);


        for (let tahun = dari; tahun <= sampai; tahun++) {
            namaBulan.forEach(function (nama, i) {
                const nilai = tahun + '-' + String(i + 1).padStart(2, '0');
                bulanBayar.add(new Option(nama + ' ' + tahun, nilai));
            });
        }


        // Pertahankan pilihan sebelumnya jika masih ada dalam rentang tahun
        if (dipilih && bulanBayar.querySelector('option[value="' + dipilih + '"]')) {
            bulanBayar.value = dipilih;
        }
    }


    // ===== Event listener =====
    jenis.addEventListener('change', aturPengaturan);
    honorMulai.addEventListener('change', isiBulanBayar);
    honorSelesai.addEventListener('change', isiBulanBayar);


    aturPengaturan();
});
</script>




@endsection



