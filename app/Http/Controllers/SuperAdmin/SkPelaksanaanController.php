<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeTahunan;
use App\Models\Petugas;
use App\Models\SkPelaksanaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class SkPelaksanaanController extends Controller
{
    public function index(PeriodeTahunan $periode)
    {
        $skList = $periode->skPelaksanaan()->whereNull('kegiatan_id')->withCount('petugasLampiran')->latest()->get();
        return view('super-admin.sk.index', compact('periode','skList'));
    }

    public function create(PeriodeTahunan $periode)
    {
        $petugasOptions = $this->petugasOptions();
        return view('super-admin.sk.form', ['periode'=>$periode,'sk'=>null,'petugasOptions'=>$petugasOptions]);
    }

    public function store(Request $request, PeriodeTahunan $periode)
    {
        $data = $this->validated($request, $periode);
        DB::transaction(function () use ($data,$periode,&$sk) {
            $sk = SkPelaksanaan::create($this->attributes($data,$periode));
        });
        return redirect()->route('super-admin.periode.sk.show',[$periode,$sk])->with('status','SK berhasil disimpan.');
    }

    public function show(PeriodeTahunan $periode, SkPelaksanaan $sk)
    {
        $this->ensurePeriod($periode,$sk);
        $sk->load('petugasLampiran','periode');
        return view('super-admin.sk.show',compact('periode','sk'));
    }

    public function edit(PeriodeTahunan $periode, SkPelaksanaan $sk)
    {
        $this->ensurePeriod($periode,$sk);
        $sk->load('petugasLampiran');
        return view('super-admin.sk.form',['periode'=>$periode,'sk'=>$sk,'petugasOptions'=>$this->petugasOptions()]);
    }

    public function update(Request $request, PeriodeTahunan $periode, SkPelaksanaan $sk)
    {
        $this->ensurePeriod($periode,$sk);
        $data=$this->validated($request, $periode, $sk);
        DB::transaction(function() use($sk,$periode,$data){
            $attrs=$this->attributes($data,$periode);
            $attrs['nomor_sk']=$sk->nomor_sk; $attrs['tahun_sk']=$sk->tahun_sk;
            $attrs['nama_kegiatan']=$sk->nama_kegiatan; $attrs['tahun_anggaran']=$sk->tahun_anggaran;
            $attrs['menetapkan']=$sk->menetapkan; $attrs['lampiran_meta']=$sk->lampiran_meta;
            $sk->update($attrs);
        });
        return redirect()->route('super-admin.periode.sk.show',[$periode,$sk])->with('status','SK berhasil diperbarui.');
    }

    public function destroy(PeriodeTahunan $periode, SkPelaksanaan $sk)
    {
        $this->ensurePeriod($periode,$sk);
        $sk->delete();
        return redirect()->route('super-admin.periode.sk.index',$periode)->with('status','SK berhasil dihapus.');
    }

    public function pdf(PeriodeTahunan $periode, SkPelaksanaan $sk)
    {
        $this->ensurePeriod($periode,$sk);
        $sk->load('petugasLampiran');
        $logoPath=public_path('assets/images/logo-bps.png');
        $logo= is_file($logoPath) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath)) : null;
        $pdf=Pdf::loadView('super-admin.sk.pdf',compact('periode','sk','logo'))->setPaper('a4','portrait');
        $pdf->setOptions(['isHtml5ParserEnabled'=>true,'isRemoteEnabled'=>false,'defaultFont'=>'Times New Roman']);
        return $pdf->stream('SK-'.str_replace(['/','\\',' ' ,'.'],'-',$sk->nomor_sk).'.pdf');
    }

    private function ensurePeriod(PeriodeTahunan $periode, SkPelaksanaan $sk): void
    {
        abort_unless((int)$sk->periode_tahunan_id===(int)$periode->id && $sk->kegiatan_id === null,404);
    }

    private function petugasOptions()
    {
        return Petugas::with('user:id,name,email')->orderBy('nama_lengkap')->get()->map(fn($p)=>[
            'id'=>$p->id,'nama'=>$p->nama_lengkap ?: $p->user?->name,
            'identitas'=>$p->nip ?: ($p->jenis_petugas==='organik_bps' ? 'Organik BPS' : 'Mitra'),
            'jenis'=>$p->jenis_petugas ?: 'mitra'
        ]);
    }

    private function validated(Request $request, PeriodeTahunan $periode, ?SkPelaksanaan $sk = null): array
    {
        return $request->validate([
            'menimbang'=>'required|string|max:10000',
            'dasar_hukum'=>'nullable|array','dasar_hukum.*'=>'nullable|string|max:2000',
            'diktum'=>'required|array|min:1','diktum.*'=>'required|string|max:10000',
        ], ['diktum.min'=>'Minimal satu isi diktum harus tersedia.']);
    }

    private function attributes(array $d, PeriodeTahunan $periode): array
    {
        $nomor = 'SK-'.$periode->tahun.'-'.now()->format('YmdHis');
        return [
            'periode_tahunan_id'=>$periode->id,
            'nomor_sk'=>$nomor,'tahun_sk'=>$periode->tahun,
            'nama_kegiatan'=>'Materi SK Periode '.$periode->tahun,
            'tahun_anggaran'=>$periode->tahun,
            'menimbang'=>$d['menimbang'],
            'dasar_hukum'=>array_values(array_filter($d['dasar_hukum']??[],fn($v)=>trim((string)$v)!=='')),
            'menetapkan'=>'KEPUTUSAN KEPALA BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR TAHUN ANGGARAN '.$periode->tahun.'.',
            'diktum'=>array_values($d['diktum']),
            'lampiran_meta'=>['nomor_sk'=>$nomor,'tahun_sk'=>$periode->tahun,'nama_kegiatan'=>'Materi SK Periode '.$periode->tahun,'tahun_anggaran'=>$periode->tahun],
        ];
    }

    private function syncPeople(SkPelaksanaan $sk,array $data): void
    {
        $sk->petugasLampiran()->delete();
        foreach(array_values($data['people']??[]) as $i=>$person){
            $petugas=$person['petugas_id']??null;
            $sk->petugasLampiran()->create([
                'petugas_id'=>$petugas ?: null,'nama'=>$person['nama'],'jabatan'=>$person['jabatan']??null,
                'nip_golongan'=>$person['nip_golongan']??null,'ditetapkan_sebagai'=>$person['ditetapkan_sebagai']??null,
                'periode_kegiatan'=>$person['periode_kegiatan']??null,'urutan'=>$i+1,
            ]);
        }
    }
}
