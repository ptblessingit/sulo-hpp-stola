<?php

namespace App\Filament\Resources\StrategiMargins\Schemas;

use App\Models\StrategiMargin;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class StrategiMarginForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->required()->maxLength(255)->placeholder('Markup 40%, Harga khusus jemaat'),
            Select::make('tipe')->options(StrategiMargin::TIPE)->required()->live()->native(false)
                ->helperText('Markup: HPP × (1 + %). Margin: HPP ÷ (1 − %). Nominal: HPP + Rp.'),
            TextInput::make('nilai')->required()->numeric()->minValue(0)
                ->maxValue(fn (Get $get) => $get('tipe') === 'margin' ? 99 : null)
                ->suffix(fn (Get $get) => $get('tipe') === 'nominal' ? 'Rp' : '%'),
            Select::make('pembulatan')->label('Bulatkan ke atas ke kelipatan')
                ->options([1 => 'Tanpa pembulatan', 100 => 'Rp 100', 500 => 'Rp 500', 1000 => 'Rp 1.000', 5000 => 'Rp 5.000'])
                ->default(1000)->required(),
            Toggle::make('aktif')->default(true),
        ]);
    }
}
