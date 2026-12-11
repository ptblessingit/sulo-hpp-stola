<?php

namespace App\Filament\Resources\Pelanggans\Schemas;

use App\Models\Pelanggan;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PelangganForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::fields());
    }

    /** Dipakai juga untuk membuat pelanggan langsung dari form pesanan. */
    public static function fields(): array
    {
        return [
            TextInput::make('nama')->required()->maxLength(255)->placeholder('Jemaat Elim Rantepao'),
            Select::make('jenis')->options(Pelanggan::JENIS)->default('jemaat')->required()->native(false),
            TextInput::make('kontak_person')->label('Kontak person')->maxLength(255),
            TextInput::make('telepon')->label('Telepon/WA')->tel()->maxLength(50),
            TextInput::make('email')->email()->maxLength(255),
            Textarea::make('alamat')->rows(2),
            Textarea::make('catatan')->rows(2)->columnSpanFull(),
        ];
    }
}
