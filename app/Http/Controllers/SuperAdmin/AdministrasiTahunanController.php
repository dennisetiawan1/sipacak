<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeTahunan;
use App\Models\Petugas;
use App\Models\PengaturanAdministrasiTahunan;
use Illuminate\Http\Request;

class AdministrasiTahunanController extends Controller
{
    public function edit(PeriodeTahunan $periode)
    {
        $setting=$periode->pengaturanAdministrasi()->firstOrCreate(['periode_tahunan_id'=>$periode->id]);
        $pegawai=Petugas::where('jenis_petugas','organik_bps')->with('user:id,name')->orderBy('nama_lengkap')->get();
        return view('super-admin.administrasi.edit',compact('periode','setting','pegawai'));
    }
    public function update(Request $request, PeriodeTahunan $periode)
    {
        $data=$request->validate([
            'kpa_petugas_id'=>'required|exists:petugas,id',
            'ppk_petugas_id'=>'required|exists:petugas,id',
            'bendahara_petugas_id'=>'required|exists:petugas,id',
        ]);
        foreach(['kpa_petugas_id','ppk_petugas_id','bendahara_petugas_id'] as $field){
            abort_unless(Petugas::whereKey($data[$field])->where('jenis_petugas','organik_bps')->exists(),422,'Pejabat harus dipilih dari pegawai organik.');
        }
        unset($data['nama_tim_anggaran']);
        $periode->pengaturanAdministrasi()->updateOrCreate(['periode_tahunan_id'=>$periode->id],$data);
        return back()->with('status','Data Kuasa Penggunaan Anggaran berhasil disimpan.');
    }
    public function bast(PeriodeTahunan $periode)
    {
        return view('super-admin.bast.index',compact('periode'));
    }
}
