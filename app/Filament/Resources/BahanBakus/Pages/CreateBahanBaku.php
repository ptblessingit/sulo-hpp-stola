<?php

namespace App\Filament\Resources\BahanBakus\Pages;

use App\Filament\Resources\BahanBakus\BahanBakuResource;
use App\Models\MutasiStok;
use Filament\Resources\Pages\CreateRecord;

class CreateBahanBaku extends CreateRecord
{
    protected static string $resource = BahanBakuResource::class;

    protected function afterCreate(): void
    {
        $awal = (float) ($this->data['stok_awal'] ?? 0);
        if ($awal > 0 && $this->record->lacak_stok) {
            MutasiStok::create([
                'bahan_baku_id' => $this->record->id, 'tipe' => 'penyesuaian', 'jumlah' => $awal,
                'harga_satuan' => $this->record->harga_per_satuan, 'keterangan' => 'Stok awal',
            ]);
        }
    }
}
