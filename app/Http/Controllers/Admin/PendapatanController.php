<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Penugasan;
use App\Models\Petugas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class PendapatanController extends Controller
{
    /** Batas maksimal pendapatan per petugas (Rp). */
    public const BATAS_PENDAPATAN = 3405000;

    public function index(Request $request)
    {
        $batasPendapatan = self::BATAS_PENDAPATAN;

        // Filter periode dari satu kolom kalender bulan (input type="month", format Y-m).
        // Default: bulan berjalan. Dikosongkan (?bulan=) = semua periode.
        $bulan = $request->has('bulan') ? (string) $request->query('bulan') : now()->format('Y-m');
        $bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) ? $bulan : null;
        $tahun = $bulan ? substr($bulan, 0, 4) : null;
        $bln   = $bulan ? substr($bulan, 5, 2) : null;

        // Cocokkan periode "YYYY-MM" dengan filter yang dipilih.
        $cocok = function (?string $ym) use ($tahun, $bln) {
            if (!$tahun && !$bln) {
                return true;
            }
            if (!$ym) {
                return false;
            }
            return (!$tahun || substr($ym, 0, 4) === $tahun)
                && (!$bln || substr($ym, 5, 2) === $bln);
        };

        $namaPetugas = Petugas::pluck('nama_lengkap', 'id');               // [petugas_id => nama]
        $emailPetugas = DB::table('petugas')
            ->join('users', 'users.id', '=', 'petugas.user_id')
            ->pluck('users.email', 'petugas.id'); 
        $namaKegiatan = DB::table('kegiatan')->pluck('nama_kegiatan', 'id');
        $namaSub      = DB::table('sub_kegiatan')->pluck('nama_sub_kegiatan', 'id');
        $jenisSub     = DB::table('sub_kegiatan')->pluck('jenis_pengaturan', 'id');
        $hargaSatuan  = DB::table('pengaturan_honor')->pluck('harga_satuan', 'sub_kegiatan_id');
        $satuanHonor  = DB::table('pengaturan_honor')->pluck('satuan', 'sub_kegiatan_id');
        $satuanHonorKegiatan = DB::table('pengaturan_honor')->whereNotNull('kegiatan_id')->pluck('satuan', 'kegiatan_id');
        $bulanBayar   = DB::table('pengaturan_honor')->pluck('bulan_bayar', 'sub_kegiatan_id');

        // Pencocokan nama (untuk kwitansi yang penugasan_id-nya kosong). Nama ganda diabaikan.
        $norm = fn ($s) => mb_strtolower(trim(preg_replace('/\s+/', ' ', (string) $s)));
        $namaKeId = [];
        foreach ($namaPetugas->groupBy(fn ($n) => $norm($n)) as $nama => $grup) {
            if ($grup->count() === 1) {
                $namaKeId[$nama] = $grup->keys()->first();
            }
        }

        $hasil = [];
        $siapkan = function ($petugasId) use (&$hasil, $namaPetugas, $emailPetugas) {
            $hasil[$petugasId] ??= [
                'nama'     => $namaPetugas[$petugasId] ?? '-',
                'email'    => $emailPetugas[$petugasId] ?? null,
                'honor'    => 0,
                'translok' => 0,
                'total'    => 0,
                'detail'   => [],
            ];
        };

        // ===== HONOR = total laporan progress honor yang SUDAH dibuat (progress_honor.nominal) =====
        $penugasan = Penugasan::where('status_penugasan', 'aktif')
            ->get(['id', 'kegiatan_id', 'petugas_id', 'sub_kegiatan_id', 'role', 'volume']);

        $petugasDariPenugasan = [];
        foreach ($penugasan as $p) {
            $petugasDariPenugasan[$p->id] = $p->petugas_id;
            $siapkan($p->petugas_id);
        }

        $laporanHonor = DB::table('progress_honor as ph')
            ->join('penugasan as p', 'p.id', '=', 'ph.penugasan_id')
            ->get(['ph.penugasan_id', 'ph.tanggal', 'ph.jumlah', 'ph.nominal',
                   'p.petugas_id', 'p.kegiatan_id', 'p.sub_kegiatan_id', 'p.role', 'p.volume']);

        // Kelompokkan laporan per penugasan (hanya yang sesuai periode yang dipilih).
        $perPenugasan = [];
        foreach ($laporanHonor as $row) {
            if (!$cocok(substr((string) $row->tanggal, 0, 7) ?: null)) {
                continue;
            }

            if (!isset($perPenugasan[$row->penugasan_id])) {
                $perPenugasan[$row->penugasan_id] = [
                    'petugas_id'      => $row->petugas_id,
                    'kegiatan_id'     => $row->kegiatan_id,
                    'sub_kegiatan_id' => $row->sub_kegiatan_id,
                    'role'            => $row->role,
                    'volume'          => (int) $row->volume,
                    'laporan'         => 0,
                    'jumlah'          => 0,
                    'nominal'         => 0.0,
                    'awal'            => $row->tanggal,
                    'akhir'           => $row->tanggal,
                ];
            }

            $perPenugasan[$row->penugasan_id]['laporan']++;
            $perPenugasan[$row->penugasan_id]['jumlah']  += (int) $row->jumlah;
            $perPenugasan[$row->penugasan_id]['nominal'] += (float) $row->nominal;
            $perPenugasan[$row->penugasan_id]['awal']  = min($perPenugasan[$row->penugasan_id]['awal'], $row->tanggal);
            $perPenugasan[$row->penugasan_id]['akhir'] = max($perPenugasan[$row->penugasan_id]['akhir'], $row->tanggal);
        }

        foreach ($perPenugasan as $g) {
            if ($g['nominal'] <= 0) {
                continue;
            }

            $siapkan($g['petugas_id']);

            $satuan = $g['sub_kegiatan_id']
                ? ($satuanHonor[$g['sub_kegiatan_id']] ?? 'volume')
                : ($satuanHonorKegiatan[$g['kegiatan_id']] ?? 'volume');
            $harga  = $g['jumlah'] > 0 ? $g['nominal'] / $g['jumlah'] : 0;
            $awal   = Carbon::parse($g['awal'])->format('d/m/Y');
            $akhir  = Carbon::parse($g['akhir'])->format('d/m/Y');

            $hasil[$g['petugas_id']]['honor'] += $g['nominal'];
            $hasil[$g['petugas_id']]['detail'][] = [
                'kegiatan'   => $namaKegiatan[$g['kegiatan_id']] ?? '-',
                'sub'        => $namaSub[$g['sub_kegiatan_id']] ?? '-',
                'jenis'      => 'Honor',
                'keterangan' => $g['role'] . ' · ' . $g['laporan'] . ' laporan · '
                                . number_format($g['jumlah'], 0, ',', '.') . ' ' . $satuan
                                . ($g['volume'] > 0 ? ' dari target ' . number_format($g['volume'], 0, ',', '.') : '')
                                . ' × Rp ' . number_format($harga, 0, ',', '.'),
                'tanggal'    => $awal === $akhir ? $awal : $awal . ' – ' . $akhir,
                'nominal'    => $g['nominal'],
            ];
        }

        // ===== TRANSLOK = jumlah_nominal pada data_administrasi (kwitansi hasil import Excel) =====
        $kwitansi = DB::table('data_excel_kwitansi as d')
            ->join('administrasi_kwitansi as a', 'a.id', '=', 'd.administrasi_kwitansi_id')
            ->where('d.status_matching', '!=', 'tidak_cocok')
            ->get(['d.penugasan_id', 'd.tanggal', 'd.nomor_kwitansi', 'd.data_administrasi',
                   'a.kegiatan_id', 'a.sub_kegiatan_id']);

        foreach ($kwitansi as $row) {
            $data    = json_decode($row->data_administrasi, true) ?: [];
            $nominal = (float) ($data['jumlah_nominal'] ?? 0);

            $petugasId = $row->penugasan_id
                ? ($petugasDariPenugasan[$row->penugasan_id] ?? null)
                : ($namaKeId[$norm($data['nama_pelaksana_perjalanan_dinas'] ?? '')] ?? null);

            if (!$petugasId || $nominal <= 0) {
                continue;
            }

            // Translok mengikuti bulan tanggal kwitansi.
            if (!$cocok(substr((string) $row->tanggal, 0, 7) ?: null)) {
                continue;
            }

            $siapkan($petugasId);
            $hasil[$petugasId]['translok'] += $nominal;
            $hasil[$petugasId]['detail'][] = [
                'kegiatan'   => $namaKegiatan[$row->kegiatan_id] ?? '-',
                'sub'        => $row->sub_kegiatan_id ? ($namaSub[$row->sub_kegiatan_id] ?? '-') : '-',
                'jenis'      => 'Translok',
                'keterangan' => trim(($data['lama_perjalanan'] ?? '') . ' · ' . ($data['daerah_tujuan_perjalanan_dinas'] ?? ''), ' ·')
                                . ($row->nomor_kwitansi ? ' · ' . $row->nomor_kwitansi : ''),
                'tanggal'    => $row->tanggal ? Carbon::parse($row->tanggal)->format('d/m/Y') : null,
                'nominal'    => $nominal,
            ];
        }

        $pendapatanPetugas = collect($hasil)
            ->map(function ($r) {
                $r['total']  = $r['honor'] + $r['translok'];
                $r['detail'] = collect($r['detail'])
                    ->sortBy([['jenis', 'asc'], ['kegiatan', 'asc']])
                    ->values()
                    ->all();
                return $r;
            })
            // Saat periode difilter, tampilkan hanya petugas yang punya pendapatan di periode itu.
            ->when($tahun || $bln, fn ($c) => $c->filter(fn ($r) => $r['total'] > 0))
            ->sortByDesc('total')
            ->values();

        $jumlahMelebihi = $pendapatanPetugas->where('total', '>=', $batasPendapatan)->count();

        // Label periode untuk judul.
        $periode = $bulan
            ? Carbon::parse($bulan . '-01')->locale('id')->translatedFormat('F Y')
            : 'Semua periode';

        $data = compact(
            'pendapatanPetugas',
            'batasPendapatan',
            'jumlahMelebihi',
            'bulan',
            'periode'
        );

        // Jika diminta mengunduh PDF.
        if ($request->query('format') === 'pdf') {
            $pdf = Pdf::loadView('pdf.pendapatan_petugas', $data)
                ->setPaper('a4', 'portrait');

            $namaFile = 'pendapatan-petugas-'
                . ($bulan ?: 'semua-periode')
                . '.pdf';

            return $pdf->download($namaFile);
        }

        return view('admin.pendapatan.index', $data);
        
    }
}