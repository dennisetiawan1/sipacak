<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class SkPelaksanaanPetugas extends Model
{
    protected $table='sk_pelaksanaan_petugas';
    protected $fillable=['sk_pelaksanaan_id','petugas_id','nama','jabatan','nip_golongan','ditetapkan_sebagai','periode_kegiatan','urutan'];
    public function sk(): BelongsTo { return $this->belongsTo(SkPelaksanaan::class,'sk_pelaksanaan_id'); }
    public function petugas(): BelongsTo { return $this->belongsTo(Petugas::class); }
}
