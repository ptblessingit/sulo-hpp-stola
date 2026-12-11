<?php

namespace App\Filament\Resources\JenisStolas\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class KomposisiBahanRelationManager extends RelationManager
{
    protected static string $relationship = 'komposisiBahan';

    protected static ?string $title = 'Komposisi bahan';

    protected static ?string $modelLabel = 'bahan';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('bahan_baku_id')->label('Bahan')
                ->relationship('bahanBaku', 'nama', fn ($query) => $query->where('aktif', true))
                ->searchable()->preload()->required(),
            TextInput::make('jumlah')->required()->numeric()->minValue(0)->helperText('Dalam satuan bahan (m, gulung, motif, kWh).'),
            TextInput::make('persen_susut')->label('Susut')->numeric()->minValue(0)->maxValue(100)->default(0)->suffix('%'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bahanBaku.nama')->label('Bahan'),
                TextColumn::make('jumlah')->numeric(locale: 'id')->formatStateUsing(fn ($state, $record) => rtrim(rtrim(number_format((float) $state, 4, ',', '.'), '0'), ',').' '.$record->bahanBaku->satuan)->alignEnd(),
                TextColumn::make('persen_susut')->label('Susut')->suffix('%')->alignEnd(),
                TextColumn::make('biaya')->label('Biaya')->alignEnd()
                    ->state(fn ($record) => round((float) $record->jumlah * (1 + (float) $record->persen_susut / 100) * (float) $record->bahanBaku->harga_per_satuan))
                    ->money('IDR', locale: 'id', decimalPlaces: 0),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
