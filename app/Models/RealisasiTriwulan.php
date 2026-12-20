<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RealisasiTriwulan extends Model
{
    protected $fillable = [
        'sub_kegiatan_id',
        'triwulan',
        'realisasi',
        'keterangan',
        'reported_at',
        'faktor_penghambat',
        'faktor_pendorong',
        'rekomendasi',
    ];

    protected $casts = [
        'realisasi' => 'decimal:2',
        'reported_at' => 'datetime',
    ];

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class);
    }
}
