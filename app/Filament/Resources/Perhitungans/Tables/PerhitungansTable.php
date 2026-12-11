<?php

namespace App\Filament\Resources\Perhitungans\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PerhitungansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('nomor')->searchable(),
                TextColumn::make('created_at')->label('Tanggal')->date('d M Y')->sortable(),
                TextColumn::make('jenisStola.nama')->label('Jenis stola'),
                TextColumn::make('strategiMargin.nama')->label('Strategi')->placeholder('-'),
                TextColumn::make('jumlah')->alignEnd(),
                TextColumn::make('hpp_per_unit')->label('HPP')->money('IDR', locale: 'id', decimalPlaces: 0)->alignEnd(),
                TextColumn::make('harga_jual_per_unit')->label('Harga jual')->money('IDR', locale: 'id', decimalPlaces: 0)->alignEnd(),
                TextColumn::make('total_penjualan')->label('Total')->money('IDR', locale: 'id', decimalPlaces: 0)->alignEnd()->sortable(),
                TextColumn::make('total_laba')->label('Laba')->money('IDR', locale: 'id', decimalPlaces: 0)->alignEnd()->sortable(),
            ])
            ->filters([
                SelectFilter::make('jenis_stola_id')->label('Jenis stola')->relationship('jenisStola', 'nama'),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('penawaran')->label('Cetak penawaran')->icon('heroicon-o-printer')
                    ->url(fn ($record) => route('penawaran.pdf', $record))->openUrlInNewTab(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
