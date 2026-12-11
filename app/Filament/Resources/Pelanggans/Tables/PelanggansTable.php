<?php

namespace App\Filament\Resources\Pelanggans\Tables;

use App\Models\Pelanggan;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PelanggansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->searchable()->sortable(),
                TextColumn::make('jenis')->formatStateUsing(fn ($state) => Pelanggan::JENIS[$state] ?? $state)->badge(),
                TextColumn::make('kontak_person')->label('Kontak')->searchable(),
                TextColumn::make('telepon')->label('Telepon/WA'),
                TextColumn::make('pesanan_count')->counts('pesanan')->label('Pesanan')->alignEnd(),
                TextColumn::make('pesanan_sum_total')->sum('pesanan', 'total')->label('Total belanja')->money('IDR', locale: 'id', decimalPlaces: 0)->alignEnd(),
            ])
            ->filters([SelectFilter::make('jenis')->options(Pelanggan::JENIS)])
            ->recordActions([EditAction::make()]);
    }
}
