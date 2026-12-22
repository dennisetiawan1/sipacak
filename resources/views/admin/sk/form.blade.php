@extends('layouts.app')
@section('title', 'Lengkapi SK · SIPACAK')
@section('content')
<div class="container-fluid px-0" style="max-width:1120px">
    <a class="small text-decoration-none" href="{{ route('admin.kegiatan.sk.index',$kegiatan) }}"><i class="bi bi-arrow-left me-1"></i>Kembali ke Kelola SK</a>
    <div class="my-3"><div class="text-uppercase small fw-bold text-secondary">Pelengkapan Administrasi SK</div><h2 class="fw-bold mb-1">{{ $sk->nama_kegiatan }}</h2><p class="text-secondary mb-0">Nomor {{ $sk->nomor_sk }} Tahun {{ $sk->tahun_sk }} · Kegiatan: {{ $kegiatan->nama_kegiatan }}</p></div>
    @if($errors->any())<div class="alert alert-danger"><strong>Periksa kembali data berikut.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    <div class="alert alert-info small"><strong>Materi dari Super Admin dikunci sebagai acuan.</strong> Bagian Mengingat, Dasar Hukum, Menetapkan, dan Diktum diambil dari materi SK. Pada halaman ini Admin melengkapi identitas kegiatan, DIPA, pembiayaan, tanggal penetapan, penandatangan, dan daftar petugas lampiran.</div>
    <form method="POST" action="{{ route('admin.kegiatan.sk.update',[$kegiatan,$sk]) }}" class="d-grid gap-3">
        @csrf @method('PUT')
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <h5 class="fw-bold mb-3">1. Identitas dan Anggaran</h5>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Nomor SK *</label><input class="form-control" name="nomor_sk" value="{{ old('nomor_sk',$sk->nomor_sk) }}" required></div>
                <div class="col-md-4"><label class="form-label">Tahun SK *</label><input type="number" min="2000" max="2100" class="form-control" name="tahun_sk" value="{{ old('tahun_sk',$sk->tahun_sk) }}" required></div>
                <div class="col-md-4"><label class="form-label">Tahun Anggaran *</label><input type="number" min="2000" max="2100" class="form-control" name="tahun_anggaran" value="{{ old('tahun_anggaran',$sk->tahun_anggaran) }}" required></div>
                <div class="col-12"><label class="form-label">Nama kegiatan pada SK *</label><input class="form-control" name="nama_kegiatan" value="{{ old('nama_kegiatan',$sk->nama_kegiatan) }}" required></div>
                <div class="col-md-6"><label class="form-label">Tim pelaksana</label><input class="form-control" name="tim_pelaksana" value="{{ old('tim_pelaksana',$sk->tim_pelaksana) }}" placeholder="Contoh: Tim Statistik Harga"></div>
                <div class="col-md-6"><label class="form-label">Nomor DIPA</label><input class="form-control" name="nomor_dipa" value="{{ old('nomor_dipa',$sk->nomor_dipa) }}"></div>
                <div class="col-md-4"><label class="form-label">Tahun DIPA</label><input type="number" class="form-control" name="tahun_dipa" value="{{ old('tahun_dipa',$sk->tahun_dipa ?? $sk->tahun_anggaran) }}"></div>
                <div class="col-md-8"><label class="form-label">Tanggal pengesahan DIPA</label><input type="date" class="form-control" name="tanggal_pengesahan_dipa" value="{{ old('tanggal_pengesahan_dipa',$sk->tanggal_pengesahan_dipa?->format('Y-m-d')) }}"></div>
            </div>
        </section>
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <h5 class="fw-bold mb-3">2. Rumusan Menetapkan</h5>
            <label class="form-label">Menetapkan *</label>
            <textarea class="form-control" name="menetapkan" rows="3" required>{{ old('menetapkan',$sk->menetapkan) }}</textarea>
            <div class="form-text">Rumusan keputusan utama yang muncul setelah bagian MEMUTUSKAN.</div>
        </section>
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <h5 class="fw-bold mb-3">3. Pembiayaan dan Ketentuan Honor</h5>
            <div class="row g-3">
                <div class="col-12"><label class="form-label">Uraian pembiayaan</label><textarea class="form-control" name="pembiayaan" rows="3" placeholder="Sumber pembiayaan / pembebanan anggaran">{{ old('pembiayaan',$sk->pembiayaan) }}</textarea></div>
                <div class="col-md-6"><label class="form-label">Besaran honor (Rp)</label><input type="number" min="0" step="0.01" class="form-control" name="honor" value="{{ old('honor',$sk->honor) }}"></div>
                <div class="col-md-6"><label class="form-label">Satuan pembayaran</label><input class="form-control" name="satuan_honor" value="{{ old('satuan_honor',$sk->satuan_honor) }}" placeholder="Contoh: setiap rumah tangga"></div>
                <div class="col-md-6"><label class="form-label">Tanggal mulai berlaku</label><input type="date" class="form-control" name="tanggal_mulai_berlaku" value="{{ old('tanggal_mulai_berlaku',$sk->tanggal_mulai_berlaku?->format('Y-m-d')) }}"></div>
            </div>
        </section>
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <h5 class="fw-bold mb-3">4. Penetapan dan Penandatangan</h5>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Ditetapkan di *</label><input class="form-control" name="tempat_penetapan" value="{{ old('tempat_penetapan',$sk->tempat_penetapan ?: 'Indralaya') }}" required></div>
                <div class="col-md-6"><label class="form-label">Tanggal penetapan *</label><input type="date" class="form-control" name="tanggal_penetapan" value="{{ old('tanggal_penetapan',$sk->tanggal_penetapan?->format('Y-m-d')) }}" required></div>
                <div class="col-12"><label class="form-label">Nama Kepala BPS Kabupaten Ogan Ilir *</label><input class="form-control" name="nama_kepala_bps" value="{{ old('nama_kepala_bps',$sk->nama_kepala_bps) }}" required></div>
            </div>
        </section>
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h5 class="fw-bold mb-1">5. Lampiran Daftar Petugas</h5><p class="small text-secondary mb-0">Daftar awal diambil otomatis dari penugasan kegiatan. Silakan sesuaikan jabatan dan penetapan bila diperlukan.</p></div><button type="button" class="btn btn-sm btn-outline-primary" id="add-person"><i class="bi bi-plus-lg me-1"></i>Tambah petugas</button></div>
            <div id="people-list" class="d-grid gap-3">
                @foreach(old('people',$sk->petugasLampiran->map(fn($p)=>['petugas_id'=>$p->petugas_id,'nama'=>$p->nama,'jabatan'=>$p->jabatan,'nip_golongan'=>$p->nip_golongan,'ditetapkan_sebagai'=>$p->ditetapkan_sebagai,'periode_kegiatan'=>$p->periode_kegiatan])->toArray()) as $i=>$person)
                    <div class="border rounded-3 p-3 person-row"><div class="d-flex justify-content-between align-items-center mb-2"><strong class="person-title">Petugas {{ $i+1 }}</strong><button type="button" class="btn btn-sm btn-outline-danger remove-person"><i class="bi bi-trash"></i></button></div><input type="hidden" name="people[{{ $i }}][petugas_id]" value="{{ $person['petugas_id'] ?? '' }}"><div class="row g-2"><div class="col-md-6"><label class="form-label small">Nama *</label><input class="form-control" name="people[{{ $i }}][nama]" value="{{ $person['nama'] ?? '' }}" required></div><div class="col-md-6"><label class="form-label small">Jabatan</label><input class="form-control" name="people[{{ $i }}][jabatan]" value="{{ $person['jabatan'] ?? '' }}"></div><div class="col-md-4"><label class="form-label small">NIP/Golongan</label><input class="form-control" name="people[{{ $i }}][nip_golongan]" value="{{ $person['nip_golongan'] ?? '' }}"></div><div class="col-md-4"><label class="form-label small">Ditetapkan sebagai *</label><input class="form-control" name="people[{{ $i }}][ditetapkan_sebagai]" value="{{ $person['ditetapkan_sebagai'] ?? '' }}" required></div><div class="col-md-4"><label class="form-label small">Periode kegiatan</label><input class="form-control" name="people[{{ $i }}][periode_kegiatan]" value="{{ $person['periode_kegiatan'] ?? '' }}"></div></div></div>
                @endforeach
            </div>
            <div class="small text-secondary mt-3">Petugas yang dihapus dari daftar ini tidak akan dihapus dari data penugasan kegiatan.</div>
        </section>
        <div class="d-flex flex-wrap justify-content-end gap-2"><a class="btn btn-outline-secondary" href="{{ route('admin.kegiatan.sk.index',$kegiatan) }}">Batal</a><button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Kelengkapan SK</button><a class="btn btn-success" target="_blank" href="{{ route('admin.kegiatan.sk.pdf',[$kegiatan,$sk]) }}"><i class="bi bi-file-pdf me-1"></i>Preview PDF</a></div>
    </form>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded',()=>{const list=document.getElementById('people-list');let next=list.querySelectorAll('.person-row').length;function renumber(){list.querySelectorAll('.person-row').forEach((row,i)=>{row.querySelector('.person-title').textContent='Petugas '+(i+1);row.querySelectorAll('[name]').forEach(input=>{input.name=input.name.replace(/people\[\d+\]/,'people['+i+']')})})}document.getElementById('add-person').addEventListener('click',()=>{const i=next++;const row=document.createElement('div');row.className='border rounded-3 p-3 person-row';row.innerHTML=`<div class="d-flex justify-content-between align-items-center mb-2"><strong class="person-title">Petugas</strong><button type="button" class="btn btn-sm btn-outline-danger remove-person"><i class="bi bi-trash"></i></button></div><input type="hidden" name="people[${i}][petugas_id]" value=""><div class="row g-2"><div class="col-md-6"><label class="form-label small">Nama *</label><input class="form-control" name="people[${i}][nama]" required></div><div class="col-md-6"><label class="form-label small">Jabatan</label><input class="form-control" name="people[${i}][jabatan]"></div><div class="col-md-4"><label class="form-label small">NIP/Golongan</label><input class="form-control" name="people[${i}][nip_golongan]"></div><div class="col-md-4"><label class="form-label small">Ditetapkan sebagai *</label><input class="form-control" name="people[${i}][ditetapkan_sebagai]" required></div><div class="col-md-4"><label class="form-label small">Periode kegiatan</label><input class="form-control" name="people[${i}][periode_kegiatan]"></div></div>`;list.append(row);renumber()});list.addEventListener('click',e=>{const btn=e.target.closest('.remove-person');if(!btn)return;btn.closest('.person-row').remove();renumber()})});
</script>
@endpush
