<?php

namespace App\Filament\Resources\ProsesProduksis\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProsesProduksisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->searchable(),
                TextColumn::make('tarif_per_jam')->label('Tarif per jam')->money('IDR', locale: 'id', decimalPlaces: 0)->alignEnd(),
                TextColumn::make('mesin.nama')->label('Mesin')->placeholder('-'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
