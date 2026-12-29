<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Penugasan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use stdClass;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        $allAssignments = Penugasan::with(['kegiatan.subKegiatan', 'kegiatan.pengaturanHonor', 'subKegiatan.pengaturanHonor', 'kecamatan', 'wilayahScopes.desaKelurahan', 'wilayahScopes.sls', 'wilayahScopes.subSls'])
            ->whereHas('petugas', fn ($query) => $query->where('user_id', auth()->id()))
            ->whereHas('kegiatan')
            // Assignment langsung dan assignment sub-kegiatan adalah konteks valid terpisah.
            ->get()
            ->filter(fn ($assignment) => !$assignment->subKegiatan || (int) $assignment->subKegiatan->kegiatan_id === (int) $assignment->kegiatan_id)
            ->values();

        $allAssignments->each(function ($assignment) use ($today) {
            $start = $this->period($assignment, 'start')?->copy()->startOfDay();
            $end = $this->period($assignment, 'end')?->copy()->startOfDay();
            $assignment->setAttribute('effective_start', $start);
            $assignment->setAttribute('effective_end', $end);
            $contextActive = $assignment->status_penugasan === 'aktif'
                && $assignment->kegiatan?->status === 'aktif'
                && (!$assignment->subKegiatan || $assignment->subKegiatan->status === 'aktif');
            $inPeriod = (!$start || !$today->lt($start)) && (!$end || !$today->gt($end));
            $assignment->setAttribute('periode_aktif', $contextActive && $inPeriod);
        });

        $years = $allAssignments->filter(fn ($a) => $a->effective_start)->map(fn ($a) => $a->effective_start->format('Y'))->unique()->sortDesc()->values();
        $assignments = $allAssignments;

        if ($request->filled('year')) {
            $assignments = $assignments->filter(fn ($a) => $a->effective_start && $a->effective_start->format('Y') === (string) $request->input('year'));
        }
        if ($request->filled('search')) {
            $keyword = mb_strtolower(trim($request->input('search')));
            $assignments = $assignments->filter(function ($a) use ($keyword) {
                $haystack = mb_strtolower(implode(' ', [
                    $a->kegiatan->nama_kegiatan ?? '', $a->subKegiatan->nama_sub_kegiatan ?? '',
                    $a->kecamatan->nama_kecamatan ?? '', $a->role ?? '', $a->kegiatan->status ?? '',
                ]));
                return str_contains($haystack, $keyword);
            });
        }

        $sort = $request->input('sort', 'terbaru');
        $assignments = ($sort === 'terlama'
            ? $assignments->sortBy(fn ($a) => $a->effective_start?->timestamp ?? 0)
            : $assignments->sortByDesc(fn ($a) => $a->effective_start?->timestamp ?? 0))->values();

        $activeAssignments = $allAssignments->where('periode_aktif', true)->values();
        $inactiveAssignments = $allAssignments->where('periode_aktif', false)->values();
        $filteredActive = $assignments->where('periode_aktif', true)->values();
        $filteredInactive = $assignments->where('periode_aktif', false)->values();

        $displayAssignments = $this->displayItems($assignments);
        $displayActive = $this->displayItems($filteredActive);
        $displayInactive = $this->displayItems($filteredInactive);

        $categoryCounts = [
            'survey' => $allAssignments->filter(fn ($a) => preg_match('/surv(e|a)i/i', $a->kegiatan?->nama_kegiatan ?? ''))->count(),
            'sensus' => $allAssignments->filter(fn ($a) => stripos($a->kegiatan?->nama_kegiatan ?? '', 'sensus') !== false)->count(),
        ];

        return view('petugas.dashboard', compact(
            'assignments', 'allAssignments', 'activeAssignments', 'inactiveAssignments',
            'filteredActive', 'filteredInactive', 'displayAssignments', 'displayActive', 'displayInactive',
            'years', 'sort', 'categoryCounts'
        ));
    }

    private function period(Penugasan $assignment, string $edge): ?Carbon
    {
        $subDate = $assignment->subKegiatan?->{'tanggal_' . ($edge === 'start' ? 'mulai' : 'selesai')};
        $honorDate = $assignment->pengaturan_honor_efektif?->{'honor_tanggal_' . ($edge === 'start' ? 'mulai' : 'selesai')};
        $date = $subDate ?: $honorDate ?: $assignment->kegiatan?->{'tanggal_' . ($edge === 'start' ? 'mulai' : 'selesai')};
        return $date ? Carbon::parse($date, 'Asia/Jakarta') : null;
    }

    private function displayItems(Collection $assignments): Collection
    {
        $items = collect();
        $subGroups = $assignments->filter(fn ($a) => $a->subKegiatan)->groupBy(fn ($a) => $a->kegiatan_id . '|' . $a->role);
        $direct = $assignments->filter(fn ($a) => !$a->subKegiatan);

        foreach ($direct as $assignment) {
            $item = new stdClass();
            $item->type = 'direct';
            $item->assignment = $assignment;
            $item->kegiatan = $assignment->kegiatan;
            $item->role = $assignment->role;
            $item->periode_aktif = $assignment->periode_aktif;
            $item->tanggal_mulai = $assignment->effective_start;
            $item->tanggal_selesai = $assignment->effective_end;
            $items->push($item);
        }

        foreach ($subGroups as $group) {
            $first = $group->first();
            $item = new stdClass();
            $item->type = 'sub_group';
            $item->kegiatan = $first->kegiatan;
            $item->role = $first->role;
            $item->assignments = $group->values();
            $item->periode_aktif = $group->contains(fn ($a) => $a->periode_aktif);
            $item->tanggal_mulai = $group->min('effective_start');
            $item->tanggal_selesai = $group->max('effective_end');
            $items->push($item);
        }

        return $items->sortBy(fn ($item) => $item->tanggal_mulai?->timestamp ?? 0)->values();
    }
}
