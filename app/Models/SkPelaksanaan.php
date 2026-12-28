<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class SkPelaksanaan extends Model
{
    protected $table = 'sk_pelaksanaan';
    protected $fillable = ['periode_tahunan_id','kegiatan_id','sub_kegiatan_id','template_sk_id','status','nomor_sk','tahun_sk','nama_kegiatan','tahun_anggaran','tim_pelaksana','menimbang','dasar_hukum','nomor_dipa','tahun_dipa','tanggal_pengesahan_dipa','menetapkan','diktum','pembiayaan','honor','satuan_honor','tanggal_mulai_berlaku','tempat_penetapan','tanggal_penetapan','nama_kepala_bps','lampiran_meta'];
    protected function casts(): array { return ['dasar_hukum'=>'array','diktum'=>'array','lampiran_meta'=>'array','tanggal_pengesahan_dipa'=>'date','tanggal_mulai_berlaku'=>'date','tanggal_penetapan'=>'date','honor'=>'decimal:2']; }
    public function subKegiatan(): BelongsTo { return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id'); }
    public function kegiatan(): BelongsTo { return $this->belongsTo(Kegiatan::class); }
    public function template(): BelongsTo { return $this->belongsTo(self::class, 'template_sk_id'); }
    public function periode(): BelongsTo { return $this->belongsTo(PeriodeTahunan::class,'periode_tahunan_id'); }
    public function petugasLampiran(): HasMany { return $this->hasMany(SkPelaksanaanPetugas::class,'sk_pelaksanaan_id')->orderBy('urutan'); }
}
