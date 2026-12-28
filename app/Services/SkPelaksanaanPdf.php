<?php

namespace App\Services;

use App\Models\SkPelaksanaan;
use setasign\Fpdi\Tcpdf\Fpdi;

class SkPelaksanaanPdf
{
    public function stream(SkPelaksanaan $sk)
    {
        $sk->loadMissing('petugasLampiran');
        $pdf = new Fpdi('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('SIPACAK');
        $pdf->SetAuthor('Badan Pusat Statistik Kabupaten Ogan Ilir');
        $pdf->SetTitle('Keputusan Kepala BPS Kabupaten Ogan Ilir');
        $pdf->SetSubject('SK Pelaksanaan Kegiatan');
        $pdf->SetMargins(25, 20, 20);
        $pdf->SetAutoPageBreak(true, 20);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetFont('times', '', 11);

        $laws = array_values(array_filter($sk->dasar_hukum ?? [], fn ($v) => trim((string) $v) !== ''));
        $pageOneLaws = array_slice($laws, 0, 4);
        $pageTwoLaws = array_slice($laws, 4);
        $logoPath = public_path('assets/images/logo-bps.png');
        $logo = is_file($logoPath) ? '<img src="' . $logoPath . '" height="58">' : '';

        // Halaman 1: kepala surat, judul, Menimbang, dan bagian awal Mengingat.
        $pdf->AddPage();
        $html = '<div style="text-align:center;">' . $logo . '
            <div style="font-size:10pt;font-weight:bold;font-style:italic;margin-top:5px;">BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR</div>
            <br><br><div>KEPUTUSAN KEPALA BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR<br>
            NOMOR ' . $this->e($sk->nomor_sk) . ' TAHUN ' . $this->e($sk->tahun_sk) . '</div>
            <br>TENTANG<br><br><b>' . nl2br($this->e(strtoupper($sk->nama_kegiatan ?? ''))) . '<br>
            BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR TAHUN ANGGARAN ' . $this->e($sk->tahun_anggaran) . '</b>
            <br><br><br><b>KEPALA BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR</b></div><br><br>';
        $html .= $this->section('Menimbang', $sk->menimbang);
        $html .= $this->lawSection($pageOneLaws, count($pageTwoLaws) > 0);
        $pdf->writeHTML($html, true, false, true, false, '');

        // Halaman 2: lanjutan dasar hukum, DIPA, dan pembuka keputusan.
        $pdf->AddPage();
        $html = '<div style="text-align:center;">-2-</div><br>';
        if ($pageTwoLaws) {
            $html .= $this->lawSection($pageTwoLaws, false, false);
        }
        if ($sk->nomor_dipa || $sk->tanggal_pengesahan_dipa) {
            $tanggal = $sk->tanggal_pengesahan_dipa?->translatedFormat('d F Y') ?? '';
            $html .= $this->section('Memperhatikan', 'Surat Pengesahan Daftar Isian Pelaksanaan Anggaran (DIPA) Badan Pusat Statistik Kabupaten Ogan Ilir Tahun Anggaran ' . ($sk->tahun_dipa ?: $sk->tahun_anggaran) . ' Nomor ' . ($sk->nomor_dipa ?: '—') . ($tanggal ? ' tanggal ' . $tanggal : '') . ';');
        }
        $html .= '<br><div style="text-align:center;font-weight:bold;">MEMUTUSKAN:</div><br>';
        $html .= $this->section('Menetapkan', $sk->menetapkan);
        $dictums = array_values($sk->diktum ?? []);
        $pageTwoDictums = array_slice($dictums, 0, 3);
        foreach ($pageTwoDictums as $i => $d) {
            if ($i === 1 && $sk->pembiayaan) $d .= ' ' . $sk->pembiayaan;
            if ($i === 2 && $sk->honor !== null) {
                $d .= ' Honor petugas sebesar Rp. ' . number_format((float) $sk->honor, 0, ',', '.') . ($sk->satuan_honor ? ' untuk ' . $sk->satuan_honor : '') . '.';
            }
            $html .= $this->diktum($i, $d);
        }
        $pdf->writeHTML($html, true, false, true, false, '');

        // Halaman 3: sisa diktum dan tanda tangan pejabat.
        $pdf->AddPage();
        $html = '<div style="text-align:center;">-3-</div><br>';
        foreach (array_slice($dictums, 3, null, true) as $i => $d) {
            $html .= $this->diktum($i, $d);
        }
        $html .= '<br><br><table cellpadding="2"><tr><td width="48%"></td><td width="52%" align="center">Ditetapkan di ' . $this->e($sk->tempat_penetapan ?: 'Indralaya') . '<br>
            pada tanggal ' . ($sk->tanggal_penetapan?->translatedFormat('d F Y') ?? '................') . '<br><br>
            <b>KEPALA BADAN PUSAT STATISTIK<br>KABUPATEN OGAN ILIR,</b><br><br><br><br><br><b>' . $this->e($sk->nama_kepala_bps) . '</b></td></tr></table>';
        $pdf->writeHTML($html, true, false, true, false, '');

        // Lampiran: tabel petugas, berlanjut otomatis dengan header tabel berulang.
        $pdf->AddPage();
        $pdf->SetMargins(12, 18, 12);
        $pdf->SetAutoPageBreak(true, 18);
        // Blok identitas lampiran dibuat pada kolom kanan dengan lebar tetap agar
        // judul panjang membungkus rapi dan tidak melebar melewati area tabel.
        $attachmentTitle = '<div style="text-align:center;">-4-</div><br>
            <table cellpadding="1" cellspacing="0" width="100%"><tr>
            <td width="40%"></td><td width="60%" style="text-align:left; line-height:1.25;">
            <b>LAMPIRAN</b><br>
            KEPUTUSAN KEPALA BADAN PUSAT STATISTIK<br>
            KABUPATEN OGAN ILIR<br>
            NOMOR ' . $this->e($sk->nomor_sk) . ' TAHUN ' . $this->e($sk->tahun_sk) . '<br>
            TENTANG<br>
            ' . $this->e(strtoupper($sk->nama_kegiatan ?? '')) . '<br>
            BADAN PUSAT STATISTIK KABUPATEN OGAN ILIR<br>
            TAHUN ANGGARAN ' . $this->e($sk->tahun_anggaran) . '
            </td></tr></table><br>';

        // TCPDF kadang menghitung ulang lebar kolom jika memakai persentase
        // pada TH/TD yang berbeda. Gunakan lebar absolut yang sama pada seluruh
        // sel (total 186 mm, sesuai A4 dengan margin kiri-kanan 12 mm).
        $col = [13, 56, 42, 39, 36];
        $table = '<table border="1" cellpadding="3" cellspacing="0" width="186mm">
            <thead>
            <tr style="font-weight:bold;text-align:center;">
                <td width="' . $col[0] . 'mm" align="center" valign="middle">NO</td>
                <td width="' . $col[1] . 'mm" align="center" valign="middle">NAMA/JABATAN</td>
                <td width="' . $col[2] . 'mm" align="center" valign="middle">NIP/GOLONGAN</td>
                <td width="' . $col[3] . 'mm" align="center" valign="middle">DITETAPKAN<br>SEBAGAI</td>
                <td width="' . $col[4] . 'mm" align="center" valign="middle">PERIODE<br>KEGIATAN</td>
            </tr>
            <tr style="text-align:center;">
                <td width="' . $col[0] . 'mm">(1)</td><td width="' . $col[1] . 'mm">(2)</td>
                <td width="' . $col[2] . 'mm">(3)</td><td width="' . $col[3] . 'mm">(4)</td>
                <td width="' . $col[4] . 'mm">(5)</td>
            </tr></thead><tbody>';
        // Jika seluruh petugas memiliki periode yang sama, tampilkan satu sel
        // PERIODE KEGIATAN yang di-merge vertikal (rowspan), bukan mengulang teks
        // pada setiap baris. Jika periodenya berbeda, tampilkan per baris.
        $periodValues = $sk->petugasLampiran
            ->map(fn ($person) => trim((string) $person->periode_kegiatan))
            ->unique()
            ->values();
        $mergePeriod = $periodValues->count() === 1 && $sk->petugasLampiran->count() > 1;
        $sharedPeriod = $mergePeriod ? $periodValues->first() : null;
        foreach ($sk->petugasLampiran as $i => $person) {
            $table .= '<tr>
                <td width="' . $col[0] . 'mm" align="center" valign="middle">' . ($i + 1) . '.</td>
                <td width="' . $col[1] . 'mm" valign="top">' . $this->e($person->nama) . '</td>
                <td width="' . $col[2] . 'mm" valign="top">' . $this->e($person->nip_golongan ?: 'Mitra') . '</td>
                <td width="' . $col[3] . 'mm" valign="top">' . $this->e($person->ditetapkan_sebagai) . '</td>';
            if ($mergePeriod) {
                if ($i === 0) {
                    $table .= '<td width="' . $col[4] . 'mm" rowspan="' . $sk->petugasLampiran->count() . '" valign="middle">' . nl2br($this->e($sharedPeriod)) . '</td>';
                }
            } else {
                $table .= '<td width="' . $col[4] . 'mm" valign="top">' . nl2br($this->e($person->periode_kegiatan)) . '</td>';
            }
            $table .= '</tr>';
        }
        $table .= '</tbody></table>';
        $pdf->writeHTML($attachmentTitle . $table, true, false, true, false, '');
        $pdf->Ln(12);
        $pdf->SetMargins(25, 18, 20);
        $pdf->writeHTML('<table cellpadding="2"><tr><td width="48%"></td><td width="52%" align="center"><b>KEPALA BADAN PUSAT STATISTIK<br>KABUPATEN OGAN ILIR,</b><br><br><br><br><br><b>' . $this->e($sk->nama_kepala_bps) . '</b></td></tr></table>', true, false, true, false, '');

        // Beri nomor pada halaman lampiran lanjutan seperti dokumen contoh.
        $lastPage = $pdf->getNumPages();
        for ($page = 5; $page <= $lastPage; $page++) {
            $pdf->setPage($page);
            $pdf->SetFont('times', '', 10);
            $pdf->SetXY(90, 8);
            $pdf->Cell(30, 6, '-' . $page . '-', 0, 0, 'C');
        }
        $filename = 'SK-' . preg_replace('/[^A-Za-z0-9._-]+/', '-', $sk->nomor_sk ?: $sk->id) . '.pdf';
        return response($pdf->Output($filename, 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    private function section(string $label, ?string $content): string
    {
        return '<table cellpadding="2"><tr><td width="20%">' . $label . '</td><td width="4%">:</td><td width="76%" style="text-align:justify;">' . nl2br($this->e($content)) . '</td></tr></table><br>';
    }

    private function lawSection(array $laws, bool $continuation = false, bool $showLabel = true): string
    {
        if (!$laws) return '';
        $html = '<table cellpadding="2"><tr>';
        if ($showLabel) $html .= '<td width="20%">Mengingat</td><td width="4%">:</td>';
        else $html .= '<td width="24%"></td>';
        $html .= '<td width="76%"><ol>';
        foreach ($laws as $law) $html .= '<li style="text-align:justify;margin-bottom:6px;">' . $this->e($law) . '</li>';
        $html .= '</ol></td></tr></table>';
        return $html;
    }

    private function diktum(int $index, string $content): string
    {
        $labels = ['KESATU','KEDUA','KETIGA','KEEMPAT','KELIMA','KEENAM','KETUJUH','KEDELAPAN','KESEMBILAN','KESEPULUH'];
        $label = $labels[$index] ?? 'KE-' . ($index + 1);
        return '<table cellpadding="3"><tr><td width="20%"><b>' . $label . '</b></td><td width="4%">:</td><td width="76%" style="text-align:justify;">' . nl2br($this->e($content)) . '</td></tr></table>';
    }

    private function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
