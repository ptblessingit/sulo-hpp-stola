<?php

namespace App\Filament\Resources\BiayaOverheads\Pages;

use App\Filament\Resources\BiayaOverheads\BiayaOverheadResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListBiayaOverheads extends ListRecords
{
    protected static string $resource = BiayaOverheadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
