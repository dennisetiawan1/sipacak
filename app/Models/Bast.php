<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bast extends Model
{
    protected $table = 'bast';

    protected $fillable = [
        'administrasi_bast_id', 'penugasan_id', 'nomor_bast', 'tanggal_bast', 'nik', 'alamat',
        'nomor_perjanjian', 'jenis_pekerjaan', 'tanggal_perjanjian', 'dokumen', 'file_pdf', 'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_bast' => 'date',
            'tanggal_perjanjian' => 'date',
            'dokumen' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function administrasi(): BelongsTo
    {
        return $this->belongsTo(AdministrasiBast::class, 'administrasi_bast_id');
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class);
    }
}