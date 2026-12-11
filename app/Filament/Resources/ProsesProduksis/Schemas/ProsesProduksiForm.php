<?php

namespace App\Filament\Resources\ProsesProduksis\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ProsesProduksiForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->required()->maxLength(255)->placeholder('Potong, jahit, bordir, finishing'),
            TextInput::make('tarif_per_jam')->label('Tarif upah per jam')->required()->numeric()->minValue(0)->prefix('Rp'),
            Select::make('mesin_id')->label('Mesin yang dipakai')->relationship('mesin', 'nama')->nullable(),
        ]);
    }
}
