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

class ProsesStolaRelationManager extends RelationManager
{
    protected static string $relationship = 'prosesStola';

    protected static ?string $title = 'Proses produksi dan upah';

    protected static ?string $modelLabel = 'proses';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('proses_produksi_id')->label('Proses')->relationship('prosesProduksi', 'nama')->preload()->required(),
            TextInput::make('menit')->label('Waktu kerja')->required()->integer()->minValue(0)->suffix('menit'),
            TextInput::make('upah_borongan')->label('Upah borongan per stola (opsional)')->numeric()->minValue(0)->prefix('Rp')
                ->helperText('Isi bila proses ini dibayar borongan. Bila kosong, upah = menit ÷ 60 × tarif per jam.'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('prosesProduksi.nama')->label('Proses'),
                TextColumn::make('menit')->suffix(' menit')->alignEnd(),
                TextColumn::make('upah')->label('Upah')->alignEnd()
                    ->state(fn ($record) => $record->upah_borongan !== null ? (float) $record->upah_borongan : round($record->menit / 60 * (float) $record->prosesProduksi->tarif_per_jam))
                    ->money('IDR', locale: 'id', decimalPlaces: 0),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
