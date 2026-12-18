<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PeriodeTahunan extends Model
{
    protected $table = 'periode_tahunan';
    protected $fillable = ['tahun'];
    public function petugas(): BelongsToMany
    {
        return $this->belongsToMany(Petugas::class, 'periode_petugas')->withPivot(['jenis_petugas', 'identitas_import'])->withTimestamps();
    }
}
