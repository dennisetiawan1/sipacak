<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\PeriodeTahunan;
use App\Models\SkPelaksanaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class SkPelaksanaanController extends Controller
{
    public function index(Kegiatan $kegiatan)
    {
        $periode = $this->periodeFor($kegiatan);
        $skAktif = SkPelaksanaan::where('kegiatan_id', $kegiatan->id)->with('petugasLampiran')->latest()->get();
        $templateList = $periode
            ? $periode->skPelaksanaan()->whereNull('kegiatan_id')->withCount('petugasLampiran')->latest()->get()
            : collect();

        return view('admin.sk.index', compact('kegiatan', 'periode', 'skAktif', 'templateList'));
    }

    public function useTemplate(Kegiatan $kegiatan, SkPelaksanaan $template)
    {
        abort_unless($template->kegiatan_id === null, 404);
        abort_unless((int) $template->periode_tahunan_id === (int) optional($this->periodeFor($kegiatan))->id, 404);

        $existing = SkPelaksanaan::where('kegiatan_id', $kegiatan->id)
            ->where('template_sk_id', $template->id)->first();
        if ($existing) {
            return redirect()->route('admin.kegiatan.sk.edit', [$kegiatan, $existing])
                ->with('status', 'Materi SK ini sudah digunakan untuk kegiatan. Silakan lengkapi data yang tersisa.');
        }

        $sk = DB::transaction(function () use ($template, $kegiatan) {
            $attributes = $template->only([
                'periode_tahunan_id','nomor_sk','tahun_sk','nama_kegiatan','tahun_anggaran','tim_pelaksana',
                'menimbang','dasar_hukum','nomor_dipa','tahun_dipa','tanggal_pengesahan_dipa','menetapkan',
                'diktum','pembiayaan','honor','satuan_honor','tanggal_mulai_berlaku','tempat_penetapan',
                'tanggal_penetapan','nama_kepala_bps','lampiran_meta'
            ]);
            $attributes['kegiatan_id'] = $kegiatan->id;
            $attributes['template_sk_id'] = $template->id;
            $attributes['nama_kegiatan'] = $kegiatan->nama_kegiatan;
            $attributes['tahun_anggaran'] = $template->tahun_anggaran ?: $template->tahun_sk;
            $sk = SkPelaksanaan::create($attributes);
            $this->syncAssignments($sk, $kegiatan);
            return $sk;
        });

        return redirect()->route('admin.kegiatan.sk.edit', [$kegiatan, $sk])
            ->with('status', 'Materi SK berhasil disalin. Lengkapi data administratif dan lampiran petugas.');
    }

    public function edit(Kegiatan $kegiatan, SkPelaksanaan $sk)
    {
        $this->ensureOwned($kegiatan, $sk);
        $sk->load('petugasLampiran');
        return view('admin.sk.form', compact('kegiatan', 'sk'));
    }

    public function update(Request $request, Kegiatan $kegiatan, SkPelaksanaan $sk)
    {
        $this->ensureOwned($kegiatan, $sk);
        $data = $request->validate([
            'nomor_sk' => 'required|string|max:100',
            'tahun_sk' => 'required|integer|min:2000|max:2100',
            'tahun_anggaran' => 'required|integer|min:2000|max:2100',
            'nama_kegiatan' => 'required|string|max:255',
            'menetapkan' => 'required|string|max:10000',
            'tim_pelaksana' => 'nullable|string|max:255',
            'nomor_dipa' => 'nullable|string|max:150',
            'tahun_dipa' => 'nullable|integer|min:2000|max:2100',
            'tanggal_pengesahan_dipa' => 'nullable|date',
            'pembiayaan' => 'nullable|string|max:10000',
            'honor' => 'nullable|numeric|min:0',
            'satuan_honor' => 'nullable|string|max:150',
            'tanggal_mulai_berlaku' => 'nullable|date',
            'tempat_penetapan' => 'required|string|max:150',
            'tanggal_penetapan' => 'required|date',
            'nama_kepala_bps' => 'required|string|max:180',
            'people' => 'nullable|array',
            'people.*.petugas_id' => 'nullable|integer|exists:petugas,id',
            'people.*.nama' => 'required|string|max:180',
            'people.*.jabatan' => 'nullable|string|max:180',
            'people.*.nip_golongan' => 'nullable|string|max:120',
            'people.*.ditetapkan_sebagai' => 'required|string|max:180',
            'people.*.periode_kegiatan' => 'nullable|string|max:180',
        ]);

        DB::transaction(function () use ($sk, $data) {
            $sk->update(collect($data)->except('people')->all());
            $sk->petugasLampiran()->delete();
            foreach (array_values($data['people'] ?? []) as $i => $person) {
                $sk->petugasLampiran()->create([
                    'petugas_id' => $person['petugas_id'] ?? null,
                    'nama' => $person['nama'],
                    'jabatan' => $person['jabatan'] ?? null,
                    'nip_golongan' => $person['nip_golongan'] ?? null,
                    'ditetapkan_sebagai' => $person['ditetapkan_sebagai'],
                    'periode_kegiatan' => $person['periode_kegiatan'] ?? null,
                    'urutan' => $i + 1,
                ]);
            }
        });

        return redirect()->route('admin.kegiatan.sk.index', $kegiatan)->with('status', 'Data SK kegiatan berhasil diperbarui.');
    }

    public function pdf(Kegiatan $kegiatan, SkPelaksanaan $sk)
    {
        $this->ensureOwned($kegiatan, $sk);
        $sk->load('petugasLampiran');
        $logoPath = public_path('assets/images/logo-bps.png');
        $logo = is_file($logoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath)) : null;
        $pdf = Pdf::loadView('super-admin.sk.pdf', ['periode' => $sk->periode, 'sk' => $sk, 'logo' => $logo])
            ->setPaper('a4', 'portrait');
        $pdf->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => false, 'defaultFont' => 'Times New Roman']);
        return $pdf->stream('SK-' . str_replace(['/','\\',' ','.'], '-', $sk->nomor_sk) . '.pdf');
    }

    private function periodeFor(Kegiatan $kegiatan): ?PeriodeTahunan
    {
        $year = $kegiatan->tanggal_mulai?->year ?: now()->year;
        return PeriodeTahunan::where('tahun', $year)->first();
    }

    private function ensureOwned(Kegiatan $kegiatan, SkPelaksanaan $sk): void
    {
        abort_unless((int) $sk->kegiatan_id === (int) $kegiatan->id, 404);
    }

    private function syncAssignments(SkPelaksanaan $sk, Kegiatan $kegiatan): void
    {
        $assignments = $kegiatan->penugasan()->with('petugas.user')->get();
        $period = trim(($kegiatan->tanggal_mulai?->translatedFormat('d F Y') ?? '') . ' s.d. ' . ($kegiatan->tanggal_selesai?->translatedFormat('d F Y') ?? ''));
        foreach ($assignments as $i => $assignment) {
            $petugas = $assignment->petugas;
            if (!$petugas) continue;
            $name = $petugas->nama_lengkap ?: $petugas->user?->name ?: 'Petugas';
            $identity = $petugas->nip ?: 'Mitra';
            if ($petugas->nip && $petugas->golongan) $identity .= '/' . $petugas->golongan;
            $role = strtoupper((string) $assignment->role);
            $designation = str_contains($role, 'PML') || str_contains($role, 'SUPERVIS')
                ? 'Pemeriksa Lapangan' : 'Pendata Lapangan';
            $sk->petugasLampiran()->create([
                'petugas_id' => $petugas->id,
                'nama' => $name,
                'jabatan' => $assignment->role,
                'nip_golongan' => $identity,
                'ditetapkan_sebagai' => $designation,
                'periode_kegiatan' => $period,
                'urutan' => $i + 1,
            ]);
        }
    }
}
