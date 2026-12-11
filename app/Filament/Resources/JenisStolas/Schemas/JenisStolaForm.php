<?php

namespace App\Filament\Resources\JenisStolas\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class JenisStolaForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')->required()->unique(ignoreRecord: true)->maxLength(20),
            TextInput::make('nama')->required()->maxLength(255),
            TextInput::make('ukuran')->placeholder('200 × 12 cm')->maxLength(100),
            TextInput::make('warna')->maxLength(100),
            Textarea::make('deskripsi')->columnSpanFull(),
            FileUpload::make('foto')->image()->directory('stola')->disk('public'),
            Toggle::make('aktif')->default(true),
        ]);
    }
}
