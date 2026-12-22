<?php
namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PeriodeTahunan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PeriodeTahunanController extends Controller
{
    public function index()
    {
        $periodes = PeriodeTahunan::withCount(['petugas','skPelaksanaan'])->orderByDesc('tahun')->get();
        return view('super-admin.periode.index', compact('periodes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['tahun' => ['required','integer','min:2000','max:2100','unique:periode_tahunan,tahun']]);
        $periode = PeriodeTahunan::create($data);
        return redirect()->route('super-admin.periode.show', $periode)->with('status', 'Periode '.$periode->tahun.' berhasil dibuat.');
    }

    public function show(Request $request, PeriodeTahunan $periode)
    {
        $counts = $periode->petugas()
            ->selectRaw('periode_petugas.jenis_petugas, count(*) as total')
            ->groupBy('periode_petugas.jenis_petugas')->pluck('total', 'jenis_petugas');

        $search = trim((string) $request->query('q', ''));
        $jenis = in_array($request->query('jenis'), ['mitra', 'organik_bps'], true)
            ? $request->query('jenis') : 'mitra';
        $status = in_array($request->query('status'), ['aktif', 'belum_lengkap', 'password_awal'], true)
            ? $request->query('status') : 'semua';

        $build = function (string $jenisPetugas) use ($periode, $search, $status) {
            $query = $periode->petugas()
                ->wherePivot('jenis_petugas', $jenisPetugas)
                ->with(['user:id,name,username,email,role,created_at,onboarding_required,must_change_password,profile_completed_at']);
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('sobat_id', 'like', "%{$search}%")
                        ->orWhere('nip', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('nomor_whatsapp', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%")
                            ->orWhere('username', 'like', "%{$search}%"));
                });
            }
            if ($status !== 'semua') {
                $query->whereHas('user', function ($userQuery) use ($status) {
                    if ($status === 'belum_lengkap') {
                        $userQuery->where('onboarding_required', true);
                    } elseif ($status === 'password_awal') {
                        $userQuery->where('must_change_password', true);
                    } else {
                        $userQuery->where('onboarding_required', false)
                            ->where(function ($q) {
                                $q->where('must_change_password', false)->orWhereNull('must_change_password');
                            });
                    }
                });
            }
            return $query->orderBy('nama_lengkap');
        };

        $mitra = $build('mitra')->paginate(10, ['*'], 'mitra_page')->withQueryString();
        $organik = $build('organik_bps')->paginate(10, ['*'], 'organik_page')->withQueryString();
        // Alias untuk kompatibilitas dengan view lama yang mungkin masih memakai $petugas.
        $petugas = $mitra;

        return view('super-admin.periode.show', compact('periode', 'counts', 'mitra', 'organik', 'petugas', 'search', 'jenis', 'status'));
    }

}
