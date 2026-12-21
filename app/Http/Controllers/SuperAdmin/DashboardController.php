<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeTahunan;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $periodes = PeriodeTahunan::withCount(['petugas', 'skPelaksanaan'])->orderByDesc('tahun')->get();
        $totalPetugas = $periodes->sum('petugas_count');
        return view('super-admin.dashboard', compact('periodes', 'totalPetugas'));
    }
}
