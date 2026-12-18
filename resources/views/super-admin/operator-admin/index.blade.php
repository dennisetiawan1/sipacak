@extends('layouts.app')
@section('title', 'Akun Operator Admin · Super Admin')
@section('content')
<div class="container-fluid px-0" style="max-width:1100px">
    <div class="mb-3"><a href="{{ route('super-admin.dashboard') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Dashboard Super Admin</a><h2 class="fw-bold mt-2 mb-1">Akun Operator Admin</h2><p class="text-secondary">Buat akun khusus pemeriksaan LPD. Akun ini hanya memiliki akses baca.</p></div>
    <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
        <h5 class="fw-bold mb-3">Buat Akun Operator Admin</h5>
        <form method="POST" action="{{ route('super-admin.operator-admin.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Nama</label><input class="form-control" name="name" value="{{ old('name') }}" required maxlength="150">@error('name')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="col-md-6"><label class="form-label">Username</label><input class="form-control" name="username" value="{{ old('username') }}" required maxlength="80">@error('username')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email') }}" required>@error('email')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="col-md-6"><label class="form-label">Password (minimal 10 karakter)</label><input class="form-control" type="password" name="password" required>@error('password')<small class="text-danger">{{ $message }}</small>@enderror</div>
                <div class="col-md-6"><label class="form-label">Konfirmasi Password</label><input class="form-control" type="password" name="password_confirmation" required></div>
            </div>
            <button class="btn btn-warning fw-semibold mt-3"><i class="bi bi-person-plus me-1"></i>Buat Akun</button>
        </form>
    </div>
    <div class="card border-0 shadow-sm rounded-4 p-3">
        <h5 class="fw-bold">Akun Terdaftar</h5>
        <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nama</th><th>Username</th><th>Email</th><th>Dibuat</th></tr></thead><tbody>
        @forelse($accounts as $account)<tr><td>{{ $account->name }}</td><td>{{ $account->username }}</td><td>{{ $account->email }}</td><td>{{ $account->created_at?->format('d/m/Y') }}</td></tr>
        @empty<tr><td colspan="4" class="text-center text-secondary py-4">Belum ada akun Operator Admin.</td></tr>@endforelse
        </tbody></table></div>
        {{ $accounts->links('pagination::bootstrap-5') }}
    </div>
</div>
@endsection
