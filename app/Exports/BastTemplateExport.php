<?php

namespace App\Exports;

use App\Models\Kegiatan;
use App\Services\BastService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Template Excel BAST. Kolom "Nama Petugas" sudah terisi dari tabel penugasan;
 * data yang tidak ada di tabel (NIK, alamat, nomor dan tanggal BAST, perjanjian kerja) diisi manual.
 * Jumlah dan satuan dokumen tidak diisi di Excel: diambil dari volume penugasan dan satuan pengaturan honor.
 */
class BastTemplateExport implements FromArray, WithHeadings, ShouldAutoSize, WithColumnFormatting
{
    public function __construct(
        private readonly Kegiatan $kegiatan,
        private readonly ?int $subKegiatanId = null
    ) {}

    public function headings(): array
    {
        return [
            'Nama Petugas',
            'NIK',
            'Alamat',
            'Nomor BAST',
            'Tanggal BAST',
            'Nomor Perjanjian Kerja',
            'Tanggal Perjanjian Kerja',
            'Nama Pekerjaan',
            'Jenis Pekerjaan',
        ];
    }

    public function array(): array
    {
        $namaPekerjaan = mb_strtoupper($this->kegiatan->nama_kegiatan);

        // Satu baris per petugas, hanya petugas pada sub kegiatan yang dipilih.
        return BastService::honorAssignments($this->kegiatan->id)
            ->when($this->subKegiatanId, fn ($c) => $c->where('sub_kegiatan_id', $this->subKegiatanId))
            ->unique('petugas_id')
            ->sortBy(fn ($p) => mb_strtolower($p->petugas->nama_lengkap))
            ->map(fn ($p) => [
                $p->petugas->nama_lengkap, '', '', '', '', '', '', $namaPekerjaan, 'PENDATAAN LAPANGAN',
            ])->values()->all();
    }

    public function columnFormats(): array
    {
        // NIK sebagai teks agar tidak berubah menjadi notasi ilmiah (1,61E+15).
        return ['B' => NumberFormat::FORMAT_TEXT];
    }
}