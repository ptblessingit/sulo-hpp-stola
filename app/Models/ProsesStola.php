<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProsesStola extends Model
{
    protected $table = 'proses_stola';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['upah_borongan' => 'decimal:2'];
    }

    public function jenisStola(): BelongsTo
    {
        return $this->belongsTo(JenisStola::class);
    }

    public function prosesProduksi(): BelongsTo
    {
        return $this->belongsTo(ProsesProduksi::class);
    }
}
