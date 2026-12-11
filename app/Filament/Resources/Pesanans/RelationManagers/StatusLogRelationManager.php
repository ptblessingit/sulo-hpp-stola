<?php

namespace App\Filament\Resources\Pesanans\RelationManagers;

use App\Models\Pesanan;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StatusLogRelationManager extends RelationManager
{
    protected static string $relationship = 'statusLog';

    protected static ?string $title = 'Riwayat status dan pembayaran';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i'),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Pesanan::STATUS[$state] ?? $state)
                    ->color(fn ($state) => Pesanan::WARNA_STATUS[$state] ?? 'gray'),
                TextColumn::make('catatan')->placeholder('-')->wrap(),
                TextColumn::make('user.name')->label('Oleh')->placeholder('-'),
            ]);
    }
}
