@extends('layouts.app')
@section('title', 'Kelola BAST')

@section('content')
<div class="mb-3">
    <a class="admin-lpd-back" href="{{ $subId ? route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $subId]) : route('admin.kegiatan.show', $kegiatan) }}">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>
<h2>Kelola BAST · {{ $subKegiatan->nama_sub_kegiatan }}</h2>
<p class="text-secondary">{{ $kegiatan->nama_kegiatan }}</p>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if($errors->any())
    <div class="alert alert-danger">
        <strong>BAST belum dibuat.</strong>
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
@if(session('generation_errors'))
    <div class="alert alert-warning">
        <strong>Rincian pembuatan PDF:</strong>
        <ul class="mb-0">@foreach(session('generation_errors') as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="card p-3 mb-3">
    <h5>Buat BAST</h5>
    <p class="text-secondary">BAST dibuat otomatis berdasarkan Perjanjian Kerja, penugasan, dan profil petugas. Pastikan NIK, alamat, dan pekerjaan petugas sudah lengkap.</p>

    <form method="POST" action="{{ route('admin.bast.generate', $kegiatan) }}">
        @csrf
        @if($subId)<input type="hidden" name="sub_kegiatan_id" value="{{ $subId }}">@endif
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Nama Pihak Kedua (PPK)</label>
                <input class="form-control" name="nama_ppk" value="{{ old('nama_ppk', $prefill['nama_ppk']) }}" required maxlength="150">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">NIP Pihak Kedua (PPK)</label>
                <input class="form-control" name="nip_ppk" value="{{ old('nip_ppk', $prefill['nip_ppk']) }}" required maxlength="30">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Jabatan</label>
                <input class="form-control" name="jabatan_ppk" value="{{ old('jabatan_ppk', $prefill['jabatan_ppk']) }}" maxlength="150">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Unit Kerja</label>
                <input class="form-control" name="unit_kerja" value="{{ old('unit_kerja', $prefill['unit_kerja']) }}" maxlength="150">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">Alamat Unit Kerja</label>
                <input class="form-control" name="alamat_unit_kerja" value="{{ old('alamat_unit_kerja', $prefill['alamat_unit_kerja']) }}" maxlength="255">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label" for="tanggal_bast">Tanggal BAST</label>
                <input type="date" id="tanggal_bast" class="form-control" name="tanggal_bast" value="{{ old('tanggal_bast', $prefill['tanggal_bast']) }}" required>
            </div>
            <div class="col-md-5 mb-3">
                <label class="form-label" for="format_nomor_bast">Format nomor BAST</label>
                <input type="text" id="format_nomor_bast" class="form-control" name="format_nomor" value="{{ old('format_nomor', $prefill['format_nomor']) }}" maxlength="100" required>
                <small class="text-secondary">Format harus memuat <code>{no}</code>, contoh: <b id="contoh_nomor_bast"></b></small>
            </div>
            <div class="col-md-3 mb-3">
                <label class="form-label" for="nomor_awal_bast">Nomor awal</label>
                <input type="number" min="1" step="1" id="nomor_awal_bast" class="form-control" name="nomor_awal" value="{{ old('nomor_awal', $prefill['nomor_awal']) }}" required>
            </div>
        </div>
        <button class="btn btn-success"><i class="bi bi-file-earmark-pdf me-1"></i>Buat BAST dan PDF</button>
    </form>
</div>

<div class="card p-3 table-responsive">
    <h5>Daftar BAST</h5>
    <table class="table align-middle">
        <thead><tr><th>Petugas</th><th>Nomor BAST</th><th>Tanggal BAST</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        @forelse($admin?->rows ?? [] as $row)
            <tr>
                <td>{{ $row->penugasan->petugas->nama_lengkap }}</td>
                <td>{{ $row->nomor_bast }}</td>
                <td>{{ $row->tanggal_bast->format('d/m/Y') }}</td>
                <td>
                    @if($row->file_pdf)
                        <span class="badge text-bg-success">PDF sudah dibuat</span>
                    @else
                        <span class="badge text-bg-warning">Belum dibuat</span>
                    @endif
                </td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.bast.download', [$kegiatan, $row]) }}"><i class="bi bi-download me-1"></i>Unduh PDF</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada BAST. Buat Perjanjian Kerja dan lengkapi data petugas terlebih dahulu.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const format = document.getElementById('format_nomor_bast');
    const awal = document.getElementById('nomor_awal_bast');
    const contoh = document.getElementById('contoh_nomor_bast');
    const preview = () => { contoh.textContent = format.value.replace('{no}', awal.value || '1'); };
    format.addEventListener('input', preview);
    awal.addEventListener('input', preview);
    preview();
});
</script>
@endpush
@endsection