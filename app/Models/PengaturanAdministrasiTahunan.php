<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaturanAdministrasiTahunan extends Model
{
    protected $table = 'pengaturan_administrasi_tahunan';
    protected $fillable = ['periode_tahunan_id','nama_tim_anggaran','kpa_petugas_id','ppk_petugas_id','bendahara_petugas_id'];
    public function periode(): BelongsTo { return $this->belongsTo(PeriodeTahunan::class, 'periode_tahunan_id'); }
    public function kpa(): BelongsTo { return $this->belongsTo(Petugas::class, 'kpa_petugas_id'); }
    public function ppk(): BelongsTo { return $this->belongsTo(Petugas::class, 'ppk_petugas_id'); }
    public function bendahara(): BelongsTo { return $this->belongsTo(Petugas::class, 'bendahara_petugas_id'); }
}
