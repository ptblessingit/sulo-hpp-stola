<?php

namespace App\Filament\Resources\BahanBakus\Schemas;

use App\Models\BahanBaku;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BahanBakuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')->required()->unique(ignoreRecord: true)->maxLength(20),
            TextInput::make('nama')->required()->maxLength(255),
            Select::make('kategori')->options(BahanBaku::KATEGORI)->required()->native(false),
            TextInput::make('satuan')->required()->placeholder('m, gulung, motif, kWh')->maxLength(20),
            TextInput::make('harga_per_satuan')->label('Harga per satuan')->required()->numeric()->minValue(0)->prefix('Rp')
                ->helperText('Setiap perubahan harga dicatat otomatis di riwayat harga.'),
            Toggle::make('aktif')->default(true),
        ]);
    }
}
