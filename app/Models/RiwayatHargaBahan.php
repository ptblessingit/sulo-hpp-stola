<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatHargaBahan extends Model
{
    protected $table = 'riwayat_harga_bahan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['harga_lama' => 'decimal:2', 'harga_baru' => 'decimal:2', 'berlaku_mulai' => 'date'];
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
