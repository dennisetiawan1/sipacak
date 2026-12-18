@extends('layouts.app')
@section('title', 'Lengkapi Biodata · SIPACAK')
@section('content')
<div class="container" style="max-width:760px">
    <div class="card border-0 shadow-sm p-3 p-md-4 my-4" style="border-radius:18px">
        <div class="d-flex justify-content-between align-items-center mb-3"><span class="small fw-bold text-uppercase text-secondary">Pengaturan akun awal</span><span class="badge text-bg-warning">Tahap 1 dari 2</span></div>
        <div class="progress mb-4" style="height:7px"><div class="progress-bar bg-warning" style="width:50%"></div></div>
        <h2 class="fw-bold mb-1">Lengkapi Biodata</h2><p class="text-secondary">Sebelum menggunakan SIPACAK, lengkapi informasi profil berikut. Data akun yang berasal dari import sudah terisi dan tidak perlu dimasukkan ulang.</p>
        <form method="POST" action="{{ route('petugas.onboarding.profile.update') }}">@csrf
            <div class="mb-3"><label class="form-label fw-semibold">Nama Lengkap</label><input class="form-control" value="{{ $user->name }}" readonly><div class="form-text">Nama berasal dari data import.</div></div>
            <div class="mb-3"><label class="form-label fw-semibold">Email</label><input class="form-control" value="{{ $user->email }}" readonly></div>
            <div class="mb-3"><label class="form-label fw-semibold">{{ $user->petugas?->jenis_petugas === 'organik_bps' ? 'NIP' : 'ID Sobat' }}</label><input class="form-control" value="{{ $user->petugas?->sobat_id ?: ($user->petugas?->nip ?: 'Tidak tersedia') }}" readonly></div>
            <div class="mb-3"><label for="nomor_whatsapp" class="form-label fw-semibold">Nomor WhatsApp</label><input id="nomor_whatsapp" name="nomor_whatsapp" class="form-control" value="{{ old('nomor_whatsapp', $user->petugas?->nomor_whatsapp) }}" placeholder="08xxxxxxxxxx" required></div>
            <div class="row g-3">
                <div class="col-md-6"><label for="kecamatan_asal_id" class="form-label fw-semibold">Kecamatan Asal</label><select id="kecamatan_asal_id" name="kecamatan_asal_id" class="form-select" required><option value="">Pilih kecamatan</option>@foreach($kecamatan as $item)<option value="{{ $item->id }}" @selected(old('kecamatan_asal_id', $user->petugas?->kecamatan_asal_id)==$item->id)>{{ $item->nama_kecamatan }}</option>@endforeach</select></div>
                <div class="col-md-6"><label for="desa_kelurahan_asal_id" class="form-label fw-semibold">Desa/Kelurahan Asal</label><select id="desa_kelurahan_asal_id" name="desa_kelurahan_asal_id" class="form-select" required><option value="">Pilih desa/kelurahan</option>@foreach($desa as $item)<option value="{{ $item->id }}" data-kecamatan="{{ $item->kecamatan_id }}" @selected(old('desa_kelurahan_asal_id', $user->petugas?->desa_kelurahan_asal_id)==$item->id)>{{ $item->nama_wilayah }} ({{ $item->jenis_wilayah }})</option>@endforeach</select></div>
            </div>
            <button class="btn btn-warning fw-semibold w-100 mt-4 py-2">Simpan Biodata & Lanjutkan</button>
        </form>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const kec = document.getElementById('kecamatan_asal_id');
    const desa = document.getElementById('desa_kelurahan_asal_id');
    const current = desa.value;
    function filterDesa() {
        const selected = kec.value;
        [...desa.options].forEach((option, index) => {
            if (index === 0) return;
            option.hidden = selected !== '' && option.dataset.kecamatan !== selected;
            option.disabled = option.hidden;
        });
        if (desa.selectedOptions[0]?.disabled) desa.value = '';
    }
    kec.addEventListener('change', filterDesa);
    filterDesa();
    if (current) desa.value = current;
});
</script>
@endpush
@endsection
