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
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class PetugasImportController extends Controller
{
    public function create(PeriodeTahunan $periode, string $jenis)
    {
        abort_unless(in_array($jenis, ['mitra','organik'], true), 404);
        return view('super-admin.import.index', [
            'periode' => $periode, 'jenis' => $jenis,
            'defaultPasswordConfigured' => is_string(config('sipacak.petugas_default_password')) && strlen(config('sipacak.petugas_default_password')) >= 12,
            'existingCount' => $periode->petugas()->wherePivot('jenis_petugas', $jenis === 'mitra' ? 'mitra' : 'organik_bps')->count(),
        ]);
    }

    public function template(PeriodeTahunan $periode, string $jenis)
    {
        abort_unless(in_array($jenis, ['mitra','organik'], true), 404);
        $book = new Spreadsheet(); $sheet = $book->getActiveSheet();
        $sheet->fromArray($jenis === 'mitra' ? ['ID Sobat','Nama','Email'] : ['NIP','Nama','Email'], null, 'A1');
        $sheet->getStyle('A1:C1')->getFont()->setBold(true);
        $sheet->setTitle($jenis === 'mitra' ? 'Petugas Mitra' : 'Petugas Organik');
        foreach (['A','B','C'] as $col) $sheet->getColumnDimension($col)->setAutoSize(true);
        $tmp = tempnam(sys_get_temp_dir(), 'sipacak-template-');
        (new Xlsx($book))->save($tmp);
        return response()->download($tmp, 'template-petugas-'.$jenis.'-'.$periode->tahun.'.xlsx')->deleteFileAfterSend(true);
    }

    public function preview(Request $request, PeriodeTahunan $periode, string $jenis)
    {
        abort_unless(in_array($jenis, ['mitra','organik'], true), 404);
        $request->validate(['file'=>['required','file','mimes:xlsx,xls,csv','max:5120']]);
        $password = config('sipacak.petugas_default_password');
        if (!is_string($password) || strlen($password) < 12) throw ValidationException::withMessages(['file'=>'Atur SIPACAK_PETUGAS_DEFAULT_PASSWORD minimal 12 karakter.']);
        try {
            $rows = IOFactory::load($request->file('file')->getRealPath())->getSheet(0)->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['file' => 'File Excel tidak dapat dibaca. Simpan ulang sebagai .xlsx atau gunakan template yang disediakan, lalu coba lagi.']);
        }
        abort_if(count($rows) < 2, 422, 'File Excel tidak berisi data.');

        // Terima nama header dari template terbaru maupun file lama pengguna.
        // Contoh: Sobat_ID, ID Sobat, Nama Lengkap, dan Nama dianggap setara.
        $normalizeHeader = static function ($value): string {
            return preg_replace('/[^a-z0-9]/', '', Str::lower(trim((string) $value)));
        };
        $rawHeaders = array_map($normalizeHeader, array_shift($rows));
        $aliases = [
            'nama' => ['nama', 'namalengkap', 'namapetugas'],
            'email' => ['email', 'alamatemail', 'emailaktif'],
            'idsobat' => ['idsobat', 'sobatid', 'sobat', 'idsobatbps'],
            'nip' => ['nip', 'nomorindukpegawai'],
        ];
        $positions = [];
        foreach ($aliases as $canonical => $names) {
            foreach ($names as $alias) {
                $index = array_search($alias, $rawHeaders, true);
                if ($index !== false) { $positions[$canonical] = $index; break; }
            }
        }
        $idHeader = $jenis === 'mitra' ? 'idsobat' : 'nip';
        foreach (($jenis === 'mitra' ? ['nama', 'email'] : [$idHeader, 'nama', 'email']) as $header) {
            if (!array_key_exists($header, $positions)) {
                $expected = $jenis === 'mitra' ? 'ID Sobat, Nama, Email' : 'NIP, Nama, Email';
                return back()->withErrors(['file' => 'Kolom belum dikenali. Kolom yang diperlukan: '.$expected.'. Header lama seperti Sobat_ID dan Nama Lengkap juga didukung.']);
            }
        }
        $valid=[]; $issues=[]; $seen=[]; $seenIdentifiers=[];
        foreach ($rows as $i=>$row) {
            $line=$i+2; $id=trim((string)($row[$positions[$idHeader]]??'')); $name=trim((string)($row[$positions['nama']]??'')); $email=Str::lower(trim((string)($row[$positions['email']]??'')));
            if ($id==='' && $name==='' && $email==='') continue;
            $errors=[];
            if ($id==='' && $jenis==='organik') $errors[]='NIP wajib diisi.';
            if ($name==='') $errors[]='Nama wajib diisi.';
            if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Email wajib berformat valid.';
            if ($email!=='' && isset($seen[$email])) $errors[]='Email duplikat di dalam file.';
            if ($id!=='' && isset($seenIdentifiers[$id])) $errors[]='ID Sobat/NIP duplikat di dalam file.';
            if ($email!=='') $seen[$email]=true;
            if ($id!=='') $seenIdentifiers[$id]=true;
            $idColumn = $jenis === 'mitra' ? 'sobat_id' : 'nip';
            $identifierOwner = $id !== '' ? Petugas::where($idColumn, $id)->with('user')->first() : null;
            $match = $email ? User::whereRaw('LOWER(email)=?',[$email])->with('petugas')->first() : null;
            if ($identifierOwner && $match && $identifierOwner->user_id !== $match->id) $errors[]='ID Sobat/NIP sudah digunakan akun petugas lain.';
            if (!$match && $identifierOwner) $match = $identifierOwner->user;
            if ($match && $match->role!=='petugas') $errors[]='Email sudah digunakan akun non-petugas.';
            if ($match && !$match->petugas) $errors[]='Email sudah terdaftar tetapi belum memiliki profil petugas.';
            if ($errors) { $issues[]=['row'=>$line,'name'=>$name,'email'=>$email,'messages'=>$errors]; continue; }
            $valid[]=['row'=>$line,'identifier'=>$id,'name'=>$name,'email'=>$email,'jenis'=>$jenis==='mitra'?'mitra':'organik_bps'];
        }
        $key=Str::random(40);
        session(['petugas_import_preview'=>['periode_id'=>$periode->id,'jenis'=>$jenis,'rows'=>$valid,'issues'=>$issues,'key'=>$key]]);
        return view('super-admin.import.preview',compact('periode','jenis','valid','issues','key'));
    }

    public function confirm(Request $request, PeriodeTahunan $periode, string $jenis)
    {
        $request->validate(['import_key'=>['required','string']]);
        $preview=session('petugas_import_preview');
        abort_unless(is_array($preview) && $preview['periode_id']===$periode->id && $preview['jenis']===$jenis && hash_equals($preview['key'],$request->import_key),419);
        $password=config('sipacak.petugas_default_password'); $created=0; $updated=0; $skipped=[]; $credentials=[];
        foreach ($preview['rows'] as $row) {
            try {
                DB::transaction(function() use($row,$periode,$password,&$created,&$updated,&$credentials) {
                    $idColumn = $row['jenis'] === 'mitra' ? 'sobat_id' : 'nip';
                    $petugasByIdentifier = $row['identifier'] !== '' ? Petugas::where($idColumn, $row['identifier'])->first() : null;
                    $user=User::whereRaw('LOWER(email)=?',[$row['email']])->first() ?: ($petugasByIdentifier?->user);
                    if ($user && $user->email !== $row['email'] && User::whereRaw('LOWER(email)=?',[$row['email']])->where('id','!=',$user->id)->exists()) throw new \RuntimeException('Email telah digunakan akun lain.');
                    $isNewAccount = !$user;
                    if ($isNewAccount) {
                        $username=$this->uniqueUsername(Str::before($row['email'],'@'));
                        $user=User::create(['name'=>$row['name'],'username'=>$username,'email'=>$row['email'],'password'=>Hash::make($password),'role'=>'petugas','email_verified_at'=>now(),'onboarding_required'=>true,'must_change_password'=>true]);
                        $petugas=Petugas::create(['user_id'=>$user->id,'nama_lengkap'=>$row['name'],'sobat_id'=>$row['jenis']==='mitra' && $row['identifier']!==''?$row['identifier']:null,'nip'=>$row['jenis']==='organik_bps'?$row['identifier']:null,'jenis_petugas'=>$row['jenis'],'nomor_whatsapp'=>null]);
                        $created++;
                    } else {
                        $petugas=$user->petugas()->firstOrFail();
                        $petugas->update(['nama_lengkap'=>$row['name'],'jenis_petugas'=>$row['jenis'],'sobat_id'=>$row['jenis']==='mitra' && $row['identifier']!==''?$row['identifier']:$petugas->sobat_id,'nip'=>$row['jenis']==='organik_bps'?$row['identifier']:$petugas->nip]);
                        // Setiap import ulang yang memperbarui akun juga menyamakan password
                        // dengan password default periode/import dan mewajibkan penggantian saat login.
                        // Profil yang sudah lengkap tidak diminta mengisi biodata ulang.
                        $user->update([
                            'name' => $row['name'],
                            'email' => $row['email'],
                            'password' => Hash::make($password),
                            'onboarding_required' => true,
                            'must_change_password' => true,
                        ]);
                        $updated++;
                    }
                    $periode->petugas()->syncWithoutDetaching([$petugas->id=>['jenis_petugas'=>$row['jenis'],'identitas_import'=>$row['identifier'] !== '' ? $row['identifier'] : null]]);
                    $credentials[] = [
                        'name' => $row['name'],
                        'email' => $row['email'],
                        'username' => $user->username,
                        'account_status' => $isNewAccount ? 'Akun baru' : 'Akun diperbarui',
                        'password_status' => 'Password default diterapkan; wajib diganti saat login',
                    ];
                });
            } catch(Throwable $e) { report($e); $skipped[]='Baris '.$row['row'].' ('.$row['email'].'): tidak dapat diproses, periksa kemungkinan ID/email telah dipakai petugas lain.'; }
        }
        $invalid=count($preview['issues']); session()->forget('petugas_import_preview');
        return redirect()->route('super-admin.periode.show',$periode)
            ->with('status',"Import {$jenis} periode {$periode->tahun} selesai: {$created} akun baru, {$updated} akun diperbarui, {$invalid} baris tidak valid.")
            ->with('import_report',[
                'created'=>$created,
                'updated'=>$updated,
                'invalid'=>$invalid,
                'skipped'=>$skipped,
                'credentials'=>$credentials,
                // Password default berlaku untuk akun baru maupun akun yang diperbarui.
                'default_password'=>($created + $updated) > 0 ? $password : null,
            ]);
    }

    private function uniqueUsername(string $base): string
    {
        $base=Str::lower(preg_replace('/[^a-z0-9._-]/i','',$base)); $base=trim($base,'._-')?:'petugas'; $candidate=Str::limit($base,75,''); $n=1;
        while(User::where('username',$candidate)->exists()) { $tail=(string)$n++; $candidate=Str::limit($base,79-strlen($tail),'').$tail; }
        return $candidate;
    }
}
