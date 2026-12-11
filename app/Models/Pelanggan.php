<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelanggan extends Model
{
    protected $table = 'pelanggan';

    protected $guarded = [];

    public const JENIS = [
        'jemaat' => 'Jemaat',
        'klasis' => 'Klasis',
        'lembaga' => 'Lembaga/sinode',
        'perorangan' => 'Perorangan',
    ];

    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class);
    }
}
