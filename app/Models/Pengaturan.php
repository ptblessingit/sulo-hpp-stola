<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    protected $table = 'pengaturan';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['ppn_persen' => 'decimal:2'];
    }

    public static function aktif(): self
    {
        return static::query()->firstOrCreate([], []);
    }
}
