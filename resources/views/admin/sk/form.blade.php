@extends('layouts.app')
@section('title', 'Lengkapi SK · SIPACAK')
@section('content')
<div class="container-fluid px-0" style="max-width:1120px">
    <a class="small text-decoration-none" href="{{ route('admin.kegiatan.sk.index',$kegiatan) }}"><i class="bi bi-arrow-left me-1"></i>Kembali ke Kelola SK</a>
    <div class="my-3"><div class="text-uppercase small fw-bold text-secondary">Pelengkapan Administrasi SK</div><h2 class="fw-bold mb-1">{{ $subKegiatan->nama_sub_kegiatan }}</h2><p class="text-secondary mb-0">Nomor {{ $sk->nomor_sk }} Tahun {{ $sk->tahun_sk }} · Kegiatan: {{ $kegiatan->nama_kegiatan }}</p></div>
    @if($errors->any())<div class="alert alert-danger"><strong>Periksa kembali data berikut.</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if(session('status'))<div class="alert alert-success">{{ session('status') }}</div>@endif
    <div class="alert alert-info small"><strong>Materi dari Super Admin dikunci sebagai acuan.</strong> Bagian Mengingat dan daftar dasar hukum berasal dari Super Admin dan tidak dapat diubah di sini. Admin mengelola seluruh isi dan data administratif SK lainnya.</div>
    <form method="POST" action="{{ route('admin.kegiatan.sub-kegiatan.sk.update',[$kegiatan,$subKegiatan,$sk]) }}" class="d-grid gap-3">
        @csrf @method('PUT')
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <h5 class="fw-bold mb-3">1. Identitas dan Anggaran</h5>
            <div class="row g-3">
                <div class="col-md-4"><label class="form-label">Nomor SK *</label><input class="form-control" name="nomor_sk" value="{{ old('nomor_sk',$sk->nomor_sk) }}" required></div>
                <div class="col-md-4"><label class="form-label">Tahun SK</label><input type="number" class="form-control" value="{{ $sk->tahun_sk }}" readonly><input type="hidden" name="tahun_sk" value="{{ $sk->tahun_sk }}"></div>
                <div class="col-md-4"><label class="form-label">Tahun Anggaran</label><input type="number" class="form-control" value="{{ $sk->tahun_anggaran }}" readonly><input type="hidden" name="tahun_anggaran" value="{{ $sk->tahun_anggaran }}"></div>
                <div class="col-12"><label class="form-label">Nama subkegiatan (otomatis dari SIPACAK)</label><input class="form-control" value="{{ $subKegiatan->nama_sub_kegiatan }}" readonly></div>
                <div class="col-md-6"><label class="form-label">Tim pelaksana</label><input class="form-control" name="tim_pelaksana" value="{{ old('tim_pelaksana',$sk->tim_pelaksana) }}" placeholder="Contoh: Tim Statistik Harga"></div>
                <div class="col-md-6"><label class="form-label">Nomor DIPA</label><input class="form-control" name="nomor_dipa" value="{{ old('nomor_dipa',$sk->nomor_dipa) }}"></div>
                <div class="col-md-4"><label class="form-label">Tahun DIPA</label><input type="number" class="form-control" name="tahun_dipa" value="{{ old('tahun_dipa',$sk->tahun_dipa ?? $sk->tahun_anggaran) }}"></div>
                <div class="col-md-8"><label class="form-label">Tanggal pengesahan DIPA</label><input type="date" class="form-control" name="tanggal_pengesahan_dipa" value="{{ old('tanggal_pengesahan_dipa',$sk->tanggal_pengesahan_dipa?->format('Y-m-d')) }}"></div>
            </div>
        </section>
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <h5 class="fw-bold mb-3">2. Menimbang</h5>
            <label class="form-label">Uraian Menimbang *</label>
            <textarea class="form-control" name="menimbang" rows="4" required>{{ old('menimbang',$sk->menimbang) }}</textarea>
            <h6 class="fw-bold mt-4">Mengingat — Dasar Hukum dari Super Admin</h6>
            <ol class="mb-0">@foreach($sk->dasar_hukum ?? [] as $law)<li class="mb-2">{{ $law }}</li>@endforeach</ol>
        </section>
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <h5 class="fw-bold mb-3">3. Rumusan Menetapkan dan Diktum</h5>
            <label class="form-label">Menetapkan *</label>
            <textarea class="form-control" name="menetapkan" rows="3" required>{{ old('menetapkan',$sk->menetapkan) }}</textarea>
            <div class="form-text">Rumusan keputusan utama yang muncul setelah bagian MEMUTUSKAN.</div>
            <label class="form-label mt-3">Isi Diktum *</label>
            <div id="diktum-list" class="d-grid gap-2">
                @foreach(old('diktum',$sk->diktum ?? ['']) as $i=>$d)
                <div class="input-group diktum-row"><span class="input-group-text diktum-label">{{ ['KESATU','KEDUA','KETIGA','KEEMPAT','KELIMA','KEENAM','KETUJUH','KEDELAPAN'][$i] ?? 'KE-'.($i+1) }}</span><textarea class="form-control" name="diktum[]" rows="3" required>{{ $d }}</textarea><button class="btn btn-outline-danger remove-diktum" type="button"><i class="bi bi-trash"></i></button></div>
                @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary mt-2" id="add-diktum"><i class="bi bi-plus-lg me-1"></i>Tambah diktum</button>
        </section>
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <h5 class="fw-bold mb-3">4. Pembiayaan dan Ketentuan Honor</h5>
            <div class="row g-3">
                <div class="col-12"><label class="form-label">Uraian pembiayaan</label><textarea class="form-control" name="pembiayaan" rows="3" placeholder="Sumber pembiayaan / pembebanan anggaran">{{ old('pembiayaan',$sk->pembiayaan) }}</textarea></div>
                <div class="col-md-6"><label class="form-label">Besaran honor (Rp)</label><input type="number" min="0" step="0.01" class="form-control" name="honor" value="{{ old('honor',$sk->honor) }}"></div>
                <div class="col-md-6"><label class="form-label">Satuan pembayaran</label><input class="form-control" name="satuan_honor" value="{{ old('satuan_honor',$sk->satuan_honor) }}" placeholder="Contoh: setiap rumah tangga"></div>
                <div class="col-md-6"><label class="form-label">Tanggal mulai berlaku</label><input type="date" class="form-control" name="tanggal_mulai_berlaku" value="{{ old('tanggal_mulai_berlaku',$sk->tanggal_mulai_berlaku?->format('Y-m-d')) }}"></div>
            </div>
        </section>
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <h5 class="fw-bold mb-3">5. Penetapan dan Penandatangan</h5>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Ditetapkan di *</label><input class="form-control" name="tempat_penetapan" value="{{ old('tempat_penetapan',$sk->tempat_penetapan ?: 'Indralaya') }}" required></div>
                <div class="col-md-6"><label class="form-label">Tanggal penetapan *</label><input type="date" class="form-control" name="tanggal_penetapan" value="{{ old('tanggal_penetapan',$sk->tanggal_penetapan?->format('Y-m-d')) }}" required></div>
                <div class="col-12"><label class="form-label">Nama Kepala BPS Kabupaten Ogan Ilir *</label><input class="form-control" name="nama_kepala_bps" value="{{ old('nama_kepala_bps',$sk->nama_kepala_bps) }}" required></div>
            </div>
        </section>
        <section class="card border-0 shadow-sm p-3 p-lg-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><h5 class="fw-bold mb-1">6. Lampiran Daftar Petugas</h5><p class="small text-secondary mb-0">Daftar ini diambil khusus dari penugasan subkegiatan {{ $subKegiatan->nama_sub_kegiatan }}. Periksa kecocokannya sebelum SK diterbitkan.</p></div></div>
            <div id="people-list" class="d-grid gap-3">
                @foreach($sk->petugasLampiran->map(fn($p)=>['petugas_id'=>$p->petugas_id,'nama'=>$p->nama,'jabatan'=>$p->jabatan,'nip_golongan'=>$p->nip_golongan,'ditetapkan_sebagai'=>$p->ditetapkan_sebagai,'periode_kegiatan'=>$p->periode_kegiatan])->toArray() as $i=>$person)
                    <div class="border rounded-3 p-3 person-row"><div class="d-flex justify-content-between align-items-center mb-2"><strong class="person-title">Petugas {{ $i+1 }}</strong></div><div class="row g-2"><div class="col-md-6"><label class="form-label small">Nama *</label><input class="form-control"  value="{{ $person['nama'] ?? '' }}" readonly></div><div class="col-md-6"><label class="form-label small">Jabatan</label><input class="form-control"  value="{{ $person['jabatan'] ?? '' }}" readonly></div><div class="col-md-4"><label class="form-label small">NIP/Golongan</label><input class="form-control"  value="{{ $person['nip_golongan'] ?? '' }}" readonly></div><div class="col-md-4"><label class="form-label small">Ditetapkan sebagai *</label><input class="form-control"  value="{{ $person['ditetapkan_sebagai'] ?? '' }}" readonly></div><div class="col-md-4"><label class="form-label small">Periode kegiatan</label><input class="form-control"  value="{{ $person['periode_kegiatan'] ?? '' }}" readonly></div></div></div>
                @endforeach
            </div>
            <div class="small text-secondary mt-3">Daftar petugas diperbarui otomatis dari penugasan terbaru setiap kali SK disimpan. Ubah penugasan melalui menu penugasan kegiatan, bukan dari formulir SK.</div>
        </section>
        <div class="d-flex flex-wrap justify-content-end gap-2"><a class="btn btn-outline-secondary" href="{{ route('admin.kegiatan.sk.index',$kegiatan) }}">Batal</a><button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Kelengkapan SK</button><a class="btn btn-success" target="_blank" href="{{ route('admin.kegiatan.sub-kegiatan.sk.pdf',[$kegiatan,$subKegiatan,$sk]) }}"><i class="bi bi-file-pdf me-1"></i>Preview PDF</a></div>
    </form>
</div>
@endsection
@push('scripts')
<script>
</script>
<script>
document.addEventListener('DOMContentLoaded',()=>{const list=document.getElementById('diktum-list'),labels=['KESATU','KEDUA','KETIGA','KEEMPAT','KELIMA','KEENAM','KETUJUH','KEDELAPAN','KESEMBILAN','KESEPULUH'];function renumber(){list.querySelectorAll('.diktum-row').forEach((r,i)=>r.querySelector('.diktum-label').textContent=labels[i]||('KE-'+(i+1)))}document.getElementById('add-diktum').addEventListener('click',()=>{const r=document.createElement('div');r.className='input-group diktum-row';r.innerHTML='<span class="input-group-text diktum-label"></span><textarea class="form-control" name="diktum[]" rows="3" required></textarea><button class="btn btn-outline-danger remove-diktum" type="button"><i class="bi bi-trash"></i></button>';list.append(r);renumber()});list.addEventListener('click',e=>{const b=e.target.closest('.remove-diktum');if(!b)return;if(list.children.length===1){list.querySelector('textarea').value='';return}b.closest('.diktum-row').remove();renumber()});renumber()});
</script>
@endpush
