
@extends('layouts.app')

@section('title', 'Kelola Sub Kegiatan')
@section('page_title', 'Kelola Sub Kegiatan')

@section('content')

<style>
.subdash {
    --sd-blue: #0093dd;
    --sd-orange: #ea891b;
    --sd-green: #68b92e;
    color: #263445;
    width: 100%;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 22px;
}

.subdash > .sd-head,
.subdash > .sd-grid,
.subdash > .sd-panel {
    margin: 0 !important;
}

.subdash .sd-panel {
    padding: clamp(18px, 2.2vw, 28px);
    margin: 0 !important;
}

.subdash .sd-panel > h5 {
    margin-bottom: 8px;
}

.subdash .sd-panel > p {
    margin-bottom: 18px;
}

.subdash .sd-panel .d-flex.mb-3 {
    margin-bottom: 20px !important;
}

.subdash .sd-actions {
    margin-top: 20px;
    gap: 16px;
}

.subdash .sd-action {
    padding: 20px;
    min-height: 100px;
}

.subdash .sd-panel .table-responsive {
    margin-top: 8px;
}

.subdash .sd-panel .table th {
    padding: 16px 18px;
}

.subdash .sd-panel .table td {
    padding: 16px 18px;
}

@media (max-width: 575.98px) {
    .subdash {
        gap: 16px;
    }

    .subdash .sd-panel {
        padding: 16px;
    }

    .subdash .sd-actions {
        gap: 12px;
    }

    .subdash .sd-action {
        padding: 16px;
        min-height: 88px;
    }

    .subdash .sd-panel .table th,
    .subdash .sd-panel .table td {
        padding: 13px 14px;
    }
}

.subdash .sd-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 16px;
    flex-wrap: wrap;
    margin: 12px 0 22px;
}

.subdash .sd-eyebrow {
    font-size: .75rem;
    font-weight: 700;
    letter-spacing: .09em;
    text-transform: uppercase;
    color: #718096;
    margin-bottom: 6px;
}

.subdash h2 {
    font-size: clamp(1.45rem, 2.5vw, 2rem);
    font-weight: 750;
    margin: 0 0 6px;
    color: #172b4d;
}

.subdash .sd-muted {
    color: #718096;
    font-size: .9rem;
    margin: 0;
}

.subdash .sd-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
    margin: 20px 0;
    width: 100%;
}

.subdash .sd-stat,
.subdash .sd-panel,
.subdash .sd-action {
    background: #fff;
    border: 1px solid #e7edf3;
    border-radius: 15px;
    box-shadow: 0 4px 16px rgba(25, 45, 70, .045);
}

.subdash .sd-stat {
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
    min-height: 104px;
    width: 100%;
}

.subdash .sd-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    font-size: 1.15rem;
    flex: 0 0 auto;
}

.subdash .sd-icon.blue {
    background: #e7f5fc;
    color: var(--sd-blue);
}

.subdash .sd-icon.green {
    background: #edf7e5;
    color: #4d9620;
}

.subdash .sd-icon.orange {
    background: #fff3e4;
    color: #c87813;
}

.subdash .sd-icon.gold {
    background: #fff7df;
    color: #aa8015;
}

.subdash .sd-stat strong {
    display: block;
    font-size: 1.45rem;
    line-height: 1.2;
    color: #172b4d;
}

.subdash .sd-stat span {
    font-size: .8rem;
    color: #718096;
}

.subdash .sd-panel {
    padding: 22px;
    margin: 20px 0;
    width: 100%;
    min-width: 0;
}

.subdash .sd-panel h5 {
    font-weight: 700;
    color: #263445;
    margin: 0 0 4px;
}

.subdash .sd-actions {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    margin-top: 18px;
    width: 100%;
}

.subdash .sd-action {
    padding: 18px;
    display: flex;
    align-items: center;
    gap: 14px;
    text-decoration: none;
    color: inherit;
    transition: .18s ease;
    min-height: 92px;
    width: 100%;
    min-width: 0;
}

.subdash .sd-action:hover {
    transform: translateY(-2px);
    border-color: #b9dff1;
    box-shadow: 0 8px 22px rgba(0, 147, 221, .09);
}

.subdash .sd-action strong {
    display: block;
    font-size: .96rem;
    margin-bottom: 4px;
    color: #263445;
}

.subdash .sd-action > span:nth-child(2) {
    min-width: 0;
}

.subdash .sd-action small {
    overflow-wrap: anywhere;
    display: block;
    color: #718096;
    line-height: 1.45;
}

.subdash .sd-arrow {
    margin-left: auto;
    color: #9aa8b6;
}

.subdash .table {
    width: 100%;
    margin-bottom: 0;
}

.subdash .table th {
    font-size: .76rem;
    text-transform: uppercase;
    letter-spacing: .045em;
    color: #718096;
    white-space: nowrap;
    background: #fbfaf8;
    padding: 14px 16px;
    border-bottom: 1px solid #e9edf1;
}

.subdash .table td {
    vertical-align: middle;
    padding: 14px 16px;
    border-color: #edf0f3;
}

.subdash .sd-panel .table-responsive {
    width: 100%;
    border: 1px solid #e8edf2;
    border-radius: 12px;
    overflow-x: auto;
}

.subdash .sd-panel .table tbody tr:last-child td {
    border-bottom: 0;
}

.subdash .sd-panel .btn {
    min-height: 38px;
    border-radius: 9px;
    font-weight: 600;
    padding: .4rem .75rem;
}

.subdash .sd-panel td .d-inline-flex {
    align-items: center;
    white-space: nowrap;
}

@media (max-width: 991.98px) {
    .subdash .sd-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 575.98px) {
    .subdash .sd-grid,
    .subdash .sd-actions {
        grid-template-columns: 1fr;
    }

    .subdash .sd-panel {
        padding: 15px;
    }

    .subdash .sd-stat {
        padding: 15px;
        min-height: 88px;
    }

    .subdash .sd-action {
        min-height: 84px;
        padding: 15px;
    }

    .subdash .sd-head {
        margin: 8px 0 18px;
    }

    .subdash .sd-panel .table {
        min-width: 760px;
    }
}

/* Kartu rata otomatis jika jumlahnya tepat 3 */
@media (min-width: 992px) {
    .subdash .sd-grid:has(> .sd-stat:nth-child(3):last-child),
    .subdash .sd-actions:has(> .sd-action:nth-child(3):last-child) {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
}

/* Tablet */
@media (max-width: 991.98px) {
    .subdash .sd-grid:has(> .sd-stat:nth-child(3):last-child) > .sd-stat:last-child {
        grid-column: 1 / -1;
    }
}

@media (min-width: 576px) and (max-width: 991.98px) {
    .subdash .sd-actions:has(> .sd-action:nth-child(3):last-child) > .sd-action:last-child {
        grid-column: 1 / -1;
    }
}
</style>

<div class="subdash">

    {{-- KEMBALI --}}
    <div class="mb-3">
        <a class="back-link" href="{{ route('admin.kegiatan.show', $kegiatan) }}">
            <i class="bi bi-arrow-left"></i>
            Kembali ke {{ $kegiatan->nama_kegiatan }}
        </a>
    </div>

    {{-- HEADER --}}
    <div class="sd-head">
        <div>
            <div class="sd-eyebrow">
                {{ $kegiatan->nama_kegiatan }} / Sub Kegiatan
            </div>

            <h2>{{ $subKegiatan->nama_sub_kegiatan }}</h2>

            <p class="sd-muted">
                <span class="badge {{ $subKegiatan->status === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">
                    {{ ucfirst($subKegiatan->status) }}
                </span>

                <span class="badge {{ in_array($subKegiatan->jenis_pengaturan, ['honor', 'honor-translok'], true) ? 'text-bg-primary' : 'text-bg-info' }} ms-1">
                    <i class="bi bi-gear me-1"></i>
                    {{ ucfirst($subKegiatan->jenis_pengaturan) }}
                </span>
            </p>
        </div>

        <span class="badge text-bg-light px-3 py-2">
            Pengelolaan Sub Kegiatan
        </span>
    </div>

    {{-- PERINGATAN STATUS --}}
    @if($kegiatan->status !== 'aktif' || $subKegiatan->status !== 'aktif')
        <div class="alert alert-warning">
            <i class="bi bi-lock me-1"></i>
            Kegiatan atau Sub Kegiatan sedang nonaktif.
            Data hanya dapat dilihat; perubahan operasional harus dinonaktifkan.
        </div>
    @endif

    {{-- STATISTIK --}}
    <div class="sd-grid">

        <div class="sd-stat">
            <span class="sd-icon green">
                <i class="bi bi-people"></i>
            </span>
            <div>
                <strong>{{ $assignments->count() }}</strong>
                <span>Penugasan petugas</span>
            </div>
        </div>

        @if(in_array($subKegiatan->jenis_pengaturan, ['honor', 'honor-translok'], true))

            <div class="sd-stat">
                <span class="sd-icon blue">
                    <i class="bi bi-clipboard-data"></i>
                </span>
                <div>
                    <strong>{{ $totalProgressHonor ?? 0 }}</strong>
                    <span>Progress harian honor</span>
                </div>
            </div>

            <div class="sd-stat">
                <span class="sd-icon orange">
                    <i class="bi bi-file-earmark-text"></i>
                </span>
                <div>
                    <strong>{{ $totalBast ?? 0 }}</strong>
                    <span>BAST dibuat</span>
                </div>
            </div>

        @else

            <div class="sd-stat">
                <span class="sd-icon blue">
                    <i class="bi bi-clipboard-data"></i>
                </span>
                <div>
                    <strong>{{ $totalProgress }}</strong>
                    <span>Progress harian</span>
                </div>
            </div>

            <div class="sd-stat">
                <span class="sd-icon orange">
                    <i class="bi bi-file-earmark-pdf"></i>
                </span>
                <div>
                    <strong>{{ $totalLpd ?? 0 }}</strong>
                    <span>LPD dibuat</span>
                </div>
            </div>

            <div class="sd-stat">
                <span class="sd-icon gold">
                    <i class="bi bi-receipt"></i>
                </span>
                <div>
                    <strong>{{ $totalKwitansi ?? 0 }}</strong>
                    <span>Kwitansi dibuat</span>
                </div>
            </div>

        @endif

    </div>

    {{-- PENGELOLAAN SUB KEGIATAN --}}
    <section class="sd-panel">

        <h5>Pengelolaan Sub Kegiatan</h5>

        <p class="sd-muted">
            Pilih modul untuk mengelola data khusus
            {{ $subKegiatan->nama_sub_kegiatan }}.
        </p>

        <div class="sd-actions">

            {{-- ASSIGN PETUGAS --}}
            <a class="sd-action"
               href="{{ route('admin.penugasan.create', $kegiatan) }}?sub_kegiatan_id={{ $subKegiatan->id }}">

                <span class="sd-icon green">
                    <i class="bi bi-person-plus"></i>
                </span>

                <span>
                    <strong>Assign Petugas</strong>
                    <small>
                        Atur PPL, PML, Supervisor, dan wilayah tugas.
                    </small>
                </span>

                <i class="bi bi-chevron-right sd-arrow"></i>
            </a>

            {{-- MODUL HONOR --}}
            @if(in_array($subKegiatan->jenis_pengaturan, ['honor', 'honor-translok'], true))

                {{-- MONITORING PROGRESS HONOR --}}
                <a class="sd-action"
                   href="{{ route('admin.monitoring-honor.index', $kegiatan) }}?sub_kegiatan_id={{ $subKegiatan->id }}">

                    <span class="sd-icon blue">
                        <i class="bi bi-clipboard-data"></i>
                    </span>

                    <span>
                        <strong>Monitoring Honor</strong>
                        <small>
                            Pantau laporan, capaian, perolehan, dan foto petugas.
                        </small>
                    </span>

                    <i class="bi bi-chevron-right sd-arrow"></i>
                </a>

                {{-- KELOLA BAST --}}
                <a class="sd-action"
                   href="{{ route('admin.bast.index', $kegiatan) }}?sub_kegiatan_id={{ $subKegiatan->id }}">

                    <span class="sd-icon gold">
                        <i class="bi bi-file-earmark-text"></i>
                    </span>

                    <span>
                        <strong>Kelola BAST</strong>
                        <small>
                            Unggah Excel dan unduh Berita Acara Serah Terima petugas.
                        </small>
                    </span>

                    <i class="bi bi-chevron-right sd-arrow"></i>
                </a>

                {{-- KELOLA DAFTAR HONOR --}}
                <a class="sd-action"
                   href="{{ route('admin.daftar-honor.index', [$kegiatan, $subKegiatan]) }}">

                    <span class="sd-icon orange">
                        <i class="bi bi-journal-text"></i>
                    </span>

                    <span>
                        <strong>Kelola Daftar Honor</strong>
                        <small>
                            Atur kop anggaran, lihat rekap honor, dan unduh PDF Daftar Honor.
                        </small>
                    </span>

                    <i class="bi bi-chevron-right sd-arrow"></i>
                </a>

                {{-- KELOLA PERJANJIAN KERJA --}}
                <a class="sd-action"
                   href="{{ route('admin.perjanjian.index', $kegiatan) }}?sub_kegiatan_id={{ $subKegiatan->id }}">

                    <span class="sd-icon green">
                        <i class="bi bi-file-earmark-text"></i>
                    </span>

                    <span>
                        <strong>Kelola Perjanjian Kerja</strong>
                        <small>
                            Unggah Excel dan unduh Perjanjian Kerja petugas sub kegiatan ini.
                        </small>
                    </span>

                    <i class="bi bi-chevron-right sd-arrow"></i>
                </a>

            @else

                {{-- KELOLA DAFTAR TRANSLOK --}}
                <a class="sd-action"
                   href="{{ route('admin.daftar-translok.index', [$kegiatan, $subKegiatan]) }}">

                    <span class="sd-icon orange">
                        <i class="bi bi-journal-text"></i>
                    </span>

                    <span>
                        <strong>Kelola Daftar Translok</strong>
                        <small>
                            Atur identitas dan anggaran, lihat rincian pengeluaran riil,
                            serta unduh PDF Daftar Translok.
                        </small>
                    </span>

                    <i class="bi bi-chevron-right sd-arrow"></i>
                </a>

                {{-- MONITORING PROGRESS TRANSLOK --}}
                <a class="sd-action"
                   href="{{ route('admin.monitoring.index', $kegiatan) }}?sub_kegiatan_id={{ $subKegiatan->id }}">

                    <span class="sd-icon blue">
                        <i class="bi bi-clipboard-data"></i>
                    </span>

                    <span>
                        <strong>Monitoring Progress</strong>
                        <small>
                            Pantau progress dan dokumentasi petugas.
                        </small>
                    </span>

                    <i class="bi bi-chevron-right sd-arrow"></i>
                </a>

                {{-- KELOLA LPD --}}
                @if(in_array($subKegiatan->jenis_pengaturan, ['translok', 'honor-translok'], true) && in_array($kegiatan->tujuan_akhir, ['lpd', 'keduanya'], true))

                    <a class="sd-action"
                       href="{{ route('admin.lpd.index', $kegiatan) }}?sub_kegiatan_id={{ $subKegiatan->id }}">

                        <span class="sd-icon orange">
                            <i class="bi bi-file-earmark-pdf"></i>
                        </span>

                        <span>
                            <strong>Kelola LPD</strong>
                            <small>
                                Lihat, buat, dan unduh LPD sub kegiatan.
                            </small>
                        </span>

                        <i class="bi bi-chevron-right sd-arrow"></i>
                    </a>

                @endif

                {{-- KELOLA KWITANSI --}}
                @if(in_array($subKegiatan->jenis_pengaturan, ['translok', 'honor-translok'], true) && in_array($kegiatan->tujuan_akhir, ['kwitansi', 'keduanya'], true))

                    <a class="sd-action"
                       href="{{ route('admin.kwitansi.index', $kegiatan) }}?sub_kegiatan_id={{ $subKegiatan->id }}">

                        <span class="sd-icon gold">
                            <i class="bi bi-receipt"></i>
                        </span>

                        <span>
                            <strong>Kelola Kwitansi</strong>
                            <small>
                                Kelola administrasi dan dokumen kwitansi.
                            </small>
                        </span>

                        <i class="bi bi-chevron-right sd-arrow"></i>
                    </a>

                @endif

            @endif

        </div>
    </section>

    {{-- DAFTAR PETUGAS --}}
    <section class="sd-panel">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">

            <div>
                <h5>Daftar Petugas</h5>
                <p class="sd-muted">
                    Petugas yang ditugaskan khusus pada Sub Kegiatan ini.
                </p>
            </div>

            <span class="badge text-bg-light">
                {{ $assignments->count() }} penugasan
            </span>

        </div>

        <div class="table-responsive">

            <table class="table table-hover mb-0">

                <thead>
                    <tr>
                        <th>Nama Petugas</th>
                        <th>Email</th>
                        <th>Kecamatan</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($assignments as $assignment)

                        <tr>

                            <td class="fw-semibold">
                                {{ $assignment->petugas->nama_lengkap }}
                            </td>

                            <td>
                                {{ $assignment->petugas->user->email ?? '—' }}
                            </td>

                            <td>
                                <strong>
                                    {{ $assignment->kecamatan->nama_kecamatan }}
                                </strong>

                                @if($assignment->wilayahScopes->isNotEmpty())

                                    <small class="d-block text-secondary mt-1">
                                        {{ $assignment->wilayahScopes->map(fn($scope) =>
                                            $scope->desaKelurahan?->nama_wilayah
                                            . ' · '
                                            . (
                                                $scope->blok_sensus
                                                    ? 'Blok Sensus ' . $scope->blok_sensus
                                                    : (
                                                        $scope->subSls
                                                            ? 'Sub-SLS ' . $scope->subSls->nmsubsls
                                                            : 'SLS ' . ($scope->sls?->nmsls ?? '')
                                                    )
                                            )
                                        )->unique()->implode(', ') }}
                                    </small>

                                @endif
                            </td>

                            <td>
                                {{ $assignment->role }}
                            </td>

                            <td>
                                <span class="badge {{ $assignment->status_penugasan === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' }}">
                                    {{ ucfirst($assignment->status_penugasan) }}
                                </span>
                            </td>

                            <td>
                                <div class="d-inline-flex flex-wrap gap-1">

                                    {{-- EDIT PENUGASAN --}}
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="{{ route('admin.penugasan.edit', $assignment) }}">

                                        <i class="bi bi-pencil me-1"></i>
                                        Edit
                                    </a>

                                    {{-- HAPUS PENUGASAN --}}
                                    <form method="POST"
                                          action="{{ route('admin.penugasan.destroy', $assignment) }}"
                                          class="m-0"
                                          onsubmit="return confirm('Hapus penugasan petugas ini?')">

                                        @csrf
                                        @method('DELETE')

                                        <button class="btn btn-sm btn-outline-danger"
                                                type="submit"
                                                @disabled($assignment->progress->isNotEmpty())
                                                @if($assignment->progress->isNotEmpty())
                                                    title="Sudah memiliki progress. Nonaktifkan penugasan agar riwayat tetap tersimpan."
                                                @endif>

                                            <i class="bi bi-trash3 me-1"></i>
                                            Hapus
                                        </button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="6" class="text-center text-secondary py-4">
                                Belum ada petugas pada Sub Kegiatan ini.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

</div>

@endsection
