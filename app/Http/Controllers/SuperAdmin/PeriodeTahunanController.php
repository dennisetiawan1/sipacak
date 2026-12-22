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
        $build = function (string $jenis) use ($periode, $search) {
            $query = $periode->petugas()
                ->wherePivot('jenis_petugas', $jenis)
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
            return $query->orderBy('nama_lengkap');
        };

        $mitra = $build('mitra')->paginate(10, ['*'], 'mitra_page')->withQueryString();
        $organik = $build('organik_bps')->paginate(10, ['*'], 'organik_page')->withQueryString();
        // Alias untuk kompatibilitas dengan view lama yang mungkin masih memakai $petugas.
        $petugas = $mitra;

        return view('super-admin.periode.show', compact('periode', 'counts', 'mitra', 'organik', 'petugas', 'search'));
    }

}
