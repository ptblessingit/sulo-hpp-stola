<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProsesProduksi extends Model
{
    protected $table = 'proses_produksi';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tarif_per_jam' => 'decimal:2'];
    }

    public function mesin(): BelongsTo
    {
        return $this->belongsTo(Mesin::class);
    }
}
