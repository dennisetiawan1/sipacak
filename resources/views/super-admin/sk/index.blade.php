@extends('layouts.app')
@section('title','SK Pelaksanaan Kegiatan · Periode '.$periode->tahun)
@section('content')
<div class="container-fluid px-0 sa-page">
 <a class="small text-decoration-none" href="{{ route('super-admin.periode.show',$periode) }}"><i class="bi bi-arrow-left me-1"></i>Kembali ke Periode {{ $periode->tahun }}</a>
 <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 my-3"><div><h2 class="fw-bold mb-1">SK Pelaksanaan Kegiatan</h2><p class="text-secondary mb-0">Periode Tahunan {{ $periode->tahun }} · {{ $skList->count() }} dokumen</p></div><a href="{{ route('super-admin.periode.sk.create',$periode) }}" class="btn btn-warning fw-semibold"><i class="bi bi-plus-lg me-1"></i>Buat SK Baru</a></div>
 @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
 <div class="card border-0 shadow-sm p-3 p-lg-4"><div class="table-responsive"><table class="table align-middle"><thead class="table-light"><tr><th>Nomor SK</th><th>Nama Kegiatan</th><th>Tahun Anggaran</th><th>Tanggal Penetapan</th><th>Petugas</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
 @forelse($skList as $item)<tr><td class="fw-semibold">{{ $item->nomor_sk }} / {{ $item->tahun_sk }}</td><td>{{ $item->nama_kegiatan }}</td><td>{{ $item->tahun_anggaran }}</td><td>{{ $item->tanggal_penetapan?->format('d/m/Y') ?? '—' }}</td><td>{{ $item->petugas_lampiran_count }}</td><td><span class="badge text-bg-success">Tersimpan</span></td><td><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-dark" href="{{ route('super-admin.periode.sk.show',[$periode,$item]) }}">Detail</a><a class="btn btn-sm btn-outline-primary" href="{{ route('super-admin.periode.sk.edit',[$periode,$item]) }}">Edit</a><a class="btn btn-sm btn-outline-success" target="_blank" href="{{ route('super-admin.periode.sk.pdf',[$periode,$item]) }}">PDF</a><form method="POST" action="{{ route('super-admin.periode.sk.destroy',[$periode,$item]) }}" onsubmit="return confirm('Hapus SK ini? Data akun petugas dan periode tidak akan dihapus.')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></div></td></tr>
 @empty<tr><td colspan="7" class="text-center text-secondary py-5">Belum ada SK pada periode ini.</td></tr>@endforelse
 </tbody></table></div></div>
</div>
@endsection
