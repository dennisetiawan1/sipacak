<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Kegiatan, Penugasan, ProgressHonor, ProgressHonorFoto};
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Pagination\LengthAwarePaginator;

/** Monitoring progress petugas untuk sub kegiatan berjenis HONOR (admin hanya melihat). */
class HonorMonitoringController extends Controller
{
    public function index(Request $request, Kegiatan $kegiatan)
    {
        $subId = $request->filled('sub_kegiatan_id') ? $request->query('sub_kegiatan_id') : null;
        $subKegiatan = $subId !== null
            ? $kegiatan->subKegiatan()->with('pengaturanHonor')->findOrFail($subId)
            : null;
        $jenisPengaturan = $subKegiatan?->jenis_pengaturan ?? $kegiatan->jenis_pengaturan;
        abort_unless(in_array($jenisPengaturan, ['honor', 'honor-translok'], true), 404, 'Monitoring ini khusus kegiatan berjenis Honor.');

        $honor = $subKegiatan?->pengaturanHonor ?? $kegiatan->pengaturanHonor;

        $semua = Penugasan::where('kegiatan_id', $kegiatan->id)
            ->where('sub_kegiatan_id', $subId)
            ->with(['petugas.user', 'kecamatan'])
            ->withCount('progressHonor')
            ->withSum('progressHonor as total_jumlah', 'jumlah')
            ->withSum('progressHonor as total_nominal', 'nominal')
            ->withMax('progressHonor as laporan_terakhir', 'tanggal')
            ->get();

        $ringkasan = [
            'petugas' => $semua->count(),
            'sudah_lapor' => $semua->where('progress_honor_count', '>', 0)->count(),
            'laporan' => (int) $semua->sum('progress_honor_count'),
            'jumlah' => (int) $semua->sum('total_jumlah'),
            'target' => (int) $semua->sum('volume'),
            'nominal' => (float) $semua->sum('total_nominal'),
        ];

        // Ranking
        $ranking = $semua->sort(
            fn ($a, $b) =>
            [-(int) $a->total_jumlah, mb_strtolower($a->petugas->nama_lengkap)]
                <=> [-(int) $b->total_jumlah, mb_strtolower($b->petugas->nama_lengkap)]
        )->values();

        $rank = 0;
        $prev = null;
        foreach ($ranking as $i => $a) {
            $nilai = (int) $a->total_jumlah;
            if ($nilai !== $prev) {
                $rank = $i + 1;
                $prev = $nilai;
            }
            $a->rank = $rank;
        }

        // Filter + paginasi
        $filtered = $ranking
            ->when($request->filled('petugas'), fn ($c) => $c->filter(fn ($a) =>
                str_contains(mb_strtolower($a->petugas->nama_lengkap), mb_strtolower($request->petugas))))
            ->when($request->filled('role'), fn ($c) => $c->where('role', $request->role))
            ->values();

        $perPage = 25;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $assignments = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $roles = $semua->pluck('role')->unique()->sort()->values();

        // Periode & bulan aktif
        $periodeMulai = Carbon::parse($subKegiatan?->tanggal_mulai ?? $honor?->honor_tanggal_mulai ?? $kegiatan->tanggal_mulai)->startOfDay();
        $periodeSelesai = Carbon::parse($subKegiatan?->tanggal_selesai ?? $honor?->honor_tanggal_selesai ?? $kegiatan->tanggal_selesai)->startOfDay();

        $bulanList = collect(CarbonPeriod::create($periodeMulai->copy()->startOfMonth(), '1 month', $periodeSelesai->copy()->startOfMonth()))
            ->map(fn ($m) => ['key' => $m->format('Y-m'), 'label' => $m->translatedFormat('F Y')])
            ->values();

        $bulan = $request->query('bulan');
        if (! $bulanList->contains('key', $bulan)) {
            $sekarang = now()->startOfDay();
            $bulan = $sekarang->lt($periodeMulai) ? $periodeMulai->format('Y-m')
                : ($sekarang->gt($periodeSelesai) ? $periodeSelesai->format('Y-m') : $sekarang->format('Y-m'));
        }

        $awal = Carbon::createFromFormat('Y-m-d', $bulan . '-01')->startOfDay();
        $akhir = $awal->copy()->endOfMonth()->startOfDay();
        $awal = $awal->max($periodeMulai);
        $akhir = $akhir->min($periodeSelesai);

        $dates = collect(CarbonPeriod::create($awal, $akhir));
        $months = $dates->groupBy(fn ($d) => $d->format('Y-m'))
            ->map(fn ($g) => ['label' => $g->first()->translatedFormat('F Y'), 'count' => $g->count()])
            ->values();
        $today = now()->toDateString();

        // Data harian: hanya petugas di halaman ini, hanya bulan yang tampil
        $harian = ProgressHonor::whereIn('penugasan_id', $assignments->pluck('id'))
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw('penugasan_id, tanggal, SUM(jumlah) as jumlah')
            ->groupBy('penugasan_id', 'tanggal')
            ->get()
            ->groupBy('penugasan_id')
            ->map(fn ($g) => $g->mapWithKeys(fn ($r) => [Carbon::parse($r->tanggal)->toDateString() => (int) $r->jumlah]));

        foreach ($assignments as $a) {
            $a->harian = $harian->get($a->id, collect());
        }

        return view('admin.monitoring-honor.index', compact(
            'kegiatan', 'subKegiatan', 'honor', 'assignments', 'ringkasan', 'roles',
            'dates', 'months', 'today', 'bulanList', 'bulan'
        ));
    }

    public function show(Request $request, Kegiatan $kegiatan, Penugasan $penugasan)
    {
        $penugasan->load(['petugas.user', 'kecamatan', 'kegiatan.pengaturanHonor', 'subKegiatan.pengaturanHonor']);
        abort_unless((int) $penugasan->kegiatan_id === (int) $kegiatan->id && $penugasan->isHonor(), 404);

        $honor = $penugasan->pengaturan_honor_efektif;
        $riwayat = $penugasan->progressHonor()
            ->with('foto')
            ->when($request->filled('tanggal'), fn($q) => $q->whereDate('tanggal', $request->tanggal))
            ->orderByDesc('tanggal')
            ->paginate(10)
            ->withQueryString();

        $tercapai = (int) $penugasan->progressHonor()->sum('jumlah');
        $nominal = (float) $penugasan->progressHonor()->sum('nominal');
        $target = (int) $penugasan->volume;
        $persen = $target > 0 ? min(100, round($tercapai / $target * 100)) : null;

        return view('admin.monitoring-honor.show', compact('kegiatan', 'penugasan', 'honor', 'riwayat', 'tercapai', 'nominal', 'target', 'persen'));
    }

    public function foto(Kegiatan $kegiatan, ProgressHonorFoto $foto)
    {
        $foto->load('progressHonor.penugasan');
        abort_unless((int) $foto->progressHonor->penugasan->kegiatan_id === (int) $kegiatan->id, 404);
        abort_unless(Storage::disk('local')->exists($foto->file_path), 404);

        return Storage::disk('local')->response($foto->file_path, $foto->nama_file, [
            'Content-Type' => $foto->mime_type,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
