<?php

namespace App\Filament\Resources\Mesins\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MesinsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->searchable(),
                TextColumn::make('harga_beli')->money('IDR', locale: 'id', decimalPlaces: 0)->alignEnd(),
                TextColumn::make('umur_ekonomis_bulan')->label('Umur')->suffix(' bln')->alignEnd(),
                TextColumn::make('penyusutan_per_bulan')->label('Penyusutan/bulan')->money('IDR', locale: 'id', decimalPlaces: 0)->alignEnd(),
                IconColumn::make('aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
