<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Penugasan;
use App\Models\ProgressHonor;
use App\Models\ProgressHonorFoto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Form laporan kegiatan khusus penugasan berjenis HONOR:
 * laporan + jumlah yang dikerjakan + foto dokumentasi.
 * Penugasan berjenis translok tetap memakai ProgressController (form lama).
 */
class ProgressHonorController extends Controller
{
    private const MAX_FOTO = 10;
    private const MIN_LAPORAN = 150;

    private function owned(Penugasan $penugasan): void
    {
        abort_unless($penugasan->petugas()->where('user_id', auth()->id())->exists(), 404);
        $penugasan->loadMissing(['kegiatan.pengaturanHonor', 'subKegiatan.pengaturanHonor', 'kecamatan']);
        abort_unless($penugasan->isHonor(), 404);
    }

    private function canWrite(Penugasan $penugasan): bool
    {
        return $penugasan->status_penugasan === 'aktif'
            && $penugasan->kegiatan?->status === 'aktif'
            && (!$penugasan->subKegiatan || $penugasan->subKegiatan->status === 'aktif');
    }

    private function ensureOpen(Penugasan $penugasan): void
    {
        abort_unless($this->canWrite($penugasan), 403, 'Penugasan/kegiatan/sub kegiatan sedang nonaktif. Data hanya dapat dilihat.');
        abort_unless($penugasan->pengaturan_honor_efektif, 422, 'Pengaturan Honor belum dilengkapi oleh admin.');
    }

    /**
     * Harga satuan tetap disimpan ke database (kolom lama), tapi tidak lagi
     * ditampilkan ke petugas dan tidak lagi menjadi syarat simpan laporan.
     */
    private function hargaSatuan(Penugasan $penugasan): float
    {
        return (float) ($penugasan->pengaturan_honor_efektif?->harga_satuan ?? 0);
    }

    private function ringkasan(Penugasan $penugasan, ?int $exceptId = null): array
    {
        $q = $penugasan->progressHonor();
        if ($exceptId) $q->where('id', '!=', $exceptId);

        $tercapai = (int) $q->sum('jumlah');
        $target = (int) $penugasan->volume;

        return [
            'target' => $target,
            'tercapai' => $tercapai,
            'sisa' => $target > 0 ? max(0, $target - $tercapai) : null, // null = tanpa batas target
        ];
    }

    public function index(Penugasan $penugasan)
    {
        $this->owned($penugasan);
        $canWrite = $this->canWrite($penugasan);
        $riwayat = $penugasan->progressHonor()->withCount('foto')->orderByDesc('tanggal')->paginate(15);
        $ringkasan = $this->ringkasan($penugasan);
        $honor = $penugasan->pengaturan_honor_efektif;

        return view('petugas.progress-honor.index', compact('penugasan', 'riwayat', 'canWrite', 'ringkasan', 'honor'));
    }

    public function create(Penugasan $penugasan)
    {
        $this->owned($penugasan);
        $this->ensureOpen($penugasan);

        return view('petugas.progress-honor.form', [
            'penugasan' => $penugasan,
            'progress' => new ProgressHonor(['tanggal' => now()->toDateString()]),
            'honor' => $penugasan->pengaturan_honor_efektif,
            'ringkasan' => $this->ringkasan($penugasan),
            'maxFoto' => self::MAX_FOTO,
        ]);
    }

    public function store(Request $request, Penugasan $penugasan)
    {
        $this->owned($penugasan);
        $this->ensureOpen($penugasan);
        $data = $this->validated($request, $penugasan);

        $harga = $this->hargaSatuan($penugasan);

        $paths = [];
        try {
            DB::transaction(function () use ($data, $penugasan, $request, $harga, &$paths) {
                $row = $penugasan->progressHonor()->create([
                    'tanggal' => $data['tanggal'],
                    'laporan' => $data['laporan'],
                    'jumlah' => $data['jumlah'],
                    'harga_satuan' => $harga,
                    'nominal' => $data['jumlah'] * $harga,
                ]);
                $this->simpanFoto($row, $penugasan, $request->file('foto', []), $paths);
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path) Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()->route('petugas.honor.index', $penugasan)->with('status', 'Laporan kegiatan berhasil disimpan.');
    }

    public function edit(Penugasan $penugasan, ProgressHonor $progress)
    {
        $this->owned($penugasan);
        $this->ensureOpen($penugasan);
        abort_unless($progress->penugasan_id === $penugasan->id, 404);
        $progress->load('foto');

        return view('petugas.progress-honor.form', [
            'penugasan' => $penugasan,
            'progress' => $progress,
            'honor' => $penugasan->pengaturan_honor_efektif,
            'ringkasan' => $this->ringkasan($penugasan, $progress->id),
            'maxFoto' => self::MAX_FOTO,
        ]);
    }

    public function update(Request $request, Penugasan $penugasan, ProgressHonor $progress)
    {
        $this->owned($penugasan);
        $this->ensureOpen($penugasan);
        abort_unless($progress->penugasan_id === $penugasan->id, 404);
        $data = $this->validated($request, $penugasan, $progress);

        $hapusIds = collect($data['hapus_dokumentasi'] ?? [])->map(fn ($v) => (int) $v)->unique()->values();
        $hapus = $progress->foto()->whereIn('id', $hapusIds)->get();
        $sisaFoto = $progress->foto()->count() - $hapus->count() + count($request->file('foto', []));
        if ($sisaFoto < 1) {
            throw ValidationException::withMessages(['foto' => 'Minimal harus ada 1 foto dokumentasi.']);
        }
        if ($sisaFoto > self::MAX_FOTO) {
            throw ValidationException::withMessages(['foto' => 'Maksimal ' . self::MAX_FOTO . ' foto per laporan.']);
        }

        $paths = [];
        try {
            DB::transaction(function () use ($data, $progress, $request, $penugasan, $hapus, &$paths) {
                $harga = (float) $progress->harga_satuan ?: $this->hargaSatuan($penugasan);
                $progress->update([
                    'tanggal' => $data['tanggal'],
                    'laporan' => $data['laporan'],
                    'jumlah' => $data['jumlah'],
                    'harga_satuan' => $harga,
                    'nominal' => $data['jumlah'] * $harga,
                ]);
                $this->simpanFoto($progress, $penugasan, $request->file('foto', []), $paths);
                foreach ($hapus as $foto) {
                    Storage::disk('local')->delete($foto->file_path);
                    $foto->delete();
                }
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path) Storage::disk('local')->delete($path);
            throw $e;
        }

        return redirect()->route('petugas.honor.index', $penugasan)->with('status', 'Laporan kegiatan berhasil diperbarui.');
    }

    public function destroy(Penugasan $penugasan, ProgressHonor $progress)
    {
        $this->owned($penugasan);
        $this->ensureOpen($penugasan);
        abort_unless($progress->penugasan_id === $penugasan->id, 404);

        DB::transaction(function () use ($progress) {
            foreach ($progress->foto as $foto) {
                Storage::disk('local')->delete($foto->file_path);
            }
            $progress->delete();
        });

        return back()->with('status', 'Laporan kegiatan dihapus.');
    }

    public function foto(Penugasan $penugasan, ProgressHonorFoto $foto)
    {
        $this->owned($penugasan);
        abort_unless($foto->progressHonor()->where('penugasan_id', $penugasan->id)->exists(), 404);
        abort_unless(Storage::disk('local')->exists($foto->file_path), 404);

        return Storage::disk('local')->response($foto->file_path, $foto->nama_file, [
            'Content-Type' => $foto->mime_type,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function validated(Request $request, Penugasan $penugasan, ?ProgressHonor $current = null): array
    {
        $sub = $penugasan->subKegiatan;
        $honor = $penugasan->pengaturan_honor_efektif;
        $tanggalMulai = $honor?->honor_tanggal_mulai
            ?? $sub?->tanggal_mulai
            ?? $penugasan->kegiatan?->tanggal_mulai;
        $tanggalSelesai = $honor?->honor_tanggal_selesai
            ?? $sub?->tanggal_selesai
            ?? $penugasan->kegiatan?->tanggal_selesai;
        $ringkasan = $this->ringkasan($penugasan, $current?->id);

        $tanggalRules = [
            'required',
            'date',
            Rule::unique('progress_honor', 'tanggal')
                ->where('penugasan_id', $penugasan->id)
                ->ignore($current?->id),
        ];
        if ($tanggalMulai)   $tanggalRules[] = 'after_or_equal:' . $tanggalMulai->toDateString();
        if ($tanggalSelesai) $tanggalRules[] = 'before_or_equal:' . $tanggalSelesai->toDateString();

        $jumlahRules = ['required', 'integer', 'min:1'];
        if ($ringkasan['sisa'] !== null) {
            $jumlahRules[] = 'max:' . $ringkasan['sisa'];
        }

        $rules = [
            'tanggal' => $tanggalRules,
            'laporan' => ['required', 'string', 'min:' . self::MIN_LAPORAN, 'max:5000'],
            'jumlah' => $jumlahRules,
            'foto' => [$current ? 'nullable' : 'required', 'array', 'max:' . self::MAX_FOTO],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png', 'max:260'],
            'hapus_dokumentasi' => ['nullable', 'array'],
            'hapus_dokumentasi.*' => ['integer'],
            'dokumentasi_metadata' => ['nullable', 'array'],
            'dokumentasi_metadata.*' => ['nullable', 'string', 'max:5000'],
        ];

        return $request->validate($rules, [
            'tanggal.unique' => 'Laporan untuk tanggal ini sudah ada. Silakan edit dari riwayat.',
            'tanggal.after_or_equal' => 'Tanggal di luar periode Honor.',
            'tanggal.before_or_equal' => 'Tanggal tidak boleh melewati akhir periode Honor.',
            'laporan.min' => 'Laporan kegiatan minimal ' . self::MIN_LAPORAN . ' karakter.',
            'jumlah.max' => 'Jumlah melebihi sisa target (' . ($ringkasan['sisa'] ?? 0) . ').',
            'jumlah.min' => 'Jumlah minimal 1.',
            'foto.required' => 'Minimal unggah 1 foto dokumentasi.',
            'foto.max' => 'Maksimal ' . self::MAX_FOTO . ' foto per laporan.',
            'foto.*.image' => 'File harus berupa gambar.',
            'foto.*.mimes' => 'Format foto harus JPG/JPEG atau PNG.',
            'foto.*.max' => 'Ukuran tiap foto maksimal 250 KB.',
        ]);
    }

    private function simpanFoto(ProgressHonor $row, Penugasan $penugasan, array $files, array &$paths): void
    {
        $metaAll = request()->input('dokumentasi_metadata', []);

        foreach ($files as $index => $file) {
            $meta = json_decode($metaAll[$index] ?? '', true);
            $meta = is_array($meta) ? $meta : [];
            $camera = ($meta['capture_source'] ?? 'gallery') === 'camera'
                && isset($meta['latitude'], $meta['longitude']);

            $path = $file->store('sipacak/honor/' . $penugasan->id, 'local');
            $paths[] = $path;
            $row->foto()->create([
                'nama_file' => $file->getClientOriginalName(),
                'file_path' => $path,
                'mime_type' => $file->getMimeType(),
                'ukuran' => $file->getSize(),
                'capture_source' => $camera ? 'camera' : 'gallery',
                'latitude' => $camera ? $meta['latitude'] : null,
                'longitude' => $camera ? $meta['longitude'] : null,
                'gps_accuracy' => $camera ? ($meta['gps_accuracy'] ?? null) : null,
                'captured_at' => $camera && !empty($meta['captured_at']) ? \Illuminate\Support\Carbon::parse($meta['captured_at']) : null,
                'desa' => $camera ? ($meta['desa'] ?? null) : null,
                'kecamatan' => $camera ? ($meta['kecamatan'] ?? null) : null,
                'kabupaten' => $camera ? ($meta['kabupaten'] ?? null) : null,
                'provinsi' => $camera ? ($meta['provinsi'] ?? null) : null,
                'altitude' => $camera ? ($meta['altitude'] ?? null) : null,
                'speed_kmh' => $camera ? ($meta['speed_kmh'] ?? null) : null,
            ]);
        }
    }
}