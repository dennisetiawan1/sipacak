@extends('layouts.app')
@section('title','Materi Dasar Hukum · Periode '.$periode->tahun)
@section('content')
<div class="container-fluid px-0 sa-page">
 <a class="small text-decoration-none" href="{{ route('super-admin.periode.show',$periode) }}"><i class="bi bi-arrow-left me-1"></i>Kembali ke Periode {{ $periode->tahun }}</a>
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 my-3"><div><h2 class="fw-bold mb-1">Materi Dasar Hukum SK</h2><p class="text-secondary mb-0">Periode Tahunan {{ $periode->tahun }} · {{ $skList->count() }} materi</p></div><a href="{{ route('super-admin.periode.sk.create',$periode) }}" class="btn btn-warning fw-semibold"><i class="bi bi-plus-lg me-1"></i>Tambah Dasar Hukum</a></div>
 @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
 <div class="card border-0 shadow-sm p-3 p-lg-4"><div class="table-responsive"><table class="table align-middle"><thead class="table-light"><tr><th>Materi</th><th>Jumlah Dasar Hukum</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
 @forelse($skList as $item)<tr><td class="fw-semibold">Dasar Hukum Periode {{ $periode->tahun }}</td><td>{{ count($item->dasar_hukum ?? []) }} butir</td><td><span class="badge text-bg-success">Tersimpan</span></td><td><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-dark" href="{{ route('super-admin.periode.sk.show',[$periode,$item]) }}">Detail</a><a class="btn btn-sm btn-outline-primary" href="{{ route('super-admin.periode.sk.edit',[$periode,$item]) }}">Edit</a><form method="POST" action="{{ route('super-admin.periode.sk.destroy',[$periode,$item]) }}" onsubmit="return confirm('Hapus materi dasar hukum ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></div></td></tr>
 @empty<tr><td colspan="4" class="text-center text-secondary py-5">Belum ada daftar dasar hukum pada periode ini.</td></tr>@endforelse
 </tbody></table></div></div>
</div>
@endsection
