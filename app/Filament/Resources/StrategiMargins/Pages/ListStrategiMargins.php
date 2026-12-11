<?php

namespace App\Filament\Resources\StrategiMargins\Pages;

use App\Filament\Resources\StrategiMargins\StrategiMarginResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStrategiMargins extends ListRecords
{
    protected static string $resource = StrategiMarginResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
