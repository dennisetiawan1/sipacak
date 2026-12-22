@extends('layouts.app')
@section('title', 'Perjanjian Kerja')
@section('content')

<div class="mb-3">
    <a class="back-link" href="{{ $subKegiatan ? route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $subKegiatan]) : route('admin.kegiatan.show', $kegiatan) }}">
        <i class="bi bi-arrow-left"></i> {{ $subKegiatan ? 'Kembali ke ' . $subKegiatan->nama_sub_kegiatan : 'Kelola Kegiatan' }}
    </a>
</div>
<div class="page-heading">
    <div>
        <div class="page-eyebrow">Administrasi petugas honor</div>
        <h2>Perjanjian Kerja</h2>
        <p class="mb-0">{{ $kegiatan->nama_kegiatan }}{{ $subKegiatan ? ' · ' . $subKegiatan->nama_sub_kegiatan : '' }} · honor dari: {{ $subs->pluck('nama_sub_kegiatan')->join(', ') }}</p>
    </div>
</div>

@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
@if(session('import_errors'))
    <div class="alert alert-warning">
        <strong>Rincian:</strong>
        <ul class="mb-0 mt-1">@foreach(session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="card p-3 p-lg-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h5 class="mb-1">Unggah data perjanjian</h5>
            <p class="text-secondary small mb-0">Unduh template dan isi pekerjaan dan alamat tiap petugas. Tanggal dan nomor perjanjian diatur di form. Honorarium dihitung otomatis dari volume penugasan dikali harga satuan honor. Mengunggah ulang mengganti seluruh data dan PDF sebelumnya.</p>
        </div>
        <a class="btn btn-outline-primary" href="{{ route('admin.perjanjian.template', [$kegiatan, 'sub_kegiatan_id' => $subId]) }}"><i class="bi bi-download me-1"></i>Unduh template Excel</a>
    </div>

    <form method="POST" action="{{ route('admin.perjanjian.import', $kegiatan) }}" enctype="multipart/form-data" class="row g-3">
        @csrf
        @if($subId)<input type="hidden" name="sub_kegiatan_id" value="{{ $subId }}">@endif
        <div class="col-md-6">
            <label class="form-label">Nama PPK</label>
            <input name="nama_ppk" class="form-control" value="{{ old('nama_ppk', $prefill['nama_ppk']) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">NIP PPK</label>
            <input name="nip_ppk" class="form-control" value="{{ old('nip_ppk', $prefill['nip_ppk']) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Jabatan PPK</label>
            <input name="jabatan_ppk" class="form-control" value="{{ old('jabatan_ppk', $prefill['jabatan_ppk']) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">Unit kerja</label>
            <input name="unit_kerja" class="form-control" value="{{ old('unit_kerja', $prefill['unit_kerja']) }}">
        </div>
        <div class="col-12">
            <label class="form-label">Alamat kantor</label>
            <input name="alamat_unit_kerja" class="form-control" value="{{ old('alamat_unit_kerja', $prefill['alamat_unit_kerja']) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Perjanjian berlaku sampai (juga batas serah hasil)</label>
            <input type="date" name="tanggal_berakhir" class="form-control" value="{{ old('tanggal_berakhir', $prefill['tanggal_berakhir']) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Ganti rugi pengunduran diri (Rp)</label>
            <input type="number" min="0" step="1" name="ganti_rugi" class="form-control" value="{{ old('ganti_rugi', $prefill['ganti_rugi']) }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="tgl_perjanjian">Tanggal perjanjian</label>
            <input type="date" id="tgl_perjanjian" name="tanggal_perjanjian" class="form-control" value="{{ old('tanggal_perjanjian', $prefill['tanggal_perjanjian']) }}" required>
        </div>
        <div class="col-md-5">
            <label class="form-label" for="format_nomor">Format nomor perjanjian</label>
            <input type="text" id="format_nomor" name="format_nomor" class="form-control" value="{{ old('format_nomor', $prefill['format_nomor']) }}" required>
            <small class="text-secondary">Tulis <code>{no}</code> di tempat angka urut. Contoh hasil: <b id="contoh_nomor"></b></small>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="nomor_awal">Nomor awal</label>
            <input type="number" min="1" step="1" id="nomor_awal" name="nomor_awal" class="form-control" value="{{ old('nomor_awal', $prefill['nomor_awal']) }}" required>
        </div>
        <div class="col-12">
            <label class="form-label">File Excel</label>
            <input type="file" name="excel" class="form-control" accept=".xlsx,.xls" required>
        </div>
        <div class="col-12 d-flex justify-content-end">
            <button class="btn btn-primary" type="submit"><i class="bi bi-upload me-1"></i>Unggah dan buat PDF</button>
        </div>
    </form>
</div>

<div class="card p-3 p-lg-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h5 class="mb-0">Daftar perjanjian</h5>
        @if($admin && $admin->rows->isNotEmpty())
            <a class="btn btn-sm btn-primary" href="{{ route('admin.perjanjian.download-semua', [$kegiatan, 'sub_kegiatan_id' => $subId]) }}"><i class="bi bi-file-earmark-zip me-1"></i>Unduh semua (ZIP)</a>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Petugas</th><th>Nomor</th><th>Tanggal</th><th>Pekerjaan</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse(($admin?->rows ?? collect())->sortBy(fn ($r) => mb_strtolower($r->petugas->nama_lengkap)) as $r)
                <tr>
                    <td><strong>{{ $r->petugas->nama_lengkap }}</strong></td>
                    <td>{{ $r->nomor_perjanjian }}</td>
                    <td class="text-nowrap">{{ $r->tanggal_perjanjian->format('d/m/Y') }}</td>
                    <td>{{ $r->pekerjaan }}</td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.perjanjian.download', [$kegiatan, $r]) }}"><i class="bi bi-file-earmark-pdf me-1"></i>PDF</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada data. Unggah Excel untuk membuat perjanjian.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const tgl = document.getElementById('tgl_perjanjian');
    const fmt = document.getElementById('format_nomor');
    const awal = document.getElementById('nomor_awal');
    const contoh = document.getElementById('contoh_nomor');
    let manual = false; // sekali format diketik sendiri, tidak diubah otomatis lagi

    const preview = () => {
        contoh.textContent = fmt.value.replace('{no}', awal.value || '1');
    };

    // Bulan dan tahun di ujung format (/07/2026) mengikuti tanggal yang dipilih
    tgl.addEventListener('change', () => {
        if (!tgl.value || manual) return;
        const [y, m] = tgl.value.split('-');
        fmt.value = fmt.value.replace(/\/\d{2}\/\d{4}$/, '/' + m + '/' + y);
        preview();
    });

    fmt.addEventListener('input', () => { manual = true; preview(); });
    awal.addEventListener('input', preview);
    preview();
});
</script>
@endpush
@endsection