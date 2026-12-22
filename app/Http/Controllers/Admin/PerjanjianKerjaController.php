<?php

namespace App\Http\Controllers\Admin;

use App\Exports\PerjanjianTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\BastImport;
use App\Models\{ActivityLog, AdministrasiBast, AdministrasiPerjanjian, Kegiatan, PerjanjianKerja};
use App\Services\PerjanjianKerjaService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class PerjanjianKerjaController extends Controller
{
    private const REQUIRED_HEADERS = ['nama_petugas', 'pekerjaan', 'alamat'];

    public function index(Request $request, Kegiatan $kegiatan)
    {
        $subId = $this->subId($request, $kegiatan);
        $subs = $this->honorSubs($kegiatan, $subId);
        $subKegiatan = $subId ? $subs->first() : null;

        $admin = AdministrasiPerjanjian::where('kegiatan_id', $kegiatan->id)
            ->where('sub_kegiatan_id', $subId) // null dibaca sebagai IS NULL
            ->with('rows.petugas')
            ->first();

        // Data PPK diisi otomatis dari BAST bila perjanjian belum pernah diunggah.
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

    public function template(Request $request, Kegiatan $kegiatan)
    {
        $subId = $this->subId($request, $kegiatan);
        $this->honorSubs($kegiatan, $subId);

        $nama = $subId
            ? $kegiatan->subKegiatan()->find($subId)->nama_sub_kegiatan
            : $kegiatan->nama_kegiatan;

        return Excel::download(
            new PerjanjianTemplateExport($kegiatan, $subId),
            'Template_Perjanjian_Kerja_' . Str::slug($nama) . '.xlsx'
        );
    }

    public function import(Request $request, Kegiatan $kegiatan, PerjanjianKerjaService $service)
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
            'excel' => 'required|file|mimes:xlsx,xls|max:10240',
            'tanggal_perjanjian' => 'required|date',
            'format_nomor' => ['required', 'string', 'max:100', function ($attr, $value, $fail) {
                if (!str_contains($value, '{no}')) $fail('Format nomor harus memuat {no} sebagai tempat angka urut.');
            }],
            'nomor_awal' => 'required|integer|min:1',
        ]);

        try {
            $import = new BastImport();
            Excel::import($import, $validated['excel']);
            $rows = $import->rows;
        } catch (\Throwable $e) {
            return back()->withErrors(['excel' => 'File Excel tidak dapat dibaca. Pastikan memakai template Perjanjian Kerja. Detail: ' . $e->getMessage()]);
        }

        if (!$rows) {
            return back()->withErrors(['excel' => 'Tidak ada baris data pada Excel.']);
        }

        $headers = array_keys($rows[0]);
        $urut = (int) $validated['nomor_awal'];
        foreach (self::REQUIRED_HEADERS as $header) {
            if (!in_array($header, $headers, true)) {
                return back()->withErrors(['excel' => 'Kolom template tidak ditemukan: ' . str_replace('_', ' ', $header) . '. Unduh template terbaru.']);
            }
        }

        // Kolom honorarium: "Honorarium [12] Nama Sub" menjadi key honorarium_12_nama_sub
        $honorCols = [];
        foreach ($headers as $h) {
            if (preg_match('/^honorarium_(\d+)(?:_|$)/', (string) $h, $m)) {
                $honorCols[(int) $m[1]] = $h;
            }
        }

        $assignments = PerjanjianKerjaService::honorAssignments($kegiatan->id, $subId);
        $records = [];
        $errors = [];
        $seen = [];
        $urut = (int) $validated['nomor_awal'];

        foreach ($rows as $index => $row) {
            if (!array_filter($row, fn ($v) => trim((string) $v) !== '')) continue;

            $line = $index + 2;
            $name = trim((string) ($row['nama_petugas'] ?? ''));
            $pekerjaan = trim((string) ($row['pekerjaan'] ?? ''));
            $alamat = trim((string) ($row['alamat'] ?? ''));

            if ($name === '') { $errors[] = "Baris {$line}: Nama Petugas wajib diisi."; continue; }
            if ($pekerjaan === '') $errors[] = "Baris {$line}: Pekerjaan wajib diisi.";
            if ($alamat === '') $errors[] = "Baris {$line}: Alamat wajib diisi.";

            $candidates = $assignments->filter(
                fn ($a) => mb_strtolower(trim($a->petugas->nama_lengkap)) === mb_strtolower($name)
            );

            if ($candidates->pluck('petugas_id')->unique()->count() !== 1) {
                $errors[] = $candidates->isEmpty()
                    ? "Baris {$line}: Petugas '{$name}' tidak ditemukan pada penugasan honor " . ($subId ? 'sub kegiatan ini.' : 'kegiatan ini.')
                    : "Baris {$line}: Ada lebih dari satu petugas bernama '{$name}', tidak dapat dipilih otomatis.";
                continue;
            }

            $petugasId = $candidates->first()->petugas_id;
            if (isset($seen[$petugasId])) {
                $errors[] = "Baris {$line}: Petugas '{$name}' muncul lebih dari satu kali pada Excel.";
                continue;
            }
            $seen[$petugasId] = true;

            // Nominal dihitung otomatis (volume x harga satuan); di sini hanya memastikan datanya lengkap.
            $honorOk = true;
            foreach ($candidates->unique('sub_kegiatan_id') as $a) {
                $namaSub = $a->subKegiatan?->nama_sub_kegiatan ?? ('#' . $a->sub_kegiatan_id);

                if ((int) $a->volume < 1) {
                    $errors[] = "Baris {$line}: Volume '{$name}' pada '{$namaSub}' belum diisi. Atur pada menu Assign Petugas.";
                    $honorOk = false;
                }
                if ((float) ($a->subKegiatan?->pengaturanHonor?->harga_satuan ?? 0) <= 0) {
                    $errors[] = "Baris {$line}: Harga satuan honor '{$namaSub}' belum diisi pada pengaturan sub kegiatan.";
                    $honorOk = false;
                }
            }

            if ($pekerjaan === '' || $alamat === '' || !$honorOk) continue;

            $records[] = [
                'petugas_id' => $petugasId,
                'nomor_perjanjian' => str_replace('{no}', (string) $urut++, $validated['format_nomor']),
                'tanggal_perjanjian' => $validated['tanggal_perjanjian'],
                'pekerjaan' => $pekerjaan,
                'alamat' => $alamat,
                'honor' => [],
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
            $admin = AdministrasiPerjanjian::firstOrNew(['kegiatan_id' => $kegiatan->id, 'sub_kegiatan_id' => $subId]);
            $oldFile = $admin->file_excel_path;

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
                'file_excel_path' => $validated['excel']->store('sipacak/perjanjian-excel', 'local'),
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
                'entitas' => 'administrasi_perjanjian',
                'entitas_id' => $admin->id,
                'data_sesudah' => ['jumlah_baris' => count($records)],
                'ip_address' => $request->ip(),
            ]);
        });

        if ($oldFile) Storage::disk('local')->delete($oldFile);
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

        $message = 'Excel berhasil divalidasi. ' . count($records) . ' data tersimpan dan ' . $generated . ' PDF perjanjian berhasil dibuat.';
        if ($failures) {
            return back()->with('status', $message . ' Sebagian PDF belum berhasil dibuat.')->with('import_errors', $failures);
        }

        return back()->with('status', $message);
    }

    public function download(Kegiatan $kegiatan, PerjanjianKerja $perjanjian, PerjanjianKerjaService $service)
    {
        $perjanjian->load('administrasi', 'petugas');
        abort_unless((int) $perjanjian->administrasi->kegiatan_id === (int) $kegiatan->id, 404);

        if (!$perjanjian->file_pdf || !Storage::disk('local')->exists($perjanjian->file_pdf)) {
            $service->generate($perjanjian);
        }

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
            if (!$row->file_pdf || !Storage::disk('local')->exists($row->file_pdf)) {
                $service->generate($row);
            }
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
        abort_unless($sub->jenis_pengaturan === 'honor', 404, 'Perjanjian Kerja hanya tersedia untuk sub kegiatan berjenis honor.');

        return (int) $subId;
    }

    private function honorSubs(Kegiatan $kegiatan, ?int $subId = null)
    {
        $subs = $kegiatan->subKegiatan()
            ->where('jenis_pengaturan', 'honor')
            ->when($subId, fn ($q) => $q->where('id', $subId))
            ->orderBy('id')->get();
        abort_if($subs->isEmpty(), 404, 'Perjanjian Kerja hanya tersedia untuk kegiatan yang punya sub kegiatan berjenis honor.');

        return $subs;
    }

    private function nominal($value): ?int
    {
        if ($value === null || $value === '') return null;
        if (is_int($value) || is_float($value)) return (int) round($value);

        // Teks seperti "Rp 314.000" atau "314.000,-": ambil digitnya saja.
        $text = preg_replace('/,\d{1,2}$/', '', trim((string) $value));
        $digits = preg_replace('/\D/', '', $text);

        return $digits === '' ? null : (int) $digits;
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