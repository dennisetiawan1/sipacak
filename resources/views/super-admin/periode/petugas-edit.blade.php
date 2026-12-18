@extends('layouts.app')
@section('title', 'Edit Petugas · Periode '.$periode->tahun)
@section('content')
<div class="sa-page container-fluid px-0">
    <div class="mb-3"><a href="{{ route('super-admin.periode.show', $periode) }}" class="small text-decoration-none">← Kembali ke Periode {{ $periode->tahun }}</a><h2 class="fw-bold mt-2 mb-1">Edit Petugas</h2><p class="text-secondary mb-0">Perbarui data petugas pada periode ini.</p></div>
    <div class="card border-0 shadow-sm p-3 p-lg-4" style="max-width:680px">
        <form method="POST" action="{{ route('super-admin.periode.petugas.update', [$periode, $petugas]) }}">
            @csrf @method('PUT')
            <div class="mb-3"><label class="form-label fw-semibold">Nama</label><input class="form-control" name="nama" value="{{ old('nama', $petugas->nama_lengkap) }}" required maxlength="255"></div>
            <div class="mb-3"><label class="form-label fw-semibold">Email</label><input class="form-control" type="email" name="email" value="{{ old('email', $petugas->user?->email) }}" required maxlength="255"></div>
            @php($jenis = $periode->petugas()->whereKey($petugas->id)->first()->pivot->jenis_petugas)
            <div class="mb-3"><label class="form-label fw-semibold">{{ $jenis === 'mitra' ? 'ID Sobat' : 'NIP' }} <span class="text-secondary fw-normal">(boleh kosong untuk Mitra)</span></label><input class="form-control" name="identitas_import" value="{{ old('identitas_import', $periode->petugas()->whereKey($petugas->id)->first()->pivot->identitas_import) }}" maxlength="40"></div>
            @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
            <div class="d-flex gap-2"><a href="{{ route('super-admin.periode.show', $periode) }}" class="btn btn-outline-secondary">Batal</a><button class="btn btn-primary fw-semibold">Simpan Perubahan</button></div>
        </form>
    </div>
</div>
@endsection
