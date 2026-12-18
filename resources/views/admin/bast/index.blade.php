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

<div class="card p-3 mb-3">
    <h5>Siapkan Data BAST</h5>
    <a class="btn btn-outline-success mb-3" href="{{ route('admin.bast.template', $kegiatan) }}@if($subId){{ '?sub_kegiatan_id='.$subId }}@endif">Download Template Excel</a>

    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.bast.import', $kegiatan) }}">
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
            <div class="col-12 mb-3">
                <label class="form-label">Upload Excel BAST</label>
                <input type="file" class="form-control" name="excel" accept=".xlsx,.xls" required>
                <small class="text-muted">Upload ulang akan menggantikan seluruh data dan PDF BAST sebelumnya.</small>
            </div>
        </div>
        <button class="btn btn-success">Validasi dan Buat BAST</button>
    </form>

    @if($errors->any())
        <div class="alert alert-danger mt-3 mb-0">
            <strong>Upload belum diproses.</strong>
            <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @if(session('import_errors'))
        <hr><h6>Baris yang perlu diperbaiki</h6>
        <ul class="mb-0">@foreach(session('import_errors') as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @if($admin?->uploaded_at)
        <div class="mt-3 small text-muted">
            <div>File Excel terakhir: <strong>{{ $admin->file_excel_original_name ?: basename($admin->file_excel_path) }}</strong></div>
            <div>Diunggah: {{ $admin->uploaded_at->format('d/m/Y H:i') }}</div>
        </div>
    @endif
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
            <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada BAST. Unggah Excel untuk membuatnya.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection