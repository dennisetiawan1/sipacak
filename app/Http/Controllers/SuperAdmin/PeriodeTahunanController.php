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
        $periodes = PeriodeTahunan::withCount('petugas')->orderByDesc('tahun')->get();
        return view('super-admin.periode.index', compact('periodes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['tahun' => ['required','integer','min:2000','max:2100','unique:periode_tahunan,tahun']]);
        $periode = PeriodeTahunan::create($data);
        return redirect()->route('super-admin.periode.show', $periode)->with('status', 'Periode '.$periode->tahun.' berhasil dibuat.');
    }

    public function show(PeriodeTahunan $periode)
    {
        $counts = $periode->petugas()->selectRaw('periode_petugas.jenis_petugas, count(*) as total')->groupBy('periode_petugas.jenis_petugas')->pluck('total','jenis_petugas');
        $petugas = $periode->petugas()->with('user')->orderBy('nama_lengkap')->get();
        return view('super-admin.periode.show', compact('periode','counts','petugas'));
    }
}
