<?php

namespace App\Filament\Resources\Mesins\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MesinForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')->required()->maxLength(255),
            DatePicker::make('tanggal_beli'),
            TextInput::make('harga_beli')->required()->numeric()->minValue(0)->prefix('Rp'),
            TextInput::make('nilai_sisa')->numeric()->minValue(0)->default(0)->prefix('Rp')->helperText('Perkiraan nilai jual mesin di akhir umur ekonomis.'),
            TextInput::make('umur_ekonomis_bulan')->label('Umur ekonomis')->required()->integer()->minValue(1)->suffix('bulan'),
            TextInput::make('daya_kw')->label('Daya')->numeric()->minValue(0)->default(0)->suffix('kW'),
            Toggle::make('aktif')->default(true)->helperText('Penyusutan mesin aktif otomatis masuk ke overhead bulanan.'),
        ]);
    }
}
