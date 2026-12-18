<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Petugas;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $query = Petugas::whereHas('user', fn ($q) => $q->where('role', 'petugas'));
        return view('super-admin.dashboard', [
            'total' => (clone $query)->count(),
            'mitra' => (clone $query)->where('jenis_petugas', 'mitra')->count(),
            'organik' => (clone $query)->where('jenis_petugas', 'organik_bps')->count(),
            'profilBelum' => (clone $query)->whereHas('user', fn ($q) => $q->whereNull('profile_completed_at')->where('onboarding_required', true))->count(),
            'passwordDefault' => (clone $query)->whereHas('user', fn ($q) => $q->where('must_change_password', true))->count(),
        ]);
    }
}
