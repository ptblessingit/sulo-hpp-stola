<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StrategiMargin extends Model
{
    protected $table = 'strategi_margin';

    protected $guarded = [];

    public const TIPE = [
        'markup' => 'Markup % dari HPP',
        'margin' => 'Margin % dari harga jual',
        'nominal' => 'Nominal Rp per stola',
    ];

    protected function casts(): array
    {
        return ['nilai' => 'decimal:2', 'aktif' => 'boolean'];
    }
}
