<?php

namespace App\Filament\Resources\Perhitungans\Pages;

use App\Filament\Pages\Kalkulator;
use App\Filament\Resources\Perhitungans\PerhitunganResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListPerhitungans extends ListRecords
{
    protected static string $resource = PerhitunganResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('hitung')->label('Hitung baru')->url(Kalkulator::getUrl()),
        ];
    }
}
