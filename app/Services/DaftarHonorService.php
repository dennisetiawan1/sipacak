<?php

namespace App\Services;

use App\Models\DaftarHonor;
use App\Models\SubKegiatan;
use App\Support\TerbilangAngka;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DaftarHonorService
{
    /**
     * Menghitung rekap honor sub kegiatan.
     */
    public function rekap(SubKegiatan $sub, ?string $bulan = null): array
    {
        $q = DB::table('progress_honor as ph')
            ->join('penugasan as p', 'p.id', '=', 'ph.penugasan_id')
            ->where('p.sub_kegiatan_id', $sub->id);

        if ($bulan) {
            $awal = Carbon::parse($bulan . '-01')->startOfMonth();

            $q->whereBetween('ph.tanggal', [
                $awal->toDateString(),
                $awal->copy()->endOfMonth()->toDateString(),
            ]);
        }

        $r = $q->selectRaw(
            'COALESCE(SUM(ph.jumlah), 0) as jumlah,
             COALESCE(SUM(ph.nominal), 0) as bruto,
             COUNT(DISTINCT p.petugas_id) as petugas,
             COUNT(ph.id) as laporan'
        )->first();

        return [
            'jumlah' => (int) $r->jumlah,
            'bruto' => (float) $r->bruto,
            'petugas' => (int) $r->petugas,
            'laporan' => (int) $r->laporan,
        ];
    }

    /**
     * Mengambil atau membuat data daftar honor.
     */
    public function daftar(SubKegiatan $sub): DaftarHonor
    {
        return DaftarHonor::firstOrNew(
            ['sub_kegiatan_id' => $sub->id],
            ['kegiatan_id' => $sub->kegiatan_id]
        );
    }

    /**
     * Menyiapkan seluruh data untuk halaman daftar honor.
     */
    public function content(
        SubKegiatan $sub,
        DaftarHonor $daftar,
        ?string $bulan = null
    ): array {
        $r = $this->rekap($sub, $bulan);

        // PPH dan jumlah bersih keseluruhan.
        $pph = (float) $daftar->pph21;
        $bersih = max(0, $r['bruto'] - $pph);

        // Mengambil rincian setiap petugas.
        $rincianPetugas = $this->rincianPetugas($sub, $bulan);

        // Pembagian PPH secara proporsional berdasarkan bruto.
        $totalBrutoRincian = collect($rincianPetugas)->sum('bruto');
        $sisaPph = $pph;
        $jumlahPetugas = count($rincianPetugas);

        foreach ($rincianPetugas as $index => $item) {
            if ($totalBrutoRincian > 0 && $r['bruto'] > 0) {
                if ($index === $jumlahPetugas - 1) {
                    $potongan = $sisaPph;
                } else {
                    $potongan = round(
                        $pph * ($item->bruto / $totalBrutoRincian)
                    );

                    $potongan = min($potongan, $sisaPph);
                }
            } else {
                $potongan = 0;
            }

            $item->pph21 = max(0, $potongan);

            $item->diterima = max(
                0,
                $item->bruto - $item->pph21
            );

            $sisaPph -= $item->pph21;
        }

        // Tahun dan tanggal dokumen.
        $tahun = $daftar->tahun_anggaran
            ?? $sub->tanggal_mulai?->format('Y')
            ?? now()->format('Y');

        $tanggal = ($daftar->tanggal_dokumen ?? now())
            ->copy()
            ->locale('id');

        return [
            // IDENTITAS DAFTAR
            'judul' => $daftar->nama_daftar ?: $sub->nama_sub_kegiatan,
            'satker' => config('anggaran.satker'),
            'tahun' => $tahun,
            'program' => $daftar->program,
            'aktivitas' => $daftar->aktivitas,
            'kro' => $daftar->kro,
            'ro' => $daftar->ro,
            'komponen' => $daftar->komponen,
            'mata_anggaran' => config('anggaran.mata_anggaran'),

            // DATA HALAMAN 1
            'uraian' => $daftar->uraian ?: $sub->nama_sub_kegiatan,
            'keterangan' => $daftar->keterangan,
            'jumlah' => $r['jumlah'],
            'bruto' => $r['bruto'],
            'pph21' => $pph,
            'bersih' => $bersih,

            'terbilang' => mb_convert_case(
                TerbilangAngka::kata((int) round($bersih)),
                MB_CASE_TITLE,
                'UTF-8'
            ) . ' Rupiah',

            // STATISTIK
            'jumlah_petugas' => $r['petugas'],
            'jumlah_laporan' => $r['laporan'],

            // DATA HALAMAN 2
            'rincian_petugas' => $rincianPetugas,

            // TANGGAL DAN TANDA TANGAN
            'kota' => $daftar->kota ?: 'Indralaya',
            'tanggal_dokumen' => $tanggal->translatedFormat('j F Y'),

            'ppk' => [
                'nama' => $daftar->ppk_nama,
                'nip' => $daftar->ppk_nip,
            ],

            'bendahara' => [
                'nama' => $daftar->bendahara_nama,
                'nip' => $daftar->bendahara_nip,
            ],

            'pembuat_daftar' => [
                'nama' => $daftar->pembuat_daftar,
                'nip' => $daftar->pembuat_daftar_nip,
                'jabatan' => 'Pembuat Daftar',
            ],
        ];
    }

    /**
     * Mengambil rincian honor setiap petugas.
     */
    private function rincianPetugas(
        SubKegiatan $sub,
        ?string $bulan = null
    ): array {
        $q = DB::table('progress_honor as ph')
            ->join('penugasan as p', 'p.id', '=', 'ph.penugasan_id')
            ->join('petugas as pt', 'pt.id', '=', 'p.petugas_id')
            ->where('p.sub_kegiatan_id', $sub->id);

        if ($bulan) {
            $awal = Carbon::parse($bulan . '-01')->startOfMonth();

            $q->whereBetween('ph.tanggal', [
                $awal->toDateString(),
                $awal->copy()->endOfMonth()->toDateString(),
            ]);
        }

        // Ambil nomor rekening jika kolomnya tersedia.
        $kolomRekening = Schema::hasColumn('petugas', 'nomor_rekening')
            ? 'pt.nomor_rekening'
            : 'NULL';

        return $q->selectRaw("
                p.petugas_id,
                p.role as jabatan,
                pt.nama_lengkap as nama,
                pt.jenis_petugas as gol,
                {$kolomRekening} as nomor_rekening,

                COALESCE(SUM(ph.jumlah), 0)
                    as volume,

                COALESCE(SUM(ph.nominal), 0)
                    as bruto,

                COALESCE(
                    SUM(ph.nominal) / NULLIF(SUM(ph.jumlah), 0),
                    0
                ) as upah_per_volume
            ")
            ->groupBy(
                'p.petugas_id',
                'p.role',
                'pt.nama_lengkap',
                'pt.jenis_petugas'
            )
            ->when(
                Schema::hasColumn('petugas', 'nomor_rekening'),
                fn ($query) => $query->groupBy('pt.nomor_rekening')
            )
            ->orderBy('pt.nama_lengkap')
            ->get()
            ->toArray();
    }

    public function rekening(int $petugasId): ?array
        {
            if (!Schema::hasColumn('petugas', 'nomor_rekening')) { // GANTI sesuai kolom teman Anda
                return null;
            }

            $p = DB::table('petugas')->where('id', $petugasId)->first(['nomor_rekening', 'nama_bank']);

            return $p ? ['nomor' => $p->nomor_rekening, 'bank' => $p->nama_bank] : null;
        }
}