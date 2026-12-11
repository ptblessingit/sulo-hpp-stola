<?php

namespace App\Filament\Resources\JenisStolas\Pages;

use App\Filament\Resources\JenisStolas\JenisStolaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditJenisStola extends EditRecord
{
    protected static string $resource = JenisStolaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
