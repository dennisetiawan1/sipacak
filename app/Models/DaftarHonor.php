<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DaftarHonor extends Model
{
    protected $table = 'daftar_honor';

    protected $fillable = [
        'nama_daftar',
        'kegiatan_id',
        'sub_kegiatan_id',
        'tahun_anggaran',
        'program',
        'aktivitas',
        'kro',
        'ro',
        'komponen',
        'mata_anggaran',
        'uraian',
        'keterangan',
        'pph21',
        'kota',
        'tanggal_dokumen',
        'ppk_nama',
        'ppk_nip',
        'bendahara_nama',
        'bendahara_nip',
        'pembuat_daftar',
        'pembuat_daftar_nip',
    ];

    protected $casts = [
        'tahun_anggaran' => 'integer',
        'pph21' => 'float',
        'tanggal_dokumen' => 'date',
    ];

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class);
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class);
    }
}
