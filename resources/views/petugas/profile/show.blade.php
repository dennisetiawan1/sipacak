@extends('layouts.app')

@section('title', 'Profil Saya · SIPACAK')

@section('content')
<div class="container" style="max-width:820px">
    <div class="card border-0 shadow-sm p-3 p-md-4 my-4" style="border-radius:18px">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <div class="small fw-bold text-uppercase text-secondary">Akun petugas</div>
                <h2 class="fw-bold mb-0">Profil Saya</h2>
            </div>
            <a class="btn btn-primary" href="{{ route('petugas.profile.edit') }}">
                <i class="bi bi-pencil me-1"></i>Edit Profil
            </a>
        </div>

        @if(session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        <div class="d-flex align-items-center gap-3 mb-4">
            @if($user->profile_photo_path)
                <img src="{{ route('profile.photo') }}" alt="Foto profil {{ $user->name }}"
                     class="rounded-circle border" style="width:88px;height:88px;object-fit:cover">
            @else
                <div class="rounded-circle bg-light border d-flex align-items-center justify-content-center"
                     style="width:88px;height:88px">
                    <i class="bi bi-person-fill text-secondary fs-1"></i>
                </div>
            @endif
            <div>
                <h4 class="fw-bold mb-1">{{ $user->petugas?->nama_lengkap ?: $user->name }}</h4>
                <span class="text-secondary">{{ ucfirst(str_replace('_', ' ', $user->role)) }}</span>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100">
                    <div class="small text-secondary mb-1">Nama lengkap</div>
                    <div class="fw-semibold">{{ $user->petugas?->nama_lengkap ?: $user->name }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100">
                    <div class="small text-secondary mb-1">Email</div>
                    <div class="fw-semibold">{{ $user->email ?: 'Belum diisi' }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100">
                    <div class="small text-secondary mb-1">Nomor WhatsApp</div>
                    <div class="fw-semibold">{{ $user->petugas?->nomor_whatsapp ?: 'Belum diisi' }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100">
                    <div class="small text-secondary mb-1">Nomor rekening BSI</div>
                    <div class="fw-semibold">{{ $user->petugas?->nomor_rekening_bsi ?: 'Belum diisi' }}</div>
                </div>
            </div>
            <div class="col-12">
                <div class="border rounded-3 p-3 h-100">
                    <div class="small text-secondary mb-1">Alamat</div>
                    <div class="fw-semibold">{{ $user->petugas?->alamat ?: 'Belum diisi' }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100">
                    <div class="small text-secondary mb-1">Pekerjaan</div>
                    <div class="fw-semibold">{{ $user->petugas?->pekerjaan ?: 'Belum diisi' }}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="border rounded-3 p-3 h-100">
                    <div class="small text-secondary mb-1">NIK</div>
                    <div class="fw-semibold">{{ $user->petugas?->nik ?: 'Belum diisi' }}</div>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <a class="btn btn-outline-secondary" href="{{ route('petugas.dashboard') }}">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Beranda
            </a>
        </div>
    </div>
</div>
@endsection
