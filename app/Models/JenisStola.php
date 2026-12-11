<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisStola extends Model
{
    protected $table = 'jenis_stola';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }

    public function komposisiBahan(): HasMany
    {
        return $this->hasMany(KomposisiBahan::class);
    }

    public function prosesStola(): HasMany
    {
        return $this->hasMany(ProsesStola::class);
    }

    public function perhitungan(): HasMany
    {
        return $this->hasMany(Perhitungan::class);
    }
}
