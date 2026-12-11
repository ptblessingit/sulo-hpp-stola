<?php

namespace App\Models;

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
        'lainnya' => 'Lainnya',
    ];

    protected function casts(): array
    {
        return ['harga_per_satuan' => 'decimal:2', 'aktif' => 'boolean'];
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

    public function riwayatHarga(): HasMany
    {
        return $this->hasMany(RiwayatHargaBahan::class);
    }
}
