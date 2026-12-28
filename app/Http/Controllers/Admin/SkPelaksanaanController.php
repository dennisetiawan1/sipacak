<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use App\Models\PeriodeTahunan;
use App\Models\SkPelaksanaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\SkPelaksanaanPdf;

class SkPelaksanaanController extends Controller
{
    public function index(Kegiatan $kegiatan)
    {
        $kegiatan->load(['subKegiatan.skPelaksanaan.petugasLampiran']);
        return view('admin.sk.index', ['kegiatan'=>$kegiatan, 'subKegiatans'=>$kegiatan->subKegiatan]);
    }

    public function create(Kegiatan $kegiatan, SubKegiatan $subKegiatan)
    {
        $this->ensureSubActivity($kegiatan, $subKegiatan);
        $year = $subKegiatan->tanggal_mulai?->year ?: ($kegiatan->tanggal_mulai?->year ?: now()->year);
        $periode = PeriodeTahunan::where('tahun', $year)->first();
        abort_unless($periode, 422, 'Periode tahunan belum dibuat oleh Super Admin.');
        $template = $periode->skPelaksanaan()->whereNull('kegiatan_id')->latest()->first();
        $dipa = DB::table('sk_dipa_settings')->where('tahun_anggaran',$year)->first();
        abort_unless($template, 422, 'Materi dasar hukum belum tersedia untuk periode ini.');
        $existing = SkPelaksanaan::where('sub_kegiatan_id',$subKegiatan->id)->first();
        if ($existing) return redirect()->route('admin.kegiatan.sub-kegiatan.sk.edit',[$kegiatan,$subKegiatan,$existing]);
        $sk = DB::transaction(function () use ($template,$kegiatan,$subKegiatan,$year,$dipa) {
            $sk = SkPelaksanaan::create([
                'periode_tahunan_id'=>$template->periode_tahunan_id,
                'kegiatan_id'=>$kegiatan->id,
                'sub_kegiatan_id'=>$subKegiatan->id,
                'template_sk_id'=>$template->id,
                'nomor_sk'=>'',
                'tahun_sk'=>$year,
                'nama_kegiatan'=>$subKegiatan->nama_sub_kegiatan,
                'tahun_anggaran'=>$year,
                'menimbang'=>'Bahwa untuk mendukung pelaksanaan kegiatan '.($kegiatan->nama_kegiatan).' khususnya '.($subKegiatan->nama_sub_kegiatan).' Tahun Anggaran '.$year.' di Kabupaten Ogan Ilir, maka perlu menetapkan petugas pelaksana kegiatan dimaksud;',
                'dasar_hukum'=>array_values($template->dasar_hukum ?? []),
                'menetapkan'=>'KEPUTUSAN KEPALA BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR TENTANG PELAKSANAAN KEGIATAN '.strtoupper($subKegiatan->nama_sub_kegiatan).' TAHUN ANGGARAN '.$year.'.',
                'diktum'=>[
                    'Menunjuk dan menugaskan mereka yang namanya tersebut dalam lampiran keputusan ini untuk melaksanakan '.($subKegiatan->nama_sub_kegiatan).' pada Badan Pusat Statistik Kabupaten Ogan Ilir Tahun '.$year.'.',
                    'Pembiayaan untuk pelaksanaan keputusan ini dibebankan pada Daftar Isian Pelaksanaan Anggaran (DIPA) Badan Pusat Statistik Kabupaten Ogan Ilir Tahun Anggaran '.$year.'.',
                    'Honor petugas diberikan sesuai ketentuan dan standar biaya yang berlaku.',
                    'Keputusan ini mulai berlaku pada tanggal ditetapkan.'
                ],
                'pembiayaan'=>'Pembiayaan untuk pelaksanaan keputusan ini dibebankan pada DIPA Badan Pusat Statistik Kabupaten Ogan Ilir Tahun Anggaran '.$year.'.',
                'nomor_dipa'=>$dipa->nomor_dipa ?? null,
                'tahun_dipa'=>$year,
                'tanggal_pengesahan_dipa'=>$dipa->tanggal_pengesahan_dipa ?? null,
                'tempat_penetapan'=>'Indralaya',
                'nama_kepala_bps'=>config('sipacak.nama_kepala_bps', 'SUKENDRO SURYO WIGUNO'),
            ]);
            $this->syncAssignments($sk,$kegiatan,$subKegiatan);
            return $sk;
        });
        return redirect()->route('admin.kegiatan.sub-kegiatan.sk.edit',[$kegiatan,$subKegiatan,$sk])
            ->with('status','Draft SK subkegiatan dibuat. Periksa data administratif dan petugas sebelum diterbitkan.');
    }

    public function edit(Kegiatan $kegiatan, SubKegiatan $subKegiatan, SkPelaksanaan $sk)
    {
        $this->ensureOwned($kegiatan,$subKegiatan,$sk);
        $sk->load('petugasLampiran');
        return view('admin.sk.form',compact('kegiatan','subKegiatan','sk'));
    }

    public function update(Request $request, Kegiatan $kegiatan, SubKegiatan $subKegiatan, SkPelaksanaan $sk)
    {
        $this->ensureOwned($kegiatan,$subKegiatan,$sk);
        $data=$request->validate([
            'nomor_sk'=>'required|string|max:100',
            'nomor_dipa'=>'required|string|max:150',
            'tahun_dipa'=>'required|integer|min:2000|max:2100',
            'tanggal_pengesahan_dipa'=>'required|date',
            'menimbang'=>'required|string|max:10000',
            'menetapkan'=>'required|string|max:10000',
            'diktum'=>'required|array|min:4',
            'diktum.*'=>'required|string|max:10000',
            'pembiayaan'=>'nullable|string|max:10000',
            'honor'=>'nullable|numeric|min:0',
            'satuan_honor'=>'nullable|string|max:150',
            'tanggal_mulai_berlaku'=>'nullable|date',
            'tempat_penetapan'=>'required|string|max:150',
            'tanggal_penetapan'=>'required|date',
            'nama_kepala_bps'=>'required|string|max:180',
        ],['people.required'=>'SK tidak dapat disimpan tanpa petugas yang ditugaskan pada subkegiatan ini.','people.min'=>'Minimal satu petugas harus tersedia.']);
        DB::transaction(function() use($sk,$data,$kegiatan,$subKegiatan) {
            $sk->update([
                'nomor_sk'=>$data['nomor_sk'],
                'tahun_sk'=>$sk->tahun_anggaran,
                'tahun_anggaran'=>$sk->tahun_anggaran,
                'nama_kegiatan'=>$subKegiatan->nama_sub_kegiatan,
                'menimbang'=>$data['menimbang'],
                'nomor_dipa'=>$data['nomor_dipa'],
                'tahun_dipa'=>$data['tahun_dipa'],
                'tanggal_pengesahan_dipa'=>$data['tanggal_pengesahan_dipa'],
                'menetapkan'=>$data['menetapkan'],
                'diktum'=>array_values($data['diktum']),
                'pembiayaan'=>$data['pembiayaan']??null,
                'honor'=>$data['honor']??null,
                'satuan_honor'=>$data['satuan_honor']??null,
                'tanggal_mulai_berlaku'=>$data['tanggal_mulai_berlaku']??null,
                'tempat_penetapan'=>$data['tempat_penetapan'],
                'tanggal_penetapan'=>$data['tanggal_penetapan'],
                'nama_kepala_bps'=>$data['nama_kepala_bps'],
                'status'=>'diterbitkan',
                'lampiran_meta'=>array_merge($sk->lampiran_meta??[],['sub_kegiatan_id'=>$subKegiatan->id,'snapshot_dasar_hukum'=>$sk->dasar_hukum]),
            ]);
            DB::table('sk_dipa_settings')->updateOrInsert(
                ['tahun_anggaran'=>$sk->tahun_anggaran],
                ['nomor_dipa'=>$data['nomor_dipa'],'tanggal_pengesahan_dipa'=>$data['tanggal_pengesahan_dipa'],'updated_at'=>now(),'created_at'=>now()]
            );
            // Refresh lampiran from the latest assignments for this subactivity only.
            $sk->petugasLampiran()->delete();
            $this->syncAssignments($sk,$kegiatan,$subKegiatan);
        });
        return redirect()->route('admin.kegiatan.sk.index',$kegiatan)->with('status','SK subkegiatan berhasil diperbarui.');
    }

    public function pdf(Kegiatan $kegiatan, SubKegiatan $subKegiatan, SkPelaksanaan $sk)
    {
        $this->ensureOwned($kegiatan,$subKegiatan,$sk);
        abort_if($sk->petugasLampiran()->count()===0,422,'Lampiran petugas belum tersedia.');
        return app(SkPelaksanaanPdf::class)->stream($sk->load('petugasLampiran'));
    }

    private function ensureSubActivity(Kegiatan $k, SubKegiatan $s): void
    { abort_unless((int)$s->kegiatan_id===(int)$k->id,404); }
    private function ensureOwned(Kegiatan $k, SubKegiatan $s, SkPelaksanaan $sk): void
    { $this->ensureSubActivity($k,$s); abort_unless((int)$sk->kegiatan_id===(int)$k->id && (int)$sk->sub_kegiatan_id===(int)$s->id,404); }

    private function syncAssignments(SkPelaksanaan $sk,Kegiatan $k,SubKegiatan $s): void
    {
        $assignments=$s->penugasan()->with('petugas.user')->where('kegiatan_id',$k->id)->get();
        abort_if($assignments->isEmpty(),422,'Belum ada petugas yang ditugaskan pada subkegiatan ini.');
        $start=$s->tanggal_mulai ?: $k->tanggal_mulai;
        $end=$s->tanggal_selesai ?: $k->tanggal_selesai;
        $period=trim(($start?->translatedFormat('d F Y')??'').($end?' s.d. '.$end->translatedFormat('d F Y'):''));
        foreach($assignments as $i=>$a) {
            $p=$a->petugas; if(!$p) continue;
            $identity=$p->nip ?: 'Mitra';
            if($p->nip && ($p->golongan || $p->pangkat)) $identity.='/'.($p->golongan ?: $p->pangkat);
            $role=strtoupper((string)$a->role);
            $designation=(str_contains($role,'PML')||str_contains($role,'SUPERVIS'))?'Pemeriksa Lapangan':'Pendata Lapangan';
            $sk->petugasLampiran()->create([
                'petugas_id'=>$p->id,'nama'=>$p->nama_lengkap ?: $p->user?->name ?: 'Petugas',
                'jabatan'=>$a->role,'nip_golongan'=>$identity,'ditetapkan_sebagai'=>$designation,
                'periode_kegiatan'=>$period,'urutan'=>$i+1
            ]);
        }
        abort_if($sk->petugasLampiran()->count()===0,422,'Tidak ada petugas valid pada penugasan subkegiatan ini.');
    }
}
