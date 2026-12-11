<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiayaOverhead extends Model
{
    protected $table = 'biaya_overhead';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['nominal_per_bulan' => 'decimal:2', 'aktif' => 'boolean'];
    }
}
