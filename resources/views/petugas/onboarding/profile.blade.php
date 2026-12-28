@extends('layouts.app')
@section('title', ($editing ? 'Edit Profil' : 'Lengkapi Biodata') . ' · SIPACAK')
@section('content')
<div class="container" style="max-width:760px">
    <div class="card border-0 shadow-sm p-3 p-md-4 my-4" style="border-radius:18px">
        @unless($editing)
            <div class="d-flex justify-content-between align-items-center mb-3"><span class="small fw-bold text-uppercase text-secondary">Pengaturan akun awal</span><span class="badge text-bg-warning">Tahap 1 dari 3</span></div>
            <div class="progress mb-4" style="height:7px"><div class="progress-bar bg-warning" style="width:33.333%"></div></div>
        @endunless
        <h2 class="fw-bold mb-1">{{ $editing ? 'Edit Profil' : 'Lengkapi Biodata' }}</h2>
        @if($errors->any())<div class="alert alert-danger"><div class="fw-bold mb-1">Periksa kembali data berikut:</div><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif<p class="text-secondary">Lengkapi informasi kontak, rekening, alamat, dan pekerjaan untuk kebutuhan administrasi dan dokumen kegiatan.</p>
        <form method="POST" action="{{ route($editing ? 'petugas.profile.update' : 'petugas.onboarding.profile.update') }}">@csrf
            @if($editing) @method('PUT') @endif
            <div class="mb-3"><label class="form-label fw-semibold">Nama Lengkap</label><input class="form-control" value="{{ $user->name }}" readonly><div class="form-text">Nama berasal dari data import.</div></div>
            <div class="mb-3"><label class="form-label fw-semibold">Email</label><input class="form-control" value="{{ $user->email }}" readonly></div>
            <div class="mb-3"><label for="nik" class="form-label fw-semibold">NIK</label><input id="nik" name="nik" inputmode="numeric" maxlength="16" pattern="[0-9]{16}" class="form-control @error('nik') is-invalid @enderror" value="{{ old('nik', $user->petugas?->nik) }}" placeholder="Masukkan 16 digit NIK" required>@error('nik')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label for="nomor_rekening_bsi" class="form-label fw-semibold">Nomor Rekening BSI</label><input id="nomor_rekening_bsi" name="nomor_rekening_bsi" inputmode="numeric" class="form-control @error('nomor_rekening_bsi') is-invalid @enderror" value="{{ old('nomor_rekening_bsi', $user->petugas?->nomor_rekening_bsi) }}" placeholder="Masukkan nomor rekening BSI" required>@error('nomor_rekening_bsi')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label for="nomor_whatsapp" class="form-label fw-semibold">Nomor WhatsApp</label><input id="nomor_whatsapp" name="nomor_whatsapp" inputmode="tel" class="form-control @error('nomor_whatsapp') is-invalid @enderror" value="{{ old('nomor_whatsapp', $user->petugas?->nomor_whatsapp) }}" placeholder="081234567890" required>@error('nomor_whatsapp')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label for="alamat" class="form-label fw-semibold">Alamat</label><textarea id="alamat" name="alamat" maxlength="255" rows="3" class="form-control @error('alamat') is-invalid @enderror" placeholder="Alamat lengkap sesuai identitas" required>{{ old('alamat', $user->petugas?->alamat) }}</textarea>@error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label for="pekerjaan" class="form-label fw-semibold">Pekerjaan</label><input id="pekerjaan" name="pekerjaan" maxlength="150" class="form-control @error('pekerjaan') is-invalid @enderror" value="{{ old('pekerjaan', $user->petugas?->pekerjaan) }}" placeholder="Contoh: Petugas Pendataan Lapangan" required>@error('pekerjaan')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <button class="btn btn-warning fw-semibold w-100 mt-4 py-2">{{ $editing ? 'Simpan Perubahan' : 'Simpan Biodata & Lanjutkan' }}</button>
        </form>
    </div>
</div>

@endsection
