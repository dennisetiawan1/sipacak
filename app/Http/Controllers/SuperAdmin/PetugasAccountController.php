<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Petugas;
use Illuminate\Http\Request;

class PetugasAccountController extends Controller
{
    public function index(Request $request)
    {
        $query = Petugas::query()->whereHas('user', fn ($q) => $q->where('role', 'petugas'))
            ->with(['user:id,name,username,email,role,created_at,onboarding_required,must_change_password,profile_completed_at']);

        $search = trim((string) $request->query('q'));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('sobat_id', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%"));
            });
        }

        $jenis = $request->query('jenis');
        if (in_array($jenis, ['mitra', 'organik_bps'], true)) {
            $query->where('jenis_petugas', $jenis);
        }
        $biodata = $request->query('biodata');
        if ($biodata === 'lengkap') $query->whereHas('user', fn ($q) => $q->whereNotNull('profile_completed_at'));
        if ($biodata === 'belum') $query->whereHas('user', fn ($q) => $q->where('onboarding_required', true)->whereNull('profile_completed_at'));
        $password = $request->query('password');
        if ($password === 'default') $query->whereHas('user', fn ($q) => $q->where('must_change_password', true));
        if ($password === 'updated') $query->whereHas('user', fn ($q) => $q->where('must_change_password', false));

        $petugas = $query->orderByDesc('id')->paginate(20)->withQueryString();
        return view('super-admin.petugas.index', compact('petugas', 'search', 'jenis', 'biodata', 'password'));
    }
}
