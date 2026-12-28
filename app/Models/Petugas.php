<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Petugas extends Model {
    protected $table = 'petugas';
    protected $fillable = ['user_id','nama_lengkap','sobat_id','nip','kecamatan_asal_id','desa_kelurahan_asal_id','nomor_whatsapp','nomor_rekening_bsi','nik','alamat','pekerjaan','jenis_petugas','pangkat','golongan'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function kecamatanAsal(): BelongsTo { return $this->belongsTo(Kecamatan::class, 'kecamatan_asal_id'); }
    public function desaKelurahanAsal(): BelongsTo { return $this->belongsTo(MasterDesaKelurahan::class, 'desa_kelurahan_asal_id'); }
    public function penugasan(): HasMany { return $this->hasMany(Penugasan::class); }
    public function dataHistories(): HasMany { return $this->hasMany(PegawaiDataHistory::class)->latest(); }
    public function periodeTahunan(): \Illuminate\Database\Eloquent\Relations\BelongsToMany { return $this->belongsToMany(PeriodeTahunan::class, 'periode_petugas')->withPivot(['jenis_petugas','identitas_import'])->withTimestamps(); }
}
