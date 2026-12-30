<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Kegiatan,KegiatanRole,ActivityLog};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class KegiatanController extends Controller {
public function index()
{
    // Menghitung jumlah progress setiap kegiatan
    $progressByKegiatan = \App\Models\ProgressHarian::query()
        ->join('penugasan', 'penugasan.id', '=', 'progress_harian.penugasan_id')
        ->selectRaw('penugasan.kegiatan_id, COUNT(progress_harian.id) as total_progress')
        ->groupBy('penugasan.kegiatan_id')
        ->pluck('total_progress', 'kegiatan_id');

    // Menghitung jumlah progress Honor setiap kegiatan
    $progressHonorByKegiatan = \App\Models\ProgressHonor::query()
        ->join('penugasan', 'penugasan.id', '=', 'progress_honor.penugasan_id')
        ->selectRaw('penugasan.kegiatan_id, COUNT(progress_honor.id) as total_progress')
        ->groupBy('penugasan.kegiatan_id')
        ->pluck('total_progress', 'kegiatan_id');

    // Menghitung total translok setiap kegiatan
    $biayaByKegiatan = DB::table('data_excel_kwitansi')
        ->join(
            'administrasi_kwitansi',
            'administrasi_kwitansi.id',
            '=',
            'data_excel_kwitansi.administrasi_kwitansi_id'
        )
        ->selectRaw("
            administrasi_kwitansi.kegiatan_id,
            COALESCE(
                SUM(
                    CAST(
                        JSON_UNQUOTE(
                            JSON_EXTRACT(data_excel_kwitansi.data_administrasi, '$.jumlah_nominal')
                        ) AS UNSIGNED
                    )
                ),
                0
            ) AS total_biaya
        ")
        ->groupBy('administrasi_kwitansi.kegiatan_id')
        ->pluck('total_biaya', 'kegiatan_id');

    // Mengambil seluruh kegiatan
    $kegiatan = Kegiatan::withCount('penugasan')
        ->orderByDesc('created_at')
        ->get()
        ->each(function (Kegiatan $item) use ($progressByKegiatan,$progressHonorByKegiatan ,$biayaByKegiatan) {

            $item->progress_translok = (int) ($progressByKegiatan[$item->id] ?? 0);

            // Progress Honor
            $item->progress_honor = (int) ($progressHonorByKegiatan[$item->id] ?? 0);

            $item->total_biaya = (int) ($biayaByKegiatan[$item->id] ?? 0);

        });

    return view(
        'admin.kegiatan.index',
        \App\Http\Controllers\Admin\DashboardController::statistics() + [
            'kegiatanAktif' => $kegiatan->where('status', 'aktif')->values(),
            'kegiatanNonaktif' => $kegiatan->where('status', 'nonaktif')->values(),
            'tab' => request('tab') === 'nonaktif' ? 'nonaktif' : 'aktif'
        ]
    );
}
 public function create(){ return view('admin.kegiatan.form',['kegiatan'=>new Kegiatan]); }
 public function store(Request $r){
  $data=$this->validated($r);
  $honor=$data['honor']??null;
  unset($data['honor']);
  $item=DB::transaction(function()use($data,$honor,$r){
   $k=Kegiatan::create(collect($data)->except('roles')->all());
   foreach($data['roles'] as $role)$k->roles()->create(['role'=>$role]);
   if($honor!==null)$this->simpanHonor($k,$honor);
   ActivityLog::create(['user_id'=>$r->user()->id,'aksi'=>'create','entitas'=>'kegiatan','entitas_id'=>$k->id,'data_sesudah'=>$k->toArray(),'ip_address'=>$r->ip()]);
   return $k;
  });
  return redirect()->route('admin.kegiatan.show',$item)->with('status','Kegiatan berhasil dibuat.');
 }
 
public function show(Kegiatan $kegiatan)
{
    $kegiatan->load([
        'roles',
        'pengaturanHonor',
        'subKegiatan.pengaturanHonor',
        'penugasan.petugas.user',
        'penugasan.kecamatan',
        'penugasan.progress',
        'penugasan.wilayahScopes.desaKelurahan',
        'penugasan.wilayahScopes.sls',
        'penugasan.wilayahScopes.subSls',
    ]);

    // ==========================================
    // 1. TOTAL VOLUME PENUGASAN PER SUB KEGIATAN
    // ==========================================
    $volumeBySubKegiatan = DB::table('penugasan')
        ->where('kegiatan_id', $kegiatan->id)
        ->selectRaw('sub_kegiatan_id, COALESCE(SUM(volume), 0) AS total_volume')
        ->groupBy('sub_kegiatan_id')
        ->pluck('total_volume', 'sub_kegiatan_id');

    // ==========================================
    // 2. TOTAL TRANSlOK PER SUB KEGIATAN
    // ==========================================
    $translokBySubKegiatan = DB::table('data_excel_kwitansi')
        ->join(
            'administrasi_kwitansi',
            'administrasi_kwitansi.id',
            '=',
            'data_excel_kwitansi.administrasi_kwitansi_id'
        )
        ->where('administrasi_kwitansi.kegiatan_id', $kegiatan->id)
        ->selectRaw("
            administrasi_kwitansi.sub_kegiatan_id,
            COALESCE(
                SUM(
                    CAST(
                        JSON_UNQUOTE(
                            JSON_EXTRACT(
                                data_excel_kwitansi.data_administrasi,
                                '$.jumlah_nominal'
                            )
                        ) AS DECIMAL(15,2)
                    )
                ),
                0
            ) AS total_translok
        ")
        ->groupBy('administrasi_kwitansi.sub_kegiatan_id')
        ->pluck('total_translok', 'sub_kegiatan_id');

    // ==========================================
    // 3. HITUNG TOTAL BIAYA SETIAP SUB KEGIATAN
    // ==========================================
    $honorSelesaiBySubKegiatan = \Illuminate\Support\Facades\DB::table('progress_honor')
            ->join('penugasan', 'penugasan.id', '=', 'progress_honor.penugasan_id')
            ->where('penugasan.kegiatan_id', $kegiatan->id)
            ->groupBy('penugasan.sub_kegiatan_id')
            ->selectRaw('penugasan.sub_kegiatan_id, COALESCE(SUM(progress_honor.nominal), 0) AS total')
            ->pluck('total', 'sub_kegiatan_id');

        $kegiatan->subKegiatan->each(function ($sub) use (
            $honorSelesaiBySubKegiatan,
            $translokBySubKegiatan
        ) {
            $totalHonor = (float) ($honorSelesaiBySubKegiatan[$sub->id] ?? 0);
            $totalTranslok = (float) ($translokBySubKegiatan[$sub->id] ?? 0);

                if (in_array($sub->jenis_pengaturan, ['honor', 'honor-translok'], true)) {
                    $totalBiaya = $totalHonor;
                } elseif ($sub->jenis_pengaturan === 'translok') {
                    $totalBiaya = $totalTranslok;
                } elseif ($sub->jenis_pengaturan === 'honor-translok') {
                    $totalBiaya = $totalHonor + $totalTranslok;
                } else {
                    $totalBiaya = 0;
                }

                $sub->total_biaya = $totalBiaya;
            });

    // ==========================================
    // 4. STATISTIK KEGIATAN (TETAP SEPERTI SEMULA)
    // ==========================================
    $punyaProgress = $kegiatan->penugasan()
        ->whereHas('progress')
        ->exists();

    $totalProgress = \App\Models\ProgressHarian::whereHas(
        'penugasan',
        fn ($q) => $q->where('kegiatan_id', $kegiatan->id)
    )->count();
    // Cek apakah kegiatan memiliki Sub Kegiatan Honor
    $hasHonor = $kegiatan->subKegiatan->contains(
            fn ($sub) => in_array(
                $sub->jenis_pengaturan,
                ['honor', 'honor-translok'],
                true
            )
        );

    // Total seluruh progress honor
    $totalProgressHonor = \App\Models\ProgressHonor::whereHas(
        'penugasan',
        fn ($q) => $q->where('kegiatan_id', $kegiatan->id)
    )->count();

    // Jumlah petugas yang melaporkan progress honor hari ini
    $honorHariIni = \App\Models\ProgressHonor::whereHas(
        'penugasan',
        fn ($q) => $q->where('kegiatan_id', $kegiatan->id)
    )
        ->whereDate('tanggal', now()->toDateString())
        ->distinct('penugasan_id')
        ->count('penugasan_id');


    $perRole = $kegiatan->penugasan->groupBy('role')->map->count();

    $inputHariIni = \App\Models\ProgressHarian::whereHas(
        'penugasan',
        fn ($q) => $q->where('kegiatan_id', $kegiatan->id)
    )
        ->whereDate('tanggal', now()->toDateString())
        ->distinct('penugasan_id')
        ->count('penugasan_id');

    $totalLpd = \App\Models\Lpd::where('status_lpd', 'sudah_dibuat')
        ->whereHas(
            'penugasan',
            fn ($q) => $q->where('kegiatan_id', $kegiatan->id)
        )
        ->count();

    $totalKwitansi = \App\Models\Kwitansi::where('status_kwitansi', 'sudah_dibuat')
        ->whereHas(
            'penugasan',
            fn ($q) => $q->where('kegiatan_id', $kegiatan->id)
        )
        ->count();

    $totalBast = \App\Models\Bast::whereNotNull('file_pdf')
            ->whereHas('administrasi', fn ($q) => $q->where('kegiatan_id', $kegiatan->id)->whereNull('sub_kegiatan_id'))
            ->count();

    $durasi = max(
        1,
        $kegiatan->tanggal_mulai->diffInDays($kegiatan->tanggal_selesai) + 1
    );

    $berjalan = min(
        $durasi,
        max(
            0,
            $kegiatan->tanggal_mulai->diffInDays(now()->startOfDay(), false) + 1
        )
    );

    $persenWaktu = (int) round($berjalan / $durasi * 100);

    $sisaHari = max(
        0,
        (int) now()->startOfDay()->diffInDays($kegiatan->tanggal_selesai, false)
    );

    $honorAssignments = \App\Services\BastService::honorAssignments($kegiatan->id);
    $penugasanHonor = $honorAssignments->count();
    $petugasHonor = $honorAssignments->pluck('petugas_id')->unique()->count();

    return view('admin.kegiatan.show', compact(
        'kegiatan',
        'punyaProgress',
        'totalProgress',
        'totalProgressHonor',
        'honorHariIni',
        'hasHonor',
        'perRole',
        'inputHariIni',
        'totalLpd',
        'totalKwitansi',
        'durasi',
        'persenWaktu',
        'sisaHari',
        'totalBast',
        'penugasanHonor',
        'petugasHonor'
    ));
}
 public function edit(Kegiatan $kegiatan){ $kegiatan->load('roles','subKegiatan','pengaturanHonor'); return view('admin.kegiatan.form',compact('kegiatan')); }
 public function update(Request $r,Kegiatan $kegiatan){
  if ($kegiatan->penugasan()->whereHas('progress')->exists() && $r->input('jenis_data_wilayah') !== $kegiatan->jenis_data_wilayah) {
   return back()->withInput()->withErrors(['jenis_data_wilayah'=>'Jenis data wilayah tidak dapat diubah karena kegiatan sudah memiliki progress.']);
  }
  $currentMode=$kegiatan->mode_pengelolaan??($kegiatan->subKegiatan()->exists()?'sub':'langsung');
  $requestedMode=$r->input('mode_pengelolaan',$currentMode);
  if($requestedMode!==$currentMode&&($kegiatan->subKegiatan()->exists()||$kegiatan->penugasan()->exists())){
   return back()->withInput()->withErrors(['mode_pengelolaan'=>'Pola pengelolaan tidak dapat diubah setelah kegiatan memiliki sub kegiatan atau penugasan.']);
  }
  if (
   $requestedMode==='langsung' &&
   !$kegiatan->subKegiatan()->exists() &&
   $r->input('jenis_pengaturan') !== $kegiatan->jenis_pengaturan &&
   $kegiatan->penugasan()->whereNull('sub_kegiatan_id')->whereHas('progressHonor')->exists()
  ) {
   return back()->withInput()->withErrors(['jenis_pengaturan'=>'Jenis kegiatan tidak dapat diubah karena penugasan kegiatan utama sudah memiliki progress Honor.']);
  }
  $data=$this->validated($r,$kegiatan);
  $honor=$data['honor']??null;
  unset($data['honor']);
  DB::transaction(function()use($data,$honor,$kegiatan,$r){
   $before=$kegiatan->toArray();
   $data['has_sub_kegiatan']=$kegiatan->subKegiatan()->exists();
   $kegiatan->update(collect($data)->except('roles')->all());
   if($data['mode_pengelolaan']==='langsung'&&$data['has_sub_kegiatan']===false){
    if(in_array($kegiatan->jenis_pengaturan,['honor','honor-translok'],true)&&$honor!==null){
     $this->simpanHonor($kegiatan,$honor);
    }elseif($kegiatan->jenis_pengaturan==='translok'){
     $kegiatan->pengaturanHonor()->delete();
    }
   }
   $kegiatan->roles()->delete();
   foreach($data['roles'] as $role)$kegiatan->roles()->create(['role'=>$role]);
   ActivityLog::create(['user_id'=>$r->user()->id,'aksi'=>'update','entitas'=>'kegiatan','entitas_id'=>$kegiatan->id,'data_sebelum'=>$before,'data_sesudah'=>$kegiatan->fresh()->toArray(),'ip_address'=>$r->ip()]);
  });
  return redirect()->route('admin.kegiatan.show',$kegiatan)->with('status','Kegiatan berhasil diperbarui.');
 }
 public function destroy(Request $r,Kegiatan $kegiatan){
  if($kegiatan->status !== 'nonaktif'){
   return back()->withErrors(['kegiatan'=>'Kegiatan hanya dapat dihapus setelah statusnya diubah menjadi Nonaktif.']);
  }

  $namaKegiatan = $kegiatan->nama_kegiatan;
  $penugasanIds = $kegiatan->penugasan()->pluck('id');
  $progressIds = \App\Models\ProgressHarian::whereIn('penugasan_id', $penugasanIds)->pluck('id');
  $detailIds = \App\Models\DetailProgress::whereIn('progress_id', $progressIds)->pluck('id');

  // Kumpulkan file fisik yang terkait agar tidak meninggalkan berkas yatim di storage.
  $files = collect()
   ->merge(\App\Models\Dokumentasi::whereIn('detail_progress_id',
      \App\Models\DetailProgress::whereIn('progress_id', $progressIds)->select('id')
    )->pluck('file_path'))
   ->merge(\App\Models\Lpd::whereIn('penugasan_id', $penugasanIds)->pluck('file_pdf'))
   ->merge(\App\Models\Kwitansi::whereIn('penugasan_id', $penugasanIds)->pluck('file_pdf'))
   ->push($kegiatan->administrasiKwitansi?->file_excel_path)
   ->filter()
   ->unique()
   ->values()
   ->all();

  DB::transaction(function() use ($r, $kegiatan, $progressIds, $detailIds) {
   // Hapus relasi yang memakai restrictOnDelete sebelum parent kegiatan dihapus.
   if ($progressIds) {
    DB::table('progress_uraian')->whereIn('progress_id', $progressIds)->delete();
    DB::table('progress_permasalahan')->whereIn('progress_id', $progressIds)->delete();
   }
   if ($detailIds) {
    DB::table('detail_progress_uraian')->whereIn('detail_progress_id', $detailIds)->delete();
    DB::table('detail_progress_permasalahan')->whereIn('detail_progress_id', $detailIds)->delete();
   }

   ActivityLog::create([
    'user_id'=>$r->user()->id,
    'aksi'=>'delete',
    'entitas'=>'kegiatan',
    'entitas_id'=>$kegiatan->id,
    'data_sebelum'=>$kegiatan->toArray(),
    'ip_address'=>$r->ip()
   ]);

   // Relasi penugasan, progress, dokumen, dan administrasi mengikuti cascade FK.
   $kegiatan->delete();
  });

  if ($files) {
   \Illuminate\Support\Facades\Storage::disk('local')->delete($files);
  }

  return redirect()->route('admin.kegiatan.index')->with('status','Kegiatan "'.$namaKegiatan.'" beserta seluruh data terkait berhasil dihapus.');
 }
 private function validated(Request $r, ?Kegiatan $kegiatan=null):array
 {
  $hasSubKegiatan=$kegiatan?->subKegiatan()->exists()??false;
  $modePengelolaan=$r->input('mode_pengelolaan',$kegiatan?->mode_pengelolaan??($hasSubKegiatan?'sub':'langsung'));
  $rules=[
   'nama_kegiatan'=>'required|string|max:150',
   'nomor_kegiatan'=>[Rule::requiredIf(fn () => in_array($r->input('tujuan_akhir'), ['kwitansi','keduanya'], true)), 'nullable', 'string', 'max:150'],
   'tanggal_mulai'=>'required|date',
   'tanggal_selesai'=>'required|date|after_or_equal:tanggal_mulai',
   'status'=>['required',Rule::in(['aktif','nonaktif'])],
   'deskripsi'=>'nullable|string|max:5000',
   'tujuan_akhir'=>['required',Rule::in(['lpd','kwitansi','keduanya'])],
   'jenis_data_wilayah'=>['required',Rule::in(['sls','blok_sensus'])],
   'mode_pengelolaan'=>['required',Rule::in(['langsung','sub'])],
   'roles'=>'required|array|min:1',
   'roles.*'=>[Rule::in(['PPL','PML','Supervisor'])],
  ];

  if($modePengelolaan==='langsung'){
   if($hasSubKegiatan){
    throw \Illuminate\Validation\ValidationException::withMessages([
     'mode_pengelolaan'=>'Kegiatan yang sudah memiliki Sub Kegiatan harus tetap menggunakan pola Sub Kegiatan.',
    ]);
   }
   $rules += [
    'jenis_pengaturan'=>['required',Rule::in(['honor','translok','honor-translok'])],
    'honor'=>['required_if:jenis_pengaturan,honor,honor-translok','nullable','array'],
    'honor.tanggal_mulai'=>['required_if:jenis_pengaturan,honor,honor-translok','nullable','date'],
    'honor.tanggal_selesai'=>['required_if:jenis_pengaturan,honor,honor-translok','nullable','date','after_or_equal:honor.tanggal_mulai'],
    'honor.bulan_bayar'=>['required_if:jenis_pengaturan,honor,honor-translok','nullable','date_format:Y-m'],
    'honor.satuan'=>['required_if:jenis_pengaturan,honor,honor-translok','nullable','string','max:100'],
    'honor.harga_satuan'=>['required_if:jenis_pengaturan,honor,honor-translok','nullable','numeric','min:0'],
   ];
  }

  $data=$r->validate($rules,[],[
   'nomor_kegiatan'=>'Akun POK',
   'jenis_pengaturan'=>'Jenis Kegiatan',
   'honor.bulan_bayar'=>'Bulan dan Tahun Bayar',
  ]);
  if(
   $modePengelolaan==='langsung' &&
   in_array($data['jenis_pengaturan'],['honor','honor-translok'],true) &&
   ($data['honor']['bulan_bayar'] < substr($data['honor']['tanggal_mulai'],0,7) ||
    $data['honor']['bulan_bayar'] > substr($data['honor']['tanggal_selesai'],0,7))
  ){
   throw \Illuminate\Validation\ValidationException::withMessages([
    'honor.bulan_bayar'=>'Bulan dan Tahun Bayar harus berada dalam periode Honor.',
   ]);
  }
  $data['has_sub_kegiatan']=$hasSubKegiatan;
  if($modePengelolaan==='sub')unset($data['jenis_pengaturan'],$data['honor']);
  return $data;
 }

 private function simpanHonor(Kegiatan $kegiatan,array $honor):void
 {
  $kegiatan->pengaturanHonor()->updateOrCreate(
   ['kegiatan_id'=>$kegiatan->id],
   [
    'is_aktif'=>true,
    'honor_tanggal_mulai'=>$honor['tanggal_mulai'],
    'honor_tanggal_selesai'=>$honor['tanggal_selesai'],
    'bulan_bayar'=>$honor['bulan_bayar'],
    'satuan'=>$honor['satuan'],
    'harga_satuan'=>$honor['harga_satuan'],
   ]
  );
 }
}