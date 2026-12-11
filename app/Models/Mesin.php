<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mesin extends Model
{
    protected $table = 'mesin';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'harga_beli' => 'decimal:2',
            'nilai_sisa' => 'decimal:2',
            'daya_kw' => 'decimal:3',
            'tanggal_beli' => 'date',
            'aktif' => 'boolean',
        ];
    }

    /** Penyusutan garis lurus per bulan. */
    public function getPenyusutanPerBulanAttribute(): float
    {
        if ($this->umur_ekonomis_bulan <= 0) {
            return 0;
        }

        return round(((float) $this->harga_beli - (float) $this->nilai_sisa) / $this->umur_ekonomis_bulan, 2);
    }
}
