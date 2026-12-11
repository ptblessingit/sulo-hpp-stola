<?php

namespace App\Filament\Resources\BiayaOverheads\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class BiayaOverheadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->required()->maxLength(255),
            TextInput::make('kategori')->placeholder('Sewa, gaji, utilitas')->maxLength(100),
            TextInput::make('nominal_per_bulan')->label('Nominal per bulan')->required()->numeric()->minValue(0)->prefix('Rp'),
            Toggle::make('aktif')->default(true),
        ]);
    }
}
