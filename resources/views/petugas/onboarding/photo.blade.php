@extends('layouts.app')
@section('title', 'Foto Profil · SIPACAK')
@section('content')
<div class="container" style="max-width:620px">
    <div class="card border-0 shadow-sm p-3 p-md-4 my-4" style="border-radius:18px">
        <div class="d-flex justify-content-between align-items-center mb-3"><span class="small fw-bold text-uppercase text-secondary">Pengaturan akun awal</span><span class="badge text-bg-warning">Tahap 3 dari 3</span></div>
        <div class="progress mb-4" style="height:7px"><div class="progress-bar bg-warning" style="width:100%"></div></div>
        <h2 class="fw-bold mb-1">Unggah Foto Profil</h2>
        <p class="text-secondary">Tahap terakhir! Unggah foto profil agar akun SIPACAK Anda memiliki identitas visual. Gunakan foto yang jelas dan pantas.</p>
        <form method="POST" action="{{ route('petugas.onboarding.photo.update') }}" enctype="multipart/form-data">@csrf
            <div class="text-center mb-4">
                <div class="mx-auto mb-3 rounded-circle overflow-hidden bg-light d-flex align-items-center justify-content-center" style="width:132px;height:132px;border:3px solid #f0ad2c">
                    @if($user->profile_photo_path)
                        <img id="profile-preview" src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="Foto profil" style="width:100%;height:100%;object-fit:cover">
                    @else
                        <img id="profile-preview" src="" alt="Pratinjau foto profil" style="display:none;width:100%;height:100%;object-fit:cover">
                        <i id="profile-placeholder" class="bi bi-person-fill text-secondary" style="font-size:4rem"></i>
                    @endif
                </div>
                <label for="profile_photo" class="form-label fw-semibold">Pilih Foto Profil</label>
                <input id="profile_photo" name="profile_photo" type="file" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                <div class="form-text">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</div>
                @error('profile_photo')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-warning fw-semibold w-100 py-2">Simpan Foto & Selesaikan</button>
        </form>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('profile_photo');
    const preview = document.getElementById('profile-preview');
    const placeholder = document.getElementById('profile-placeholder');
    input?.addEventListener('change', () => {
        const file = input.files?.[0];
        if (!file) return;
        preview.src = URL.createObjectURL(file);
        preview.style.display = 'block';
        if (placeholder) placeholder.style.display = 'none';
    });
});
</script>
@endpush
@endsection
