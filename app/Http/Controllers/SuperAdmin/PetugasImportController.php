<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeTahunan;
use App\Models\Petugas;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class PetugasImportController extends Controller
{
    private const GRADES = [
        'II/a'=>'Pengatur Muda','II/b'=>'Pengatur Muda Tingkat I','II/c'=>'Pengatur','II/d'=>'Pengatur Tingkat I',
        'III/a'=>'Penata Muda','III/b'=>'Penata Muda Tingkat I','III/c'=>'Penata','III/d'=>'Penata Tingkat I',
        'IV/a'=>'Pembina','IV/b'=>'Pembina Tingkat I','IV/c'=>'Pembina Utama Muda','IV/d'=>'Pembina Utama Madya',
    ];

    public function create(PeriodeTahunan $periode, string $jenis)
    {
        abort_unless(in_array($jenis, ['mitra','organik'], true), 404);
        return view('super-admin.import.index', [
            'periode'=>$periode,'jenis'=>$jenis,
            'defaultPasswordConfigured'=>is_string(config('sipacak.petugas_default_password')) && strlen(config('sipacak.petugas_default_password'))>=12,
            'existingCount'=>$periode->petugas()->wherePivot('jenis_petugas',$jenis==='mitra'?'mitra':'organik_bps')->count(),
        ]);
    }

    public function preview(Request $request, PeriodeTahunan $periode, string $jenis)
    {
        abort_unless(in_array($jenis,['mitra','organik'],true),404);
        $request->validate(['file'=>['required','file','mimes:xlsx,xls,csv','max:5120']]);
        $password=config('sipacak.petugas_default_password');
        if (!is_string($password)||strlen($password)<12) throw ValidationException::withMessages(['file'=>'Atur SIPACAK_PETUGAS_DEFAULT_PASSWORD minimal 12 karakter di .env.']);
        try { $rows=IOFactory::load($request->file('file')->getRealPath())->getSheet(0)->toArray(null,true,true,false); }
        catch(Throwable $e) { report($e); return back()->withErrors(['file'=>'File Excel tidak dapat dibaca. Pastikan format .xlsx, .xls, atau .csv.']); }
        if(count($rows)<2) return back()->withErrors(['file'=>'File tidak memiliki baris data.']);
        $norm=fn($v)=>preg_replace('/[^a-z0-9]/','',Str::lower(trim(str_replace("\xef\xbb\xbf", '', (string)$v))));
        $headers=array_map($norm,array_shift($rows));
        $aliases=$jenis==='mitra'
            ? ['name'=>['nama','namalengkap','namapetugas'],'email'=>['email','alamatemail','emailaktif'],'sobat_id'=>['idsobat','sobatid','idsobatbps']]
            : ['nip'=>['nip','nomorindukpegawai'],'name'=>['nama','namalengkap','namapegawai']];
        $pos=[];
        foreach($aliases as $key=>$list) foreach($list as $alias){$idx=array_search($alias,$headers,true);if($idx!==false){$pos[$key]=$idx;break;}}
        foreach(($jenis==='mitra'?['name','email']:['nip','name']) as $key) if(!isset($pos[$key])) return back()->withErrors(['file'=>'Header wajib tidak ditemukan: '.($key==='name'?'Nama Lengkap/Nama':strtoupper($key)).'. Header boleh berada pada urutan kolom mana saja.']);
        $valid=[];$issues=[];$seen=[];$previewUsed=[];
        foreach($rows as $i=>$row){
            $name=trim((string)($row[$pos['name']]??''));$nip=$jenis==='organik'?preg_replace('/\s+/','',trim((string)($row[$pos['nip']]??''))):'';
            $email=$jenis==='mitra'?Str::lower(trim((string)($row[$pos['email']]??''))):'';
            $sobatId=$jenis==='mitra' && isset($pos['sobat_id']) ? trim((string)($row[$pos['sobat_id']]??'')) : '';
            if($name===''&&$nip===''&&$email===''&&$sobatId==='') continue;
            $errors=[];
            if($name==='')$errors[]='Nama wajib diisi.';
            if($jenis==='mitra'&&!filter_var($email,FILTER_VALIDATE_EMAIL))$errors[]='Email wajib berformat valid.';
            if($jenis==='organik'&&$nip==='')$errors[]='NIP wajib diisi.';
            $key=$jenis==='mitra'?$email:$nip;
            if($key!==''&&isset($seen[$key]))$errors[]=$jenis==='mitra'?'Email duplikat dalam file.':'NIP duplikat dalam file.';
            if($key!=='')$seen[$key]=true;
            $existing=$jenis==='mitra'
                ? User::whereRaw('LOWER(email)=?',[$email])->with('petugas')->first()
                : Petugas::where('nip',$nip)->with('user')->first()?->user;
            if($jenis==='organik'&&Petugas::where('nip',$nip)->exists())$existing=Petugas::where('nip',$nip)->with('user')->first()?->user;
            if($existing&&$existing->role!=='petugas')$errors[]=$jenis==='mitra'?'Email telah digunakan akun non-petugas.':'NIP terhubung ke akun non-petugas.';
            $usernameBase=$jenis==='mitra'?Str::before($email,'@'):Str::slug(trim(Str::before($name, ',')),'');
            $username=$existing?->username ?: $this->uniquePreviewUsername($usernameBase,$previewUsed);
            if($username!=='')$previewUsed[$username]=true;
            $valid[]=['row'=>$i+2,'name'=>$name,'email'=>$email,'nip'=>$nip,'sobat_id'=>$sobatId,'username'=>$username,'pangkat'=>'','golongan'=>'','existing_user_id'=>$existing?->id];
            if($errors){$issues[]=['row'=>$i+2,'name'=>$name,'email'=>$email,'nip'=>$nip,'messages'=>$errors];array_pop($valid);}
        }
        $key=Str::random(40);
        session(['petugas_import_preview'=>['periode_id'=>$periode->id,'jenis'=>$jenis,'rows'=>$valid,'issues'=>$issues,'key'=>$key]]);
        $grades=self::GRADES;
        return view('super-admin.import.preview',compact('periode','jenis','valid','issues','key','grades'));
    }

    public function confirm(Request $request, PeriodeTahunan $periode, string $jenis)
    {
        $request->validate(['import_key'=>'required|string','rows'=>'nullable|array']);
        $preview=session('petugas_import_preview');
        abort_unless(is_array($preview)&&$preview['periode_id']===$periode->id&&$preview['jenis']===$jenis&&hash_equals($preview['key'],$request->import_key),419);
        $password=config('sipacak.petugas_default_password');$created=0;$updated=0;$skipped=[];$credentials=[];
        foreach($preview['rows'] as $i=>$row){
            $grade=$request->input("rows.$i.golongan");
            if($jenis==='organik'&&!isset(self::GRADES[$grade])){$skipped[]='Baris '.$row['row'].': pangkat dan golongan wajib dipilih.';continue;}
            try{
                DB::transaction(function() use ($row, $periode, $jenis, $password, $grade, &$created, &$updated, &$credentials) {
                    if ($jenis === 'mitra') {
                        $user = User::whereRaw('LOWER(email)=?', [$row['email']])->with('petugas')->first();
                        $email = $row['email'];
                        $usernameBase = Str::before($email, '@');
                    } else {
                        $existingPetugas = Petugas::where('nip', $row['nip'])->with('user')->first();
                        $user = $existingPetugas?->user;
                        $email = $user?->email ?: ('organik.' . $row['nip'] . '@sipacak.local');
                        $usernameBase = Str::slug(trim(Str::before($row['name'], ',')), '');
                    }

                    $isNew = !$user;
                    if ($isNew) {
                        $user = User::create([
                            'name' => $row['name'], 'username' => $this->uniqueUsername($usernameBase),
                            'email' => $email, 'password' => Hash::make($password), 'role' => 'petugas',
                            'email_verified_at' => now(), 'onboarding_required' => true, 'must_change_password' => true,
                        ]);
                    } else {
                        if ($user->role !== 'petugas') throw new \RuntimeException('Email/NIP terhubung ke akun non-petugas.');
                        $user->update(['name' => $row['name']]);
                    }

                    $petugas = $user->petugas()->first();
                    if (!$petugas) {
                        $petugas = Petugas::create(['user_id' => $user->id, 'nama_lengkap' => $row['name']]);
                    }
                    $petugasValues = [
                        'nama_lengkap' => $row['name'],
                        'jenis_petugas' => $jenis === 'mitra' ? 'mitra' : 'organik_bps',
                    ];
                    if ($jenis === 'mitra') {
                        $petugasValues['sobat_id'] = $row['sobat_id'] ?: $petugas->sobat_id;
                    } else {
                        $petugasValues['nip'] = $row['nip'];
                        $petugasValues['pangkat'] = self::GRADES[$grade];
                        $petugasValues['golongan'] = $grade;
                    }
                    $petugas->update($petugasValues);
                    $periode->petugas()->syncWithoutDetaching([$petugas->id => [
                        'jenis_petugas' => $jenis === 'mitra' ? 'mitra' : 'organik_bps',
                        'identitas_import' => $jenis === 'organik' ? $row['nip'] : ($row['sobat_id'] ?: null),
                    ]]);
                    if ($isNew) $created++; else $updated++;
                    $credentials[] = ['name' => $row['name'], 'email' => $user->email, 'username' => $user->username, 'account_status' => $isNew ? 'Akun baru' : 'Diperbarui'];
                });
            }catch(Throwable $e){report($e);$reason=Str::limit(preg_replace('/\s+/', ' ', $e->getMessage()), 180);$skipped[]='Baris '.$row['row'].': gagal diproses. '.$reason;}
        }
        $invalid=count($preview['issues']);session()->forget('petugas_import_preview');
        return redirect()->route('super-admin.periode.show',$periode)->with('status',"Import selesai: {$created} akun baru, {$updated} akun diperbarui, {$invalid} baris tidak valid.")->with('import_report',['created'=>$created,'updated'=>$updated,'invalid'=>$invalid,'skipped'=>$skipped,'credentials'=>$credentials,'default_password'=>($created+$updated)>0?$password:null]);
    }

    private function previewUsername(string $base):string{return Str::limit(trim(Str::lower(preg_replace('/[^a-z0-9._-]/i','',$base)),'._-')?:'petugas',75,'');}
    private function uniquePreviewUsername(string $base,array $used):string{$base=$this->previewUsername($base);$candidate=$base;$n=1;while(isset($used[$candidate])||User::where('username',$candidate)->exists()){$tail=(string)$n++;$candidate=Str::limit($base,79-strlen($tail),'').$tail;}return $candidate;}
    private function recordChanges(Petugas $petugas,array $values,User $user):void{
        $before=['nama_lengkap'=>$petugas->nama_lengkap,'nip'=>$petugas->nip,'pangkat'=>$petugas->pangkat,'golongan'=>$petugas->golongan,'email'=>$user->email,'username'=>$user->username];
        $after=['nama_lengkap'=>$values['nama_lengkap']??$petugas->nama_lengkap,'nip'=>$values['nip']??$petugas->nip,'pangkat'=>$values['pangkat']??$petugas->pangkat,'golongan'=>$values['golongan']??$petugas->golongan,'email'=>$user->email,'username'=>$user->username];
        foreach($after as $field=>$value)if((string)($before[$field]??'')!==(string)($value??''))\App\Models\PegawaiDataHistory::create(['petugas_id'=>$petugas->id,'nama_pegawai'=>$after['nama_lengkap'],'field'=>$field,'nilai_sebelum'=>$before[$field]??null,'nilai_sesudah'=>$value??null,'changed_by'=>auth()->id()]);
    }
    private function uniqueUsername(string $base):string{$base=$this->previewUsername($base);$candidate=$base;$n=1;while(User::where('username',$candidate)->exists()){$tail=(string)$n++;$candidate=Str::limit($base,79-strlen($tail),'').$tail;}return $candidate;}
}
