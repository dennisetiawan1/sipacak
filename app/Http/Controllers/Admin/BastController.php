<?php

namespace App\Http\Controllers\Admin;

use App\Exports\BastTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\BastImport;
use App\Models\{ActivityLog, AdministrasiBast, AdministrasiKwitansi, Bast, Kegiatan};
use App\Services\BastService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class BastController extends Controller
{
    private const REQUIRED_HEADERS = [
        'nama_petugas', 'nik', 'alamat', 'nomor_bast', 'tanggal_bast',
        'nomor_perjanjian_kerja', 'tanggal_perjanjian_kerja',
    ];

    public function index(Request $request, Kegiatan $kegiatan)
    {
        $subId = $this->subId($request, $kegiatan);
        $subKegiatan = $kegiatan->subKegiatan()->findOrFail($subId);

        $admin = AdministrasiBast::where('kegiatan_id', $kegiatan->id)
            ->where('sub_kegiatan_id', $subId) // BAST berlaku per sub kegiatan: satu dokumen per petugas pada sub kegiatan ini
            ->with('rows.penugasan.petugas')
            ->first();

        // Nama/NIP PPK diisi otomatis dari data kwitansi bila BAST belum pernah diunggah.
        $kwitansi = $admin ? null : AdministrasiKwitansi::where('kegiatan_id', $kegiatan->id)
            ->where('sub_kegiatan_id', $subId)->first();

        $prefill = [
            'nama_ppk' => $admin?->nama_ppk ?? $kwitansi?->nama_pejabat_pembuat_komitmen,
            'nip_ppk' => $admin?->nip_ppk ?? $kwitansi?->nip_pejabat_pembuat_komitmen,
            'jabatan_ppk' => $admin?->jabatan_ppk ?? 'Pejabat Pembuat Komitmen',
            'unit_kerja' => $admin?->unit_kerja ?? 'BPS Kabupaten Ogan Ilir',
            'alamat_unit_kerja' => $admin?->alamat_unit_kerja ?? 'Jalan Palembang-Prabumulih KM 32',
        ];

        return view('admin.bast.index', compact('kegiatan', 'subKegiatan', 'subId', 'admin', 'prefill'));
    }

    public function template(Request $request, Kegiatan $kegiatan)
    {
        $subId = $this->subId($request, $kegiatan);
        $sub = $kegiatan->subKegiatan()->findOrFail($subId);

        return Excel::download(
            new BastTemplateExport($kegiatan, $subId),
            'Template_BAST_' . Str::slug($sub->nama_sub_kegiatan) . '.xlsx'
        );
    }

    public function import(Request $request, Kegiatan $kegiatan, BastService $service)
    {
        $subId = $this->subId($request, $kegiatan);

        $validated = $request->validate([
            'nama_ppk' => 'required|string|max:150',
            'nip_ppk' => 'required|string|max:30',
            'jabatan_ppk' => 'nullable|string|max:150',
            'unit_kerja' => 'nullable|string|max:150',
            'alamat_unit_kerja' => 'nullable|string|max:255',
            'excel' => 'required|file|mimes:xlsx,xls|max:10240',
        ]);

        try {
            $import = new BastImport();
            Excel::import($import, $validated['excel']);
            $rows = $import->rows;
        } catch (\Throwable $e) {
            return back()->withErrors(['excel' => 'File Excel tidak dapat dibaca. Pastikan memakai template BAST SIPACAK. Detail: ' . $e->getMessage()]);
        }

        if (!$rows) {
            return back()->withErrors(['excel' => 'Tidak ada baris data pada Excel.']);
        }

        $headers = array_keys($rows[0]);
        foreach (self::REQUIRED_HEADERS as $header) {
            if (!in_array($header, $headers, true)) {
                return back()->withErrors(['excel' => 'Kolom template tidak ditemukan: ' . str_replace('_', ' ', $header) . '. Unduh template terbaru.']);
            }
        }

        $records = [];
        $errors = [];
        $seen = [];
        // Hanya penugasan honor pada sub kegiatan ini.
        $honorAssignments = BastService::honorAssignments($kegiatan->id)
            ->where('sub_kegiatan_id', $subId);

        foreach ($rows as $index => $row) {
            if (!array_filter($row, fn ($v) => trim((string) $v) !== '')) continue;

            $line = $index + 2;
            $name = trim((string) ($row['nama_petugas'] ?? ''));
            $nik = $this->nik($row['nik'] ?? null);
            $alamat = trim((string) ($row['alamat'] ?? ''));
            $nomorBast = trim((string) ($row['nomor_bast'] ?? ''));
            $tanggalBast = $this->dateValue($row['tanggal_bast'] ?? null);
            $nomorPerjanjian = trim((string) ($row['nomor_perjanjian_kerja'] ?? ''));
            $tanggalPerjanjian = $this->dateValue($row['tanggal_perjanjian_kerja'] ?? null);

            if ($name === '') { $errors[] = "Baris {$line}: Nama Petugas wajib diisi."; continue; }
            if ($nik === null) $errors[] = "Baris {$line}: NIK harus 16 digit angka.";
            if ($alamat === '') $errors[] = "Baris {$line}: Alamat wajib diisi.";
            if ($nomorBast === '') $errors[] = "Baris {$line}: Nomor BAST wajib diisi.";
            if (!$tanggalBast) $errors[] = "Baris {$line}: Tanggal BAST kosong atau tidak valid (contoh: 16/12/2026).";
            if ($nomorPerjanjian === '') $errors[] = "Baris {$line}: Nomor Perjanjian Kerja wajib diisi.";
            if (!$tanggalPerjanjian) $errors[] = "Baris {$line}: Tanggal Perjanjian Kerja kosong atau tidak valid.";

            $candidates = $honorAssignments->filter(
                fn ($a) => mb_strtolower(trim($a->petugas->nama_lengkap)) === mb_strtolower($name)
            );

            if ($candidates->pluck('petugas_id')->unique()->count() !== 1) {
                $errors[] = $candidates->isEmpty()
                    ? "Baris {$line}: Petugas '{$name}' tidak ditemukan pada penugasan honor sub kegiatan ini."
                    : "Baris {$line}: Ada lebih dari satu petugas bernama '{$name}', tidak dapat dipilih otomatis.";
                continue;
            }

            $assignment = $candidates->sortBy('id')->first(); // penugasan acuan untuk BAST petugas ini
            if (isset($seen[$assignment->petugas_id])) {
                $errors[] = "Baris {$line}: Petugas '{$name}' muncul lebih dari satu kali pada Excel.";
                continue;
            }
            $seen[$assignment->petugas_id] = true;

            // Poin 3: sub kegiatan honor milik petugas ini (nama sub kegiatan, volume, satuan honor). Tidak diisi di Excel.
            $dokumen = BastService::dokumenFrom($candidates, $kegiatan->nama_kegiatan);
            if (!$dokumen) {
                $errors[] = "Baris {$line}: Volume penugasan '{$name}' belum diisi. Atur volume pada menu Assign Petugas.";
                continue;
            }

            if ($nik === null || $alamat === '' || $nomorBast === '' || !$tanggalBast || $nomorPerjanjian === '' || !$tanggalPerjanjian) continue;

            $namaPekerjaan = trim((string) ($row['nama_pekerjaan'] ?? ''));
            $jenisPekerjaan = mb_strtoupper(trim((string) ($row['jenis_pekerjaan'] ?? '')));
            if (mb_strlen($jenisPekerjaan) > 120) {
                $errors[] = "Baris {$line}: Jenis Pekerjaan maksimal 120 karakter.";
                continue;
            }
            $records[] = [
                'penugasan_id' => $assignment->id,
                'nomor_bast' => $nomorBast,
                'tanggal_bast' => $tanggalBast,
                'nik' => $nik,
                'alamat' => $alamat,
                'nomor_perjanjian' => $nomorPerjanjian,
                'tanggal_perjanjian' => $tanggalPerjanjian,
                'nama_pekerjaan' => $namaPekerjaan !== '' ? $namaPekerjaan : null,
                'jenis_pekerjaan' => $jenisPekerjaan !== '' ? $jenisPekerjaan : null,
                'dokumen' => $dokumen,
            ];
        }

        if (!$records && !$errors) $errors[] = 'Tidak ada baris data yang dapat diproses.';
        if ($errors) {
            return back()->withErrors(['excel' => 'Upload dibatalkan. Perbaiki seluruh kesalahan berikut, lalu unggah ulang.'])
                ->with('import_errors', array_values(array_unique($errors)));
        }

        $oldFile = null;
        $oldPdfs = [];
        $admin = null;

        DB::transaction(function () use ($validated, $request, $kegiatan, $subId, $records, &$oldFile, &$oldPdfs, &$admin) {
            $admin = AdministrasiBast::firstOrNew(['kegiatan_id' => $kegiatan->id, 'sub_kegiatan_id' => $subId]);
            $oldFile = $admin->file_excel_path;

            $admin->fill([
                'nama_ppk' => $validated['nama_ppk'],
                'nip_ppk' => $validated['nip_ppk'],
                'jabatan_ppk' => $validated['jabatan_ppk'] ?: 'Pejabat Pembuat Komitmen',
                'unit_kerja' => $validated['unit_kerja'] ?: 'BPS Kabupaten Ogan Ilir',
                'alamat_unit_kerja' => $validated['alamat_unit_kerja'] ?: 'Jalan Palembang-Prabumulih KM 32',
                'file_excel_path' => $validated['excel']->store('sipacak/bast-excel', 'local'),
                'file_excel_original_name' => substr($validated['excel']->getClientOriginalName(), 0, 255),
                'uploaded_at' => now(),
            ])->save();

            // Data lama diganti seluruhnya agar PDF selalu sesuai Excel terbaru.
            $oldPdfs = $admin->rows()->pluck('file_pdf')->filter()->all();
            $admin->rows()->delete();
            foreach ($records as $record) $admin->rows()->create($record);

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'aksi' => 'import',
                'entitas' => 'administrasi_bast',
                'entitas_id' => $admin->id,
                'data_sesudah' => ['jumlah_baris' => count($records)],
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

        $message = 'Excel berhasil divalidasi. ' . count($records) . ' data tersimpan dan ' . $generated . ' PDF BAST berhasil dibuat.';
        if ($failures) {
            return back()->with('status', $message . ' Sebagian PDF belum berhasil dibuat.')->with('import_errors', $failures);
        }

        return back()->with('status', $message);
    }

    public function download(Kegiatan $kegiatan, Bast $bast, BastService $service)
    {
        $bast->load('administrasi', 'penugasan.petugas');
        abort_unless((int) $bast->administrasi->kegiatan_id === (int) $kegiatan->id, 404);

        // Unduh file yang sudah dibuat (tanggal dokumen tetap). Dibuat ulang hanya bila file hilang.
        if (!$bast->file_pdf || !Storage::disk('local')->exists($bast->file_pdf)) {
            $service->generate($bast);
        }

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
        // BAST hanya untuk sub kegiatan berjenis honor.
        abort_unless($subKegiatan->jenis_pengaturan === 'honor', 404, 'BAST hanya tersedia untuk sub kegiatan berjenis honor.');

        return (int) $subId;
    }

    private function nik($value): ?string
    {
        if (is_int($value) || is_float($value)) $value = sprintf('%.0f', $value);
        $digits = preg_replace('/\D/', '', (string) $value);

        return strlen($digits) === 16 ? $digits : null;
    }

    private function dateValue($value): ?string
    {
        if ($value === null || $value === '') return null;
        try {
            if (is_numeric($value)) return Carbon::create(1899, 12, 30)->addDays((int) $value)->format('Y-m-d');
            foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'Y/m/d'] as $format) {
                try {
                    $date = Carbon::createFromFormat('!' . $format, (string) $value);
                    if ($date && $date->format($format) === (string) $value) return $date->format('Y-m-d');
                } catch (\Throwable) {}
            }
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}