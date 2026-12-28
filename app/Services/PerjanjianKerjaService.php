<?php

namespace App\Services;

use App\Models\PerjanjianKerja;
use App\Support\TerbilangAngka;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/** Menyusun isi Perjanjian Kerja petugas honor dan merender PDF-nya. */
class PerjanjianKerjaService
{
    /** Penugasan honor yang punya sub kegiatan (kolom honorarium di Excel ditentukan per sub kegiatan). */
    public static function honorAssignments(int $kegiatanId, ?int $subKegiatanId = null): Collection
    {
        return BastService::honorAssignments($kegiatanId)
            ->filter(fn ($a) => $a->sub_kegiatan_id !== null)
            ->when($subKegiatanId, fn ($c) => $c->where('sub_kegiatan_id', $subKegiatanId))
            ->values();
    }
    public function content(PerjanjianKerja $p): array
    {
        $p->loadMissing('administrasi.kegiatan', 'petugas');
        $admin = $p->administrasi;
        $kegiatan = $admin->kegiatan;
        $items = self::honorAssignments($kegiatan->id, $admin->sub_kegiatan_id)
        ->where('petugas_id', $p->petugas_id)
        ->sortBy('sub_kegiatan_id')
        ->map(function ($a) {
            $volume = (int) $a->volume;
            $harga = (float) ($a->subKegiatan?->pengaturanHonor?->harga_satuan ?? 0);
            $nominal = (int) round($volume * $harga);
            if ($nominal < 1 || $volume < 1) return null;

            $rp = $this->rupiah($nominal);

            return [
                'label' => 'Honorarium ' . ($a->subKegiatan?->nama_sub_kegiatan ?? ''),
                'rp' => $rp['angka'],
                'rp_kata' => $rp['kata'],
                'volume' => number_format($volume, 0, ',', '.'),
                'volume_kata' => $this->title(TerbilangAngka::kata($volume)),
                'satuan' => mb_strtolower(trim((string) ($a->subKegiatan?->pengaturanHonor?->satuan ?? '')) ?: 'dokumen'),
            ];
        })
        ->filter()->values()->all();

        $tgl = $p->tanggal_perjanjian->copy()->locale('id');
        $berakhir = $admin->tanggal_berakhir->copy()->locale('id')->translatedFormat('j F Y');
        $ganti = $this->rupiah((int) $admin->ganti_rugi);

        return [
            'kegiatan' => $kegiatan->nama_kegiatan,
            'kantor' => mb_strtoupper($admin->unit_kerja),
            'nomor' => $p->nomor_perjanjian,
            'pembuka' => sprintf(
                'Pada hari ini %s, tanggal %s bulan %s tahun %s (%s), bertempat di %s, yang bertanda tangan di bawah ini:',
                $tgl->translatedFormat('l'),
                TerbilangAngka::kata((int) $tgl->format('j')),
                $tgl->translatedFormat('F'),
                TerbilangAngka::kata((int) $tgl->format('Y')),
                $tgl->format('d-m-Y'),
                $admin->unit_kerja
            ),
            'ppk' => [
                'nama' => $admin->nama_ppk,
                'jabatan' => $admin->jabatan_ppk,
                'unit_kerja' => $admin->unit_kerja,
                'alamat' => $admin->alamat_unit_kerja,
            ],
            'petugas' => [
                'nama' => $p->petugas->nama_lengkap,
                'pekerjaan' => $p->petugas->pekerjaan ?: $p->pekerjaan,
                'alamat' => $p->petugas->alamat ?: $p->alamat,
            ],
            'berakhir' => $berakhir,
            'items' => $items,
            'ganti_rugi' => $ganti,
        ];
    }

    public function generate(PerjanjianKerja $p): PerjanjianKerja
    {
        $binary = Pdf::loadView('pdf.perjanjian', ['c' => $this->content($p)])
            ->setPaper('a4', 'portrait')
            ->output();

        if (!is_string($binary) || !str_starts_with($binary, '%PDF')) {
            throw new \RuntimeException('Renderer perjanjian tidak menghasilkan dokumen PDF yang valid.');
        }

        $path = 'sipacak/perjanjian/' . $p->administrasi_perjanjian_id . '/' . $p->petugas_id . '.pdf';
        if (!Storage::disk('local')->put($path, $binary)) {
            throw new \RuntimeException('PDF perjanjian gagal disimpan ke storage. Periksa izin tulis folder storage.');
        }

        $p->update(['file_pdf' => $path, 'generated_at' => now()]);

        return $p;
    }

    /** ['angka' => 'Rp.314.000,-', 'kata' => 'Tiga Ratus Empat Belas Ribu Rupiah'] */
    private function rupiah(int $n): array
    {
        return [
            'angka' => 'Rp.' . number_format($n, 0, ',', '.') . ',-',
            'kata' => $this->title(TerbilangAngka::kata($n) . ' rupiah'),
        ];
    }

    private function title(string $text): string
    {
        return mb_convert_case($text, MB_CASE_TITLE, 'UTF-8');
    }
}