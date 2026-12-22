<?php

namespace App\Exports;

use App\Models\Kegiatan;
use App\Services\PerjanjianKerjaService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Template Excel Perjanjian Kerja. Satu kolom honorarium per sub kegiatan honor (id di dalam kurung siku).
 * Bila $subKegiatanId diisi, hanya sub kegiatan itu. Jangan ubah judul kolom.
 */
class PerjanjianTemplateExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function __construct(
        private readonly Kegiatan $kegiatan,
        private readonly ?int $subKegiatanId = null
    ) {}

    private function subs()
    {
        return $this->kegiatan->subKegiatan()
            ->where('jenis_pengaturan', 'honor')
            ->when($this->subKegiatanId, fn ($q) => $q->where('id', $this->subKegiatanId))
            ->orderBy('id')->get();
    }

   public function headings(): array
    {
        return ['Nama Petugas', 'Pekerjaan', 'Alamat', 'Nomor Perjanjian', 'Tanggal Perjanjian'];
    }

    public function array(): array
    {
        return PerjanjianKerjaService::honorAssignments($this->kegiatan->id, $this->subKegiatanId)
            ->unique('petugas_id')
            ->sortBy(fn ($a) => mb_strtolower($a->petugas->nama_lengkap))
            ->map(fn ($a) => [$a->petugas->nama_lengkap, '', '', '', ''])
            ->values()->all();
    }
}