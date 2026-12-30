@extends('layouts.app')
@section('title', 'Pendapatan Petugas')
@section('page_title', 'Pendapatan Petugas')

@section('content')
<div class="mb-3">
    <a class="btn btn-outline-secondary" href="{{ route('admin.kegiatan.index') }}">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Kelola Kegiatan
    </a>
</div>

<div class="page-heading">
    <div>
        <div class="page-eyebrow">Ringkasan SIPACAK</div>
        <h2>Pendapatan Petugas</h2>
        <p>Total honor dan translok setiap petugas dari seluruh kegiatan.</p>
    </div>
</div>

<section class="ad-panel dash-summary" aria-label="Ringkasan pendapatan">
    <h3>Ringkasan pendapatan · {{ $periode }}</h3>
    <div class="ad-metrics" style="--cols:3">
        <div class="ad-metric"><strong>{{ number_format($pendapatanPetugas->count()) }}</strong><span>Petugas dengan pendapatan</span></div>
        <div class="ad-metric"><strong>Rp {{ number_format($pendapatanPetugas->sum('total'), 0, ',', '.') }}</strong><span>Total pendapatan keseluruhan</span></div>
        <div class="ad-metric {{ $jumlahMelebihi > 0 ? 'is-key' : '' }}"><strong>{{ number_format($jumlahMelebihi) }}</strong><span>Petugas mencapai/melebihi batas (Rp {{ number_format($batasPendapatan, 0, ',', '.') }})</span></div>
    </div>
</section>

<div class="card p-3 p-lg-4 mt-3" id="pendapatan-petugas">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="mb-1">Daftar Pendapatan · {{ $periode }}</h5>
            <p class="text-secondary small mb-0">
                Petugas yang totalnya mencapai <strong>Rp {{ number_format($batasPendapatan, 0, ',', '.') }}</strong> diberi tanda merah.
            </p>
        </div>
        <div class="d-flex flex-column gap-3 mb-3">

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">

                <div class="d-flex align-items-center flex-wrap gap-2">
                    <form method="GET"
                        action="{{ route('admin.pendapatan.index') }}"
                        class="d-flex align-items-center gap-2">

                        <label for="filter-bulan" class="small fw-semibold text-muted mb-0">
                            Periode:
                        </label>

                        <input
                            type="month"
                            name="bulan"
                            id="filter-bulan"
                            value="{{ $bulan }}"
                            class="form-control form-control-sm"
                            style="width: 170px;"
                            onchange="this.form.submit()"
                            aria-label="Pilih bulan dan tahun"
                        >

                        @if($bulan)
                            <a href="{{ route('admin.pendapatan.index') }}?bulan="
                            class="btn btn-sm btn-outline-secondary text-nowrap">
                                <i class="bi bi-calendar2-x me-1"></i>
                                Semua Periode
                            </a>
                        @else
                            <a href="{{ route('admin.pendapatan.index') }}"
                            class="btn btn-sm btn-outline-secondary text-nowrap">
                                <i class="bi bi-calendar-check me-1"></i>
                                Bulan Ini
                            </a>
                        @endif
                    </form>
                </div>

                @if($jumlahMelebihi > 0)
                    <span class="badge text-bg-danger px-3 py-2">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        {{ $jumlahMelebihi }} Petugas Mencapai Batas
                    </span>
                @else
                    <span class="badge text-bg-success px-3 py-2">
                        <i class="bi bi-check-circle-fill me-1"></i>
                        Semua Petugas Aman
                    </span>
                @endif

            </div>

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">

                <div class="position-relative" style="width: 280px; max-width: 100%;">
                    <i class="bi bi-search position-absolute top-50 translate-middle-y text-muted"
                    style="left: 11px;"></i>

                    <input
                        type="search"
                        id="income-filter"
                        class="form-control form-control-sm ps-5"
                        placeholder="Cari nama atau email petugas..."
                        autocomplete="off"
                    >
                </div>

                <a href="{{ route('admin.pendapatan.index', [
                        'bulan' => $bulan,
                        'format' => 'pdf'
                    ]) }}"
                class="btn btn-sm btn-warning px-3"
                target="_blank">

                    <i class="bi bi-file-earmark-pdf me-1"></i>
                    Unduh Laporan PDF
                </a>

            </div>

        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle income-table mb-0">
            <thead>
                <tr>
                    <th>Petugas</th>
                    <th class="text-end">Honor</th>
                    <th class="text-end">Translok</th>
                    <th class="text-end">Total Pendapatan</th>
                    <th style="min-width:180px">Terhadap Batas</th>
                </tr>
            </thead>

            @forelse($pendapatanPetugas as $i => $row)
                @php
                    $persen = min(100, round($row['total'] / $batasPendapatan * 100));
                    $penuh  = $row['total'] >= $batasPendapatan;
                @endphp
                <tbody class="income-row" data-search="{{ strtolower($row['nama'] . ' ' . ($row['email'] ?? '')) }}">
                    <tr class="income-main {{ $penuh ? 'table-danger' : '' }}"
                        data-bs-toggle="collapse" data-bs-target="#detail-{{ $i }}"
                        role="button" tabindex="0" aria-expanded="false" aria-controls="detail-{{ $i }}"
                        title="Klik untuk melihat rincian kegiatan">
                        <td class="fw-semibold">
                            <i class="bi bi-chevron-right income-chevron me-1"></i>{{ $row['nama'] }}
                            <span class="badge text-bg-light border ms-1">{{ count($row['detail']) }} rincian</span>
                            @if($row['email'])<div class="small text-secondary fw-normal" style="margin-left:1.4rem">{{ $row['email'] }}</div>@endif
                        </td>
                        <td class="text-end text-nowrap">Rp {{ number_format($row['honor'], 0, ',', '.') }}</td>
                        <td class="text-end text-nowrap">Rp {{ number_format($row['translok'], 0, ',', '.') }}</td>
                        <td class="text-end text-nowrap fw-bold {{ $penuh ? 'text-danger' : '' }}">
                            Rp {{ number_format($row['total'], 0, ',', '.') }}
                            @if($penuh)
                                <span class="badge text-bg-danger ms-1">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                                    {{ $row['total'] > $batasPendapatan ? 'Melebihi batas' : 'Batas tercapai' }}
                                </span>
                            @endif
                        </td>
                        <td>
                            <div class="progress" style="height:8px" role="progressbar" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar {{ $penuh ? 'bg-danger' : ($persen >= 80 ? 'bg-warning' : 'bg-success') }}" style="width:{{ $persen }}%"></div>
                            </div>
                            <div class="small text-secondary mt-1">{{ $persen }}% dari batas</div>
                        </td>
                    </tr>

                    <tr class="income-detail-row">
                        <td colspan="5" class="p-0 border-0">
                            <div class="collapse" id="detail-{{ $i }}">
                                <div class="income-detail p-3">
                                    @if(count($row['detail']))
                                        <div class="table-responsive">
                                            <table class="table table-sm align-middle mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Kegiatan</th>
                                                        <th>Sub Kegiatan</th>
                                                        <th>Jenis</th>
                                                        <th>Keterangan</th>
                                                        <th class="text-end">Nominal</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($row['detail'] as $d)
                                                        <tr>
                                                            <td class="fw-semibold">{{ $d['kegiatan'] }}</td>
                                                            <td>{{ $d['sub'] }}</td>
                                                            <td>
                                                                <span class="badge {{ $d['jenis'] === 'Honor' ? 'text-bg-primary' : 'text-bg-info' }}">{{ $d['jenis'] }}</span>
                                                            </td>
                                                            <td class="small">
                                                                @if($d['tanggal'])<span class="text-nowrap">{{ $d['tanggal'] }}</span> · @endif{{ $d['keterangan'] }}
                                                            </td>
                                                            <td class="text-end text-nowrap">Rp {{ number_format($d['nominal'], 0, ',', '.') }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                                <tfoot>
                                                    <tr>
                                                        <th colspan="4" class="text-end">Total</th>
                                                        <th class="text-end text-nowrap">Rp {{ number_format($row['total'], 0, ',', '.') }}</th>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>
                                    @else
                                        <div class="text-secondary small">Belum ada rincian pendapatan untuk petugas ini.</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            @empty
                <tbody>
                    <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada data pendapatan petugas pada periode ini.</td></tr>
                </tbody>
            @endforelse
        </table>
    </div>
</div>
@endsection

@push('styles')
<style>
.income-main{cursor:pointer}
.income-main:hover>*{background-color:#fff8f1}
.income-chevron{display:inline-block;transition:transform .2s;color:#98704d}
.income-main[aria-expanded="true"] .income-chevron{transform:rotate(90deg)}
.income-detail{background:#fffdf9;border-left:3px solid #df791f}
.income-row[hidden]{display:none!important}
</style>
@endpush

@push('scripts')
<script>
document.querySelectorAll('.income-main').forEach(tr => {
    tr.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            tr.click();
        }
    });
});

document.getElementById('income-filter')?.addEventListener('input', e => {
    const q = e.target.value.trim().toLocaleLowerCase();
    document.querySelectorAll('.income-row').forEach(row => {
        row.hidden = !row.dataset.search.includes(q);
    });
});
</script>
@endpush