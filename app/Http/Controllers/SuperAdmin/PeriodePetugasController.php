<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeTahunan;
use App\Models\Petugas;
use App\Models\PegawaiDataHistory;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class PeriodePetugasController extends Controller
{
    private const GRADES=['II/a'=>'Pengatur Muda','II/b'=>'Pengatur Muda Tingkat I','II/c'=>'Pengatur','II/d'=>'Pengatur Tingkat I','III/a'=>'Penata Muda','III/b'=>'Penata Muda Tingkat I','III/c'=>'Penata','III/d'=>'Penata Tingkat I','IV/a'=>'Pembina','IV/b'=>'Pembina Tingkat I','IV/c'=>'Pembina Utama Muda','IV/d'=>'Pembina Utama Madya'];

    public function edit(PeriodeTahunan $periode, Petugas $petugas)
    {
        abort_unless($periode->petugas()->whereKey($petugas->id)->exists(),404);
        $petugas->load(['user','dataHistories.changedBy']);
        $jenis=$periode->petugas()->whereKey($petugas->id)->first()->pivot->jenis_petugas;
        return view('super-admin.periode.petugas-edit',compact('periode','petugas','jenis'));
    }

    public function update(Request $request, PeriodeTahunan $periode, Petugas $petugas)
    {
        $pivot = DB::table('periode_petugas')
            ->where('periode_tahunan_id', $periode->id)
            ->where('petugas_id', $petugas->id)
            ->first();
        abort_unless($pivot, 404);

        $jenis = $pivot->jenis_petugas;
        $account = $petugas->user;

        $phone = preg_replace('/[\s\-().]/', '', (string) $request->input('nomor_whatsapp'));
        $rekening = preg_replace('/\D/', '', (string) $request->input('nomor_rekening_bsi'));
        $request->merge([
            'nomor_whatsapp' => $phone !== '' ? $phone : null,
            'nomor_rekening_bsi' => $rekening !== '' ? $rekening : null,
        ]);

        $rules = [
            'nama' => ['required', 'string', 'max:255'],
            'identitas_import' => ['nullable', 'string', 'max:40'],
            'nik' => ['nullable', 'string', 'max:20'],
            'nomor_whatsapp' => ['nullable', 'regex:/^(?:\+?62|0)8[0-9]{7,13}$/'],
            'nomor_rekening_bsi' => ['nullable', 'regex:/^[0-9]{8,25}$/'],
            'golongan' => ['nullable', Rule::in(array_keys(self::GRADES))],
        ];
        if ($account) {
            $rules['email'] = ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($account->id)];
        } else {
            $rules['email'] = ['nullable', 'email', 'max:255', 'unique:users,email'];
        }

        $data = $request->validate($rules, [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'nomor_whatsapp.regex' => 'Format nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'nomor_rekening_bsi.regex' => 'Nomor rekening BSI harus terdiri dari 8–25 digit angka.',
        ]);

        if ($jenis === 'organik_bps' && empty($data['golongan'])) {
            return back()->withErrors(['golongan' => 'Pangkat dan golongan wajib dipilih untuk pegawai Organik BPS.'])->withInput();
        }

        DB::transaction(function () use ($petugas, $data, $periode, $jenis, $account) {
            $changes = [
                'nama_lengkap' => trim($data['nama']),
                'nip' => $jenis === 'organik_bps' ? ($data['identitas_import'] ?: $petugas->nip) : $petugas->nip,
                'sobat_id' => $jenis === 'mitra' ? ($data['identitas_import'] ?: null) : $petugas->sobat_id,
                'pangkat' => $jenis === 'organik_bps' ? self::GRADES[$data['golongan']] : $petugas->pangkat,
                'golongan' => $jenis === 'organik_bps' ? $data['golongan'] : $petugas->golongan,
            ];
            // Hanya ubah kolom tambahan jika form memang mengirimkannya.
            // Ini menjaga data lama saat form edit versi ringkas digunakan.
            foreach (['nik', 'nomor_whatsapp', 'nomor_rekening_bsi'] as $optionalField) {
                if (array_key_exists($optionalField, $data)) {
                    $changes[$optionalField] = $data[$optionalField] ?: null;
                }
            }

            $before = [
                'nama_lengkap' => $petugas->nama_lengkap,
                'nip' => $petugas->nip,
                'sobat_id' => $petugas->sobat_id,
                'pangkat' => $petugas->pangkat,
                'golongan' => $petugas->golongan,
                'nik' => $petugas->nik,
                'nomor_whatsapp' => $petugas->nomor_whatsapp,
                'nomor_rekening_bsi' => $petugas->nomor_rekening_bsi,
                'email' => $account?->email,
            ];
            $after = $before;
            foreach ($changes as $field => $value) $after[$field] = $value;
            if (array_key_exists('email', $data)) $after['email'] = $data['email'] ?: null;

            foreach ($after as $field => $value) {
                if ((string) ($before[$field] ?? '') !== (string) ($value ?? '')) {
                    PegawaiDataHistory::create([
                        'petugas_id' => $petugas->id,
                        'nama_pegawai' => $data['nama'],
                        'field' => $field,
                        'nilai_sebelum' => $before[$field] ?? null,
                        'nilai_sesudah' => $value ?? null,
                        'changed_by' => auth()->id(),
                    ]);
                }
            }

            $petugas->update($changes);

            if ($account) {
                $account->name = trim($data['nama']);
                $account->email = $data['email'];
                $account->save();
            }

            DB::table('periode_petugas')
                ->where('periode_tahunan_id', $periode->id)
                ->where('petugas_id', $petugas->id)
                ->update(['identitas_import' => $data['identitas_import'] ?: null, 'updated_at' => now()]);
        });

        return redirect()->route('super-admin.periode.show', ['periode' => $periode->id, 'jenis' => $jenis])
            ->with('status', 'Data pegawai berhasil diperbarui dan riwayat perubahan dicatat.');
    }

    public function destroy(PeriodeTahunan $periode, Petugas $petugas)
    {
        abort_unless($periode->petugas()->whereKey($petugas->id)->exists(),404);
        $periode->petugas()->detach($petugas->id);
        return redirect()->route('super-admin.periode.show',$periode)->with('status','Petugas dihapus dari periode '.$periode->tahun.'. Akun global dan riwayat penugasan tetap dipertahankan.');
    }
}
