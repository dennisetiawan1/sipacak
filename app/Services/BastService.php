<?php

namespace App\Services;

use App\Models\Bast;
use App\Models\Penugasan;
use Illuminate\Support\Collection;
use App\Support\TerbilangAngka;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Menyusun isi Berita Acara Serah Terima (BAST) dan merender PDF-nya.
 * Identitas petugas, nomor, tanggal, dan rincian dokumen diambil dari profil dan penugasan.
 */
class BastService
{
    /** Seluruh penugasan yang mempunyai jalur Honor pada satu kegiatan. */
    public static function honorAssignments(int $kegiatanId): Collection
    {
        return Penugasan::where('kegiatan_id', $kegiatanId)
            ->where(function ($q) {
                $q->where(function ($parent) {
                    $parent->whereNull('sub_kegiatan_id')
                        ->whereHas('kegiatan', fn ($kegiatan) => $kegiatan
                            ->whereIn('jenis_pengaturan', ['honor', 'honor-translok']));
                })
                    ->orWhereHas('subKegiatan', fn ($s) => $s->whereIn('jenis_pengaturan', ['honor', 'honor-translok']));
            })
            ->with(['petugas', 'kegiatan.pengaturanHonor', 'subKegiatan.pengaturanHonor'])
            ->orderBy('id')
            ->get();
    }

    /**
     * Satu baris dokumen per sub kegiatan honor milik petugas:
     * nama = nama sub kegiatan, jumlah = volume penugasan, satuan = satuan pengaturan honor.
     */
    public static function dokumenFrom(Collection $assignments, string $namaKegiatan): array
    {
        return $assignments->sortBy('sub_kegiatan_id')
            ->filter(fn ($a) => (int) $a->volume >= 1)
            ->groupBy(fn ($assignment) => $assignment->sub_kegiatan_id ?? 'kegiatan')
            ->map(fn (Collection $rows) => [
                'nama' => $rows->first()->subKegiatan?->nama_sub_kegiatan ?? $namaKegiatan,
                'jumlah' => (int) $rows->sum('volume'),
                'satuan' => trim((string) ($rows->first()->pengaturan_honor_efektif?->satuan ?? '')) ?: 'dokumen',
            ])
            ->values()
            ->all();
    }

    public function content(Bast $bast, ?Carbon $tanggalCetak = null): array
    {
        $bast->loadMissing(
            'administrasi.kegiatan',
            'penugasan.petugas'
        );

        $admin = $bast->administrasi;
        $petugas = $bast->penugasan->petugas;

        // Nama kegiatan diambil dari tabel kegiatan, kolom nama_kegiatan.
        $namaKegiatan = trim((string) $admin->kegiatan->nama_kegiatan);
        $pekerjaan = mb_strtoupper(trim((string) (
            $petugas->pekerjaan ?: $namaKegiatan
        )));

        // Tanggal pada kalimat pembuka mengikuti tanggal BAST yang disimpan.
        $tgl = ($tanggalCetak ?? $bast->tanggal_bast)->copy();

        // Poin 3 memuat sub kegiatan honor milik petugas ini.
        // BAST per sub kegiatan: hanya sub kegiatan milik BAST ini.
        // BAST lama (tanpa sub kegiatan) tetap seperti semula.
        $dokumen = self::dokumenFrom(
            self::honorAssignments($admin->kegiatan_id)
                ->where('petugas_id', $bast->penugasan->petugas_id)
                ->when(
                    $admin->sub_kegiatan_id,
                    fn ($c) => $c->where(
                        'sub_kegiatan_id',
                        $admin->sub_kegiatan_id
                    )
                ),
            $namaKegiatan
        ) ?: ($bast->dokumen ?? []);
        $perj = $bast->tanggal_perjanjian;

        $pembuka = sprintf(
            'Pada hari ini %s, tanggal %s, bulan %s, tahun %s (%s), bertempat di Indralaya, kami yang bertanda tangan di bawah ini:',
            $this->hari($tgl),
            TerbilangAngka::kata((int) $tgl->format('j')),
            $this->bulan($tgl),
            mb_convert_case(
                TerbilangAngka::kata((int) $tgl->format('Y')),
                MB_CASE_TITLE,
                'UTF-8'
            ),
            $tgl->format('j-n-Y')
        );

        $tanggalPerjanjian = sprintf(
            '%s bulan %s tahun %s (%s)',
            TerbilangAngka::kata((int) $perj->format('j')),
            $this->bulan($perj),
            TerbilangAngka::kata((int) $perj->format('Y')),
            $perj->format('j-n-Y')
        );

        return [
            'pekerjaan' => $pekerjaan,

            // Jenis pekerjaan berasal dari tabel bast.
            'jenis_pekerjaan' => trim((string) $bast->jenis_pekerjaan) !== ''
                ? mb_strtoupper(trim($bast->jenis_pekerjaan))
                : 'PENDATAAN LAPANGAN',

            // Nama kegiatan berasal dari tabel kegiatan.
            'nama_kegiatan' => $namaKegiatan,

            'nomor_bast' => $bast->nomor_bast,
            'pembuka' => $pembuka,
            'pihak_pertama' => [
                'nama' => $petugas->nama_lengkap,
                'nik' => $petugas->nik ?: $bast->nik,
                'alamat' => $petugas->alamat ?: $bast->alamat,
            ],
            'pihak_kedua' => [
                'nama' => $admin->nama_ppk,
                'nip' => $admin->nip_ppk,
                'jabatan' => $admin->jabatan_ppk,
                'unit_kerja' => $admin->unit_kerja,
                'alamat_unit_kerja' => $admin->alamat_unit_kerja,
            ],
            'poin' => [
                "PIHAK PERTAMA telah melaksanakan pekerjaan {$namaKegiatan} berdasarkan Perjanjian Kerja Nomor {$bast->nomor_perjanjian}, tanggal {$tanggalPerjanjian};",

                "Berdasarkan angka 1 tersebut di atas, PIHAK PERTAMA menyerahkan hasil pekerjaan {$namaKegiatan} kepada PIHAK KEDUA, dan PIHAK KEDUA menerima hasil pekerjaan tersebut yang telah sesuai dengan seharusnya;",

                "Hasil pekerjaan {$namaKegiatan} sebagaimana dimaksudkan dalam angka 2 di atas, berupa "
                    . $this->daftarDokumen($dokumen) . '.',

                "Pelaksanaan penyerahan hasil pekerjaan tersebut di atas dilaksanakan secara langsung di BPS Kabupaten/Kota Ogan Ilir {$admin->alamat_unit_kerja}.",
            ],
        ];
    }

    public function generate(Bast $bast, ?Carbon $tanggalCetak = null): Bast
    {
        $binary = Pdf::loadView(
            'pdf.bast',
            ['c' => $this->content($bast, $tanggalCetak)]
        )
            ->setPaper('a4', 'portrait')
            ->output();

        if (!is_string($binary) || !str_starts_with($binary, '%PDF')) {
            throw new \RuntimeException(
                'Renderer BAST tidak menghasilkan dokumen PDF yang valid.'
            );
        }

        $path = 'sipacak/bast/'
            . $bast->administrasi_bast_id
            . '/'
            . $bast->penugasan_id
            . '.pdf';

        if (!Storage::disk('local')->put($path, $binary)) {
            throw new \RuntimeException(
                'PDF BAST gagal disimpan ke storage. Periksa izin tulis folder storage.'
            );
        }

        $bast->update([
            'file_pdf' => $path,
            'generated_at' => now(),
        ]);

        return $bast;
    }

    /**
     * "dokumen hasil A sejumlah 1 EA, dokumen hasil B sejumlah 10 Rumah Tangga
     * dan dokumen hasil C sejumlah ..."
     */
    private function daftarDokumen(array $dokumen): string
    {
        $items = array_map(
            fn ($d) => 'dokumen hasil '
                . trim($d['nama'])
                . ' sejumlah '
                . number_format((int) $d['jumlah'], 0, ',', '.')
                . ' '
                . trim($d['satuan']),
            array_values($dokumen)
        );

        if (count($items) <= 1) {
            return $items[0] ?? '';
        }

        $last = array_pop($items);

        return implode(', ', $items) . ' dan ' . $last;
    }

    private function hari(Carbon $d): string
    {
        return $d->copy()->locale('id')->translatedFormat('l');
    }

    private function bulan(Carbon $d): string
    {
        return $d->copy()->locale('id')->translatedFormat('F');
    }
}