<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeTahunan;
use App\Models\SkPelaksanaan;
use Illuminate\Http\Request;

class SkPelaksanaanController extends Controller
{
    public function index(PeriodeTahunan $periode)
    {
        $skList = $periode->skPelaksanaan()->whereNull('kegiatan_id')->withCount('petugasLampiran')->latest()->get();
        return view('super-admin.sk.index', compact('periode','skList'));
    }

    public function create(PeriodeTahunan $periode)
    {
        return view('super-admin.sk.form', ['periode'=>$periode,'sk'=>null]);
    }

    public function store(Request $request, PeriodeTahunan $periode)
    {
        $data = $this->validated($request, $periode);
        $sk = SkPelaksanaan::create($this->attributes($data,$periode));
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
        return view('super-admin.sk.form',['periode'=>$periode,'sk'=>$sk]);
    }

    public function update(Request $request, PeriodeTahunan $periode, SkPelaksanaan $sk)
    {
        $this->ensurePeriod($periode,$sk);
        $data=$this->validated($request, $periode, $sk);
        $sk->update($this->attributes($data, $periode, $sk));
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
        $this->ensurePeriod($periode, $sk);
        abort(404, 'Materi dasar hukum belum menjadi SK kegiatan. PDF dibuat setelah Admin melengkapi SK.');
    }

    private function ensurePeriod(PeriodeTahunan $periode, SkPelaksanaan $sk): void
    {
        abort_unless((int)$sk->periode_tahunan_id===(int)$periode->id && $sk->kegiatan_id === null,404);
    }

    private function validated(Request $request, PeriodeTahunan $periode, ?SkPelaksanaan $sk = null): array
    {
        return $request->validate([
            'dasar_hukum'=>'required|array|min:1','dasar_hukum.*'=>'required|string|max:10000',
        ], ['dasar_hukum.min'=>'Minimal satu dasar hukum harus tersedia.']);
    }

    private function attributes(array $d, PeriodeTahunan $periode, ?SkPelaksanaan $existing = null): array
    {
        $nomor = $existing?->nomor_sk ?: ('MATERI-'.$periode->tahun.'-'.now()->format('YmdHis'));
        return [
            'periode_tahunan_id'=>$periode->id,
            'nomor_sk'=>$nomor,'tahun_sk'=>$periode->tahun,
            'nama_kegiatan'=>'Materi Dasar Hukum Periode '.$periode->tahun,
            'tahun_anggaran'=>$periode->tahun,
            'menimbang'=>null,
            'dasar_hukum'=>array_values(array_filter($d['dasar_hukum']??[],fn($v)=>trim((string)$v)!=='')),
            'menetapkan'=>null,
            'diktum'=>null,
            'lampiran_meta'=>['nomor_sk'=>$nomor,'tahun_sk'=>$periode->tahun,'nama_kegiatan'=>'Materi Dasar Hukum Periode '.$periode->tahun,'tahun_anggaran'=>$periode->tahun],
        ];
    }

}
