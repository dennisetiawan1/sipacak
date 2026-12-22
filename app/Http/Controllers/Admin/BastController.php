<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, AdministrasiBast, AdministrasiKwitansi, AdministrasiPerjanjian, Bast, Kegiatan};
use App\Services\BastService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;

class BastController extends Controller
{
    public function index(Request $request, Kegiatan $kegiatan)
    {
        $subId = $this->subId($request, $kegiatan);
        $subKegiatan = $kegiatan->subKegiatan()->findOrFail($subId);

        $admin = AdministrasiBast::where('kegiatan_id', $kegiatan->id)
            ->where('sub_kegiatan_id', $subId)
            ->with('rows.penugasan.petugas')
            ->first();

        $perjanjian = AdministrasiPerjanjian::where('kegiatan_id', $kegiatan->id)
            ->where('sub_kegiatan_id', $subId)
            ->first()
            ?? AdministrasiPerjanjian::where('kegiatan_id', $kegiatan->id)
                ->whereNull('sub_kegiatan_id')
                ->first();
        $kwitansi = AdministrasiKwitansi::where('kegiatan_id', $kegiatan->id)
            ->where('sub_kegiatan_id', $subId)
            ->first();

        $prefill = [
            'nama_ppk' => $admin?->nama_ppk ?? $perjanjian?->nama_ppk ?? $kwitansi?->nama_pejabat_pembuat_komitmen,
            'nip_ppk' => $admin?->nip_ppk ?? $perjanjian?->nip_ppk ?? $kwitansi?->nip_pejabat_pembuat_komitmen,
            'jabatan_ppk' => $admin?->jabatan_ppk ?? $perjanjian?->jabatan_ppk ?? 'Pejabat Pembuat Komitmen',
            'unit_kerja' => $admin?->unit_kerja ?? $perjanjian?->unit_kerja ?? 'BPS Kabupaten Ogan Ilir',
            'alamat_unit_kerja' => $admin?->alamat_unit_kerja ?? $perjanjian?->alamat_unit_kerja ?? 'Jalan Palembang-Prabumulih KM 32',
            'tanggal_bast' => $admin?->tanggal_bast?->toDateString() ?? now()->toDateString(),
            'format_nomor' => $admin?->format_nomor ?? 'BAST/{no}/16100/' . now()->format('Y'),
            'nomor_awal' => $admin?->nomor_awal ?? 1,
        ];

        return view('admin.bast.index', compact('kegiatan', 'subKegiatan', 'subId', 'admin', 'prefill'));
    }

    public function generate(Request $request, Kegiatan $kegiatan, BastService $service)
    {
        $subId = $this->subId($request, $kegiatan);
        $validated = $request->validate([
            'nama_ppk' => 'required|string|max:150',
            'nip_ppk' => 'required|string|max:30',
            'jabatan_ppk' => 'nullable|string|max:150',
            'unit_kerja' => 'nullable|string|max:150',
            'alamat_unit_kerja' => 'required|string|max:255',
            'tanggal_bast' => 'required|date',
            'format_nomor' => ['required', 'string', 'max:100', function ($attr, $value, $fail) {
                if (!str_contains($value, '{no}')) {
                    $fail('Format nomor BAST harus memuat {no} sebagai tempat angka urut.');
                }
            }],
            'nomor_awal' => 'required|integer|min:1',
        ]);

        $perjanjianAdmin = AdministrasiPerjanjian::where('kegiatan_id', $kegiatan->id)
            ->where('sub_kegiatan_id', $subId)
            ->with('rows')
            ->first()
            ?? AdministrasiPerjanjian::where('kegiatan_id', $kegiatan->id)
                ->whereNull('sub_kegiatan_id')
                ->with('rows')
                ->first();
        if (!$perjanjianAdmin || $perjanjianAdmin->rows->isEmpty()) {
            return back()->withErrors(['perjanjian' => 'Buat Perjanjian Kerja untuk sub kegiatan ini sebelum membuat BAST.']);
        }

        $assignments = BastService::honorAssignments($kegiatan->id)
            ->where('sub_kegiatan_id', $subId);
        $petugas = $assignments->groupBy('petugas_id')
            ->map(fn ($rows) => $rows->sortBy('id')->first())
            ->sortBy(fn ($assignment) => mb_strtolower($assignment->petugas->nama_lengkap))
            ->values();
        $perjanjianRows = $perjanjianAdmin->rows->keyBy('petugas_id');
        $errors = [];

        foreach ($petugas as $assignment) {
            $person = $assignment->petugas;
            $name = $person->nama_lengkap;
            $agreement = $perjanjianRows->get($person->id);

            if (!$agreement) {
                $errors[] = "Perjanjian Kerja '{$name}' belum dibuat.";
            }
            if (!preg_match('/^\d{16}$/', (string) $person->nik)) {
                $errors[] = "NIK petugas '{$name}' harus 16 digit dan dilengkapi pada data petugas.";
            }
            if (blank($person->alamat)) {
                $errors[] = "Alamat petugas '{$name}' belum dilengkapi pada profil.";
            }
            if (blank($person->pekerjaan)) {
                $errors[] = "Pekerjaan petugas '{$name}' belum dilengkapi pada profil.";
            }
        }

        foreach ($assignments as $assignment) {
            if ((int) $assignment->volume < 1) {
                $errors[] = "Volume penugasan '{$assignment->petugas->nama_lengkap}' belum diisi.";
            }
        }

        if ($petugas->isEmpty()) $errors[] = 'Belum ada petugas yang ditugaskan pada sub kegiatan ini.';
        if ($errors) return back()->withErrors(['data_petugas' => implode(' ', array_unique($errors))]);

        $admin = null;
        $oldFile = null;
        $oldPdfs = [];

        DB::transaction(function () use ($validated, $request, $kegiatan, $subId, $assignments, $petugas, $perjanjianRows, &$admin, &$oldFile, &$oldPdfs) {
            $admin = AdministrasiBast::firstOrNew([
                'kegiatan_id' => $kegiatan->id,
                'sub_kegiatan_id' => $subId,
            ]);
            $oldFile = $admin->file_excel_path;
            $admin->fill([
                'nama_ppk' => $validated['nama_ppk'],
                'nip_ppk' => $validated['nip_ppk'],
                'jabatan_ppk' => $validated['jabatan_ppk'] ?: 'Pejabat Pembuat Komitmen',
                'unit_kerja' => $validated['unit_kerja'] ?: 'BPS Kabupaten Ogan Ilir',
                'alamat_unit_kerja' => $validated['alamat_unit_kerja'],
                'tanggal_bast' => $validated['tanggal_bast'],
                'format_nomor' => $validated['format_nomor'],
                'nomor_awal' => $validated['nomor_awal'],
                'file_excel_path' => null,
                'file_excel_original_name' => null,
                'uploaded_at' => null,
            ])->save();

            $oldPdfs = $admin->rows()->pluck('file_pdf')->filter()->all();
            $admin->rows()->delete();

            foreach ($petugas as $index => $assignment) {
                $person = $assignment->petugas;
                $agreement = $perjanjianRows->get($person->id);
                $dokumen = BastService::dokumenFrom(
                    $assignments->where('petugas_id', $person->id),
                    $kegiatan->nama_kegiatan
                );

                $admin->rows()->create([
                    'penugasan_id' => $assignment->id,
                    'nomor_bast' => str_replace(
                        '{no}',
                        (string) ((int) $validated['nomor_awal'] + $index),
                        $validated['format_nomor']
                    ),
                    'tanggal_bast' => $validated['tanggal_bast'],
                    'nik' => $person->nik,
                    'alamat' => $person->alamat,
                    'nomor_perjanjian' => $agreement->nomor_perjanjian,
                    'tanggal_perjanjian' => $agreement->tanggal_perjanjian,
                    'nama_pekerjaan' => $person->pekerjaan,
                    'jenis_pekerjaan' => 'PENDATAAN LAPANGAN',
                    'dokumen' => $dokumen,
                ]);
            }

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'aksi' => 'generate',
                'entitas' => 'administrasi_bast',
                'entitas_id' => $admin->id,
                'data_sesudah' => ['jumlah_baris' => $petugas->count()],
                'ip_address' => $request->ip(),
            ]);
        });

        if ($oldFile) Storage::disk('local')->delete($oldFile);
        foreach ($oldPdfs as $pdf) Storage::disk('local')->delete($pdf);

        $generated = 0;
        $failures = [];
        foreach ($admin->rows()->with('penugasan.petugas')->get() as $bast) {
            try {
                $service->generate($bast);
                $generated++;
            } catch (\Throwable $e) {
                $failures[] = $bast->penugasan->petugas->nama_lengkap . ': ' . $e->getMessage();
            }
        }

        $message = $petugas->count() . ' BAST dibuat dengan referensi Perjanjian Kerja; ' . $generated . ' PDF berhasil dibuat.';
        if ($failures) {
            return back()->with('status', $message . ' Sebagian PDF belum berhasil dibuat.')
                ->with('generation_errors', $failures);
        }

        return back()->with('status', $message);
    }

    public function download(Kegiatan $kegiatan, Bast $bast, BastService $service)
    {
        $bast->load('administrasi', 'penugasan.petugas');
        abort_unless((int) $bast->administrasi->kegiatan_id === (int) $kegiatan->id, 404);

        $service->generate($bast);

        return Storage::disk('local')->download(
            $bast->file_pdf,
            'BAST_' . Str::slug($bast->penugasan->petugas->nama_lengkap) . '.pdf'
        );
    }

    private function subId(Request $request, Kegiatan $kegiatan): int
    {
        $subId = $request->input('sub_kegiatan_id', $request->query('sub_kegiatan_id'));
        if ($subId === null || $subId === '') {
            abort(404, 'BAST dikelola per sub kegiatan. Buka dari menu Kelola BAST pada sub kegiatan honor.');
        }
        $subKegiatan = $kegiatan->subKegiatan()->findOrFail($subId);
        abort_unless($subKegiatan->jenis_pengaturan === 'honor', 404, 'BAST hanya tersedia untuk sub kegiatan berjenis honor.');

        return (int) $subId;
    }
}
