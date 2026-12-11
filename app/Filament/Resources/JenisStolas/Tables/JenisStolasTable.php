<?php

namespace App\Filament\Resources\JenisStolas\Tables;

use App\Services\HppCalculator;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class JenisStolasTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['komposisiBahan.bahanBaku', 'prosesStola.prosesProduksi']))
            ->columns([
                TextColumn::make('kode')->searchable()->sortable(),
                TextColumn::make('nama')->searchable(),
                TextColumn::make('ukuran'),
                TextColumn::make('waktu')->label('Waktu kerja')->state(fn ($record) => $record->prosesStola->sum('menit').' menit')->alignEnd(),
                TextColumn::make('hpp')->label('HPP per stola')->alignEnd()
                    ->state(fn ($record) => app(HppCalculator::class)->hitungHpp($record)['hpp'])
                    ->money('IDR', locale: 'id', decimalPlaces: 0),
                IconColumn::make('aktif')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
