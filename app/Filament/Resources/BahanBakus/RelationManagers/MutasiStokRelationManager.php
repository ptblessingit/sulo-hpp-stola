<?php

namespace App\Filament\Resources\BahanBakus\RelationManagers;

use App\Models\MutasiStok;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MutasiStokRelationManager extends RelationManager
{
    protected static string $relationship = 'mutasiStok';

    protected static ?string $title = 'Kartu stok';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        $angka = fn ($s) => rtrim(rtrim(number_format((float) $s, 2, ',', '.'), '0'), ',');

        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('tanggal')->date('d M Y'),
                TextColumn::make('tipe')->badge()->formatStateUsing(fn ($state) => MutasiStok::TIPE[$state] ?? $state)
                    ->color(fn ($state) => ['masuk' => 'success', 'keluar' => 'warning'][$state] ?? 'gray'),
                TextColumn::make('jumlah')->alignEnd()->formatStateUsing(fn ($state) => ((float) $state > 0 ? '+' : '').$angka($state))
                    ->color(fn ($state) => (float) $state < 0 ? 'danger' : 'success'),
                TextColumn::make('harga_satuan')->label('Harga')->money('IDR', locale: 'id', decimalPlaces: 0)->alignEnd(),
                TextColumn::make('pesanan.nomor')->label('Pesanan')->placeholder('-'),
                TextColumn::make('keterangan')->placeholder('-')->wrap(),
                TextColumn::make('user.name')->label('Oleh')->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([SelectFilter::make('tipe')->options(MutasiStok::TIPE)]);
    }
}
