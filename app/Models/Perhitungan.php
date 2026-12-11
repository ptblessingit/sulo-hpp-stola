<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Perhitungan extends Model
{
    protected $table = 'perhitungan';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'detail' => 'array',
            'biaya_bahan' => 'decimal:2',
            'biaya_upah' => 'decimal:2',
            'biaya_overhead' => 'decimal:2',
            'hpp_per_unit' => 'decimal:2',
            'harga_jual_per_unit' => 'decimal:2',
            'laba_per_unit' => 'decimal:2',
            'total_penjualan' => 'decimal:2',
            'total_laba' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Perhitungan $p) {
            if (! $p->nomor) {
                $next = (static::max('id') ?? 0) + 1;
                $p->nomor = 'HPP-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            }
        });
    }

    public function jenisStola(): BelongsTo
    {
        return $this->belongsTo(JenisStola::class);
    }

    public function strategiMargin(): BelongsTo
    {
        return $this->belongsTo(StrategiMargin::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
