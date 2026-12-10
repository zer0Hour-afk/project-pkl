<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TargetTriwulan extends Model
{
    protected $fillable = ['sub_kegiatan_id', 'triwulan', 'target'];

    protected $casts = [
        'target' => 'decimal:2',
    ];

    public function subKegiatan(): BelongsTo
    {
        return $this->belongsTo(SubKegiatan::class);
    }
}
