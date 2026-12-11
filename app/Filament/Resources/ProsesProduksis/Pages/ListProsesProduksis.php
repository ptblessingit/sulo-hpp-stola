<?php

namespace App\Filament\Resources\ProsesProduksis\Pages;

use App\Filament\Resources\ProsesProduksis\ProsesProduksiResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProsesProduksis extends ListRecords
{
    protected static string $resource = ProsesProduksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
