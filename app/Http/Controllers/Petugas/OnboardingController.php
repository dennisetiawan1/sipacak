<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use App\Models\MasterDesaKelurahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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
        $data = $request->validate([
            'nomor_whatsapp' => ['required', 'regex:/^(\\+62|62|0)8[0-9]{7,13}$/'],
            'kecamatan_asal_id' => ['required', 'exists:kecamatan,id'],
            'desa_kelurahan_asal_id' => ['required', 'exists:master_desa_kelurahan,id'],
        ], [
            'nomor_whatsapp.regex' => 'Nomor WhatsApp harus menggunakan format nomor Indonesia yang valid.',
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
                'nomor_whatsapp' => $data['nomor_whatsapp'],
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
            'onboarding_required' => false,
        ])->save();

        $request->session()->regenerate();
        return redirect()->route('petugas.dashboard')->with('status', 'Password berhasil diperbarui. Selamat datang di SIPACAK.');
    }
}
