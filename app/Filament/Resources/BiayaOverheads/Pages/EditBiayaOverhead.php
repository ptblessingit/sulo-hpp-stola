<?php

namespace App\Filament\Resources\BiayaOverheads\Pages;

use App\Filament\Resources\BiayaOverheads\BiayaOverheadResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBiayaOverhead extends EditRecord
{
    protected static string $resource = BiayaOverheadResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
