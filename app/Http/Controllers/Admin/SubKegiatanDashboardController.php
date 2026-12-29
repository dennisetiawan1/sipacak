<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{
    Kegiatan,
    SubKegiatan,
    ProgressHarian,
    Lpd,
    Kwitansi,
    ProgressHonor
};
use Illuminate\Http\Request;

class SubKegiatanDashboardController extends Controller
{
    public function show(Kegiatan $kegiatan, SubKegiatan $subKegiatan)
    {
        abort_unless(
            (int) $subKegiatan->kegiatan_id === (int) $kegiatan->id,
            404
        );

        $subKegiatan->load([
            'pengaturanHonor',
            'penugasan.petugas.user',
            'penugasan.kecamatan',
            'penugasan.progress',
            'penugasan.wilayahScopes.desaKelurahan',
            'penugasan.wilayahScopes.sls',
            'penugasan.wilayahScopes.subSls',
        ]);

        $assignments = $subKegiatan->penugasan;

        $ids = $assignments->pluck('id');

        // Total progress harian
        $totalProgress = ProgressHarian::whereIn(
            'penugasan_id',
            $ids
        )->count();

        $totalProgressHonor = ProgressHonor::whereIn(
            'penugasan_id',
            $ids
        )->count();

        // Total LPD yang sudah dibuat
        $totalLpd = Lpd::whereIn('penugasan_id', $ids)
            ->where('status_lpd', 'sudah_dibuat')
            ->count();

        // Total BAST yang sudah dibuat
        $totalBast = \App\Models\Bast::whereIn('penugasan_id', $ids)
            ->whereNotNull('file_pdf')
            ->count();

        // Total kwitansi yang sudah dibuat
        $totalKwitansi = Kwitansi::whereIn('penugasan_id', $ids)
            ->where('status_kwitansi', 'sudah_dibuat')
            ->count();

        // Jumlah petugas berdasarkan role
        $perRole = $assignments->groupBy('role')->map->count();

        // Total Honor = total volume penugasan x harga satuan
        $totalHonor = 0;

        if (in_array($subKegiatan->jenis_pengaturan, ['honor', 'honor-translok'], true)) {
            $totalHonor = (float) ProgressHonor::whereIn('penugasan_id', $ids)->sum('nominal');
        }

        return view('admin.sub-kegiatan.show', compact(
            'kegiatan',
            'subKegiatan',
            'assignments',
            'totalProgress',
            'totalLpd',
            'totalBast',
            'totalKwitansi',
            'perRole',
            'totalHonor',
            'totalProgressHonor'
        ));
    }
}