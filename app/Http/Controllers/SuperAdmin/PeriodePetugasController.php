<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeTahunan;
use App\Models\Petugas;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class PeriodePetugasController extends Controller
{
    public function edit(PeriodeTahunan $periode, Petugas $petugas)
    {
        abort_unless($periode->petugas()->whereKey($petugas->id)->exists(), 404);
        $petugas->load('user');
        return view('super-admin.periode.petugas-edit', compact('periode', 'petugas'));
    }

    public function update(Request $request, PeriodeTahunan $periode, Petugas $petugas)
    {
        abort_unless($periode->petugas()->whereKey($petugas->id)->exists(), 404);
        $data = $request->validate([
            'nama' => ['required','string','max:255'],
            'email' => ['required','email','max:255', Rule::unique('users','email')->ignore($petugas->user_id)],
            'identitas_import' => ['nullable','string','max:40'],
        ]);
        DB::transaction(function () use ($periode, $petugas, $data) {
            $petugas->update([
                'nama_lengkap' => $data['nama'],
                'sobat_id' => $periode->petugas()->whereKey($petugas->id)->first()->pivot->jenis_petugas === 'mitra' ? ($data['identitas_import'] ?: null) : $petugas->sobat_id,
                'nip' => $periode->pivotJenisDummy === 'organik_bps' ? ($data['identitas_import'] ?: null) : $petugas->nip,
            ]);
            $petugas->user()->update(['name' => $data['nama'], 'email' => $data['email']]);
            $periode->petugas()->updateExistingPivot($petugas->id, ['identitas_import' => $data['identitas_import'] ?: null]);
        });
        return redirect()->route('super-admin.periode.show', $periode)->with('status', 'Data petugas berhasil diperbarui.');
    }

    public function destroy(PeriodeTahunan $periode, Petugas $petugas)
    {
        abort_unless($periode->petugas()->whereKey($petugas->id)->exists(), 404);
        // Hanya menghapus keanggotaan dari periode ini. Akun global dan riwayat penugasan tetap dipertahankan.
        $periode->petugas()->detach($petugas->id);
        return redirect()->route('super-admin.periode.show', $periode)->with('status', 'Petugas dihapus dari periode '.$periode->tahun.'. Akun global dan riwayat penugasan tidak dihapus.');
    }
}
