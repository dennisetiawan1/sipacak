<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, AdministrasiBast, AdministrasiPerjanjian, Kegiatan, PerjanjianKerja};
use App\Services\PerjanjianKerjaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;

class PerjanjianKerjaController extends Controller
{
    public function index(Request $request, Kegiatan $kegiatan)
    {
        $subId = $this->subId($request, $kegiatan);
        $subs = $this->honorSubs($kegiatan, $subId);
        $subKegiatan = $subId ? $subs->first() : null;

        $admin = AdministrasiPerjanjian::where('kegiatan_id', $kegiatan->id)
            ->where('sub_kegiatan_id', $subId) // null dibaca sebagai IS NULL
            ->with('rows.petugas')
            ->first();

        // Data PPK diisi otomatis dari BAST bila perjanjian belum pernah dibuat.
        $bast = $admin ? null : AdministrasiBast::where('kegiatan_id', $kegiatan->id)
            ->when($subId, fn ($q) => $q->where('sub_kegiatan_id', $subId))
            ->latest('id')->first();

        $akhirDefault = $subKegiatan?->tanggal_selesai ?? $kegiatan->tanggal_selesai;

        $prefill = [
            'nama_ppk' => $admin?->nama_ppk ?? $bast?->nama_ppk,
            'nip_ppk' => $admin?->nip_ppk ?? $bast?->nip_ppk,
            'jabatan_ppk' => $admin?->jabatan_ppk ?? 'Pejabat Pembuat Komitmen',
            'unit_kerja' => $admin?->unit_kerja ?? 'Badan Pusat Statistik Kabupaten Ogan Ilir',
            'alamat_unit_kerja' => $admin?->alamat_unit_kerja ?? 'Jl. Palembang Prabumulih KM. 32 Indralaya Utara',
            'tanggal_berakhir' => $admin?->tanggal_berakhir?->toDateString() ?? $akhirDefault?->toDateString(),
            'ganti_rugi' => $admin?->ganti_rugi ?? '',
            'tanggal_perjanjian' => $admin?->tanggal_perjanjian?->toDateString() ?? now()->toDateString(),
            'format_nomor' => $admin?->format_nomor ?? 'B-{no}/16100/' . now()->format('m/Y'),
            'nomor_awal' => $admin?->nomor_awal ?? 1,
        ];

        return view('admin.perjanjian.index', compact('kegiatan', 'subs', 'subKegiatan', 'subId', 'admin', 'prefill'));
    }

    public function generate(Request $request, Kegiatan $kegiatan, PerjanjianKerjaService $service)
    {
        $subId = $this->subId($request, $kegiatan);
        $this->honorSubs($kegiatan, $subId);

        $validated = $request->validate([
            'nama_ppk' => 'required|string|max:150',
            'nip_ppk' => 'required|string|max:30',
            'jabatan_ppk' => 'nullable|string|max:150',
            'unit_kerja' => 'nullable|string|max:150',
            'alamat_unit_kerja' => 'required|string|max:255',
            'tanggal_berakhir' => 'required|date',
            'ganti_rugi' => 'required|integer|min:0',
            'tanggal_perjanjian' => 'required|date',
            'format_nomor' => ['required', 'string', 'max:100', function ($attr, $value, $fail) {
                if (!str_contains($value, '{no}')) $fail('Format nomor harus memuat {no} sebagai tempat angka urut.');
            }],
            'nomor_awal' => 'required|integer|min:1',
        ]);

        $assignments = PerjanjianKerjaService::honorAssignments($kegiatan->id, $subId);
        $errors = [];
        $petugas = $assignments->groupBy('petugas_id')->map(fn ($rows) => $rows->first())
            ->sortBy(fn ($a) => mb_strtolower($a->petugas->nama_lengkap))->values();

        foreach ($petugas as $person) {
            if (blank($person->petugas->alamat)) {
                $errors[] = "Alamat petugas '{$person->petugas->nama_lengkap}' belum dilengkapi pada profil.";
            }
            if (blank($person->petugas->pekerjaan)) {
                $errors[] = "Pekerjaan petugas '{$person->petugas->nama_lengkap}' belum dilengkapi pada profil.";
            }
        }

        foreach ($assignments->groupBy('petugas_id') as $rows) {
            foreach ($rows as $assignment) {
                $name = $assignment->petugas->nama_lengkap;
                $subName = $assignment->subKegiatan?->nama_sub_kegiatan ?? $assignment->kegiatan?->nama_kegiatan;
                if ((int) $assignment->volume < 1) {
                    $errors[] = "Volume honor '{$name}' pada '{$subName}' belum diisi.";
                }
                if ((float) ($assignment->pengaturan_honor_efektif?->harga_satuan ?? 0) <= 0) {
                    $errors[] = "Harga satuan honor '{$subName}' belum diatur.";
                }
            }
        }

        if ($petugas->isEmpty()) $errors[] = 'Belum ada petugas yang ditugaskan pada lingkup ini.';
        if ($errors) return back()->withErrors(['profil_petugas' => implode(' ', array_unique($errors))]);

        $oldPdfs = [];
        $admin = null;

        DB::transaction(function () use ($validated, $request, $kegiatan, $subId, $petugas, &$oldPdfs, &$admin) {
            $admin = AdministrasiPerjanjian::firstOrNew(['kegiatan_id' => $kegiatan->id, 'sub_kegiatan_id' => $subId]);
            $admin->fill([
                'nama_ppk' => $validated['nama_ppk'],
                'nip_ppk' => $validated['nip_ppk'],
                'jabatan_ppk' => $validated['jabatan_ppk'] ?: 'Pejabat Pembuat Komitmen',
                'unit_kerja' => $validated['unit_kerja'] ?: 'Badan Pusat Statistik Kabupaten Ogan Ilir',
                'alamat_unit_kerja' => $validated['alamat_unit_kerja'],
                'tanggal_berakhir' => $validated['tanggal_berakhir'],
                'ganti_rugi' => $validated['ganti_rugi'],
                'tanggal_perjanjian' => $validated['tanggal_perjanjian'],
                'format_nomor' => $validated['format_nomor'],
                'nomor_awal' => $validated['nomor_awal'],
            ])->save();

            $oldPdfs = $admin->rows()->pluck('file_pdf')->filter()->all();
            $admin->rows()->delete();
            foreach ($petugas as $index => $assignment) {
                $admin->rows()->create([
                    'petugas_id' => $assignment->petugas_id,
                    'nomor_perjanjian' => str_replace(
                        '{no}',
                        (string) ((int) $validated['nomor_awal'] + $index),
                        $validated['format_nomor']
                    ),
                    'tanggal_perjanjian' => $validated['tanggal_perjanjian'],
                    'pekerjaan' => $assignment->petugas->pekerjaan,
                    'alamat' => $assignment->petugas->alamat,
                    'honor' => [],
                ]);
            }

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'aksi' => 'generate',
                'entitas' => 'administrasi_perjanjian',
                'entitas_id' => $admin->id,
                'data_sesudah' => ['jumlah_baris' => $petugas->count()],
                'ip_address' => $request->ip(),
            ]);
        });

        foreach ($oldPdfs as $pdf) Storage::disk('local')->delete($pdf);

        $generated = 0;
        $failures = [];
        foreach ($admin->rows()->with('petugas')->get() as $row) {
            try {
                $service->generate($row);
                $generated++;
            } catch (\Throwable $e) {
                $failures[] = $row->petugas->nama_lengkap . ': ' . $e->getMessage();
            }
        }

        $message = $petugas->count() . ' perjanjian dibuat dari data profil dan penugasan; ' . $generated . ' PDF berhasil dibuat.';
        if ($failures) {
            return back()->with('status', $message . ' Sebagian PDF belum berhasil dibuat.')->with('generation_errors', $failures);
        }

        return back()->with('status', $message);
    }

    public function download(Kegiatan $kegiatan, PerjanjianKerja $perjanjian, PerjanjianKerjaService $service)
    {
        $perjanjian->load('administrasi', 'petugas');
        abort_unless((int) $perjanjian->administrasi->kegiatan_id === (int) $kegiatan->id, 404);

        $service->generate($perjanjian);

        return Storage::disk('local')->download(
            $perjanjian->file_pdf,
            'Perjanjian_Kerja_' . Str::slug($perjanjian->petugas->nama_lengkap) . '.pdf'
        );
    }

    public function downloadSemua(Request $request, Kegiatan $kegiatan, PerjanjianKerjaService $service)
    {
        $subId = $this->subId($request, $kegiatan);

        $admin = AdministrasiPerjanjian::where('kegiatan_id', $kegiatan->id)
            ->where('sub_kegiatan_id', $subId)
            ->with('rows.petugas')->firstOrFail();

        $nama = $subId
            ? $kegiatan->subKegiatan()->find($subId)->nama_sub_kegiatan
            : $kegiatan->nama_kegiatan;

        $zipPath = tempnam(sys_get_temp_dir(), 'pk');
        $zip = new \ZipArchive();
        $zip->open($zipPath, \ZipArchive::OVERWRITE);

        foreach ($admin->rows->sortBy(fn ($r) => mb_strtolower($r->petugas->nama_lengkap))->values() as $i => $row) {
            $service->generate($row);
            $zip->addFile(
                Storage::disk('local')->path($row->file_pdf),
                sprintf('%03d_Perjanjian_%s.pdf', $i + 1, Str::slug($row->petugas->nama_lengkap))
            );
        }
        $zip->close();

        return response()
            ->download($zipPath, 'Perjanjian_Kerja_' . Str::slug($nama) . '.zip')
            ->deleteFileAfterSend(true);
    }

    /** null = level kegiatan; angka = perjanjian khusus satu sub kegiatan honor. */
    private function subId(Request $request, Kegiatan $kegiatan): ?int
    {
        $subId = $request->input('sub_kegiatan_id', $request->query('sub_kegiatan_id'));
        if ($subId === null || $subId === '') return null;

        $sub = $kegiatan->subKegiatan()->findOrFail($subId);
        abort_unless(in_array($sub->jenis_pengaturan, ['honor', 'honor-translok'], true), 404, 'Perjanjian Kerja hanya tersedia untuk sub kegiatan berjenis Honor.');

        return (int) $subId;
    }

    private function honorSubs(Kegiatan $kegiatan, ?int $subId = null)
    {
        $subs = $kegiatan->subKegiatan()
            ->whereIn('jenis_pengaturan', ['honor', 'honor-translok'])
            ->when($subId, fn ($q) => $q->where('id', $subId))
            ->orderBy('id')->get();
        $mainHonor = $subId === null
            && in_array($kegiatan->jenis_pengaturan, ['honor', 'honor-translok'], true);
        abort_if($subs->isEmpty() && !$mainHonor, 404, 'Perjanjian Kerja hanya tersedia untuk kegiatan atau sub kegiatan berjenis Honor.');

        return $subs;
    }

}