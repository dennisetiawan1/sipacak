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

        // Memisahkan kode dan nama anggaran.
        $program = $this->pisahkanKodeNama($daftar->program);
        $aktivitas = $this->pisahkanKodeNama($daftar->aktivitas);
        $kro = $this->pisahkanKodeNama($daftar->kro);
        $ro = $this->pisahkanKodeNama($daftar->ro);

        // Membentuk kode gabungan secara otomatis.
        $kodeAktivitas = $aktivitas['kode'];

        $kodeKro = implode('.', array_filter([
            $kodeAktivitas,
            $kro['kode'],
        ]));

        $kodeRo = implode('.', array_filter([
            $kodeAktivitas,
            $kro['kode'],
            $ro['kode'],
        ]));

        return [
            // IDENTITAS DAFTAR
            'judul' => $daftar->nama_daftar ?: $sub->nama_sub_kegiatan,
            'satker' => config('anggaran.satker'),
            'tahun' => $tahun,

            'program' => $this->formatKodeNama($daftar->program),

            'aktivitas' => $this->formatKodeNama($daftar->aktivitas),

            'kro' => $this->formatKodeNama(
                $daftar->kro,
                $kodeKro
            ),

            'ro' => $this->formatKodeNama(
                $daftar->ro,
                $kodeRo
            ),

            'komponen' => $this->formatKodeNama($daftar->komponen),

            'mata_anggaran' => $this->formatKodeNama(
                $daftar->mata_anggaran
            ),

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
     * Menyiapkan data untuk PDF Rekap Honor.
     */
    public function contentRekap(
        SubKegiatan $sub,
        DaftarHonor $daftar
    ): array {
        // Mengambil seluruh data honor tanpa filter bulan.
        $data = $this->content($sub, $daftar, null);

        // Mengambil periode resmi dari tabel sub_kegiatan.
        $tanggalMulai = $sub->tanggal_mulai;
        $tanggalSelesai = $sub->tanggal_selesai;

        // Membentuk informasi periode bulan.
        if ($tanggalMulai && $tanggalSelesai) {
            $awal = Carbon::parse($tanggalMulai)->locale('id');
            $akhir = Carbon::parse($tanggalSelesai)->locale('id');

            if ($awal->format('Y-m') === $akhir->format('Y-m')) {
                $bulan = $awal->translatedFormat('F Y');
            } else {
                $bulan = $awal->translatedFormat('F Y')
                    . ' - '
                    . $akhir->translatedFormat('F Y');
            }

            // Menghitung jumlah bulan kalender dalam periode.
            $jumlahBulan = $awal->copy()
                ->startOfMonth()
                ->diffInMonths(
                    $akhir->copy()->startOfMonth()
                ) + 1;
        } else {
            $bulan = '-';
            $jumlahBulan = 0;
        }

        // Data untuk identitas dan tabel halaman pertama.
        $data['jumlah_bulan'] = $jumlahBulan;
        $data['bulan'] = $bulan;

        $data['rekap_baris'] = [
            [
                'no' => 1,
                'uraian' => $data['uraian'] ?: 'Honor Petugas',
                'jumlah_bulan' => $jumlahBulan,
                'bruto' => $data['bruto'],
                'pph21' => $data['pph21'],
                'bersih' => $data['bersih'],
                'keterangan' => $data['keterangan'] ?: '-',
            ],
        ];

        return $data;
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

        // Ambil nomor rekening BSI jika kolomnya tersedia.
        $kolomRekening = Schema::hasColumn('petugas', 'nomor_rekening_bsi')
            ? 'pt.nomor_rekening_bsi'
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
                ) as upah_per_volume,

                COUNT(DISTINCT DATE_FORMAT(ph.tanggal, '%Y-%m'))
                    as jumlah_bulan_kegiatan
            ")
            ->groupBy(
                'p.petugas_id',
                'p.role',
                'pt.nama_lengkap',
                'pt.jenis_petugas'
            )
            ->when(
                Schema::hasColumn('petugas', 'nomor_rekening_bsi'),
                fn ($query) => $query->groupBy('pt.nomor_rekening_bsi')
            )
            ->orderBy('pt.nama_lengkap')
            ->get()
            ->toArray();
    }

    /**
     * Pilihan anggaran.
     */
    public function pilihanAnggaran(): array
    {
        return [
            '[054.01.GG] Program Penyediaan dan Pelayanan Informasi Statistik' => [

                '[2896] Analisis Statistik, Tata Kelola Data Statistik Pembangunan, dan Neraca Satelit' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[004] PUBLIKASI/LAPORAN ANALISIS STATISTIK DAN NERACA SATELIT' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                '[2897] Diseminasi, Pemberdayaan, dan Evaluasi Penyelenggaraan Statistik' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[004] LAYANAN STATISTIK TERPADU' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],

                        '[006] LAYANAN EDUKASI DAN PROMOSI STATISTIK' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],

                    '[FAE] Pemantauan dan Evaluasi serta Pelaporan' => [

                        '[004] EVALUASI PENYELENGGARAAN STATISTIK' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],

                    ],

                    '[QDB] Fasilitasi dan Pembinaan Lembaga ' => [

                        '[003] PEMBINAAN STATISTIK SEKTORAL' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],

                    ],
                ],

                '[2898] Penyediaan dan Pengembangan Statistik Neraca Pengeluaran' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[007] PUBLIKASI/LAPORAN STATISTIK NERACA PENGELUARAN' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                //
                '[2899] Penyediaan dan Pengembangan Statistik Neraca Produksi' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                '[2900] Pengembangan Metodologi Statistik dan Sains Data' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[005] Dokumen/Laporan Pengembangan Metodologi Statistik' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                '[2902] Penyediaan dan Pengembangan Statistik Distribusi' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[004] PUBLIKASI/LAPORAN STATISTIK DISTRIBUSI' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],

                        '[006] PUBLIKASI/LAPORAN SENSUS EKONOMI' => [

                            '[538] Pendataan Survei Ekonomi Terintegrasi' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[539] Pengolahan Survei Ekonomi Terintegrasi' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                '[2903] Penyediaan dan Pengembangan Statistik Harga' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[007] Publikasi/Laporan Survei Pola Konsumsi Rumah Tangga' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],

                        '[009] PUBLIKASI/LAPORAN STATISTIK HARGA' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                        ],
                    ],
                ],

                '[2902] Penyediaan dan Pengembangan Statistik Distribusi' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[004] PUBLIKASI/LAPORAN STATISTIK DISTRIBUSI' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],

                        '[006] PUBLIKASI/LAPORAN SENSUS EKONOMI' => [

                            '[538] Pendataan Survei Ekonomi Terintegrasi' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[539] Pengolahan Survei Ekonomi Terintegrasi' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                '[2904] Penyediaan dan Pengembangan Statistik Industri' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[006] PUBLIKASI/LAPORAN STATISTIK INDUSTRI' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                '[2905] Penyediaan dan Pengembangan Statistik Kependudukan dan Ketenagakerjaan' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[004] PUBLIKASI/LAPORAN SURVEI ANGKATAN KERJA NASIONAL' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                '[2906] Penyediaan dan Pengembangan Statistik Kesejahteraan Rakyat' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[005] PUBLIKASI/LAPORAN DATA TUNGGAL SOSIAL DAN EKONOMI NASIONAL' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],

                        '[006] PUBLIKASI/LAPORAN SURVEI SOSIAL EKONOMI NASIONAL' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                '[2907] Penyediaan dan Pengembangan Statistik Ketahanan Sosial' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[006] PUBLIKASI/LAPORAN STATISTIK KETAHANAN SOSIAL' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],

                        '[008] PUBLIKASI/LAPORAN PENDATAAN POTENSI DESA' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],

                    '[UBB] Fasilitasi dan Pembinaan Pemerintah Desa' => [

                        '[006] PEMBINAAN DESA CINTA STATISTIK' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                '[2908] Penyediaan dan Pengembangan Statistik Jasa' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[004] PUBLIKASI/LAPORAN STATISTIK JASA' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],

                        '[009] PUBLIKASI/LAPORAN STATISTIK E-COMMERCE' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                '[8130] Penyediaan dan Pengembangan Statistik Sumber Daya Hayati' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[005] PUBLIKASI/LAPORAN STATISTIK PETERNAKAN, PERIKANAN, DAN KEHUTANAN' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],

                        '[007] PUBLIKASI/ LAPORAN STATISTIK TANAMAN PANGAN' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],

                        '[008] PUBLIKASI/LAPORAN STATISTIK HORTIKULTURA DAN PERKEBUNAN' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],

                '[8131] Penyediaan dan Pengembangan Statistik Sumber Daya Mineral dan Konstruksi' => [

                    '[BMA] Data dan Informasi Publik' => [

                        '[005] PUBLIKASI/LAPORAN STATISTIK SUMBER DAYA MINERAL DAN KONSTRUKSI' => [

                            '[005] Dukungan Penyelenggaraan Tugas dan Fungsi Unit' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[524113] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[051] PERSIAPAN' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[052] PENGUMPULAN DATA' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],

                            '[053] PENGOLAHAN DAN ANALISIS' => [
                                '[521213] Belanja Honor Output Kegiatan',
                                '[521213] Belanja Perjalanan Dinas Dalam Kota'
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Memisahkan kode dan nama dari format [KODE] Nama.
     */
    private function pisahkanKodeNama(?string $value): array
    {
        $value = trim($value ?? '');

        if (preg_match('/^\[([^\]]+)\]\s*(.*)$/', $value, $matches)) {
            return [
                'kode' => trim($matches[1]),
                'nama' => trim($matches[2]),
            ];
        }

        return [
            'kode' => '',
            'nama' => $value,
        ];
    }

    /**
     * Membuat format Nama (Kode).
     */
    private function formatKodeNama(
        ?string $nama,
        ?string $kodeGabungan = null
    ): string {
        $bagian = $this->pisahkanKodeNama($nama);

        $kode = $kodeGabungan ?: $bagian['kode'];

        if ($bagian['nama'] === '') {
            return $kode ? "($kode)" : '-';
        }

        return $kode
            ? $bagian['nama'] . " ($kode)"
            : $bagian['nama'];
    }

    /**
     * Mengambil nomor rekening BSI petugas.
     */
    public function rekening(int $petugasId): ?array
    {
        if (!Schema::hasColumn('petugas', 'nomor_rekening_bsi')) {
            return null;
        }

        $nomorRekening = DB::table('petugas')
            ->where('id', $petugasId)
            ->value('nomor_rekening_bsi');

        return $nomorRekening
            ? [
                'nomor' => $nomorRekening,
                'bank' => 'BSI',
            ]
            : null;
    }
}