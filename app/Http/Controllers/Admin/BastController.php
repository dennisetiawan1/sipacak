<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\AdministrasiBast;
use App\Models\AdministrasiKwitansi;
use App\Models\AdministrasiPerjanjian;
use App\Models\Bast;
use App\Models\Kegiatan;
use App\Services\BastService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BastController extends Controller
{
    /**
     * Halaman Kelola BAST.
     */
    public function index(Request $request, Kegiatan $kegiatan)
    {
        $subId = $this->subId($request, $kegiatan);

        $subKegiatan = $subId ? $kegiatan->subKegiatan()->findOrFail($subId) : null;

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
        $kwitansi = $admin ? null : AdministrasiKwitansi::where(
            'kegiatan_id',
            $kegiatan->id
        )->where('sub_kegiatan_id', $subId)->first();

        $prefill = [
            'nama_ppk' => $admin?->nama_ppk
                ?? $perjanjian?->nama_ppk
                ?? $kwitansi?->nama_pejabat_pembuat_komitmen,

            'nip_ppk' => $admin?->nip_ppk
                ?? $perjanjian?->nip_ppk
                ?? $kwitansi?->nip_pejabat_pembuat_komitmen,

            'jabatan_ppk' => $admin?->jabatan_ppk
                ?? $perjanjian?->jabatan_ppk
                ?? 'Pejabat Pembuat Komitmen',

            'unit_kerja' => $admin?->unit_kerja
                ?? $perjanjian?->unit_kerja
                ?? 'BPS Kabupaten Ogan Ilir',

            'alamat_unit_kerja' => $admin?->alamat_unit_kerja
                ?? $perjanjian?->alamat_unit_kerja
                ?? 'Jalan Palembang-Prabumulih KM 32',

            'tanggal_bast' => $admin?->tanggal_bast?->toDateString()
                ?? now()->toDateString(),

            'format_nomor' => $admin?->format_nomor
                ?? 'B-{urut}/16100/BAST/{bulan}/{tahun}',

            'nomor_urut_awal' => $admin?->nomor_awal ?? 1,
        ];

        return view(
            'admin.bast.index',
            compact('kegiatan', 'subKegiatan', 'subId', 'admin', 'prefill')
        );
    }

    /**
     * Generate BAST langsung dari database.
     */
    public function generate(
        Request $request,
        Kegiatan $kegiatan,
        BastService $service
    ) {
        $subId = $this->subId($request, $kegiatan);

        $validated = $request->validate([
            'nama_ppk' => 'required|string|max:150',
            'nip_ppk' => 'required|string|max:30',
            'jabatan_ppk' => 'required|string|max:150',
            'unit_kerja' => 'required|string|max:150',
            'alamat_unit_kerja' => 'required|string|max:255',

            'format_nomor' => 'required|string|max:100',
            'nomor_urut_awal' => 'required|integer|min:1',
            'tanggal_bast' => 'required|date',
        ]);

        /*
         * Pastikan format memiliki tiga placeholder.
         */
        $format = trim($validated['format_nomor']);
        $placeholders = str_contains($format, '{no}')
            ? ['{no}']
            : ['{urut}', '{bulan}', '{tahun}'];

        foreach ($placeholders as $placeholder) {
            if (!str_contains($format, $placeholder)) {
                return back()
                    ->withErrors([
                        'format_nomor' => "Format nomor harus memiliki placeholder {$placeholder}.",
                    ])
                    ->withInput();
            }
        }

        $tanggalBast = Carbon::parse(
            $validated['tanggal_bast']
        );

        $nomorUrut = (int) $validated['nomor_urut_awal'];

        /*
         * Ambil seluruh penugasan HONOR
         * pada sub kegiatan yang sedang dibuka.
         */
        $assignments = BastService::honorAssignments($kegiatan->id)
            ->where('sub_kegiatan_id', $subId)
            ->filter(fn ($assignment) => $assignment->petugas)
            ->values();
        $assignmentsByPetugas = $assignments
            ->groupBy('petugas_id')
            ->sortBy(fn ($petugasAssignments) =>
                mb_strtolower($petugasAssignments->first()->petugas->nama_lengkap)
            )
            ->values();

        if ($assignmentsByPetugas->isEmpty()) {
            return back()
                ->withErrors([
                    'generate' => 'Belum ada petugas dengan volume penugasan pada sub kegiatan ini.',
                ])
                ->withInput();
        }

        /*
         * Validasi seluruh data sebelum menyimpan.
         * Jika satu petugas belum lengkap, proses dibatalkan.
         */
        $records = [];
        $errors = [];

        foreach ($assignmentsByPetugas as $petugasAssignments) {
            $assignment = $petugasAssignments->sortBy('id')->first();
            $petugas = $assignment->petugas;
            $nama = $petugas->nama_lengkap ?? 'Petugas tanpa nama';

            $nik = $this->nik($petugas->nik ?? null);
            $alamat = trim((string) ($petugas->alamat ?? ''));
            $pekerjaan = trim((string) ($petugas->pekerjaan ?? ''));
            $dataPetugasTidakLengkap = false;

            if (!$nik) {
                $errors[] = "{$nama}: NIK pada data petugas harus 16 digit.";
                $dataPetugasTidakLengkap = true;
            }

            if ($alamat === '') {
                $errors[] = "{$nama}: Alamat petugas belum diisi.";
                $dataPetugasTidakLengkap = true;
            }

            if ($pekerjaan === '') {
                $errors[] = "{$nama}: Pekerjaan petugas belum diisi.";
                $dataPetugasTidakLengkap = true;
            }

            foreach ($petugasAssignments as $petugasAssignment) {
                if ((int) $petugasAssignment->volume < 1) {
                    $errors[] = "{$nama}: Volume penugasan belum valid.";
                    $dataPetugasTidakLengkap = true;
                    break;
                }
            }

            if ($dataPetugasTidakLengkap) {
                continue;
            }

            /*
             * Cari Perjanjian Kerja milik petugas
             * pada kegiatan dan sub kegiatan terkait.
             *
             * Utamakan perjanjian sub kegiatan ini.
             * Jika tidak ada, gunakan perjanjian level kegiatan.
             */
            $perjanjian = DB::table('perjanjian_kerja as pk')
                ->join(
                    'administrasi_perjanjian as ap',
                    'ap.id',
                    '=',
                    'pk.administrasi_perjanjian_id'
                )
                ->where('pk.petugas_id', $assignment->petugas_id)
                ->where('ap.kegiatan_id', $kegiatan->id)
                ->where(function ($query) use ($subId) {
                    $query->where('ap.sub_kegiatan_id', $subId)
                        ->orWhereNull('ap.sub_kegiatan_id');
                })
                ->orderByRaw(
                    'CASE WHEN ap.sub_kegiatan_id = ? THEN 0 ELSE 1 END',
                    [$subId]
                )
                ->orderByDesc('pk.id')
                ->select('pk.*')
                ->first();

            $nomorPerjanjian = trim(
                (string) ($perjanjian->nomor_perjanjian ?? '')
            );

            $tanggalPerjanjian = $perjanjian?->tanggal_perjanjian
                ? Carbon::parse(
                    $perjanjian->tanggal_perjanjian
                )->toDateString()
                : null;

            if ($nomorPerjanjian === '') {
                $errors[] = "{$nama}: Nomor Perjanjian Kerja belum ditemukan.";
                continue;
            }

            if (!$tanggalPerjanjian) {
                $errors[] = "{$nama}: Tanggal Perjanjian Kerja belum ditemukan.";
                continue;
            }

            /*
             * Dokumen berdasarkan volume penugasan.
             */
            $dokumen = BastService::dokumenFrom(
                $petugasAssignments,
                $kegiatan->nama_kegiatan
            );

            if (!$dokumen) {
                $errors[] = "{$nama}: Volume penugasan belum valid.";
                continue;
            }

            /*
             * Bentuk nomor BAST berdasarkan format dari admin.
             */
            $nomorBast = str_replace(
                ['{urut}', '{no}', '{bulan}', '{tahun}'],
                [
                    $nomorUrut,
                    $nomorUrut,
                    $tanggalBast->format('m'),
                    $tanggalBast->format('Y'),
                ],
                $format
            );

            if (mb_strlen($nomorBast) > 100) {
                $errors[] = "{$nama}: Nomor BAST melebihi 100 karakter.";
                continue;
            }

            /*
             * Nama kegiatan tidak disimpan di tabel BAST.
             * Nama kegiatan diambil melalui relasi kegiatan.
             */
            $records[] = [
                'penugasan_id' => $assignment->id,
                'nomor_bast' => $nomorBast,
                'tanggal_bast' => $tanggalBast->toDateString(),
                'nik' => $nik,
                'alamat' => $alamat,
                'nomor_perjanjian' => $nomorPerjanjian,
                'tanggal_perjanjian' => $tanggalPerjanjian,
                'jenis_pekerjaan' => 'PENDATAAN LAPANGAN',
                'dokumen' => $dokumen,
            ];

            $nomorUrut++;
        }

        /*
         * Batalkan seluruh proses jika ada data yang belum lengkap.
         */
        if ($errors) {
            return back()
                ->withErrors([
                    'generate' => 'Pembuatan BAST dibatalkan. Lengkapi data petugas dan Perjanjian Kerja terlebih dahulu.',
                ])
                ->with('generation_errors', $errors)
                ->withInput();
        }

        /*
         * Simpan administrasi dan data BAST.
         */
        $admin = null;
        $bastIds = [];

        DB::transaction(function () use (
            $validated,
            $request,
            $kegiatan,
            $subId,
            $tanggalBast,
            $format,
            $records,
            &$admin,
            &$bastIds
        ) {
            $admin = AdministrasiBast::firstOrCreate([
                'kegiatan_id' => $kegiatan->id,
                'sub_kegiatan_id' => $subId,
            ], [
                'nama_ppk' => $validated['nama_ppk'],
                'nip_ppk' => $validated['nip_ppk'],
            ]);

            /*
             * Kunci data administrasi selama proses penyimpanan.
             */
            $admin = AdministrasiBast::whereKey($admin->id)
                ->lockForUpdate()
                ->firstOrFail();

            $admin->fill([
                'nama_ppk' => $validated['nama_ppk'],
                'nip_ppk' => $validated['nip_ppk'],
                'jabatan_ppk' => $validated['jabatan_ppk'],
                'unit_kerja' => $validated['unit_kerja'],
                'alamat_unit_kerja' => $validated['alamat_unit_kerja'],
                'tanggal_bast' => $tanggalBast->toDateString(),
                'format_nomor' => $format,
                'nomor_awal' => $validated['nomor_urut_awal'],
            ])->save();

            /*
             * Perbarui BAST yang sudah ada atau buat yang baru.
             * Tidak menghapus data BAST lama secara massal.
             */
            foreach ($records as $record) {
                $bast = $admin->rows()->updateOrCreate(
                    [
                        'penugasan_id' => $record['penugasan_id'],
                    ],
                    [
                        'nomor_bast' => $record['nomor_bast'],
                        'tanggal_bast' => $record['tanggal_bast'],
                        'nik' => $record['nik'],
                        'alamat' => $record['alamat'],
                        'nomor_perjanjian' => $record['nomor_perjanjian'],
                        'tanggal_perjanjian' => $record['tanggal_perjanjian'],
                        'jenis_pekerjaan' => $record['jenis_pekerjaan'],
                        'dokumen' => $record['dokumen'],
                        'file_pdf' => null,
                        'generated_at' => null,
                    ]
                );

                $bastIds[] = $bast->id;
            }

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'aksi' => 'generate',
                'entitas' => 'administrasi_bast',
                'entitas_id' => $admin->id,
                'data_sesudah' => [
                    'jumlah_bast' => count($records),
                    'format_nomor' => $format,
                    'nomor_awal' => $validated['nomor_urut_awal'],
                ],
                'ip_address' => $request->ip(),
            ]);
        });

        /*
         * Buat PDF setelah data database berhasil disimpan.
         */
        $generated = 0;
        $failures = [];

        $basts = Bast::whereIn('id', $bastIds)
            ->with('administrasi.kegiatan', 'penugasan.petugas')
            ->get();

        foreach ($basts as $bast) {
            try {
                $service->generate($bast);
                $generated++;
            } catch (\Throwable $e) {
                $nama = $bast->penugasan?->petugas?->nama_lengkap
                    ?? 'Petugas tidak diketahui';

                $failures[] = $nama . ': ' . $e->getMessage();
            }
        }

        $message = count($records)
            . ' data BAST berhasil disimpan. '
            . $generated
            . ' PDF berhasil dibuat.';

        if ($failures) {
            return back()
                ->with('status', $message)
                ->with('generation_errors', $failures);
        }

        return back()->with('status', $message);
    }

    /**
     * Download PDF BAST.
     */
    public function download(
        Kegiatan $kegiatan,
        Bast $bast,
        BastService $service
    ) {
        $bast->load('administrasi', 'penugasan.petugas');

        abort_unless(
            $bast->administrasi &&
            (int) $bast->administrasi->kegiatan_id === (int) $kegiatan->id,
            404
        );

        abort_unless(
            $bast->penugasan && $bast->penugasan->petugas,
            404
        );

        $service->generate($bast);

        return Storage::disk('local')->download(
            $bast->file_pdf,
            'BAST_' . Str::slug(
                $bast->penugasan->petugas->nama_lengkap
            ) . '.pdf'
        );
    }

    /**
     * Memastikan BAST berasal dari sub kegiatan Honor.
     */
    private function subId(Request $request, Kegiatan $kegiatan): ?int
    {
        $subId = $request->input(
            'sub_kegiatan_id',
            $request->query('sub_kegiatan_id')
        );

        if ($subId === null || $subId === '') {
            abort_unless(
                in_array($kegiatan->jenis_pengaturan, ['honor', 'honor-translok'], true),
                404,
                'BAST hanya tersedia untuk kegiatan dengan pengaturan Honor.'
            );

            return null;
        }

        $subKegiatan = $kegiatan->subKegiatan()->findOrFail($subId);
        abort_unless(
            in_array($subKegiatan->jenis_pengaturan, ['honor', 'honor-translok'], true),
            404,
            'BAST hanya tersedia untuk sub kegiatan dengan pengaturan Honor.'
        );

        return (int) $subId;
    }

    private function nik($value): ?string
    {
        if (is_int($value) || is_float($value)) {
            $value = sprintf('%.0f', $value);
        }

        $digits = preg_replace('/\D/', '', (string) $value);

        return strlen($digits) === 16 ? $digits : null;
    }
}
