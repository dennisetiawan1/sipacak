@extends('layouts.app')
@section('title','Detail SK · SIPACAK')
@section('content')
<div class="container-fluid px-0 sa-page">
<a class="small text-decoration-none" href="{{ route('super-admin.periode.sk.index',$periode) }}">← Daftar SK</a>
<div class="d-flex flex-wrap justify-content-between gap-2 align-items-center my-3"><div><h2 class="fw-bold mb-1">{{ $sk->nama_kegiatan }}</h2><div class="text-secondary">{{ $sk->nomor_sk }} Tahun {{ $sk->tahun_sk }} · Anggaran {{ $sk->tahun_anggaran }}</div></div><div class="d-flex gap-2"><a class="btn btn-outline-primary" href="{{ route('super-admin.periode.sk.edit',[$periode,$sk]) }}">Edit</a><a class="btn btn-success" target="_blank" href="{{ route('super-admin.periode.sk.pdf',[$periode,$sk]) }}"><i class="bi bi-file-pdf me-1"></i>Preview / Unduh PDF</a></div></div>
<div class="card border-0 shadow-sm p-3 p-lg-4 mb-3"><h5>Informasi SK</h5><dl class="row mb-0">@foreach(['Tim pelaksana'=>'tim_pelaksana','Nomor DIPA'=>'nomor_dipa','Tahun DIPA'=>'tahun_dipa','Tanggal pengesahan DIPA'=>'tanggal_pengesahan_dipa','Tempat penetapan'=>'tempat_penetapan','Tanggal penetapan'=>'tanggal_penetapan','Kepala BPS'=>'nama_kepala_bps'] as $label=>$field)<dt class="col-sm-4">{{ $label }}</dt><dd class="col-sm-8">{{ $sk->$field instanceof \Carbon\Carbon ? $sk->$field->format('d/m/Y') : ($sk->$field ?: '—') }}</dd>@endforeach</dl></div>
<div class="card border-0 shadow-sm p-3 p-lg-4"><h5>Daftar Petugas Lampiran ({{ $sk->petugasLampiran->count() }})</h5><div class="table-responsive"><table class="table"><thead><tr><th>No.</th><th>Nama/Jabatan</th><th>NIP/Golongan</th><th>Ditetapkan Sebagai</th><th>Periode Kegiatan</th></tr></thead><tbody>@foreach($sk->petugasLampiran as $i=>$p)<tr><td>{{ $i+1 }}</td><td>{{ $p->nama }}<br><small>{{ $p->jabatan }}</small></td><td>{{ $p->nip_golongan ?: 'Mitra' }}</td><td>{{ $p->ditetapkan_sebagai }}</td><td>{{ $p->periode_kegiatan }}</td></tr>@endforeach</tbody></table></div></div>
</div>
@endsection
