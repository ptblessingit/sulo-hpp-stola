<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BahanBaku extends Model
{
    protected $table = 'bahan_baku';

    protected $guarded = [];

    public const KATEGORI = [
        'kain' => 'Kain',
        'benang_jahit' => 'Benang jahit',
        'benang_bordir' => 'Benang bordir',
        'pelapis_bordir' => 'Kain pelapis bordir',
        'listrik' => 'Listrik',
        'aksesoris' => 'Aksesoris',
        'kertas' => 'Kertas/media cetak',
        'tinta' => 'Tinta/toner',
        'jasa_luar' => 'Jasa luar (finishing, laminasi)',
        'lainnya' => 'Lainnya',
    ];

    protected function casts(): array
    {
        return ['harga_per_satuan' => 'decimal:2', 'aktif' => 'boolean', 'lacak_stok' => 'boolean', 'stok' => 'decimal:4', 'stok_minimum' => 'decimal:4'];
    }

    protected static function booted(): void
    {
        static::updating(function (BahanBaku $bahan) {
            if ($bahan->isDirty('harga_per_satuan')) {
                RiwayatHargaBahan::create([
                    'bahan_baku_id' => $bahan->id,
                    'harga_lama' => $bahan->getOriginal('harga_per_satuan'),
                    'harga_baru' => $bahan->harga_per_satuan,
                    'berlaku_mulai' => now()->toDateString(),
                    'user_id' => auth()->id(),
                ]);
            }
        });
    }

    public function mutasiStok(): HasMany
    {
        return $this->hasMany(MutasiStok::class);
    }

    public function scopeMenipis(Builder $q): Builder
    {
        return $q->where('aktif', true)->where('lacak_stok', true)->where('stok_minimum', '>', 0)->whereColumn('stok', '<=', 'stok_minimum');
    }

    public function getMenipisAttribute(): bool
    {
        return $this->lacak_stok && (float) $this->stok_minimum > 0 && (float) $this->stok <= (float) $this->stok_minimum;
    }

    public function riwayatHarga(): HasMany
    {
        return $this->hasMany(RiwayatHargaBahan::class);
    }
}
