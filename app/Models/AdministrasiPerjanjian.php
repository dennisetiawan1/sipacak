<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdministrasiPerjanjian extends Model
{
    protected $table = 'administrasi_perjanjian';

    protected $fillable = [
        'kegiatan_id', 'sub_kegiatan_id', 'nama_ppk', 'nip_ppk', 'jabatan_ppk', 'unit_kerja', 'alamat_unit_kerja',
        'tanggal_berakhir', 'ganti_rugi', 'tanggal_perjanjian', 'format_nomor', 'nomor_awal',
        'file_excel_path', 'file_excel_original_name', 'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_berakhir' => 'date',
            'tanggal_perjanjian' => 'date',
            'ganti_rugi' => 'integer',
            'uploaded_at' => 'datetime',
        ];
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class);
    }

    public function rows(): HasMany
    {
        return $this->hasMany(PerjanjianKerja::class, 'administrasi_perjanjian_id');
    }
    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class, 'sub_kegiatan_id');
    }
}