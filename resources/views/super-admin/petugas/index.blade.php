@extends('layouts.app')
@section('title', 'Akun Petugas · Super Admin')
@section('content')
<div class="sa-page">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div><a href="{{ route('super-admin.dashboard') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Dashboard</a><h2 class="fw-bold mt-2 mb-1">Daftar Akun Petugas</h2><p class="text-secondary mb-0">Status diambil dari data akun dan profil yang tersimpan.</p></div>
        <a href="{{ route('super-admin.periode.index') }}" class="btn btn-warning fw-semibold"><i class="bi bi-upload me-1"></i>Kelola Periode Tahunan</a>
    </div>
    @if(session('import_report'))
        @php($report = session('import_report'))
        <div class="alert alert-info">
            <div class="fw-bold mb-1">Ringkasan hasil import</div>
            Berhasil dibuat: {{ $report['created'] }} akun · Tidak valid: {{ $report['invalid'] }} baris · Duplikat: {{ $report['duplicates'] }} baris · Gagal saat simpan: {{ count($report['skipped']) }} baris.
            @if($report['skipped'])
                <ul class="mb-0 mt-2">@foreach($report['skipped'] as $reason)<li>{{ $reason }}</li>@endforeach</ul>
            @endif
        </div>
    @endif
    <form method="GET" class="card border-0 shadow-sm p-3 mb-3">
        <div class="row g-2">
            <div class="col-lg-4"><input class="form-control" name="q" value="{{ $search }}" placeholder="Cari nama, email, username, ID Sobat / NIP"></div>
            <div class="col-6 col-lg-2"><select class="form-select" name="jenis"><option value="">Semua jenis</option><option value="mitra" @selected($jenis==='mitra')>Mitra</option><option value="organik_bps" @selected($jenis==='organik_bps')>Organik BPS</option></select></div>
            <div class="col-6 col-lg-2"><select class="form-select" name="biodata"><option value="">Semua biodata</option><option value="lengkap" @selected($biodata==='lengkap')>Lengkap</option><option value="belum" @selected($biodata==='belum')>Belum lengkap</option></select></div>
            <div class="col-6 col-lg-2"><select class="form-select" name="password"><option value="">Semua password</option><option value="default" @selected($password==='default')>Belum diganti</option><option value="updated" @selected($password==='updated')>Sudah diganti</option></select></div>
            <div class="col-6 col-lg-2 d-flex gap-2"><button class="btn btn-dark flex-grow-1">Terapkan</button><a href="{{ route('super-admin.petugas.index') }}" class="btn btn-outline-secondary">Reset</a></div>
        </div>
    </form>
    <div class="card border-0 shadow-sm p-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Nama</th><th>Email / Username</th><th>ID Sobat / NIP</th><th>Jenis Petugas</th><th>Role Akun</th><th>Biodata</th><th>Password</th><th>Dibuat</th></tr></thead>
                <tbody>
                @forelse($petugas as $item)
                    @php($account=$item->user)
                    <tr>
                        <td class="fw-semibold">{{ $item->nama_lengkap ?: $account->name }}</td>
                        <td><div>{{ $account->email }}</div><small class="text-secondary">{{ $account->username }}</small></td>
                        <td>{{ $item->sobat_id ?: ($item->nip ?: '—') }}</td>
                        <td>{{ $item->jenis_petugas === 'mitra' ? 'Mitra' : ($item->jenis_petugas === 'organik_bps' ? 'Organik BPS' : 'Belum ditentukan') }}</td>
                        <td>{{ $account->role }}</td>
                        <td>@if($account->profile_completed_at)<span class="badge text-bg-success">Lengkap</span>@elseif($account->onboarding_required)<span class="badge text-bg-warning">Belum lengkap</span>@else<span class="badge text-bg-secondary">Tidak diwajibkan</span>@endif</td>
                        <td>@if($account->must_change_password)<span class="badge text-bg-warning">Password default</span>@else<span class="badge text-bg-success">Sudah diganti</span>@endif</td>
                        <td class="text-nowrap">{{ optional($account->created_at)->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-secondary py-5">Belum ada akun petugas yang sesuai.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3"><small class="text-secondary">Total {{ $petugas->total() }} akun</small>{{ $petugas->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection
