<?php

namespace App\Filament\Resources\BiayaOverheads\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BiayaOverheadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->searchable(),
                TextColumn::make('kategori'),
                TextColumn::make('nominal_per_bulan')->label('Per bulan')->money('IDR', locale: 'id', decimalPlaces: 0)->alignEnd()
                    ->summarize(Sum::make()->label('Total (belum termasuk penyusutan mesin)')->money('IDR', locale: 'id', decimalPlaces: 0)),
                IconColumn::make('aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
