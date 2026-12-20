<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubKegiatan extends Model
{
    protected $fillable = [
        'kegiatan_id', 'kode', 'nama', 'sasaran',
        'indikator', 'satuan', 'target_tahunan', 'tahun',
        'penanggung_jawab', 'link_bukti_dukung',
    ];

    protected $casts = [
        'target_tahunan' => 'decimal:2',
    ];

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(Kegiatan::class);
    }

    public function targetTriwulans(): HasMany
    {
        return $this->hasMany(TargetTriwulan::class);
    }

    public function realisasiTriwulans(): HasMany
    {
        return $this->hasMany(RealisasiTriwulan::class);
    }

    public function realisasiTriwulanTerakhir(): ?RealisasiTriwulan
    {
        return $this->realisasiTriwulans
            ->filter(fn (RealisasiTriwulan $realisasi) => $realisasi->reported_at !== null)
            ->sortByDesc('triwulan')
            ->first();
    }

    public function realisasiTahunan(): ?float
    {
        $realisasi = $this->realisasiTriwulanTerakhir();

        return $realisasi === null ? null : (float) $realisasi->realisasi;
    }

    /**
     * Capaian (%) triwulan tertentu: realisasi / target * 100.
     * Mengembalikan null jika belum dilaporkan atau target nol.
     */
    public function capaian(int $triwulan): ?float
    {
        $target = $this->targetTriwulans->firstWhere('triwulan', $triwulan)?->target ?? 0;
        $realisasi = $this->realisasiTriwulans->firstWhere('triwulan', $triwulan);

        if ((float) $target == 0.0 || $realisasi?->reported_at === null) {
            return null;
        }

        return round(((float) $realisasi->realisasi / (float) $target) * 100, 2);
    }
}
