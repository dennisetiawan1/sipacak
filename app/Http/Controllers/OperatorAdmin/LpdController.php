<?php

namespace App\Http\Controllers\OperatorAdmin;

use App\Http\Controllers\Controller;
use App\Models\{Kegiatan, Lpd, ProgressHarian, Dokumentasi};
use App\Support\DocumentFilename;
use Illuminate\Support\Facades\Storage;

class LpdController extends Controller
{
    private function supportsTranslok(Kegiatan $kegiatan): bool
    {
        $subId = request()->query('sub_kegiatan_id');
        if ($subId) {
            return in_array(
                $kegiatan->subKegiatan()->findOrFail($subId)->jenis_pengaturan,
                ['translok', 'honor-translok'],
                true
            );
        }

        if ($kegiatan->mode_pengelolaan === 'sub') {
            return $kegiatan->subKegiatan()
                ->whereIn('jenis_pengaturan', ['translok', 'honor-translok'])
                ->exists();
        }

        return in_array($kegiatan->jenis_pengaturan, ['translok', 'honor-translok'], true);
    }

    public function index(Kegiatan $kegiatan)
    {
        abort_unless(in_array($kegiatan->tujuan_akhir, ['lpd', 'keduanya'], true) && $this->supportsTranslok($kegiatan), 404);
        $subId = request()->query('sub_kegiatan_id');
        if ($subId) {
            $kegiatan->subKegiatan()->findOrFail($subId);
        }

        // Read-only: daftar dibangun dari progress dan dokumen yang telah tersimpan.
        // Tidak memanggil DocumentService karena pemeriksaan tidak boleh membuat/mengubah LPD.
        $assignments = $kegiatan->penugasan()
            ->when($subId, fn ($q) => $q->where('sub_kegiatan_id', $subId))
            ->with(['petugas', 'kecamatan', 'progress' => fn ($q) => $q->withCount('details')->orderByDesc('tanggal'), 'lpd'])
            ->get();

        $rows = collect();
        foreach ($assignments as $assignment) {
            foreach ($assignment->progress as $progress) {
                $doc = $assignment->lpd->first(
                    fn ($item) => $item->tanggal->toDateString() === $progress->tanggal->toDateString()
                );
                $available = $doc && !$doc->is_deleted && $doc->status_lpd === 'sudah_dibuat'
                    && $doc->file_pdf && Storage::disk('local')->exists($doc->file_pdf);
                $rows->push([
                    'penugasan' => $assignment,
                    'progress' => $progress,
                    'doc' => $doc,
                    'available' => (bool) $available,
                ]);
            }
        }

        $rows = $rows->sortByDesc(fn ($row) => $row['progress']->tanggal)->values();
        return view('operator-admin.lpd.index', compact('kegiatan', 'rows', 'subId'));
    }

    public function showProgress(Kegiatan $kegiatan, ProgressHarian $progress)
    {
        abort_unless(in_array($kegiatan->tujuan_akhir, ['lpd', 'keduanya'], true) && $this->supportsTranslok($kegiatan), 404);
        $assignment = $kegiatan->penugasan()
            ->when(request()->query('sub_kegiatan_id'), fn ($q, $id) => $q->where('sub_kegiatan_id', $id))
            ->with(['petugas', 'kecamatan', 'subKegiatan'])
            ->whereHas('progress', fn ($q) => $q->whereKey($progress->id))
            ->firstOrFail();

        $progress->load([
            'details.dokumentasi', 'details.uraian.master', 'details.permasalahan.master',
            'details.masterSls', 'details.masterSubSls',
        ]);

        return view('operator-admin.lpd.progress-view', compact('kegiatan', 'assignment', 'progress'));
    }

    public function progressPhoto(Kegiatan $kegiatan, ProgressHarian $progress, Dokumentasi $photo)
    {
        abort_unless(in_array($kegiatan->tujuan_akhir, ['lpd', 'keduanya'], true) && $this->supportsTranslok($kegiatan), 404);
        $belongs = $kegiatan->penugasan()
            ->when(request()->query('sub_kegiatan_id'), fn ($q, $id) => $q->where('sub_kegiatan_id', $id))
            ->whereHas('progress', fn ($q) => $q->whereKey($progress->id)
                ->whereHas('details.dokumentasi', fn ($p) => $p->whereKey($photo->id)))
            ->exists();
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

    public function download(Kegiatan $kegiatan, Lpd $document)
    {
        abort_unless(in_array($kegiatan->tujuan_akhir, ['lpd', 'keduanya'], true) && $this->supportsTranslok($kegiatan), 404);
        $assignment = $kegiatan->penugasan()
            ->when(request()->query('sub_kegiatan_id'), fn ($q, $id) => $q->where('sub_kegiatan_id', $id))
            ->with('petugas')
            ->whereKey($document->penugasan_id)
            ->firstOrFail();

        abort_if($document->is_deleted || $document->status_lpd !== 'sudah_dibuat'
            || !$document->file_pdf || !Storage::disk('local')->exists($document->file_pdf), 404);

        return Storage::disk('local')->download(
            $document->file_pdf,
            DocumentFilename::make('lpd', $kegiatan->nama_kegiatan, $assignment->petugas->nama_lengkap, $document->tanggal)
        );
    }
}
