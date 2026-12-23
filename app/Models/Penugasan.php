<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Penugasan extends Model {
 protected $table='penugasan'; protected $fillable=['kegiatan_id','sub_kegiatan_id','petugas_id','kecamatan_id','role','volume','status_penugasan'];
 public function subKegiatan(): BelongsTo { return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id'); }
 public function kegiatan(): BelongsTo { return $this->belongsTo(Kegiatan::class); }
 public function petugas(): BelongsTo { return $this->belongsTo(Petugas::class); }
 public function kecamatan(): BelongsTo { return $this->belongsTo(Kecamatan::class); }
 public function wilayahScopes(): HasMany { return $this->hasMany(PenugasanWilayah::class, 'penugasan_id'); }
 public function progress(): HasMany { return $this->hasMany(ProgressHarian::class); }
 public function lpd(): HasMany { return $this->hasMany(Lpd::class); }
 public function kwitansi(): HasMany { return $this->hasMany(Kwitansi::class); }

 // Penugasan tanpa sub kegiatan dianggap honor (sama seperti halaman assign petugas).
 public function getJenisPengaturanEfektifAttribute(): string
 {
     return $this->subKegiatan?->jenis_pengaturan ?? 'honor';
 }

 public function getNominalAttribute(): int
 {
     if (in_array($this->jenis_pengaturan_efektif, ['honor', 'honor-translok'], true)) {
         // GANTI: kolom tarif honor per volume
         return (int) ($this->volume * ($this->subKegiatan?->tarif ?? $this->kegiatan?->tarif ?? 0));
     }

     // GANTI: kolom nominal translok
     return (int) ($this->subKegiatan?->nominal_translok ?? 0);
 }

 public function progressHonor(): HasMany
{
    return $this->hasMany(ProgressHonor::class);
}

// Honor hanya untuk penugasan yang sub kegiatannya berjenis honor.
// Penugasan tanpa sub kegiatan tetap memakai form lama.
public function isHonorOnly(): bool
{
    return $this->subKegiatan?->jenis_pengaturan === 'honor';
}

// Punya jalur honor (honor atau honor-translok). Penugasan tanpa sub kegiatan = false.
public function hasHonor(): bool
{
    return in_array($this->subKegiatan?->jenis_pengaturan, ['honor', 'honor-translok'], true);
}

// Punya jalur translok (translok, honor-translok, atau tanpa sub kegiatan).
public function hasTranslok(): bool
{
    $jenis = $this->subKegiatan?->jenis_pengaturan;

    return $jenis === null || in_array($jenis, ['translok', 'honor-translok'], true);
}

// Dipertahankan untuk kode yang memanggil isHonor() (ProgressHonorController, BAST).
public function isHonor(): bool
{
    return $this->hasHonor();
}

public function perjanjianKerja(): HasMany
{
    return $this->hasMany(
        PerjanjianKerja::class,
        'petugas_id',
        'petugas_id'
    );
}
}