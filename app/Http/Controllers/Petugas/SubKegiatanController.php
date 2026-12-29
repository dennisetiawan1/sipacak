<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Bast;
use App\Models\Kegiatan;
use App\Models\PerjanjianKerja;
use App\Models\Penugasan;
use App\Services\BastService;
use App\Services\PerjanjianKerjaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SubKegiatanController extends Controller
{
    public function index(Request $request, Kegiatan $kegiatan)
    {
        $role = trim((string) $request->query('role'));
        abort_if($role === '', 404);

        $assignments = Penugasan::with(['subKegiatan', 'kecamatan', 'kegiatan', 'wilayahScopes.desaKelurahan', 'wilayahScopes.sls'])
            ->where('kegiatan_id', $kegiatan->id)
            ->where('role', $role)
            ->whereNotNull('sub_kegiatan_id')
            ->whereHas('petugas', fn ($query) => $query->where('user_id', auth()->id()))
            ->get()
            ->filter(fn ($assignment) => $assignment->subKegiatan && $assignment->subKegiatan->kegiatan_id === $kegiatan->id)
            ->values();

        abort_if($assignments->isEmpty(), 404);

        $petugasIds = $assignments->pluck('petugas_id')->unique()->all();
        $penugasanIds = $assignments->pluck('id')->all();
        $subIds = $assignments->pluck('sub_kegiatan_id')->unique()->all();

        $perjanjianByPetugas = PerjanjianKerja::query()
            ->whereIn('petugas_id', $petugasIds)
            ->whereHas('administrasi', fn ($query) => $query
                ->where('kegiatan_id', $kegiatan->id)
                ->where(function ($query) use ($subIds) {
                    $query->whereIn('sub_kegiatan_id', $subIds)
                        ->orWhereNull('sub_kegiatan_id');
                }))
            ->with('administrasi')
            ->get()
            ->keyBy(fn ($row) => ($row->administrasi->sub_kegiatan_id ?? 'all') . '|' . $row->petugas_id);

        $bastByPenugasan = Bast::query()
            ->whereIn('penugasan_id', $penugasanIds)
            ->whereHas('administrasi', fn ($query) => $query
                ->where('kegiatan_id', $kegiatan->id)
                ->whereIn('sub_kegiatan_id', $subIds))
            ->get()
            ->keyBy('penugasan_id');

        $assignments->each(function ($assignment) use ($perjanjianByPetugas, $bastByPenugasan) {
            $assignment->setAttribute(
                'dokumen_perjanjian',
                $perjanjianByPetugas->get($assignment->sub_kegiatan_id . '|' . $assignment->petugas_id)
                    ?? $perjanjianByPetugas->get('all|' . $assignment->petugas_id)
            );
            $assignment->setAttribute(
                'dokumen_bast',
                $bastByPenugasan->get($assignment->id)
            );
        });

        return view('petugas.sub-kegiatan.index', compact('kegiatan', 'role', 'assignments'));
    }

    public function downloadPerjanjian(Penugasan $penugasan, PerjanjianKerjaService $service)
    {
        $this->authorizeOwnHonorAssignment($penugasan);

        $subId = $penugasan->sub_kegiatan_id;
        $perjanjian = PerjanjianKerja::query()
            ->where('petugas_id', $penugasan->petugas_id)
            ->whereHas('administrasi', fn ($query) => $query
                ->where('kegiatan_id', $penugasan->kegiatan_id)
                ->where('sub_kegiatan_id', $subId))
            ->with('administrasi')
            ->first();

        if (!$perjanjian) {
            $perjanjian = PerjanjianKerja::query()
                ->where('petugas_id', $penugasan->petugas_id)
                ->whereHas('administrasi', fn ($query) => $query
                    ->where('kegiatan_id', $penugasan->kegiatan_id)
                    ->whereNull('sub_kegiatan_id'))
                ->with('administrasi')
                ->firstOrFail();
        }

        $service->generate($perjanjian);

        return Storage::disk('local')->download(
            $perjanjian->file_pdf,
            'Perjanjian_Kerja_' . Str::slug($penugasan->petugas->nama_lengkap) . '.pdf'
        );
    }

    public function downloadBast(Penugasan $penugasan, BastService $service)
    {
        $this->authorizeOwnHonorAssignment($penugasan);

        $bast = Bast::query()
            ->where('penugasan_id', $penugasan->id)
            ->whereHas('administrasi', fn ($query) => $query
                ->where('kegiatan_id', $penugasan->kegiatan_id)
                ->where('sub_kegiatan_id', $penugasan->sub_kegiatan_id))
            ->firstOrFail();

        $service->generate($bast);

        return Storage::disk('local')->download(
            $bast->file_pdf,
            'BAST_' . Str::slug($penugasan->petugas->nama_lengkap) . '.pdf'
        );
    }

    private function authorizeOwnHonorAssignment(Penugasan $penugasan): void
    {
        $penugasan->loadMissing('petugas', 'subKegiatan');

        abort_unless((int) $penugasan->petugas->user_id === (int) auth()->id(), 404);
        abort_unless(
            $penugasan->subKegiatan
                && (int) $penugasan->subKegiatan->kegiatan_id === (int) $penugasan->kegiatan_id
                && in_array($penugasan->subKegiatan->jenis_pengaturan, ['honor', 'honor-translok'], true),
            404
        );
    }
}
