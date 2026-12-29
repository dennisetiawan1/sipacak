<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Kegiatan,Lpd,ActivityLog,MasterUraianLpd,MasterPermasalahanLpd,ProgressHarian,Dokumentasi};
use Illuminate\Support\Facades\Storage;
use App\Services\DocumentService;
use App\Support\DocumentFilename;
use Illuminate\Http\Request;
class LpdController extends Controller {
 private function supportsTranslok(Kegiatan $kegiatan): bool
 {
  $subId=request('sub_kegiatan_id');
  if($subId){
   return in_array($kegiatan->subKegiatan()->findOrFail($subId)->jenis_pengaturan,['translok','honor-translok'],true);
  }
  if($kegiatan->mode_pengelolaan==='sub'){
   return $kegiatan->subKegiatan()->whereIn('jenis_pengaturan',['translok','honor-translok'])->exists();
  }
  return in_array($kegiatan->jenis_pengaturan,['translok','honor-translok'],true);
 }
 public function index(Kegiatan $kegiatan, DocumentService $service){
  abort_unless(in_array($kegiatan->tujuan_akhir,['lpd','keduanya'])&&$this->supportsTranslok($kegiatan),404);
  $subId=request('sub_kegiatan_id'); if($subId){$kegiatan->subKegiatan()->findOrFail($subId);}
  $rows = collect();
  $assignments = $kegiatan->penugasan()->when($subId,fn($q)=>$q->where('sub_kegiatan_id',$subId))->with(['petugas.user','kecamatan','progress'=>fn($q)=>$q->with('details.dokumentasi')->orderByDesc('tanggal'),'lpd'])->get();
  foreach ($assignments as $assignment) {
   foreach ($assignment->progress as $progress) {
    $doc = $assignment->lpd->first(fn($item) => $item->tanggal->format('Y-m-d') === $progress->tanggal->toDateString());
    if ($doc?->is_deleted) {
     $rows->push(['penugasan'=>$assignment,'progress'=>$progress,'doc'=>$doc]);
     continue;
    }
    if (
     !$doc
     || $doc->status_lpd !== 'sudah_dibuat'
     || !$doc->file_pdf
     || !Storage::disk('local')->exists($doc->file_pdf)
     || $doc->layout_version !== DocumentService::LPD_LAYOUT_VERSION
    ) {
     try {
      $doc = $service->lpd($assignment, $progress);
     } catch (\Throwable $exception) {
      report($exception);
      $doc = null;
     }
    }
    $rows->push(['penugasan'=>$assignment,'progress'=>$progress,'doc'=>$doc]);
   }
  }
  return view('admin.lpd.index',compact('kegiatan','rows'));
 }
 public function showProgress(Kegiatan $kegiatan, ProgressHarian $progress)
 {
  abort_unless(in_array($kegiatan->tujuan_akhir, ['lpd', 'keduanya'])&&$this->supportsTranslok($kegiatan), 404);
  $assignment = $kegiatan->penugasan()->when(request('sub_kegiatan_id'),fn($q)=>$q->where('sub_kegiatan_id',request('sub_kegiatan_id')))
   ->with(['petugas.user', 'kecamatan'])
   ->whereHas('progress', fn ($q) => $q->whereKey($progress->id))
   ->firstOrFail();
  $progress->load([
   'details.dokumentasi',
   'details.uraian.master',
   'details.permasalahan.master',
   'details.masterSls',
   'details.masterSubSls',
  ]);
  return view('admin.lpd.progress-view', compact('kegiatan', 'assignment', 'progress'));
 }

 public function progressPhoto(Kegiatan $kegiatan, ProgressHarian $progress, Dokumentasi $photo)
 {
  abort_unless(in_array($kegiatan->tujuan_akhir, ['lpd', 'keduanya'])&&$this->supportsTranslok($kegiatan), 404);
  $belongs = $kegiatan->penugasan()->when(request('sub_kegiatan_id'),fn($q)=>$q->where('sub_kegiatan_id',request('sub_kegiatan_id')))->whereHas('progress', fn ($q) => $q->whereKey($progress->id))
   ->whereHas('progress.details.dokumentasi', fn ($q) => $q->whereKey($photo->id))->exists();
  abort_unless($belongs, 404);
  abort_unless($photo->file_path && Storage::disk('local')->exists($photo->file_path), 404);
  if (request()->boolean('preview')) {
   return response()->file(Storage::disk('local')->path($photo->file_path), [
    'Content-Type' => $photo->mime_type ?: 'application/octet-stream',
    'Content-Disposition' => 'inline; filename="' . basename($photo->nama_file) . '"',
   ]);
  }
  return Storage::disk('local')->download($photo->file_path, $photo->nama_file);
 }

 public function download(Kegiatan $kegiatan, Lpd $document, DocumentService $service)
 {
  abort_unless(in_array($kegiatan->tujuan_akhir, ['lpd', 'keduanya'])&&$this->supportsTranslok($kegiatan), 404);
  $assignment = $kegiatan->penugasan()->when(request('sub_kegiatan_id'),fn($q)=>$q->where('sub_kegiatan_id',request('sub_kegiatan_id')))
   ->with('petugas.user', 'kegiatan', 'kecamatan')
   ->whereKey($document->penugasan_id)
   ->firstOrFail();

  abort_if($document->is_deleted, 404, 'Dokumen LPD telah dihapus.');
  if ($document->status_lpd !== 'sudah_dibuat'
      || $document->layout_version !== DocumentService::LPD_LAYOUT_VERSION
      || !$document->file_pdf
      || !Storage::disk('local')->exists($document->file_pdf)) {
   $progress = $assignment->progress()->whereDate('tanggal', $document->tanggal)
    ->with(['details.dokumentasi', 'details.uraian.master', 'details.permasalahan.master', 'details.masterSls', 'details.masterSubSls'])
    ->firstOrFail();
   $document = $service->lpd($assignment, $progress);
  }

  abort_unless($document->status_lpd === 'sudah_dibuat' && $document->file_pdf
   && Storage::disk('local')->exists($document->file_pdf), 404);

  return Storage::disk('local')->download($document->file_pdf, DocumentFilename::make('lpd', $kegiatan->nama_kegiatan, $assignment->petugas->nama_lengkap, $document->tanggal));
 }
 public function destroy(Kegiatan $kegiatan, Lpd $document)
 {
  abort_unless(in_array($kegiatan->tujuan_akhir, ['lpd', 'keduanya'])&&$this->supportsTranslok($kegiatan), 404);
  $assignment = $kegiatan->penugasan()->whereKey($document->penugasan_id)->firstOrFail();
  if ($document->file_pdf && Storage::disk('local')->exists($document->file_pdf)) {
   Storage::disk('local')->delete($document->file_pdf);
  }
  $document->update(['is_deleted' => true, 'status_lpd' => 'belum_dibuat', 'file_pdf' => null, 'generated_at' => null]);
  ActivityLog::create([
   'user_id' => auth()->id(), 'aksi' => 'delete', 'entitas' => 'lpd', 'entitas_id' => $document->id,
   'data_sebelum' => ['penugasan_id'=>$assignment->id, 'tanggal'=>$document->tanggal?->toDateString()],
   'data_sesudah' => ['is_deleted'=>true], 'ip_address' => request()->ip(),
  ]);
  return back()->with('status', 'Dokumen LPD dihapus. Data progress petugas tetap tersimpan.');
 }

 public function generate(Kegiatan $kegiatan,$progress,DocumentService $service){abort_unless(in_array($kegiatan->tujuan_akhir,['lpd','keduanya'])&&$this->supportsTranslok($kegiatan),404);$p=$kegiatan->penugasan()->when(request('sub_kegiatan_id'),fn($q)=>$q->where('sub_kegiatan_id',request('sub_kegiatan_id')))->with('progress.details.dokumentasi')->findOrFail(request('penugasan_id'));$day=$p->progress->firstWhere('id',(int)$progress);abort_unless($day,404);$doc=$service->lpd($p,$day);$p->loadMissing('petugas', 'kegiatan');
  return response()->download(storage_path('app/private/'.$doc->file_pdf), DocumentFilename::make('lpd', $kegiatan->nama_kegiatan, $p->petugas->nama_lengkap, $doc->tanggal));}
}
