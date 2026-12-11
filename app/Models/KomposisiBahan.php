<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KomposisiBahan extends Model
{
    protected $table = 'komposisi_bahan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['jumlah' => 'decimal:4', 'persen_susut' => 'decimal:2'];
    }

    public function jenisStola(): BelongsTo
    {
        return $this->belongsTo(JenisStola::class);
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class);
    }
}
