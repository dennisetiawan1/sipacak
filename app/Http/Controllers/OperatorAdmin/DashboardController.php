<?php

namespace App\Http\Controllers\OperatorAdmin;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\Lpd;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $kegiatan = Kegiatan::query()
            ->whereIn('tujuan_akhir', ['lpd', 'keduanya'])
            ->with(['subKegiatan' => fn ($q) => $q->orderBy('tanggal_mulai')->orderBy('id')])
            ->withCount(['penugasan as total_penugasan' => fn ($q) => $q->whereHas('progress')])
            ->orderByDesc('tanggal_mulai')
            ->get();

        $totalLpd = Lpd::query()
            ->where('status_lpd', 'sudah_dibuat')
            ->where('is_deleted', false)
            ->whereNotNull('file_pdf')
            ->whereHas('penugasan.kegiatan', fn ($q) => $q->whereIn('tujuan_akhir', ['lpd', 'keduanya']))
            ->count();

        return view('operator-admin.dashboard', compact('kegiatan', 'totalLpd'));
    }
}
