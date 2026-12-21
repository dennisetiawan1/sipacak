<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use App\Models\MasterDesaKelurahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class OnboardingController extends Controller
{
    public function profile()
    {
        $user = auth()->user()->load('petugas');
        $kecamatan = Kecamatan::orderBy('nama_kecamatan')->get(['id', 'nama_kecamatan']);
        $desa = MasterDesaKelurahan::orderBy('nama_wilayah')->get(['id', 'kecamatan_id', 'nama_wilayah', 'jenis_wilayah']);
        return view('petugas.onboarding.profile', compact('user', 'kecamatan', 'desa'));
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $request->merge([
            'nomor_whatsapp' => preg_replace('/[\\s\\-().]/', '', (string) $request->input('nomor_whatsapp')),
            'nomor_rekening_bsi' => preg_replace('/\\D/', '', (string) $request->input('nomor_rekening_bsi')),
        ]);
        $jenisPetugas = $user->petugas?->jenis_petugas ?? 'mitra';
        $data = $request->validate([
            'sobat_id' => [$jenisPetugas === 'mitra' ? 'nullable' : 'prohibited', 'string', 'max:40'],
            'nomor_whatsapp' => ['required', 'regex:/^(?:\\+?62|0)8[0-9]{7,13}$/'],
            'nomor_rekening_bsi' => ['required','string','regex:/^[0-9]{8,25}$/'],
            'kecamatan_asal_id' => ['required', 'exists:kecamatan,id'],
            'desa_kelurahan_asal_id' => ['required', 'exists:master_desa_kelurahan,id'],
        ], [
            'sobat_id.max' => 'ID Sobat maksimal 40 karakter.',
            'nomor_whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'nomor_whatsapp.regex' => 'Masukkan nomor WhatsApp Indonesia, misalnya 081234567890 atau 6281234567890.',
            'nomor_rekening_bsi.required' => 'Nomor rekening BSI wajib diisi.',
            'nomor_rekening_bsi.regex' => 'Nomor rekening BSI harus berupa 8–25 digit angka.',
            'kecamatan_asal_id.required' => 'Pilih kecamatan asal.',
            'desa_kelurahan_asal_id.required' => 'Pilih desa/kelurahan asal.',
        ]);

        $desaValid = MasterDesaKelurahan::whereKey($data['desa_kelurahan_asal_id'])
            ->where('kecamatan_id', $data['kecamatan_asal_id'])->exists();
        if (! $desaValid) {
            return back()->withErrors(['desa_kelurahan_asal_id' => 'Desa/Kelurahan harus berada di kecamatan yang dipilih.'])->withInput();
        }

        $user->petugas()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'nama_lengkap' => $user->name,
                'sobat_id' => $jenisPetugas === 'mitra' ? (filled($data['sobat_id'] ?? null) ? trim($data['sobat_id']) : null) : $user->petugas?->sobat_id,
                'nomor_whatsapp' => $data['nomor_whatsapp'],
                'nomor_rekening_bsi' => $data['nomor_rekening_bsi'],
                'kecamatan_asal_id' => $data['kecamatan_asal_id'],
                'desa_kelurahan_asal_id' => $data['desa_kelurahan_asal_id'],
            ]
        );
        $user->forceFill(['profile_completed_at' => now()])->save();

        return redirect()->route('petugas.onboarding.password')->with('status', 'Biodata berhasil disimpan. Selanjutnya, ganti password default Anda.');
    }

    public function password()
    {
        return view('petugas.onboarding.password');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)->numbers()],
        ], [
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.numbers' => 'Password baru wajib mengandung minimal 1 angka.',
        ]);

        $user = $request->user();
        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password lama tidak sesuai.']);
        }
        if (Hash::check($request->password, $user->password)
            || (filled(config('sipacak.petugas_default_password')) && hash_equals((string) config('sipacak.petugas_default_password'), (string) $request->password))) {
            return back()->withErrors(['password' => 'Password baru harus berbeda dari password lama dan password default.']);
        }

        $user->forceFill([
            'password' => Hash::make($request->password),
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();
        return redirect()->route('petugas.onboarding.photo')->with('status', 'Password berhasil diperbarui. Selanjutnya, unggah foto profil Anda.');
    }

    public function photo()
    {
        return view('petugas.onboarding.photo', ['user' => auth()->user()]);
    }

    public function updatePhoto(Request $request)
    {
        $request->validate([
            'profile_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'profile_photo.required' => 'Foto profil wajib diunggah untuk menyelesaikan pengaturan akun.',
            'profile_photo.image' => 'File harus berupa gambar.',
            'profile_photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'profile_photo.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user = $request->user();
        if ($user->profile_photo_path) {
            Storage::disk('public')->delete($user->profile_photo_path);
        }
        $path = $request->file('profile_photo')->store('profile-photos', 'public');
        $user->forceFill([
            'profile_photo_path' => $path,
            'onboarding_required' => false,
        ])->save();

        return redirect()->route('petugas.dashboard')->with('status', 'Foto profil berhasil disimpan. Selamat datang di SIPACAK.');
    }

}
