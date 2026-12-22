<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use App\Services\DaftarTranslokService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use setasign\Fpdi\Tcpdf\Fpdi;

class DaftarTranslokController extends Controller
{
    public function index(Request $request, Kegiatan $kegiatan, SubKegiatan $subKegiatan, DaftarTranslokService $service)
    {
        $this->guard($kegiatan, $subKegiatan);
        $bulan = $this->bulan($request);
        $daftar = $service->daftar($subKegiatan);
        $c = $service->content($subKegiatan, $daftar, $bulan);
        $pilihan = config('anggaran');

        return view('admin.daftar-translok.index', compact('kegiatan', 'subKegiatan', 'daftar', 'bulan', 'c', 'pilihan'));
    }

    public function update(Request $request, Kegiatan $kegiatan, SubKegiatan $subKegiatan, DaftarTranslokService $service)
    {
        $this->guard($kegiatan, $subKegiatan);
        $data = $request->validate([
            'nama_daftar' => 'required|string|max:255',
            'tahun_anggaran' => 'required|integer|min:2000|max:2100',
            'program' => ['nullable', Rule::in(config('anggaran.program'))],
            'aktivitas' => ['nullable', Rule::in(config('anggaran.aktivitas'))],
            'kro' => ['nullable', Rule::in(config('anggaran.kro'))],
            'ro' => ['nullable', Rule::in(config('anggaran.ro'))],
            'komponen' => ['nullable', Rule::in(config('anggaran.komponen'))],
            'sub_komponen' => 'nullable|string|max:255',
            'akun' => 'nullable|string|max:255',
            'uraian' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string|max:255',
            'pph21' => 'nullable|numeric|min:0',
            'kota' => 'nullable|string|max:100',
            'tanggal_dokumen' => 'nullable|date',
            'bulan_lunas' => 'nullable|string|max:40',
            'ppk_nama' => 'nullable|string|max:150',
            'ppk_nip' => 'nullable|string|max:30',
            'bendahara_nama' => 'nullable|string|max:150',
            'bendahara_nip' => 'nullable|string|max:30',
            'pembuat_daftar' => 'nullable|string|max:150',
            'pembuat_daftar_nip' => 'nullable|string|max:30',
        ]);

        $daftar = $service->daftar($subKegiatan);
        $daftar->fill($data)->save();

        return redirect()->route('admin.daftar-translok.index', [$kegiatan, $subKegiatan, 'bulan' => $request->input('bulan')])
            ->with('status', 'Pengaturan Daftar Translok berhasil disimpan.');
    }

    public function pdf(Request $request, Kegiatan $kegiatan, SubKegiatan $subKegiatan, DaftarTranslokService $service)
    {
        $this->guard($kegiatan, $subKegiatan);
        $c = $service->content($subKegiatan, $service->daftar($subKegiatan), $this->bulan($request));

        $pdf = new Fpdi('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(10, 7, 10);
        $pdf->SetAutoPageBreak(true, 8);
        $pdf->SetCreator('SIPACAK');
        $pdf->SetAuthor('BPS Kabupaten Ogan Ilir');
        $pdf->SetTitle('Daftar Translok');
        // Dokumen acuan menggunakan karakter serif (Times New Roman), bukan sans-serif.
        $pdf->SetFont('times', '', 8);
        $pdf->setCellHeightRatio(1.08);

        $e = static fn ($value) => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $rp = static fn ($value) => number_format((float) $value, 0, ',', '.');
        $dash = static fn ($value) => ((float) $value > 0 ? $rp($value) : '-');
        $unitBruto = (int) $c['jumlah'] > 0 ? ((float) $c['bruto'] / (int) $c['jumlah']) : 0;
        $unitPph = (int) $c['jumlah'] > 0 ? ((float) $c['pph21'] / (int) $c['jumlah']) : 0;

        $metadataRows = [
            ['Daftar', $c['judul']],
            ['Satker', $c['satker']],
            ['Tahun Anggaran', $c['tahun']],
            ['Program', $c['program']],
            ['Aktivitas', $c['aktivitas']],
            ['KRO', $c['kro']],
            ['RO', $c['ro']],
            ['Komponen', $c['komponen']],
            ['Sub Komponen', $c['sub_komponen']],
            ['Akun', $c['akun']],
        ];
        $buildMetadata = static function (array $rows) use ($e): string {
            $html = '<table border="0" cellpadding="0.45" cellspacing="0" width="100%" style="font-family:times;font-size:8pt;font-weight:bold;line-height:1.02;">';
            foreach ($rows as [$label, $value]) {
                $html .= '<tr>'
                    . '<td border="0" width="28%">' . $e($label) . '</td>'
                    . '<td border="0" width="2%">:</td>'
                    . '<td border="0" width="70%">' . $e($value) . '</td>'
                    . '</tr>';
            }
            return $html . '</table>';
        };
        $metadata = $buildMetadata($metadataRows);
        $metadataRincian = $buildMetadata(array_slice($metadataRows, 1));

        $signature = static function (array $c) use ($e): string {
            return '<table border="0" cellpadding="0" cellspacing="0" width="100%" style="font-family:times;font-size:8pt;line-height:1.05;">'
                . '<tr>'
                . '<td border="0" width="33.33%" align="center">Bendahara Pengeluaran<br/>' . $e($c['satker'])
                . '<br/><br/><br/><br/><b><u>' . $e($c['bendahara']['nama']) . '</u></b><br/>NIP. ' . $e($c['bendahara']['nip']) . '</td>'
                . '<td border="0" width="33.34%" align="center">Setuju Dibayar<br/>Pejabat Pembuat Komitmen<br/>' . $e($c['satker'])
                . '<br/><br/><br/><br/><b><u>' . $e($c['ppk']['nama']) . '</u></b><br/>NIP. ' . $e($c['ppk']['nip']) . '</td>'
                . '<td border="0" width="33.33%" align="center">' . $e($c['kota']) . ', ' . $e($c['tanggal_dokumen'])
                . '<br/>Pembuat Daftar<br/><br/><br/><br/><b><u>' . $e($c['pembuat']['nama']) . '</u></b><br/>NIP. ' . $e($c['pembuat']['nip']) . '</td>'
                . '</tr></table>';
        };

        // HALAMAN 1 — rekapitulasi. Ukuran font, kolom, dan jarak mengikuti lembar contoh.
        $pdf->AddPage('L', 'A4');
        $pdf->SetFont('times', 'B', 8);
        $html = $metadata . '<br/><br/>';
        $html .= '<table border="1" bordercolor="#333333" cellpadding="4" cellspacing="0" width="100%" style="font-family:times;font-size:8pt;line-height:1.08;">'
            . '<tr bgcolor="#ffffff" align="center" style="font-weight:bold;">'
            . '<th width="3.5%">No</th><th width="32%">Uraian</th><th width="7%">Jumlah</th>'
            . '<th width="12.5%">Jumlah Bruto<br/>(Rp)</th><th width="11%">PPH 21<br/>(Rp)</th>'
            . '<th width="11%">Jumlah Bersih<br/>(Rp)</th><th width="23%">Keterangan</th></tr>'
            . '<tr align="center" style="font-size:7.5pt;">'
            . '<td>(1)</td><td>(2)</td><td>(3)</td><td>(4)</td><td>(5)</td><td>(6)</td><td>(7)</td></tr>'
            . '<tr style="font-size:8pt;">'
            . '<td align="center">1</td><td>' . $e($c['uraian']) . '</td>'
            . '<td align="center">' . (int) $c['jumlah'] . '</td>'
            . '<td align="right">' . $rp($unitBruto) . '</td>'
            . '<td align="center">' . $dash($unitPph) . '</td>'
            . '<td align="right">' . $rp($c['bersih']) . '</td><td>' . $e($c['keterangan']) . '</td></tr>'
            . '<tr style="font-weight:bold;font-size:8pt;">'
            . '<td colspan="3" align="center">Jumlah</td>'
            . '<td align="right">' . $rp($unitBruto) . '</td>'
            . '<td align="center">' . $dash($unitPph) . '</td>'
            . '<td align="right">' . $rp($c['bersih']) . '</td><td bgcolor="#dce6f5"></td></tr></table>'
            . '<br/><b>Terbilang : ' . $e($c['terbilang']) . '</b>'
            . '<br/><br/>Lunas Pada ' . $e($c['bulan_lunas'])
            . '<br/><br/><br/>' . $signature($c);
        $pdf->writeHTML($html, true, false, true, false, '');

        // HALAMAN 2 — rincian pengeluaran riil.
        $pdf->AddPage('L', 'A4');
        $pdf->SetFont('times', 'B', 8);
        // Halaman 2 mengikuti referensi: judul rata kiri, metadata rapat,
        // lalu tabel rincian dengan header biru muda dan ukuran huruf lebih padat.
        // Beri ruang napas lebih pada halaman rincian tanpa mengubah ukuran font/proporsi kolom.
        $metadataRincian = str_replace(
            ['cellpadding="0.45"', 'line-height:1.02'],
            ['cellpadding="0.8"', 'line-height:1.12'],
            $metadataRincian
        );
        $html2 = '<div align="left" style="font-family:times;font-size:9pt;font-weight:bold;">' . $e($c['judul']) . '</div>'
            . '<br/><br/>' . $metadataRincian . '<br/><br/>';
        $html2 .= '<table border="1" bordercolor="#333333" cellpadding="2.8" cellspacing="0" width="100%" style="font-family:times;font-size:7pt;line-height:1.14;">'
            . '<tr bgcolor="#dce6f5" align="center" style="font-weight:bold;font-size:7pt;">'
            . '<th width="3.5%">No</th><th width="17%">Nama Pelaksana<br/>Perjalanan Dinas</th>'
            . '<th width="7%">Bertugas<br/>Sebagai</th><th width="9%">Tanggal Tugas</th>'
            . '<th width="12%">Asal Penugasan</th><th width="14%">Daerah Tujuan<br/>Perjalanan Dinas</th>'
            . '<th width="6%">Lama<br/>Perjalanan</th><th width="8.5%">Transport<br/>Asal (Rp)</th>'
            . '<th width="8.5%">Transport<br/>Tujuan (Rp)</th><th width="8%">Jumlah<br/>(Rp)</th>'
            . '<th width="6.5%">No Rekening<br/>BSI</th></tr>'
            . '<tr align="center" style="font-size:6.7pt;line-height:1.12;">';
        for ($i = 1; $i <= 11; $i++) {
            $html2 .= '<td>(' . $i . ')</td>';
        }
        $html2 .= '</tr>';

        foreach ($c['rincian'] as $index => $row) {
            $html2 .= '<tr style="font-size:7pt;line-height:1.14;">'
                . '<td align="center">' . ($index + 1) . '</td>'
                . '<td>' . $e($row->nama) . '</td>'
                . '<td align="center">' . $e($row->jabatan) . '</td>'
                . '<td align="center">' . $e($row->tanggal) . '</td>'
                . '<td>' . $e($row->asal) . '</td>'
                . '<td>' . $e($row->tujuan) . '</td>'
                . '<td align="center">' . $e($row->lama) . '</td>'
                . '<td align="right">' . $rp($row->transport_asal) . '</td>'
                . '<td align="right">' . $rp($row->transport_tujuan) . '</td>'
                . '<td align="right">' . $rp($row->jumlah) . '</td>'
                . '<td align="center">' . $e($row->rekening) . '</td>'
                . '</tr>';
        }

        $html2 .= '<tr bgcolor="#dce6f5" style="font-weight:bold;font-size:7pt;line-height:1.14;">'
            . '<td colspan="6" align="center">Jumlah</td>'
            . '<td align="center">' . (int) $c['jumlah'] . '</td>'
            . '<td align="right">' . $rp($c['sum_asal']) . '</td>'
            . '<td align="right">' . $rp($c['sum_tujuan']) . '</td>'
            . '<td align="right">' . $rp($c['bruto']) . '</td><td></td></tr></table>'
            . '<br/><br/><b>Terbilang : ' . $e($c['terbilang']) . '</b>'
            . '<br/><br/>Lunas Pada ' . $e($c['bulan_lunas'])
            . '<br/><br/><br/>' . $signature($c);
        $pdf->writeHTML($html2, true, false, true, false, '');

        $filename = 'Daftar_Translok_' . Str::slug($subKegiatan->nama_sub_kegiatan) . '.pdf';
        return response($pdf->Output($filename, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function guard(Kegiatan $kegiatan, SubKegiatan $subKegiatan): void
    {
        abort_unless((int) $subKegiatan->kegiatan_id === (int) $kegiatan->id, 404);
        abort_unless(in_array($subKegiatan->jenis_pengaturan, ['translok', 'honor-translok'], true), 404,
            'Daftar Translok hanya tersedia untuk sub kegiatan berjenis translok.');
    }

    private function bulan(Request $request): ?string
    {
        $value = (string) $request->query('bulan', $request->input('bulan', ''));
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value) ? $value : null;
    }
}
