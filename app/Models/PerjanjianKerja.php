<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerjanjianKerja extends Model
{
    protected $table = 'perjanjian_kerja';

    protected $fillable = [
        'administrasi_perjanjian_id', 'petugas_id', 'nomor_perjanjian', 'tanggal_perjanjian',
        'pekerjaan', 'alamat', 'honor', 'file_pdf', 'generated_at',
    ];

    protected function casts(): array
    {
        return ['tanggal_perjanjian' => 'date', 'honor' => 'array', 'generated_at' => 'datetime'];
    }

    public function administrasi(): BelongsTo
    {
        return $this->belongsTo(AdministrasiPerjanjian::class, 'administrasi_perjanjian_id');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(Petugas::class);
    }
}