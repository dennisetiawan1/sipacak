<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\SubKegiatan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class SubKegiatanController extends Controller
{
    private function rules(Request $request, bool $isStore = true): array
    {
        $jenisRule = $isStore
            ? ['required', Rule::in(['translok', 'honor', 'honor-translok'])]
            : ['nullable', Rule::in(['translok', 'honor', 'honor-translok'])];

        return [
            'jenis_pengaturan' => $jenisRule,
            'nama_sub_kegiatan' => [
                'required',
                'string',
                'max:150',
            ],
            'kode_sub_kegiatan' => 'nullable|string|max:100',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_mulai',
            ],
            'status' => [
                Rule::requiredIf(
                    fn () => !$isStore ||
                    in_array(
                        $request->input('jenis_pengaturan'),
                        ['translok', 'honor-translok'],
                        true
                    )
                ),
                'nullable',
                Rule::in(['aktif', 'nonaktif']),
            ],
            'deskripsi' => 'nullable|string|max:5000',
            'honor' => [
                'required_if:jenis_pengaturan,honor,honor-translok',
                'nullable',
                'array',
            ],
            'honor.tanggal_mulai' => [
                'required_if:jenis_pengaturan,honor,honor-translok',
                'nullable',
                'date',
            ],
            'honor.tanggal_selesai' => [
                'required_if:jenis_pengaturan,honor,honor-translok',
                'nullable',
                'date',
                'after_or_equal:honor.tanggal_mulai',
            ],
            'honor.bulan_bayar' => [
                'required_if:jenis_pengaturan,honor,honor-translok',
                'nullable',
                'date_format:Y-m',
            ],
            'honor.satuan' => [
                'required_if:jenis_pengaturan,honor,honor-translok',
                'nullable',
                'string',
                'max:100',
            ],
            'honor.harga_satuan' => [
                'required_if:jenis_pengaturan,honor,honor-translok',
                'nullable',
                'numeric',
                'min:0',
            ],
        ];
    }

    private function simpanHonor(
        SubKegiatan $subKegiatan,
        array $honor
    ): void {
        $subKegiatan->pengaturanHonor()->updateOrCreate(
            ['sub_kegiatan_id' => $subKegiatan->id],
            [
                'is_aktif' => true,
                'honor_tanggal_mulai' => $honor['tanggal_mulai'],
                'honor_tanggal_selesai' => $honor['tanggal_selesai'],
                'bulan_bayar' => $honor['bulan_bayar'],
                'satuan' => $honor['satuan'],
                'harga_satuan' => $honor['harga_satuan'],
            ]
        );
    }

    /**
     * Menampilkan detail Sub Kegiatan.
     */
    public function show(Kegiatan $kegiatan, SubKegiatan $subKegiatan)
    {
        abort_unless(
            $subKegiatan->kegiatan_id === $kegiatan->id,
            404
        );

        $subKegiatan->load([
            'pengaturanHonor',
            'penugasan.petugas.user',
            'penugasan.kecamatan',
            'penugasan.progress',
            'penugasan.wilayahScopes.desaKelurahan',
            'penugasan.wilayahScopes.sls',
            'penugasan.wilayahScopes.subSls',
        ]);

        $assignments = $subKegiatan->penugasan;

        $totalProgress = \App\Models\ProgressHarian::whereHas(
            'penugasan',
            fn ($q) => $q->where('sub_kegiatan_id', $subKegiatan->id)
        )->count();

        $totalLpd = \App\Models\Lpd::where('status_lpd', 'sudah_dibuat')
            ->whereHas(
                'penugasan',
                fn ($q) => $q->where('sub_kegiatan_id', $subKegiatan->id)
            )
            ->count();

        $totalKwitansi = \App\Models\Kwitansi::where(
            'status_kwitansi',
            'sudah_dibuat'
        )->whereHas(
            'penugasan',
            fn ($q) => $q->where('sub_kegiatan_id', $subKegiatan->id)
        )->count();

        // Total Honor = total volume penugasan x harga satuan.
        $totalHonor = 0;

        if (
            in_array(
                $subKegiatan->jenis_pengaturan,
                ['honor', 'honor-translok'],
                true
            )
        ) {
            $hargaSatuan = (float) (
                $subKegiatan->pengaturanHonor?->harga_satuan ?? 0
            );

            $totalVolume = (float) $subKegiatan->penugasan()
                ->sum('volume');

            $totalHonor = $totalVolume * $hargaSatuan;
        }

        return view('admin.sub-kegiatan.show', compact(
            'kegiatan',
            'subKegiatan',
            'assignments',
            'totalProgress',
            'totalLpd',
            'totalKwitansi',
            'totalHonor'
        ));
    }

    public function store(Request $request, Kegiatan $kegiatan)
    {
        if ($kegiatan->mode_pengelolaan !== 'sub') {
            return back()->withErrors([
                'mode_pengelolaan' => 'Aktifkan pola pengelolaan Sub Kegiatan pada data kegiatan terlebih dahulu.',
            ]);
        }

        $data = $request->validate(
            $this->rules($request, true),
            [
                'jenis_pengaturan.required' =>
                    'Silakan pilih jenis kegiatan.',
                'jenis_pengaturan.in' =>
                    'Jenis pengaturan tidak valid.',
                'honor.required_if' =>
                    'Pengaturan Honor wajib diisi.',
            ]
        );

        $jenis = $data['jenis_pengaturan'];
        $honor = $data['honor'] ?? null;

        unset($data['honor']);

        $data['status'] = $data['status'] ?? 'aktif';

        if ($jenis === 'honor' && $honor !== null) {
            $data['tanggal_mulai'] = $honor['tanggal_mulai'];
            $data['tanggal_selesai'] = $honor['tanggal_selesai'];
        }

        $data['jenis_pengaturan'] = $jenis;

        DB::transaction(function () use (
            $kegiatan,
            $data,
            $honor,
            $jenis
        ) {
            $subKegiatan = $kegiatan->subKegiatan()->create($data);

            if (
                in_array($jenis, ['honor', 'honor-translok'], true) &&
                $honor !== null
            ) {
                $this->simpanHonor($subKegiatan, $honor);
            }

            $kegiatan->update([
                'has_sub_kegiatan' => true,
                'mode_pengelolaan' => 'sub',
            ]);
        });

        return back()->with(
            'status',
            'Sub kegiatan berhasil ditambahkan.'
        );
    }

    public function update(
        Request $request,
        Kegiatan $kegiatan,
        SubKegiatan $subKegiatan
    ) {
        abort_unless(
            $subKegiatan->kegiatan_id === $kegiatan->id,
            404
        );

        $data = $request->validate(
            $this->rules($request, false),
            [
                'tanggal_selesai.after_or_equal' =>
                    'Tanggal selesai sub kegiatan tidak boleh sebelum tanggal mulai.',
                'honor.tanggal_selesai.after_or_equal' =>
                    'Tanggal selesai Honor tidak boleh sebelum tanggal mulai Honor.',
                'honor.bulan_bayar.date_format' =>
                    'Bulan bayar harus menggunakan format bulan dan tahun.',
            ]
        );

        $honor = $data['honor'] ?? null;
        unset($data['honor']);

        if (empty($data['jenis_pengaturan'])) {
            unset($data['jenis_pengaturan']);
        }

        $jenis = $data['jenis_pengaturan']
            ?? $subKegiatan->jenis_pengaturan;

        DB::transaction(function () use (
            $subKegiatan,
            $data,
            $honor,
            $jenis
        ) {
            $subKegiatan->update($data);

            if (
                in_array($jenis, ['honor', 'honor-translok'], true) &&
                $honor !== null
            ) {
                $this->simpanHonor($subKegiatan, $honor);
            } elseif (
                isset($data['jenis_pengaturan']) &&
                $data['jenis_pengaturan'] === 'translok'
            ) {
                $subKegiatan->pengaturanHonor()->delete();
            }
        });

        return back()->with(
            'status',
            'Sub kegiatan berhasil diperbarui.'
        );
    }

    public function destroy(
        Kegiatan $kegiatan,
        SubKegiatan $subKegiatan
    ) {
        abort_unless(
            $subKegiatan->kegiatan_id === $kegiatan->id,
            404
        );

        abort_if(
            $subKegiatan->penugasan()->exists(),
            422,
            'Sub kegiatan masih memiliki penugasan. Nonaktifkan sub kegiatan agar riwayat tetap tersimpan.'
        );

        $subKegiatan->delete();

        $kegiatan->update([
            'has_sub_kegiatan' => $kegiatan->subKegiatan()->exists(),
        ]);

        return back()->with(
            'status',
            'Sub kegiatan berhasil dihapus.'
        );
    }
}