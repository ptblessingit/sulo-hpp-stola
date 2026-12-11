<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisStola extends Model
{
    protected $table = 'jenis_stola';

    protected $guarded = [];

    /** Tabel ini menyimpan semua produk, bukan hanya stola. */
    public const KATEGORI = [
        'stola' => 'Stola',
        'jubah' => 'Jubah/toga',
        'taplak' => 'Taplak altar/mimbar',
        'cetakan' => 'Barang cetakan',
        'lainnya' => 'Lainnya',
    ];

    public const SATUAN = ['pcs' => 'pcs', 'set' => 'set', 'lembar' => 'lembar', 'rim' => 'rim', 'buku' => 'buku', 'meter' => 'meter', 'box' => 'box'];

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
