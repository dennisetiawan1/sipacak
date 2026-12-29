
@extends('layouts.app')

@section('title', 'Kelola BAST')

@section('content')

<div class="mb-3">
    <a class="admin-lpd-back"
       href="{{ $subKegiatan ? route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $subKegiatan]) : route('admin.kegiatan.show', $kegiatan) }}">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<h2>Kelola BAST · {{ $subKegiatan?->nama_sub_kegiatan ?? $kegiatan->nama_kegiatan }}</h2>
<p class="text-secondary">{{ $kegiatan->nama_kegiatan }}</p>

@if(session('status'))
    <div class="alert alert-success">
        {{ session('status') }}
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        <strong>BAST belum berhasil diproses:</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if(session('generation_errors'))
    <div class="alert alert-warning">
        <strong>Rincian proses BAST:</strong>
        <ul class="mb-0 mt-2">
            @foreach(session('generation_errors') as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- FORM GENERATE BAST --}}
<div class="card p-3 mb-4">
    <h5 class="mb-3">Buat BAST dan PDF</h5>

    <p class="text-secondary">
        Sistem mengambil nama, NIK, alamat, dan pekerjaan petugas dari database.
        Nomor dan tanggal Perjanjian Kerja juga diambil secara otomatis.
        Pastikan data petugas dan penugasan sudah lengkap.
    </p>

    <form method="POST"
          action="{{ route('admin.bast.generate', $kegiatan) }}">
        @csrf

        <input type="hidden"
               name="sub_kegiatan_id"
               value="{{ $subId }}">

        <div class="row">

            {{-- IDENTITAS PPK --}}
            <div class="col-12">
                <h6 class="border-bottom pb-2 mb-3">
                    Identitas Pihak Kedua (PPK)
                </h6>
            </div>

            <div class="col-md-6 mb-3">
                <label for="nama_ppk" class="form-label">Nama PPK</label>
                <input type="text"
                       id="nama_ppk"
                       name="nama_ppk"
                       class="form-control @error('nama_ppk') is-invalid @enderror"
                       value="{{ old('nama_ppk', $prefill['nama_ppk'] ?? '') }}"
                       required>
                @error('nama_ppk')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6 mb-3">
                <label for="nip_ppk" class="form-label">NIP PPK</label>
                <input type="text"
                       id="nip_ppk"
                       name="nip_ppk"
                       class="form-control @error('nip_ppk') is-invalid @enderror"
                       value="{{ old('nip_ppk', $prefill['nip_ppk'] ?? '') }}"
                       required>
                @error('nip_ppk')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6 mb-3">
                <label for="jabatan_ppk" class="form-label">Jabatan PPK</label>
                <input type="text"
                       id="jabatan_ppk"
                       name="jabatan_ppk"
                       class="form-control"
                       value="{{ old('jabatan_ppk', $prefill['jabatan_ppk'] ?? 'Pejabat Pembuat Komitmen') }}"
                       required>
            </div>

            <div class="col-md-6 mb-3">
                <label for="unit_kerja" class="form-label">Unit Kerja</label>
                <input type="text"
                       id="unit_kerja"
                       name="unit_kerja"
                       class="form-control"
                       value="{{ old('unit_kerja', $prefill['unit_kerja'] ?? 'BPS Kabupaten Ogan Ilir') }}"
                       required>
            </div>
            <div class="col-12 mb-3">
                <label for="alamat_unit_kerja" class="form-label">
                    Alamat Unit Kerja
                </label>
                <textarea id="alamat_unit_kerja"
                          name="alamat_unit_kerja"
                          class="form-control"
                          rows="2"
                          required>{{ old('alamat_unit_kerja', $prefill['alamat_unit_kerja'] ?? 'Jalan Palembang-Prabumulih KM 32') }}</textarea>
            </div>

            {{-- PENGATURAN NOMOR BAST --}}
            <div class="col-12 mt-2">
                <h6 class="border-bottom pb-2 mb-3">
                    Pengaturan Nomor BAST
                </h6>
            </div>

            <div class="col-md-6 mb-3">
                <label for="nomor_urut_awal" class="form-label">
                    Nomor Urut Awal
                </label>
                <input type="number"
                       id="nomor_urut_awal"
                       name="nomor_urut_awal"
                       class="form-control"
                       value="{{ old('nomor_urut_awal', $prefill['nomor_urut_awal'] ?? 1) }}"
                       min="1"
                       step="1"
                       required>
                <small class="text-muted">
                    Nomor petugas berikutnya bertambah otomatis.
                </small>
            </div>

            <div class="col-md-6 mb-3">
                <label for="tanggal_bast" class="form-label">
                    Tanggal BAST
                </label>
                <input type="date"
                       id="tanggal_bast"
                       name="tanggal_bast"
                       class="form-control"
                       value="{{ old('tanggal_bast', $prefill['tanggal_bast'] ?? now()->toDateString()) }}"
                       required>
                <small class="text-muted">
                    Bulan dan tahun nomor BAST mengikuti tanggal ini.
                </small>
            </div>

            <div class="col-12 mb-3">
                <label for="format_nomor" class="form-label">
                    Format Nomor BAST
                </label>
                <input type="text"
                       id="format_nomor"
                       name="format_nomor"
                       class="form-control"
                       maxlength="100"
                       value="{{ old('format_nomor', $prefill['format_nomor'] ?? 'B-{urut}/16100/BAST/{bulan}/{tahun}') }}"
                       required>

                <small class="text-muted">
                    Gunakan {urut}, {bulan}, dan {tahun} sebagai penanda
                    nomor urut, bulan, dan tahun. Format lama dengan {no}
                    tetap didukung.
                </small>
            </div>

            {{-- PREVIEW --}}
            <div class="col-12 mb-3">
                <label for="nomor_bast_preview" class="form-label">
                    Preview Nomor BAST
                </label>
                <input type="text"
                       id="nomor_bast_preview"
                       class="form-control fw-bold"
                       readonly>
                <small class="text-muted">
                    Preview nomor untuk petugas pertama.
                </small>
            </div>

        </div>
        <button class="btn btn-success" type="submit">
            <i class="bi bi-file-earmark-pdf me-1"></i>
            Buat BAST dan PDF
        </button>
    </form>
</div>

{{-- DAFTAR BAST --}}
<div class="card p-3">
    <h5 class="mb-3">Daftar BAST</h5>

    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th width="50">No.</th>
                    <th>Petugas</th>
                    <th>Nomor BAST</th>
                    <th>Tanggal BAST</th>
                    <th>Status PDF</th>
                    <th width="120">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse(($admin?->rows ?? collect()) as $index => $row)
                    <tr>
                        <td>{{ $index + 1 }}</td>

                        <td>
                            {{ $row->penugasan?->petugas?->nama_lengkap ?? '-' }}
                        </td>

                        <td>{{ $row->nomor_bast ?? '-' }}</td>

                        <td>
                            {{ $row->tanggal_bast
                                ? \Carbon\Carbon::parse($row->tanggal_bast)->format('d/m/Y')
                                : '-' }}
                        </td>

                        <td>
                            @if($row->file_pdf && \Illuminate\Support\Facades\Storage::disk('local')->exists($row->file_pdf))
                                <span class="badge bg-success">
                                    <i class="bi bi-check-circle me-1"></i>
                                    PDF Tersedia
                                </span>
                            @else
                                <span class="badge bg-warning text-dark">
                                    <i class="bi bi-exclamation-circle me-1"></i>
                                    PDF Belum Dibuat
                                </span>
                            @endif
                        </td>

                        <td>
                            @if($row->file_pdf && \Illuminate\Support\Facades\Storage::disk('local')->exists($row->file_pdf))
                                <a href="{{ route('admin.bast.download', [
                                    'kegiatan' => $kegiatan->id,
                                    'bast' => $row->id,
                                ]) }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-file-pdf"></i> PDF
                                </a>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            Belum ada data BAST.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- PREVIEW NOMOR --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const nomorUrut = document.getElementById('nomor_urut_awal');
    const tanggalBast = document.getElementById('tanggal_bast');
    const formatNomor = document.getElementById('format_nomor');
    const preview = document.getElementById('nomor_bast_preview');

    function updateNomorBast() {
        if (!nomorUrut || !tanggalBast || !formatNomor || !preview) {
            return;
        }

        let bulan = '';
        let tahun = '';

        if (tanggalBast.value) {
            const tanggal = tanggalBast.value.split('-');
            tahun = tanggal[0];
            bulan = tanggal[1];
        }

        preview.value = formatNomor.value
            .replaceAll('{no}', nomorUrut.value || '1')
            .replaceAll('{urut}', nomorUrut.value || '1')
            .replaceAll('{bulan}', bulan)
            .replaceAll('{tahun}', tahun);
    }

    nomorUrut.addEventListener('input', updateNomorBast);
    tanggalBast.addEventListener('change', updateNomorBast);
    formatNomor.addEventListener('input', updateNomorBast);

    updateNomorBast();
});
</script>

@endsection
