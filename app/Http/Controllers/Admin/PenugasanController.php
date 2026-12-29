<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Kegiatan,Petugas,Kecamatan,Penugasan,ActivityLog,MasterDesaKelurahan,MasterSls,MasterSubSls,PenugasanWilayah};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class PenugasanController extends Controller {
 public function create(Kegiatan $kegiatan){
  $subId=request('sub_kegiatan_id');
  if($subId){$sub=$kegiatan->subKegiatan()->findOrFail($subId);view()->share('subKegiatan',$sub);}
  $kegiatan->load('roles');
  $mode = $kegiatan->jenis_data_wilayah ?? 'sls';
  // Pulihkan pilihan dari database untuk konteks kegiatan/sub-kegiatan yang sedang dibuka.
  $existingAssignments = Penugasan::with(['wilayahScopes.desaKelurahan', 'wilayahScopes.sls', 'wilayahScopes.subSls'])
   ->where('kegiatan_id', $kegiatan->id)->where('sub_kegiatan_id', $subId)->get()
   ->groupBy('petugas_id')->map(function ($assignments) use ($mode) {
    $assignment = $assignments->first();
    $tokens = $assignment->wilayahScopes->map(function ($scope) use ($mode) {
     if ($mode === 'blok_sensus' && $scope->blok_sensus !== null) {
      $json = json_encode(['desa' => $scope->desaKelurahan?->nama_wilayah ?? '', 'blok_sensus' => $scope->blok_sensus], JSON_UNESCAPED_UNICODE);
      return 'bs-' . rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
     }
     if ($scope->sub_sls_id) return 'sub-' . $scope->sub_sls_id;
     return $scope->sls_id ? 'sls-' . $scope->sls_id : null;
    })->filter()->values();
    return [
      'role' => $assignment->role,
      'volume' => $assignment->volume,
      'kecamatan_id' => $assignment->kecamatan_id,
      'desa_kelurahan_id' => $assignment->wilayahScopes->first()?->desa_kelurahan_id,
      'wilayah_id' => $tokens
  ];
  });
  $petugas=Petugas::with('user')->whereHas('user',fn($q)=>$q->where('role','petugas'))->orderBy('nama_lengkap')->get();
  $kecamatan=Kecamatan::orderBy('nama_kecamatan')->get();
  $wilayahMaster=MasterDesaKelurahan::with(['kecamatan', 'sls.subSls'])->orderBy('nama_wilayah')->get();
  $wilayahJson=$wilayahMaster->map(function($desa) use ($mode) {
   $items = $mode === 'blok_sensus'
    ? $this->blockOptionsForVillage($desa)
    : $desa->sls->flatMap(function($sls){
      $items=[['value'=>'sls-'.$sls->id,'label'=>'SLS '.$sls->nmsls]];
      foreach($sls->subSls as $sub){$items[]=['value'=>'sub-'.$sub->id,'label'=>'Sub-SLS '.$sub->nmsubsls.' (SLS '.$sls->nmsls.')'];}
      return $items;
     })->values();
   return ['id'=>$desa->id,'kecamatan_id'=>$desa->kecamatan_id,'label'=>ucfirst($desa->jenis_wilayah).' '.$desa->nama_wilayah,'items'=>$items];
  })->values();
  return view('admin.penugasan.create',compact('kegiatan','petugas','kecamatan','wilayahJson','mode','existingAssignments'));
 }
 public function store(Request $r,Kegiatan $kegiatan){
  $subId=$r->input('sub_kegiatan_id');
    $subKegiatan=$subId?$kegiatan->subKegiatan()->findOrFail($subId):null;
    $jenisPengaturan = $subKegiatan?->jenis_pengaturan
        ?? $kegiatan->jenis_pengaturan
        ?? 'honor-translok';
    $hasHonor = in_array($jenisPengaturan, ['honor', 'honor-translok'], true);
  $roles=$kegiatan->roles->pluck('role')->all();
  $mode=$kegiatan->jenis_data_wilayah ?? 'sls';
  $incoming=$r->input('staff_assignments',[]);
  foreach($incoming as $key=>$row){if(isset($row['wilayah_id'])&&!is_array($row['wilayah_id']))$incoming[$key]['wilayah_id']=[$row['wilayah_id']];}
  $r->merge(['staff_assignments'=>$incoming]);
  $areaLabel=$mode==='blok_sensus'?'Blok Sensus':'SLS/Sub-SLS';
  $data=$r->validate([
   'staff_assignments'=>'required|array|min:1',
   'staff_assignments.*.petugas_id'=>'required|distinct|exists:petugas,id',
   'staff_assignments.*.kecamatan_id'=>'required|exists:kecamatan,id',
   'staff_assignments.*.role'=>['required',Rule::in($roles)],
   'staff_assignments.*.volume' => $hasHonor ? 'required|integer|min:1' : 'nullable|integer|min:0',
   'staff_assignments.*.wilayah_id'=>'required|array|min:1',
   'staff_assignments.*.wilayah_id.*'=>'required|string|max:500',
  ],[
   'staff_assignments.required'=>'Pilih minimal satu petugas untuk ditugaskan.',
   'staff_assignments.*.kecamatan_id.required'=>'Pilih kecamatan untuk setiap petugas yang dicentang.',
   'staff_assignments.*.role.required'=>'Pilih role untuk setiap petugas yang dicentang.',
   'staff_assignments.*.wilayah_id.required'=>"Pilih minimal satu {$areaLabel} untuk setiap petugas yang dicentang.",
   'staff_assignments.*.wilayah_id.min'=>"Pilih minimal satu {$areaLabel} untuk setiap petugas yang dicentang.",
  ]);
  $created=0;$duplicates=0;
    DB::transaction(function()use($data,$kegiatan,$r,$subId,$mode,$hasHonor,&$created,&$duplicates){
   foreach($data['staff_assignments'] as $row){
    $scopeRows=[];
    foreach(array_unique($row['wilayah_id']) as $token){
     if($mode==='sls'){
      if(!preg_match('/^(sls|sub)-(\d+)$/',$token,$m)) throw \Illuminate\Validation\ValidationException::withMessages(['staff_assignments'=>'Pilihan SLS/Sub-SLS tidak valid.']);
      if($m[1]==='sls'){
       $sls=MasterSls::with('desaKelurahan')->findOrFail((int)$m[2]);
       abort_unless((int)$sls->desaKelurahan->kecamatan_id===(int)$row['kecamatan_id'],422);
       $scopeRows[]=['desa_kelurahan_id'=>$sls->desa_kelurahan_id,'sls_id'=>$sls->id,'sub_sls_id'=>null,'blok_sensus'=>null];
      }else{
       $sub=MasterSubSls::with('sls.desaKelurahan')->findOrFail((int)$m[2]);
       abort_unless((int)$sub->sls->desaKelurahan->kecamatan_id===(int)$row['kecamatan_id'],422);
       $scopeRows[]=['desa_kelurahan_id'=>$sub->sls->desa_kelurahan_id,'sls_id'=>$sub->sls_id,'sub_sls_id'=>$sub->id,'blok_sensus'=>null];
      }
     }else{
      if(!str_starts_with($token,'bs-')) throw \Illuminate\Validation\ValidationException::withMessages(['staff_assignments'=>'Pilihan Blok Sensus tidak valid.']);
      $encoded=strtr(substr($token,3),'-_','+/');
      $encoded.=str_repeat('=',(4-strlen($encoded)%4)%4);
      $payload=base64_decode($encoded,true);
      $decoded=$payload!==false?json_decode($payload,true):null;
      $sourceVillage=trim((string)($decoded['desa']??''));
      $block=trim((string)($decoded['blok_sensus']??''));
      if(!$sourceVillage||!$block) throw \Illuminate\Validation\ValidationException::withMessages(['staff_assignments'=>'Pilihan Blok Sensus tidak valid.']);
      $kecamatan=Kecamatan::findOrFail($row['kecamatan_id']);
      $exists=collect($this->blockSensusRows($kecamatan->nama_kecamatan))->contains(fn($item)=>$this->normalizeName($item['desa'])===$this->normalizeName($sourceVillage)&&$this->normalizeName($item['blok_sensus'])===$this->normalizeName($block));
      if(!$exists) throw \Illuminate\Validation\ValidationException::withMessages(['staff_assignments'=>'Blok Sensus tidak tersedia pada kecamatan/desa yang dipilih.']);
      $aliases=$this->villageAliases();
      $canonical=$aliases[mb_strtoupper($sourceVillage)]??$sourceVillage;
      $village=MasterDesaKelurahan::where('kecamatan_id',$row['kecamatan_id'])->get()->first(fn($item)=>$this->normalizeName($item->nama_wilayah)===$this->normalizeName($canonical));
      if(!$village) $village=MasterDesaKelurahan::create(['kecamatan_id'=>$row['kecamatan_id'],'nama_wilayah'=>$canonical,'jenis_wilayah'=>'desa']);
      $scopeRows[]=['desa_kelurahan_id'=>$village->id,'sls_id'=>null,'sub_sls_id'=>null,'blok_sensus'=>$block];
     }
    }
    $assignment = Penugasan::firstOrCreate(
        [
            'kegiatan_id' => $kegiatan->id,
            'sub_kegiatan_id' => $subId,
            'petugas_id' => $row['petugas_id'],
            'kecamatan_id' => $row['kecamatan_id']
        ],
        [
            'role' => $row['role'],
            'volume' => $hasHonor ? $row['volume'] : 0,
        ]
    );
    if($assignment->wasRecentlyCreated){$created++;ActivityLog::create(['user_id'=>$r->user()->id,'aksi'=>'assign','entitas'=>'penugasan','entitas_id'=>$assignment->id,'data_sesudah'=>$assignment->toArray(),'ip_address'=>$r->ip()]);}
    else {
        $duplicates++;

        $assignment->update(
            ['role' => $row['role']] + ($hasHonor ? ['volume' => $row['volume']] : [])
        );
    }
    // Sinkronkan hanya scope assignment yang sedang diedit; assignment lain tetap utuh.
    $keptScopeIds=[];
    foreach($scopeRows as $scope){
     $saved=PenugasanWilayah::firstOrCreate(['penugasan_id'=>$assignment->id]+$scope);
     $keptScopeIds[]=$saved->id;
    }
    $staleScopes=$assignment->wilayahScopes();
    if($keptScopeIds) $staleScopes->whereNotIn('id',$keptScopeIds)->delete();
    else $staleScopes->delete();
   }
  });
  return $subId ? redirect()->route('admin.kegiatan.sub-kegiatan.show',[$kegiatan,$subId])->with('status',"{$created} penugasan ditambahkan; {$duplicates} penugasan yang sudah ada diperbarui/dilewati.") : redirect()->route('admin.kegiatan.show',$kegiatan)->with('status',"{$created} penugasan ditambahkan; {$duplicates} penugasan yang sudah ada diperbarui/dilewati.");
 }
 public function edit(Penugasan $penugasan){
  $penugasan->load(['kegiatan.roles','petugas.user']);
  $kegiatan=$penugasan->kegiatan;
  $petugas=Petugas::with('user')->whereHas('user',fn($q)=>$q->where('role','petugas'))->orderBy('nama_lengkap')->get();
  $kecamatan=Kecamatan::orderBy('nama_kecamatan')->get();
  $punyaProgress=$penugasan->progress()->exists();
  return view('admin.penugasan.edit',compact('penugasan','kegiatan','petugas','kecamatan','punyaProgress'));
 }
 public function update(Request $r,Penugasan $penugasan){
  $kegiatan=$penugasan->kegiatan()->with('roles')->first();
  $punyaProgress=$penugasan->progress()->exists();
  $data=$r->validate([
   'petugas_id'=>[$punyaProgress?'nullable':'required','exists:petugas,id'],
   'kecamatan_id'=>[$punyaProgress?'nullable':'required','exists:kecamatan,id'],
   'role'=>['required',Rule::in($kegiatan->roles->pluck('role')->all())],
   'status_penugasan'=>['required',Rule::in(['aktif','nonaktif'])],
  ]);
  // Petugas dan kecamatan dikunci setelah ada progress agar data laporan tidak berpindah pemilik/wilayah.
  if($punyaProgress){unset($data['petugas_id'],$data['kecamatan_id']);}
  $petugasId=$data['petugas_id']??$penugasan->petugas_id;
  $kecamatanId=$data['kecamatan_id']??$penugasan->kecamatan_id;
  $bentrok=Penugasan::where(['kegiatan_id'=>$kegiatan->id,'sub_kegiatan_id'=>$penugasan->sub_kegiatan_id,'petugas_id'=>$petugasId,'kecamatan_id'=>$kecamatanId])->where('id','!=',$penugasan->id)->exists();
  if($bentrok){return back()->withInput()->withErrors(['petugas_id'=>'Petugas tersebut sudah ditugaskan di kecamatan ini pada kegiatan yang sama.']);}
  $before=$penugasan->toArray();
  $penugasan->update($data);
  ActivityLog::create(['user_id'=>$r->user()->id,'aksi'=>'update','entitas'=>'penugasan','entitas_id'=>$penugasan->id,'data_sebelum'=>$before,'data_sesudah'=>$penugasan->fresh()->toArray(),'ip_address'=>$r->ip()]);
  return $penugasan->sub_kegiatan_id
   ? redirect()->route('admin.kegiatan.sub-kegiatan.show', [$kegiatan, $penugasan->sub_kegiatan_id])->with('status','Penugasan berhasil diperbarui.')
   : redirect()->route('admin.kegiatan.show',$kegiatan)->with('status','Penugasan berhasil diperbarui.');
 }
 public function destroy(Request $r,Penugasan $penugasan){
  if($penugasan->progress()->exists()){
   return back()->withErrors(['penugasan'=>'Petugas tidak dapat dihapus dari kegiatan ini karena sudah memiliki riwayat progress. Ubah status penugasannya menjadi Nonaktif agar seluruh laporan tetap tersimpan.']);
  }
  $penugasan->delete();
  return back()->with('status','Penugasan petugas berhasil dihapus.');
 }

 private function blockOptionsForVillage(MasterDesaKelurahan $desa)
 {
  $rows=$this->blockSensusRows($desa->kecamatan?->nama_kecamatan ?? Kecamatan::find($desa->kecamatan_id)?->nama_kecamatan ?? '');
  $aliases=$this->villageAliases();
  return collect($rows)->filter(function($row)use($desa,$aliases){
   $canonical=$aliases[mb_strtoupper(trim($row['desa']))]??$row['desa'];
   return $this->normalizeName($canonical)===$this->normalizeName($desa->nama_wilayah);
  })->map(function($row){
   $json=json_encode(['desa'=>$row['desa'],'blok_sensus'=>$row['blok_sensus']],JSON_UNESCAPED_UNICODE);
   $token='bs-'.rtrim(strtr(base64_encode($json),'+/','-_'),'=');
   return ['value'=>$token,'label'=>'BS '.$row['blok_sensus']];
  })->unique('value')->values();
 }
 private function blockSensusRows(string $kecamatan): array
 {
  $path=database_path('data/blok_sensus_ogan_ilir.json');
  if(!is_file($path)) return [];
  $rows=json_decode(file_get_contents($path),true) ?: [];
  return array_values(array_filter($rows,fn($row)=>$this->normalizeName($row['kecamatan']??'')===$this->normalizeName($kecamatan)));
 }
 private function normalizeName(string $value): string { return preg_replace('/[^A-Z0-9]/','',mb_strtoupper(trim($value))); }
 private function villageAliases(): array
 {
  return ['PULAU KABAL'=>'Pulau Kabai','SUAK BATOK'=>'Soak Batok','SERIBANDING'=>'Sribanding','JAGALANA'=>'Jagalano'];
 }
}