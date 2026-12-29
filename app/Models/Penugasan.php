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

 // Penugasan mewarisi jenis pengaturan dari kegiatan utama jika tidak memiliki sub kegiatan.
 public function getJenisPengaturanEfektifAttribute(): string
 {
     return $this->subKegiatan?->jenis_pengaturan
         ?? $this->kegiatan?->jenis_pengaturan
         ?? 'honor-translok';
 }

 public function getPengaturanHonorEfektifAttribute(): ?PengaturanHonor
 {
     return $this->subKegiatan?->pengaturanHonor
         ?? $this->kegiatan?->pengaturanHonor;
 }

 public function getNominalAttribute(): int
 {
     if (in_array($this->jenis_pengaturan_efektif, ['honor', 'honor-translok'], true)) {
         // GANTI: kolom tarif honor per volume
         return (int) ($this->volume * ($this->pengaturan_honor_efektif?->harga_satuan ?? 0));
     }

     // GANTI: kolom nominal translok
     return (int) ($this->subKegiatan?->nominal_translok ?? 0);
 }

 public function progressHonor(): HasMany
{
    return $this->hasMany(ProgressHonor::class);
}

public function isHonorOnly(): bool
{
    return $this->jenis_pengaturan_efektif === 'honor';
}

public function hasHonor(): bool
{
    return in_array($this->jenis_pengaturan_efektif, ['honor', 'honor-translok'], true);
}

public function hasTranslok(): bool
{
    return in_array($this->jenis_pengaturan_efektif, ['translok', 'honor-translok'], true);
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