@extends('layouts.app')
@section('title','Kuasa Penggunaan Anggaran · Super Admin')
@section('content')
<div class="sa-page"><a href="{{ route('super-admin.periode.show',$periode) }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Periode {{ $periode->tahun }}</a><h2 class="fw-bold mt-2">Kuasa Penggunaan Anggaran</h2><p class="text-secondary">Pengaturan pejabat administrasi tahunan Periode {{ $periode->tahun }}.</p>
@if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('super-admin.periode.administrasi.update',$periode) }}">@csrf @method('PUT')
<div class="card border-0 shadow-sm p-3 p-lg-4 mb-3">
@foreach(['kpa'=>'KPA (Kuasa Pengguna Anggaran / Kepala BPS)','ppk'=>'PPK (Pejabat Pembuat Komitmen)','bendahara'=>'Bendahara Pengeluaran'] as $key=>$label)
<div class="border rounded-3 p-3 mb-3"><label class="form-label fw-semibold">{{ $label }} *</label><select name="{{ $key }}_petugas_id" class="form-select official-select" required><option value="">Pilih pegawai organik</option>@foreach($pegawai as $p)<option value="{{ $p->id }}" data-nama="{{ $p->nama_lengkap }}" data-nip="{{ $p->nip }}" data-pangkat="{{ $p->pangkat }}" data-golongan="{{ $p->golongan }}" @selected(old($key.'_petugas_id',$setting->{$key.'_petugas_id'})==$p->id)>{{ $p->nama_lengkap }} — {{ $p->nip }}</option>@endforeach</select><div class="small text-secondary mt-2 official-detail">Pilih pegawai untuk menampilkan identitas, NIP, dan pangkat/golongan.</div></div>
@endforeach
<button class="btn btn-warning fw-semibold">Simpan Pengaturan</button></div></form></div>
@endsection
@push('scripts')<script>
document.addEventListener('DOMContentLoaded',()=>{document.querySelectorAll('.official-select').forEach(s=>{const update=()=>{const o=s.selectedOptions[0],d=s.parentElement.querySelector('.official-detail');d.textContent=o.value?`Nama: ${o.dataset.nama} · NIP: ${o.dataset.nip||'—'} · Pangkat/Golongan: ${o.dataset.pangkat||'—'} (${o.dataset.golongan||'—'})`:'Pilih pegawai untuk menampilkan identitas, NIP, dan pangkat/golongan.'};s.addEventListener('change',update);update()})});
</script>@endpush
