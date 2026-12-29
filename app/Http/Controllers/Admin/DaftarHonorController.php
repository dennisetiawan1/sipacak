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
        return $this->renderIndex($request, $kegiatan, $subKegiatan, $service);
    }

    public function kegiatanIndex(
        Request $request,
        Kegiatan $kegiatan,
        DaftarHonorService $service
    ) {
        return $this->renderIndex($request, $kegiatan, null, $service);
    }

    private function renderIndex(
        Request $request,
        Kegiatan $kegiatan,
        ?SubKegiatan $subKegiatan,
        DaftarHonorService $service
    ) {
        $this->guard($kegiatan, $subKegiatan);
        $scope = $subKegiatan ?? $kegiatan;
        $bulan = $this->bulan($request);
        $daftar = $service->daftar($scope);
        $c = $service->content($scope, $daftar, $bulan);
        $scopeName = $subKegiatan?->nama_sub_kegiatan ?? $kegiatan->nama_kegiatan;

        $pilihan = $service->pilihanAnggaran();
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
                'scopeName',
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
        return $this->save($request, $kegiatan, $subKegiatan, $service);
    }

    public function kegiatanUpdate(
        Request $request,
        Kegiatan $kegiatan,
        DaftarHonorService $service
    ) {
        return $this->save($request, $kegiatan, null, $service);
    }

    private function save(
        Request $request,
        Kegiatan $kegiatan,
        ?SubKegiatan $subKegiatan,
        DaftarHonorService $service
    ) {
        $this->guard($kegiatan, $subKegiatan);
        $data = $request->validate([
            'nama_daftar' => ['required', 'string', 'max:255'],

            // Dropdown anggaran.
            'program' => [
                'nullable',
                Rule::in(array_keys($service->pilihanAnggaran())),
            ],
            'aktivitas' => ['nullable', 'string'],
            'kro' => ['nullable', 'string'],
            'ro' => ['nullable', 'string'],
            'komponen' => ['nullable', 'string'],
            'mata_anggaran' => ['nullable', 'string'],

            'tahun_anggaran' => [
                'required',
                'integer',
                'min:2000',
                'max:2100',
            ],

            'uraian' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'pph21' => ['nullable', 'numeric', 'min:0'],
            'kota' => ['nullable', 'string', 'max:100'],
            'tanggal_dokumen' => ['nullable', 'date'],
            'ppk_nama' => ['nullable', 'string', 'max:150'],
            'ppk_nip' => ['nullable', 'string', 'max:30'],
            'bendahara_nama' => ['nullable', 'string', 'max:150'],
            'bendahara_nip' => ['nullable', 'string', 'max:30'],
            'pembuat_daftar' => ['nullable', 'string', 'max:150'],
            'pembuat_daftar_nip' => ['nullable', 'string', 'max:30'],
        ]);

        $data['pph21'] = $data['pph21'] ?? 0;

        $daftar = $service->daftar($subKegiatan ?? $kegiatan);
        $daftar->fill($data)->save();

        $route = $subKegiatan ? 'admin.daftar-honor.index' : 'admin.kegiatan.daftar-honor.index';
        $parameters = [
            'kegiatan' => $kegiatan,
            'bulan' => $request->input('bulan'),
        ];
        if ($subKegiatan) {
            $parameters['subKegiatan'] = $subKegiatan;
        }

        return redirect()->route($route, $parameters)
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
        return $this->renderPdf($request, $kegiatan, $subKegiatan, $service);
    }

    public function kegiatanPdf(
        Request $request,
        Kegiatan $kegiatan,
        DaftarHonorService $service
    ) {
        return $this->renderPdf($request, $kegiatan, null, $service);
    }

    public function pdfRekap(
        Request $request,
        Kegiatan $kegiatan,
        SubKegiatan $subKegiatan,
        DaftarHonorService $service
    ) {
        return $this->renderPdfRekap($kegiatan, $subKegiatan, $service);
    }

    public function kegiatanPdfRekap(
        Kegiatan $kegiatan,
        DaftarHonorService $service
    ) {
        return $this->renderPdfRekap($kegiatan, null, $service);
    }

    private function renderPdfRekap(
        Kegiatan $kegiatan,
        ?SubKegiatan $subKegiatan,
        DaftarHonorService $service
    ) {
        $this->guard($kegiatan, $subKegiatan);
        $scope = $subKegiatan ?? $kegiatan;
        $c = $service->contentRekap($scope, $service->daftar($scope));

        // Halaman 1: LANDSCAPE.
        $pdfHalaman1 = Pdf::loadView('pdf.rekap-honor', [
            'c' => $c,
            'halaman' => 1,
        ])
            ->setPaper('a4', 'landscape')
            ->output();

        // Halaman 2: PORTRAIT.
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

        $namaScope = $subKegiatan?->nama_sub_kegiatan ?? $kegiatan->nama_kegiatan;
        $namaFile = 'Rekap_Honor_' . Str::slug($namaScope) . '.pdf';

        return response($hasilPdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $namaFile . '"',
        ]);
    }

    private function renderPdf(
        Request $request,
        Kegiatan $kegiatan,
        ?SubKegiatan $subKegiatan,
        DaftarHonorService $service
    ) {
        $this->guard($kegiatan, $subKegiatan);
        $scope = $subKegiatan ?? $kegiatan;
        $c = $service->content($scope, $service->daftar($scope), $this->bulan($request));
        $halamanSatu = Pdf::loadView('pdf.daftar-honor', [
            'c' => $c,
            'halaman' => 1,
        ])->setPaper('a4', 'landscape')->output();
        $halamanDua = Pdf::loadView('pdf.daftar-honor', [
            'c' => $c,
            'halaman' => 2,
        ])->setPaper('a4', 'portrait')->output();

        $gabungan = new Fpdi();
        $gabungan->setPrintHeader(false);
        $gabungan->setPrintFooter(false);
        $gabungan->SetMargins(0, 0, 0);
        $gabungan->SetAutoPageBreak(false, 0);

        foreach ([$halamanSatu, $halamanDua] as $isiPdf) {
            $jumlahHalaman = $gabungan->setSourceFile(StreamReader::createByString($isiPdf));
            for ($i = 1; $i <= $jumlahHalaman; $i++) {
                $template = $gabungan->importPage($i);
                $ukuran = $gabungan->getTemplateSize($template);
                $gabungan->AddPage($ukuran['orientation'], [$ukuran['width'], $ukuran['height']]);
                $gabungan->useTemplate($template);
            }
        }

        $namaScope = $subKegiatan?->nama_sub_kegiatan ?? $kegiatan->nama_kegiatan;
        $namaFile = 'Daftar_Honor_' . Str::slug($namaScope) . '.pdf';

        return response($gabungan->Output('Kelola Daftar'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $namaFile . '"',
        ]);
    }

    private function guard(
        Kegiatan $kegiatan,
        ?SubKegiatan $subKegiatan
    ): void {
        if ($subKegiatan) {
            abort_unless((int) $subKegiatan->kegiatan_id === (int) $kegiatan->id, 404);
            abort_unless(
                in_array($subKegiatan->jenis_pengaturan, ['honor', 'honor-translok'], true),
                404,
                'Daftar Honor hanya tersedia untuk kegiatan berjenis Honor.'
            );
            return;
        }

        abort_unless(
            $kegiatan->mode_pengelolaan === 'langsung' &&
            in_array($kegiatan->jenis_pengaturan, ['honor', 'honor-translok'], true),
            404,
            'Daftar Honor hanya tersedia untuk kegiatan berjenis Honor.'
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