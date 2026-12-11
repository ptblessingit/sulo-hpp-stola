<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesananItem extends Model
{
    protected $table = 'pesanan_item';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['hpp_per_unit' => 'decimal:2', 'harga_satuan' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::saving(fn (PesananItem $i) => $i->subtotal = (float) $i->harga_satuan * (int) $i->jumlah);
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function jenisStola(): BelongsTo
    {
        return $this->belongsTo(JenisStola::class);
    }

    public function strategiMargin(): BelongsTo
    {
        return $this->belongsTo(StrategiMargin::class);
    }
}
