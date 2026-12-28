@extends('layouts.app')
@section('title', 'Ganti Password · SIPACAK')
@section('content')
<div class="container" style="max-width:620px">
    <div class="card border-0 shadow-sm p-3 p-md-4 my-4" style="border-radius:18px">
        <div class="d-flex justify-content-between align-items-center mb-3"><span class="small fw-bold text-uppercase text-secondary">Pengaturan akun awal</span><span class="badge text-bg-warning">Tahap 2 dari 3</span></div>
        <div class="progress mb-4" style="height:7px"><div class="progress-bar bg-warning" style="width:66.667%"></div></div>
        <h2 class="fw-bold mb-1">Ganti Password Default</h2><p class="text-secondary">Biodata sudah tersimpan. Buat password pribadi sebelum masuk ke dashboard SIPACAK.</p>
        <form method="POST" action="{{ route('petugas.onboarding.password.update') }}">@csrf
            <div class="mb-3"><label class="form-label fw-semibold" for="current_password">Password Lama / Default</label><input id="current_password" name="current_password" type="password" class="form-control" autocomplete="current-password" required></div>
            <div class="mb-3"><label class="form-label fw-semibold" for="password">Password Baru</label><input id="password" name="password" type="password" class="form-control" autocomplete="new-password" required><div class="form-text">Minimal 8 karakter dan mengandung setidaknya 1 angka. Tidak boleh sama dengan password lama.</div></div>
            <div class="mb-3"><label class="form-label fw-semibold" for="password_confirmation">Konfirmasi Password Baru</label><input id="password_confirmation" name="password_confirmation" type="password" class="form-control" autocomplete="new-password" required></div>
            <button class="btn btn-warning fw-semibold w-100 py-2">Simpan Password & Masuk Dashboard</button>
        </form>
    </div>
</div>
@endsection
