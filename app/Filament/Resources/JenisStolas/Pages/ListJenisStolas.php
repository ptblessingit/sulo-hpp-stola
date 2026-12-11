<?php

namespace App\Filament\Resources\JenisStolas\Pages;

use App\Filament\Resources\JenisStolas\JenisStolaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListJenisStolas extends ListRecords
{
    protected static string $resource = JenisStolaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
