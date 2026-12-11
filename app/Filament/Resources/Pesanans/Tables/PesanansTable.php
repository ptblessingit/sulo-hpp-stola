<?php

namespace App\Filament\Resources\Pesanans\Tables;

use App\Filament\Resources\Pesanans\Actions\PesananActions;
use App\Models\Pesanan;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PesanansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('tanggal', 'desc')
            ->columns([
                TextColumn::make('nomor')->searchable()->sortable(),
                TextColumn::make('pelanggan.nama')->label('Pelanggan')->searchable()->limit(28)
                    ->description(fn (Pesanan $record) => $record->tanggal->translatedFormat('d M Y')),
                TextColumn::make('tanggal')->date('d M Y')->sortable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('tanggal_kirim')->label('Target')->date('d M Y')->sortable()
                    ->color(fn (Pesanan $record) => $record->tanggal_kirim?->isPast() && ! in_array($record->status, ['selesai', 'dikirim', 'dibatalkan'], true) ? 'danger' : null)
                    ->description(fn (Pesanan $record) => $record->tanggal_kirim?->isPast() && ! in_array($record->status, ['selesai', 'dikirim', 'dibatalkan'], true) ? 'Terlambat' : null),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Pesanan::STATUS[$state] ?? $state)
                    ->color(fn ($state) => Pesanan::WARNA_STATUS[$state] ?? 'gray'),
                TextColumn::make('items_sum_jumlah')->sum('items', 'jumlah')->label('Qty')->alignEnd(),
                TextColumn::make('total')->money('IDR', locale: 'id', decimalPlaces: 0)->alignEnd()->sortable(),
                TextColumn::make('status_bayar')->label('Bayar')->badge()
                    ->color(fn ($state) => ['Lunas' => 'success', 'Sebagian' => 'warning'][$state] ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->options(Pesanan::STATUS)->multiple(),
                Filter::make('aktif')->label('Sedang berjalan (belum dikirim/batal)')->default()
                    ->query(fn (Builder $q) => $q->whereNotIn('status', ['dikirim', 'dibatalkan'])),
                Filter::make('belum_lunas')->label('Belum lunas')->query(fn (Builder $q) => $q->whereColumn('dibayar', '<', 'total')),
            ])
            ->recordActions([
                PesananActions::lanjut(),
                ActionGroup::make([
                    EditAction::make(),
                    PesananActions::bayar(),
                    PesananActions::pakaiBahan(),
                    PesananActions::penawaran(),
                    PesananActions::invoice(),
                    PesananActions::batal(),
                ]),
            ]);
    }
}
