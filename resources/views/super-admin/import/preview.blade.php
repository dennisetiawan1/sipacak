@extends('layouts.app')
@section('title','Preview Import · Super Admin')
@section('content')
<div class="sa-page"><a href="{{ route('super-admin.import.create',[$periode,$jenis]) }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke Import</a><h2 class="fw-bold mt-2">Preview Import {{ $jenis==='mitra'?'Mitra':'Organik BPS' }} · {{ $periode->tahun }}</h2>
<div class="d-flex gap-3 flex-wrap my-3"><div class="card p-3 border-0 shadow-sm"><small class="text-secondary">Data siap diimport</small><strong class="fs-3">{{ count($valid) }}</strong></div><div class="card p-3 border-0 shadow-sm"><small class="text-secondary">Baris tidak valid</small><strong class="fs-3">{{ count($issues) }}</strong></div></div>
@if($issues)<div class="card border-0 shadow-sm p-3 mb-3"><h5 class="fw-bold">Baris yang perlu diperbaiki</h5>@foreach($issues as $issue)<div class="small border-bottom py-2">Baris {{ $issue['row'] }} · {{ $issue['name'] ?: 'Tanpa nama' }}<ul class="mb-0 text-danger">@foreach($issue['messages'] as $message)<li>{{ $message }}</li>@endforeach</ul></div>@endforeach</div>@endif
<form method="POST" action="{{ route('super-admin.import.confirm',[$periode,$jenis]) }}">@csrf<input type="hidden" name="import_key" value="{{ $key }}">
<div class="card border-0 shadow-sm p-3 p-lg-4 mb-3"><h5 class="fw-bold">Data valid</h5><div class="table-responsive"><table class="table table-sm table-hover align-middle"><thead><tr>@if($jenis==='mitra')<th>Nama Lengkap</th><th>Email</th><th>ID Sobat</th><th>Username</th>@else<th>NIP</th><th>Nama</th><th>Username</th><th style="min-width:220px">Pangkat & Golongan *</th>@endif</tr></thead><tbody>
@forelse($valid as $i=>$r)<tr>
@if($jenis==='mitra')<td>{{ $r['name'] }}</td><td>{{ $r['email'] }}</td><td>{{ $r['sobat_id'] ?: '—' }}</td><td><code>{{ $r['username'] }}</code></td>
@else<td>{{ $r['nip'] }}</td><td>{{ $r['name'] }}</td><td><code>{{ $r['username'] }}</code></td><td><select class="form-select form-select-sm" name="rows[{{ $i }}][golongan]" required><option value="">Pilih pangkat & golongan</option>@foreach($grades as $gol=>$pangkat)<option value="{{ $gol }}">{{ $gol }} - {{ $pangkat }}</option>@endforeach</select></td>@endif
</tr>@empty<tr><td colspan="5" class="text-center text-secondary">Tidak ada data valid untuk diimport.</td></tr>@endforelse
</tbody></table></div></div>
<div class="d-flex flex-wrap gap-2 justify-content-end"><a class="btn btn-outline-secondary" href="{{ route('super-admin.import.create',[$periode,$jenis]) }}">Batal</a><button class="btn btn-warning fw-semibold" @disabled(!count($valid))>Konfirmasi Import {{ count($valid) }} Data</button></div>
</form></div>
@endsection
