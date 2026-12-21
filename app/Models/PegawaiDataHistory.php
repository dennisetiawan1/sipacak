<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PegawaiDataHistory extends Model
{
    protected $fillable = ['petugas_id','nama_pegawai','field','nilai_sebelum','nilai_sesudah','changed_by'];
    public function petugas(): BelongsTo { return $this->belongsTo(Petugas::class); }
    public function changedBy(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }
}
