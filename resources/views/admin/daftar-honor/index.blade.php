@extends('layouts.app')

@section('title', 'Kelola Daftar Honor')

@section('content')
@php
    $rp = fn ($n) => number_format((float) $n, 0, ',', '.');

    $fields = [
        'program' => 'Program',
        'aktivitas' => 'Aktivitas',
        'kro' => 'KRO',
        'ro' => 'RO',
        'komponen' => 'Komponen',
        'mata_anggaran' => 'Mata Anggaran (Akun)',
    ];

    $tahunDefault = $daftar->tahun_anggaran
        ?? $subKegiatan->tanggal_mulai?->format('Y')
        ?? now()->format('Y');
    $nilaiAnggaran = [
        'program' => old('program', $daftar->program),
        'aktivitas' => old('aktivitas', $daftar->aktivitas),
        'kro' => old('kro', $daftar->kro),
        'ro' => old('ro', $daftar->ro),
        'komponen' => old('komponen', $daftar->komponen),
        'mata_anggaran' => old('mata_anggaran', $daftar->mata_anggaran),
    ];
@endphp

<style>
    .daftar-honor-page {
        color: #243247;
    }

    .dh-header {
        margin-bottom: 1.5rem;
    }

    .dh-back {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none;
        color: #52647a;
        font-size: .9rem;
        margin-bottom: 1rem;
    }

    .dh-back:hover {
        color: #0d6efd;
    }

    .dh-card {
        background: #fff;
        border: 1px solid #e6eaf0;
        border-radius: 13px;
        box-shadow: 0 3px 12px rgba(15, 23, 42, .035);
        margin-bottom: 1.25rem;
        overflow: hidden;
    }

    .dh-card-header {
        padding: 17px 20px;
        border-bottom: 1px solid #edf0f4;
        background: #fff;
    }

    .dh-card-body {
        padding: 20px;
    }

    .dh-section {
        display: flex;
        align-items: center;
        gap: 11px;
        margin-bottom: 17px;
    }

    .dh-section-icon {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #edf4ff;
        color: #2463bd;
        border-radius: 9px;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    .dh-section h6 {
        margin: 0;
        font-size: .96rem;
        font-weight: 700;
        color: #243247;
    }

    .dh-section p {
        margin: 3px 0 0;
        font-size: .8rem;
        color: #7a8798;
    }

    .dh-divider {
        border: 0;
        border-top: 1px solid #edf0f4;
        margin: 23px 0;
    }

    .dh-label {
        font-size: .86rem;
        font-weight: 600;
        color: #46566b;
        margin-bottom: 7px;
    }

    .dh-form .form-control,
    .dh-form .form-select {
        min-height: 42px;
        border-color: #dfe5ec;
        border-radius: 8px;
        font-size: .9rem;
    }

    .dh-form .form-control:focus,
    .dh-form .form-select:focus {
        border-color: #86b7fe;
        box-shadow: 0 0 0 .18rem rgba(13, 110, 253, .1);
    }

    .dh-help {
        display: block;
        margin-top: 6px;
        color: #8390a1;
        font-size: .77rem;
        line-height: 1.5;
    }

    .dh-readonly {
        background: #f5f7fa !important;
        color: #64748b;
        cursor: not-allowed;
    }

    .dh-year-box {
        background: #f0f6ff;
        border: 1px solid #d8e7ff;
        border-radius: 10px;
        padding: 13px;
    }

    .dh-year-box .dh-label {
        color: #24569b;
    }

    .dh-auto-box {
        background: #f7f9fc;
        border: 1px solid #e8edf3;
        border-radius: 9px;
        padding: 13px;
        height: 100%;
    }

    .dh-auto-box .dh-label {
        color: #7b8797;
        font-size: .8rem;
    }

    .dh-auto-value {
        color: #26364b;
        font-size: 1.08rem;
        font-weight: 700;
    }

    .dh-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        padding-top: 18px;
        border-top: 1px solid #edf0f4;
        margin-top: 23px;
    }

    .dh-actions .btn {
        border-radius: 8px;
        padding: 9px 17px;
        font-weight: 600;
    }

    .dh-stat {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #68778a;
        font-size: .83rem;
    }

    .dh-stat strong {
        color: #26364b;
    }

    .dh-preview-table th {
        background: #f5f7fa;
        color: #475569;
        font-size: .8rem;
        font-weight: 700;
        white-space: nowrap;
    }

    .dh-preview-table td {
        font-size: .87rem;
        vertical-align: middle;
    }

    .dh-identity td {
        padding: 5px 8px;
        font-size: .88rem;
    }

    .dh-identity td:first-child {
        color: #718096;
        min-width: 145px;
    }

    .dh-preview-total {
        background: #f5f8fc;
        font-weight: 700;
    }

    .dh-preview-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 15px;
        flex-wrap: wrap;
    }

    .dh-preview-heading h5 {
        margin: 0;
        font-weight: 700;
    }

    .dh-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 11px;
        border-radius: 7px;
        background: #eef5ff;
        color: #2860a8;
        font-size: .8rem;
        font-weight: 600;
    }

    .dh-subtitle {
        color: #8390a1;
        font-size: .82rem;
    }

    @media (max-width: 576px) {
        .dh-card-body {
            padding: 15px;
        }

        .dh-card-header {
            padding: 15px;
        }

        .dh-actions {
            align-items: stretch;
        }

        .dh-actions .btn {
            width: 100%;
        }
    }
</style>

<div class="container-fluid px-0 daftar-honor-page">

    {{-- HEADER HALAMAN --}}
    <div class="dh-header">
        <a class="dh-back"
           href="{{ route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $subKegiatan]) }}">
            <i class="bi bi-arrow-left"></i>
            Kembali ke Sub Kegiatan
        </a>

        <h3 class="fw-bold mb-1">Kelola Daftar Honor</h3>

        <div class="text-secondary">
            {{ $subKegiatan->nama_sub_kegiatan }}
        </div>

        <div class="dh-subtitle mt-1">
            {{ $kegiatan->nama_kegiatan }}
        </div>
    </div>

    {{-- NOTIFIKASI --}}
    @if(session('status'))
        <div class="alert alert-success border-0 shadow-sm">
            <i class="bi bi-check-circle-fill me-2"></i>
            {{ session('status') }}
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm">
            <div class="fw-bold mb-2">
                <i class="bi bi-exclamation-circle me-2"></i>
                Data belum berhasil disimpan.
            </div>

            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- FORM DAFTAR HONOR --}}
    <div class="dh-card">

        <div class="dh-card-header">
            <h5 class="fw-bold mb-1">Pengaturan Daftar Honor</h5>
            <div class="dh-subtitle">
                Lengkapi informasi dokumen sebelum membuat PDF.
            </div>
        </div>

        <div class="dh-card-body">

            <form class="dh-form"
                  method="POST"
                  action="{{ route('admin.daftar-honor.update', [$kegiatan, $subKegiatan]) }}">

                @csrf
                @method('PUT')

                <input type="hidden" name="bulan" value="{{ $bulan }}">

                {{-- IDENTITAS DOKUMEN --}}
                <div class="dh-section">
                    <div class="dh-section-icon">
                        <i class="bi bi-file-earmark-text"></i>
                    </div>
                    <div>
                        <h6>Identitas Dokumen</h6>
                        <p>Informasi utama yang akan dicantumkan dalam daftar honor.</p>
                    </div>
                </div>

                <div class="row g-3">

                    <div class="col-md-6">
                        <label class="dh-label" for="nama_daftar">Nama Daftar</label>
                        <input type="text"
                            id="nama_daftar"
                            name="nama_daftar"
                            class="form-control"
                            maxlength="255"
                            value="{{ old('nama_daftar', $daftar->nama_daftar) }}"
                            placeholder="Contoh: Honor Petugas Pendataan Updating Listing Susenas dan Seruti Tahun 2026"
                            required>
                    </div>

                    <div class="col-md-6">
                        <label class="dh-label">Satuan Kerja (Satker)</label>
                        <input type="text"
                               class="form-control dh-readonly"
                               value="{{ config('anggaran.satker') }}"
                               disabled>
                    </div>

                    <div class="col-md-6">
                        <div class="dh-year-box">
                            <label class="dh-label">
                                Tahun Anggaran <span class="text-danger">*</span>
                            </label>

                            <input type="number"
                                   class="form-control"
                                   name="tahun_anggaran"
                                   min="2000"
                                   max="2100"
                                   required
                                   value="{{ old('tahun_anggaran', $tahunDefault) }}">

                            <small class="dh-help">
                                Isi sesuai tahun anggaran yang membiayai kegiatan,
                                bukan berdasarkan tanggal selesai kegiatan.
                            </small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="dh-label">Mata Anggaran</label>
                        <input type="text"
                               class="form-control dh-readonly"
                               value="{{ $pilihan['mata_anggaran'] }}"
                               disabled>
                    </div>
                </div>

                <hr class="dh-divider">

                {{-- KODE ANGGARAN --}}
                <div class="dh-section">
                    <div class="dh-section-icon">
                        <i class="bi bi-diagram-3"></i>
                    </div>
                    <div>
                        <h6>Informasi Program dan Anggaran</h6>
                        <p>Pilih kode dan komponen sesuai dokumen anggaran.</p>
                    </div>
                </div>

                <div class="row g-3" id="anggaran-dropdown">

                    @foreach($fields as $name => $label)
                        <div class="col-md-6">
                            <label class="dh-label" for="{{ $name }}">
                                {{ $label }}
                            </label>

                            <select
                                class="form-select anggaran-select"
                                id="{{ $name }}"
                                name="{{ $name }}"
                                data-level="{{ $loop->index }}"
                            >
                                <option value="">Pilih {{ $label }}</option>
                            </select>
                        </div>
                    @endforeach

                </div>
                <hr class="dh-divider">

                {{-- RINCIAN HONOR --}}
                <div class="dh-section">
                    <div class="dh-section-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div>
                        <h6>Rincian Honor</h6>
                        <p>Nilai honor dihitung otomatis berdasarkan laporan progress petugas.</p>
                    </div>
                </div>

                <div class="row g-3">

                <div class="col-12">
                    <label class="dh-label">Uraian</label>

                    <input type="text"
                        class="form-control"
                        name="uraian"
                        maxlength="255"
                        required
                        autocomplete="off"
                        value="{{ old('uraian', $daftar->uraian) }}"
                        placeholder="Masukkan uraian sesuai rincian pembayaran">

                    <small class="dh-help">
                        Uraian akan masuk dikolom Uraian.
                    </small>
                </div>

                    <div class="col-md-6">
                        <div class="dh-auto-box">
                            <div class="dh-label">Jumlah</div>
                            <div class="dh-auto-value">
                                {{ $rp($c['jumlah']) }}
                            </div>
                            <small class="dh-help">
                                Total segmen atau satuan pekerjaan yang dilaporkan.
                            </small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="dh-auto-box">
                            <div class="dh-label">Jumlah Bruto</div>
                            <div class="dh-auto-value">
                                Rp {{ $rp($c['bruto']) }}
                            </div>
                            <small class="dh-help">
                                Total honor sebelum dipotong PPh 21.
                            </small>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="dh-label">PPh 21 (Rp)</label>
                        <input type="number"
                               min="0"
                               step="0.01"
                               class="form-control"
                               name="pph21"
                               value="{{ old('pph21', $daftar->pph21 ?? 0) }}">

                        <small class="dh-help">
                            Masukkan nilai potongan pajak sesuai perhitungan.
                        </small>
                    </div>

                    <div class="col-md-6">
                        <div class="dh-auto-box">
                            <div class="dh-label">Jumlah Bersih</div>
                            <div class="dh-auto-value">
                                Rp {{ $rp($c['bersih']) }}
                            </div>
                            <small class="dh-help">
                                Jumlah bruto setelah dikurangi PPh 21.
                            </small>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="dh-label">Keterangan</label>
                        <input type="text"
                               class="form-control"
                               name="keterangan"
                               maxlength="255"
                               value="{{ old('keterangan', $daftar->keterangan) }}"
                               placeholder="Tambahkan keterangan jika diperlukan">
                    </div>

                    <div class="col-12">
                        <div class="dh-auto-box">
                            <div class="dh-label">Terbilang</div>
                            <div class="fw-semibold">
                                {{ $c['terbilang'] }}
                            </div>
                        </div>
                    </div>
                </div>

                <hr class="dh-divider">

                {{-- TANGGAL DOKUMEN --}}
                <div class="dh-section">
                    <div class="dh-section-icon">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <div>
                        <h6>Tanggal Dokumen</h6>
                        <p>Atur lokasi dan tanggal yang dicantumkan pada dokumen.</p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="dh-label">Kota</label>
                        <input type="text"
                               class="form-control"
                               name="kota"
                               maxlength="100"
                               value="{{ old('kota', $daftar->kota ?? 'Indralaya') }}"
                               placeholder="Contoh: Indralaya">
                    </div>

                    <div class="col-md-6">
                        <label class="dh-label">Tanggal Dokumen</label>
                        <input type="date"
                               class="form-control"
                               name="tanggal_dokumen"
                               value="{{ old('tanggal_dokumen', $daftar->tanggal_dokumen?->toDateString()) }}">

                        <small class="dh-help">
                            Jika dikosongkan, sistem menggunakan tanggal saat PDF dibuat.
                        </small>
                    </div>
                </div>

                <hr class="dh-divider">

                {{-- BENDAHARA --}}
                <div class="dh-section">
                    <div class="dh-section-icon">
                        <i class="bi bi-person-badge"></i>
                    </div>
                    <div>
                        <h6>Bendahara Pengeluaran</h6>
                        <p>Masukkan identitas bendahara yang bertanggung jawab.</p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="dh-label">Nama Bendahara</label>
                        <input type="text"
                               class="form-control"
                               name="bendahara_nama"
                               maxlength="150"
                               value="{{ old('bendahara_nama', $daftar->bendahara_nama) }}"
                               placeholder="Nama lengkap bendahara">
                    </div>

                    <div class="col-md-6">
                        <label class="dh-label">NIP Bendahara</label>
                        <input type="text"
                               class="form-control"
                               name="bendahara_nip"
                               maxlength="30"
                               value="{{ old('bendahara_nip', $daftar->bendahara_nip) }}"
                               placeholder="Masukkan NIP bendahara">
                    </div>
                </div>

                <hr class="dh-divider">

                {{-- PPK --}}
                <div class="dh-section">
                    <div class="dh-section-icon">
                        <i class="bi bi-person-vcard"></i>
                    </div>
                    <div>
                        <h6>Pejabat Pembuat Komitmen (PPK)</h6>
                        <p>Identitas pejabat yang bertanggung jawab atas komitmen kegiatan.</p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="dh-label">Nama PPK</label>
                        <input type="text"
                               class="form-control"
                               name="ppk_nama"
                               maxlength="150"
                               value="{{ old('ppk_nama', $daftar->ppk_nama) }}"
                               placeholder="Nama lengkap PPK">
                    </div>

                    <div class="col-md-6">
                        <label class="dh-label">NIP PPK</label>
                        <input type="text"
                               class="form-control"
                               name="ppk_nip"
                               maxlength="30"
                               value="{{ old('ppk_nip', $daftar->ppk_nip) }}"
                               placeholder="Masukkan NIP PPK">
                    </div>
                </div>

                <hr class="dh-divider">

                {{-- PEMBUAT DAFTAR --}}
                <div class="dh-section">
                    <div class="dh-section-icon">
                        <i class="bi bi-person-lines-fill"></i>
                    </div>
                    <div>
                        <h6>Pembuat Daftar</h6>
                        <p>Identitas petugas yang menyusun daftar honor.</p>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="dh-label">Nama Pembuat Daftar</label>
                        <input type="text"
                               class="form-control"
                               name="pembuat_daftar"
                               maxlength="150"
                               value="{{ old('pembuat_daftar', $daftar->pembuat_daftar) }}"
                               placeholder="Nama lengkap pembuat daftar">
                    </div>

                    <div class="col-md-6">
                        <label class="dh-label">NIP Pembuat Daftar</label>
                        <input type="text"
                               class="form-control"
                               name="pembuat_daftar_nip"
                               maxlength="30"
                               value="{{ old('pembuat_daftar_nip', $daftar->pembuat_daftar_nip) }}"
                               placeholder="Masukkan NIP pembuat daftar">
                    </div>
                </div>

                {{-- TOMBOL SIMPAN --}}
                <div class="dh-actions">
                    <div class="dh-subtitle">
                        <i class="bi bi-info-circle me-1"></i>
                        Pastikan data sudah benar sebelum disimpan.
                    </div>

                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check2-circle me-1"></i>
                        Simpan Daftar Honor
                    </button>
                </div>

            </form>
        </div>
    </div>

{{-- TOMBOL UNDUH PDF --}}
<div class="dh-card">
    <div class="dh-card-body">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h5 class="fw-bold mb-1">Unduh Dokumen Honor</h5>
                <div class="dh-subtitle">
                    Unduh dokumen Daftar Honor dan Rekap Honor dalam format PDF.
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.daftar-honor.pdf', [
                    $kegiatan,
                    $subKegiatan,
                    'bulan' => $bulan
                ]) }}"
                   class="btn btn-primary">
                    <i class="bi bi-file-earmark-pdf me-1"></i>
                    Unduh Daftar Honor
                </a>

                <a href="{{ route('admin.daftar-honor.pdf-rekap', [
                    $kegiatan,
                    $subKegiatan
                ]) }}"
                   class="btn btn-success">
                    <i class="bi bi-file-earmark-pdf me-1"></i>
                    Unduh Rekap Honor
                </a>
            </div>
        </div>
    </div>
</div>


</div>


<script>
document.addEventListener('DOMContentLoaded', function () {

    const dataAnggaran = @json($pilihan);

    const levels = [
        'program',
        'aktivitas',
        'kro',
        'ro',
        'komponen',
        'mata_anggaran'
    ];

    const labels = [
        'Program',
        'Aktivitas',
        'KRO',
        'RO',
        'Komponen',
        'Mata Anggaran'
    ];

    const selected = @json($nilaiAnggaran);

    const selects = levels.map(function (name) {
        return document.getElementById(name);
    });

    // Pastikan semua elemen dropdown ditemukan.
    if (selects.some(select => select === null)) {
        console.error('Elemen dropdown anggaran tidak ditemukan.');
        return;
    }

    // Membaca pilihan dari array maupun object PHP.
    function ambilPilihan(data) {
        if (Array.isArray(data)) {
            return data.map(item => [String(item), String(item)]);
        }

        if (data && typeof data === 'object') {
            return Object.keys(data).map(key => [key, key]);
        }

        return [];
    }

    // Mengisi pilihan dropdown.
    function isiDropdown(select, data, selectedValue, label) {
        select.innerHTML = '';

        const defaultOption = document.createElement('option');
        defaultOption.value = '';
        defaultOption.textContent = 'Pilih ' + label;

        select.appendChild(defaultOption);

        const pilihan = ambilPilihan(data);

        pilihan.forEach(function ([value, text]) {
            const option = document.createElement('option');

            option.value = value;
            option.textContent = text;

            if (String(value) === String(selectedValue ?? '')) {
                option.selected = true;
            }

            select.appendChild(option);
        });

        select.disabled = pilihan.length === 0;
    }

    // Mengambil data berdasarkan pilihan induk.
    function dataAnak(index) {
        let current = dataAnggaran;

        for (let i = 0; i < index; i++) {
            const parentValue = selects[i].value;

            if (
                !parentValue ||
                !current ||
                !Object.prototype.hasOwnProperty.call(
                    current,
                    parentValue
                )
            ) {
                return {};
            }

            current = current[parentValue];
        }

        return current || {};
    }

    // Memperbarui dropdown berikutnya.
    function perbaruiDropdown(index, pulihkanPilihan = false) {
        if (index >= levels.length) {
            return;
        }

        const data = dataAnak(index);

        isiDropdown(
            selects[index],
            data,
            pulihkanPilihan ? selected[levels[index]] : '',
            labels[index]
        );

        if (pulihkanPilihan && selects[index].value !== '') {
            perbaruiDropdown(index + 1, true);
        } else {
            for (let i = index + 1; i < levels.length; i++) {
                isiDropdown(selects[i], {}, '', labels[i]);
            }
        }
    }

    // Event ketika pilihan dropdown berubah.
    selects.forEach(function (select, index) {
        select.addEventListener('change', function () {
            perbaruiDropdown(index + 1, false);
        });
    });

    // Tampilkan pilihan awal.
    perbaruiDropdown(0, true);

});
</script>

    {{-- PRATINJAU --}}
    <div class="dh-card">

        <div class="dh-card-header">
            <div class="dh-preview-heading">
                <div>
                    <h5>Pratinjau Daftar Honor</h5>
                    <div class="dh-subtitle mt-1">
                        Gambaran isi dokumen sebelum dibuat menjadi PDF.
                    </div>
                </div>

                <a class="btn btn-primary"
                   href="{{ route('admin.daftar-honor.pdf', [$kegiatan, $subKegiatan, 'bulan' => $bulan]) }}">
                    <i class="bi bi-file-earmark-pdf me-1"></i>
                    Buat dan Unduh PDF
                </a>
            </div>
        </div>

        <div class="dh-card-body">

            {{-- STATISTIK --}}
            <div class="d-flex flex-wrap gap-3 mb-4">
                <div class="dh-badge">
                    <i class="bi bi-people"></i>
                    {{ $c['jumlah_petugas'] }} Petugas
                </div>

                <div class="dh-badge">
                    <i class="bi bi-file-earmark-text"></i>
                    {{ $c['jumlah_laporan'] }} Laporan
                </div>

                <div class="dh-badge">
                    <i class="bi bi-calendar3"></i>
                    Tahun Anggaran {{ $c['tahun'] }}
                </div>
            </div>

            @if($c['jumlah_laporan'] === 0)
                <div class="alert alert-warning border-0">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    Belum ada laporan progress honor. Jumlah dan nilai honor
                    akan diperbarui setelah petugas mengirimkan laporan.
                </div>
            @endif

            {{-- IDENTITAS --}}
            <h6 class="fw-bold mb-3">Identitas Dokumen</h6>

            <div class="table-responsive mb-4">
                <table class="table table-sm table-borderless dh-identity w-auto">
                    <tr>
                        <td>Nama Daftar</td>
                        <td>:</td>
                        <td class="fw-semibold">{{ $c['judul'] }}</td>
                    </tr>
                    <tr>
                        <td>Satuan Kerja</td>
                        <td>:</td>
                        <td>{{ $c['satker'] }}</td>
                    </tr>
                    <tr>
                        <td>Tahun Anggaran</td>
                        <td>:</td>
                        <td>{{ $c['tahun'] }}</td>
                    </tr>
                    <tr>
                        <td>Program</td>
                        <td>:</td>
                        <td>{{ $c['program'] ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td>Aktivitas</td>
                        <td>:</td>
                        <td>{{ $c['aktivitas'] ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td>KRO</td>
                        <td>:</td>
                        <td>{{ $c['kro'] ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td>RO</td>
                        <td>:</td>
                        <td>{{ $c['ro'] ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td>Komponen</td>
                        <td>:</td>
                        <td>{{ $c['komponen'] ?: '—' }}</td>
                    </tr>
                    <tr>
                        <td>Mata Anggaran</td>
                        <td>:</td>
                        <td>{{ $c['mata_anggaran'] }}</td>
                    </tr>
                </table>
            </div>

            {{-- TABEL HONOR --}}
            <h6 class="fw-bold mb-3">Ringkasan Perhitungan Honor</h6>

            <div class="table-responsive">
                <table class="table table-bordered dh-preview-table align-middle mb-3">
                    <thead class="text-center">
                        <tr>
                            <th>No</th>
                            <th>Uraian</th>
                            <th>Jumlah</th>
                            <th>Jumlah Bruto (Rp)</th>
                            <th>PPh 21 (Rp)</th>
                            <th>Jumlah Bersih (Rp)</th>
                            <th>Keterangan</th>
                        </tr>
                        <tr>
                            <th>(1)</th>
                            <th>(2)</th>
                            <th>(3)</th>
                            <th>(4)</th>
                            <th>(5)</th>
                            <th>(6)</th>
                            <th>(7)</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td class="text-center">1</td>
                            <td>{{ $c['uraian'] }}</td>
                            <td class="text-center">{{ $rp($c['jumlah']) }}</td>
                            <td class="text-end">{{ $rp($c['bruto']) }}</td>
                            <td class="text-end">{{ $rp($c['pph21']) }}</td>
                            <td class="text-end">{{ $rp($c['bersih']) }}</td>
                            <td>{{ $c['keterangan'] ?: '—' }}</td>
                        </tr>

                        <tr class="dh-preview-total">
                            <td colspan="3" class="text-center">Jumlah</td>
                            <td class="text-end">{{ $rp($c['bruto']) }}</td>
                            <td class="text-end">
                                {{ $c['pph21'] > 0 ? $rp($c['pph21']) : '-' }}
                            </td>
                            <td class="text-end">{{ $rp($c['bersih']) }}</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="dh-auto-box">
                <div class="dh-label">Terbilang</div>
                <div class="fw-semibold">{{ $c['terbilang'] }}</div>
            </div>

        </div>
    </div>

</div>
@endsection
