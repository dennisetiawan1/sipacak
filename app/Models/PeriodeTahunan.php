<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PeriodeTahunan extends Model
{
    protected $table = 'periode_tahunan';
    protected $fillable = ['tahun'];
    public function pengaturanAdministrasi(): \Illuminate\Database\Eloquent\Relations\HasOne { return $this->hasOne(PengaturanAdministrasiTahunan::class, 'periode_tahunan_id'); }
    public function skPelaksanaan(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(SkPelaksanaan::class, 'periode_tahunan_id'); }
    public function petugas(): BelongsToMany
    {
        return $this->belongsToMany(Petugas::class, 'periode_petugas')->withPivot(['jenis_petugas', 'identitas_import'])->withTimestamps();
    }
}
