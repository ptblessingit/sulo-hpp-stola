<?php

namespace App\Filament\Resources\BahanBakus\Tables;

use App\Models\BahanBaku;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BahanBakusTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode')->searchable()->sortable(),
                TextColumn::make('nama')->searchable(),
                TextColumn::make('kategori')->formatStateUsing(fn ($state) => BahanBaku::KATEGORI[$state] ?? $state)->badge(),
                TextColumn::make('satuan'),
                TextColumn::make('harga_per_satuan')->label('Harga per satuan')->money('IDR', locale: 'id', decimalPlaces: 0)->sortable()->alignEnd(),
                IconColumn::make('aktif')->boolean(),
                TextColumn::make('updated_at')->label('Diubah')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kategori')->options(BahanBaku::KATEGORI),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
