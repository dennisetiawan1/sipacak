<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengaturanHonor extends Model
{
    protected $table = 'pengaturan_honor';

    protected $fillable = [
        'kegiatan_id',
        'sub_kegiatan_id',
        'is_aktif',
        'honor_tanggal_mulai',
        'honor_tanggal_selesai',
        'bulan_bayar',
        'satuan',
        'harga_satuan',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'honor_tanggal_mulai' => 'date',
            'honor_tanggal_selesai' => 'date',
            'bulan_bayar' => 'string',
            'harga_satuan' => 'decimal:2',
        ];
    }

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class);
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class);
    }
}