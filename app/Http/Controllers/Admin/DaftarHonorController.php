<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use App\Services\DaftarHonorService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use setasign\Fpdi\Tcpdf\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

class DaftarHonorController extends Controller
{
    public function index(
        Request $request,
        Kegiatan $kegiatan,
        SubKegiatan $subKegiatan,
        DaftarHonorService $service
    ) {
        $this->guard($kegiatan, $subKegiatan);

        $bulan = $this->bulan($request);
        $daftar = $service->daftar($subKegiatan);

        $c = $service->content(
            $subKegiatan,
            $daftar,
            $bulan
        );

        // Pilihan anggaran dari Service.
        $pilihan = $service->pilihanAnggaran();

        // Nilai anggaran yang sudah tersimpan.
        $nilaiAnggaran = [
            'program' => $daftar->program,
            'aktivitas' => $daftar->aktivitas,
            'kro' => $daftar->kro,
            'ro' => $daftar->ro,
            'komponen' => $daftar->komponen,
            'mata_anggaran' => $daftar->mata_anggaran,
        ];

        return view(
            'admin.daftar-honor.index',
            compact(
                'kegiatan',
                'subKegiatan',
                'daftar',
                'bulan',
                'c',
                'pilihan',
                'nilaiAnggaran'
            )
        );
    }

    public function update(
        Request $request,
        Kegiatan $kegiatan,
        SubKegiatan $subKegiatan,
        DaftarHonorService $service
    ) {
        $this->guard($kegiatan, $subKegiatan);

        $data = $request->validate([
            'nama_daftar' => [
                'required',
                'string',
                'max:255',
            ],

            'program' => [
                'nullable',
                Rule::in(config('anggaran.program', [])),
            ],

            'aktivitas' => [
                'nullable',
                Rule::in(config('anggaran.aktivitas', [])),
            ],

            'kro' => [
                'nullable',
                Rule::in(config('anggaran.kro', [])),
            ],

            'ro' => [
                'nullable',
                Rule::in(config('anggaran.ro', [])),
            ],

            'komponen' => [
                'nullable',
                Rule::in(config('anggaran.komponen', [])),
            ],

            'mata_anggaran' => [
                'nullable',
                'string',
            ],

            'tahun_anggaran' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
            ],

            'uraian' => [
                'required',
                'string',
                'max:255',
            ],

            'keterangan' => [
                'nullable',
                'string',
                'max:255',
            ],

            'pph21' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'kota' => [
                'nullable',
                'string',
                'max:100',
            ],

            'tanggal_dokumen' => [
                'nullable',
                'date',
            ],

            'ppk_nama' => [
                'nullable',
                'string',
                'max:150',
            ],

            'ppk_nip' => [
                'nullable',
                'string',
                'max:30',
            ],

            'bendahara_nama' => [
                'nullable',
                'string',
                'max:150',
            ],

            'bendahara_nip' => [
                'nullable',
                'string',
                'max:30',
            ],

            'pembuat_daftar' => [
                'nullable',
                'string',
                'max:150',
            ],

            'pembuat_daftar_nip' => [
                'nullable',
                'string',
                'max:30',
            ],
        ]);

        $data['pph21'] = $data['pph21'] ?? 0;

        $daftar = $service->daftar($subKegiatan);
        $daftar->fill($data)->save();

        return redirect()
            ->route('admin.daftar-honor.index', [
                $kegiatan,
                $subKegiatan,
                'bulan' => $request->input('bulan'),
            ])
            ->with(
                'status',
                'Kop dan data Daftar Honor berhasil disimpan.'
            );
    }

    public function pdf(
        Request $request,
        Kegiatan $kegiatan,
        SubKegiatan $subKegiatan,
        DaftarHonorService $service
    ) {
        $this->guard($kegiatan, $subKegiatan);

        $c = $service->content(
            $subKegiatan,
            $service->daftar($subKegiatan),
            $this->bulan($request)
        );

        // PDF halaman 1: LANDSCAPE.
        $pdfHalaman1 = Pdf::loadView('pdf.daftar-honor', [
            'c' => $c,
            'halaman' => 1,
        ])
            ->setPaper('a4', 'landscape')
            ->output();

        // PDF halaman 2: PORTRAIT.
        $pdfHalaman2 = Pdf::loadView('pdf.daftar-honor', [
            'c' => $c,
            'halaman' => 2,
        ])
            ->setPaper('a4', 'portrait')
            ->output();

        $gabungan = new Fpdi();

        $gabungan->setPrintHeader(false);
        $gabungan->setPrintFooter(false);
        $gabungan->SetMargins(0, 0, 0);
        $gabungan->SetAutoPageBreak(false, 0);

        foreach ([$pdfHalaman1, $pdfHalaman2] as $isiPdf) {
            $jumlahHalaman = $gabungan->setSourceFile(
                StreamReader::createByString($isiPdf)
            );

            for ($i = 1; $i <= $jumlahHalaman; $i++) {
                $template = $gabungan->importPage($i);
                $ukuran = $gabungan->getTemplateSize($template);

                $gabungan->AddPage(
                    $ukuran['orientation'],
                    [$ukuran['width'], $ukuran['height']]
                );

                $gabungan->useTemplate($template);
            }
        }

        $hasilPdf = $gabungan->Output('Kelola Daftar');

        $namaFile = 'Daftar_Honor_' .
            Str::slug($subKegiatan->nama_sub_kegiatan) .
            '.pdf';

        return response($hasilPdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' =>
                'attachment; filename="' . $namaFile . '"',
        ]);
    }

    public function pdfRekap(
        Request $request,
        Kegiatan $kegiatan,
        SubKegiatan $subKegiatan,
        DaftarHonorService $service
    ) {
        $this->guard($kegiatan, $subKegiatan);

        // Mengambil seluruh periode tanpa filter bulan.
        $c = $service->contentRekap(
            $subKegiatan,
            $service->daftar($subKegiatan)
        );

        $pdfHalaman1 = Pdf::loadView('pdf.rekap-honor', [
            'c' => $c,
            'halaman' => 1,
        ])
            ->setPaper('a4', 'landscape')
            ->output();

        $pdfHalaman2 = Pdf::loadView('pdf.rekap-honor', [
            'c' => $c,
            'halaman' => 2,
        ])
            ->setPaper('a4', 'portrait')
            ->output();

        $gabungan = new Fpdi();

        $gabungan->setPrintHeader(false);
        $gabungan->setPrintFooter(false);
        $gabungan->SetMargins(0, 0, 0);
        $gabungan->SetAutoPageBreak(false, 0);

        foreach ([$pdfHalaman1, $pdfHalaman2] as $isiPdf) {
            $jumlahHalaman = $gabungan->setSourceFile(
                StreamReader::createByString($isiPdf)
            );

            for ($i = 1; $i <= $jumlahHalaman; $i++) {
                $template = $gabungan->importPage($i);
                $ukuran = $gabungan->getTemplateSize($template);

                $gabungan->AddPage(
                    $ukuran['orientation'],
                    [$ukuran['width'], $ukuran['height']]
                );

                $gabungan->useTemplate($template);
            }
        }

        $hasilPdf = $gabungan->Output('Rekap Honor');

        $namaFile = 'Rekap_Honor_' .
            Str::slug($subKegiatan->nama_sub_kegiatan) .
            '.pdf';

        return response($hasilPdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' =>
                'attachment; filename="' . $namaFile . '"',
        ]);
    }

    private function guard(
        Kegiatan $kegiatan,
        SubKegiatan $subKegiatan
    ): void {
        abort_unless(
            (int) $subKegiatan->kegiatan_id === (int) $kegiatan->id,
            404
        );

        abort_unless(
            $subKegiatan->jenis_pengaturan === 'honor',
            404,
            'Daftar Honor hanya tersedia untuk sub kegiatan berjenis honor.'
        );
    }

    /**
     * Filter bulan (Y-m).
     * Kosong = seluruh periode.
     */
    private function bulan(Request $request): ?string
    {
        $bulan = (string) $request->query(
            'bulan',
            $request->input('bulan', '')
        );

        return preg_match(
            '/^\d{4}-(0[1-9]|1[0-2])$/',
            $bulan
        ) ? $bulan : null;
    }
}
