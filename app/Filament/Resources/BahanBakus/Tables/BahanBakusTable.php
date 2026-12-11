<?php

namespace App\Filament\Resources\BahanBakus\Tables;

use App\Filament\Resources\BahanBakus\Actions\StokActions;
use App\Models\BahanBaku;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BahanBakusTable
{
    public static function configure(Table $table): Table
    {
        $angka = fn ($s) => rtrim(rtrim(number_format((float) $s, 2, ',', '.'), '0'), ',');

        return $table
            ->columns([
                TextColumn::make('kode')->searchable()->sortable(),
                TextColumn::make('nama')->searchable()->wrap(),
                TextColumn::make('kategori')->formatStateUsing(fn ($state) => BahanBaku::KATEGORI[$state] ?? $state)->badge(),
                TextColumn::make('harga_per_satuan')->label('Harga')->money('IDR', locale: 'id', decimalPlaces: 0)->sortable()->alignEnd()
                    ->description(fn (BahanBaku $record) => 'per '.$record->satuan),
                TextColumn::make('stok')->alignEnd()->sortable()
                    ->formatStateUsing(fn ($state, BahanBaku $record) => $record->lacak_stok ? $angka($state).' '.$record->satuan : 'tidak dilacak')
                    ->color(fn (BahanBaku $record) => $record->menipis ? 'danger' : null)
                    ->weight(fn (BahanBaku $record) => $record->menipis ? 'bold' : null)
                    ->description(fn (BahanBaku $record) => $record->menipis ? 'Menipis (min. '.$angka($record->stok_minimum).')' : null),
                TextColumn::make('nilai_stok')->label('Nilai stok')->alignEnd()->toggleable()
                    ->state(fn (BahanBaku $record) => $record->lacak_stok ? max(0, (float) $record->stok) * (float) $record->harga_per_satuan : null)
                    ->money('IDR', locale: 'id', decimalPlaces: 0)->placeholder('-'),
                IconColumn::make('aktif')->boolean()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('kategori')->options(BahanBaku::KATEGORI),
                Filter::make('menipis')->label('Stok menipis')->query(fn ($q) => $q->menipis()),
            ])
            ->recordActions([
                StokActions::masuk()->iconButton()->tooltip('Stok masuk'),
                ActionGroup::make([EditAction::make(), StokActions::penyesuaian()]),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
