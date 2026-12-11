<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Setiap pergerakan bahan. jumlah positif = stok bertambah, negatif = berkurang.
 * Bahan yang tidak dilacak stoknya (mis. listrik) tetap dicatat untuk biaya aktual, tanpa mengubah stok.
 */
class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';

    protected $guarded = [];

    public const TIPE = ['masuk' => 'Masuk/pembelian', 'keluar' => 'Pemakaian', 'penyesuaian' => 'Penyesuaian stok'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'jumlah' => 'decimal:4', 'harga_satuan' => 'decimal:2'];
    }

    protected static function booted(): void
    {
        static::creating(function (MutasiStok $m) {
            $m->tanggal ??= now()->toDateString();
            $m->user_id ??= auth()->id();
        });
        static::created(fn (MutasiStok $m) => $m->terapkan(1));
        static::deleted(fn (MutasiStok $m) => $m->terapkan(-1));
    }

    private function terapkan(int $arah): void
    {
        $bahan = $this->bahanBaku;
        if ($bahan && $bahan->lacak_stok) {
            $bahan->forceFill(['stok' => (float) $bahan->stok + $arah * (float) $this->jumlah])->saveQuietly();
        }
    }

    public function getNilaiAttribute(): float
    {
        return round((float) $this->jumlah * (float) $this->harga_satuan, 2);
    }

    public function bahanBaku(): BelongsTo
    {
        return $this->belongsTo(BahanBaku::class);
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
