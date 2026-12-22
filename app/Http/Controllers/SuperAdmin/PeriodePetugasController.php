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
        abort_unless($periode->petugas()->whereKey($petugas->id)->exists(),404);
        $jenis=$periode->petugas()->whereKey($petugas->id)->first()->pivot->jenis_petugas;
        $data=$request->validate([
            'nama'=>'required|string|max:255',
            'email'=>['nullable','email','max:255',Rule::unique('users','email')->ignore($petugas->user_id)],
            'identitas_import'=>'nullable|string|max:40',
            'nik'=>['nullable','string','max:20'],
            'nomor_whatsapp'=>['nullable','string','max:25'],
            'nomor_rekening_bsi'=>['nullable','string','regex:/^[0-9]{8,25}$/'],
            'pangkat'=>'nullable|string|max:120',
            'golongan'=>['nullable',Rule::in(array_keys(self::GRADES))],
        ]);
        if($jenis==='organik_bps'&&empty($data['golongan']))return back()->withErrors(['golongan'=>'Pangkat dan golongan wajib dipilih.'])->withInput();
        DB::transaction(function()use($petugas,$data,$periode,$jenis){
            $changes=[
                'nama_lengkap'=>$data['nama'],
                'nip'=>$jenis==='organik_bps'?($data['identitas_import']?:$petugas->nip):$petugas->nip,
                'sobat_id'=>$jenis==='mitra'?($data['identitas_import']?:null):$petugas->sobat_id,
                'nik'=>$data['nik']??null,
                'nomor_whatsapp'=>$data['nomor_whatsapp']??null,
                'nomor_rekening_bsi'=>$data['nomor_rekening_bsi']??null,
                'pangkat'=>$jenis==='organik_bps'?self::GRADES[$data['golongan']]:$petugas->pangkat,
                'golongan'=>$jenis==='organik_bps'?$data['golongan']:$petugas->golongan,
            ];
            $before=['nama_lengkap'=>$petugas->nama_lengkap,'nip'=>$petugas->nip,'sobat_id'=>$petugas->sobat_id,'pangkat'=>$petugas->pangkat,'golongan'=>$petugas->golongan,'nik'=>$petugas->nik,'nomor_whatsapp'=>$petugas->nomor_whatsapp,'nomor_rekening_bsi'=>$petugas->nomor_rekening_bsi,'email'=>$petugas->user?->email,'username'=>$petugas->user?->username];
            $after=$before;
            foreach($changes as $field=>$value)$after[$field]=$value;
            if(array_key_exists('email',$data)&&$data['email'])$after['email']=$data['email'];
            foreach($after as $field=>$value)if((string)($before[$field]??'')!==(string)($value??'')){
                PegawaiDataHistory::create(['petugas_id'=>$petugas->id,'nama_pegawai'=>$data['nama'],'field'=>$field,'nilai_sebelum'=>$before[$field]??null,'nilai_sesudah'=>$value??null,'changed_by'=>auth()->id()]);
            }
            $petugas->update($changes);
            $petugas->user()->update(['name'=>$data['nama'],'email'=>$data['email']?:$petugas->user->email]);
            $periode->petugas()->updateExistingPivot($petugas->id,['identitas_import'=>$data['identitas_import']?:null]);
        });
        return redirect()->route('super-admin.periode.show',$periode)->with('status','Data pegawai berhasil diperbarui dan riwayat perubahan dicatat.');
    }

    public function destroy(PeriodeTahunan $periode, Petugas $petugas)
    {
        abort_unless($periode->petugas()->whereKey($petugas->id)->exists(),404);
        $periode->petugas()->detach($petugas->id);
        return redirect()->route('super-admin.periode.show',$periode)->with('status','Petugas dihapus dari periode '.$periode->tahun.'. Akun global dan riwayat penugasan tetap dipertahankan.');
    }
}
