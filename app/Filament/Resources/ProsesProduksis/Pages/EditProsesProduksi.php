<?php

namespace App\Filament\Resources\ProsesProduksis\Pages;

use App\Filament\Resources\ProsesProduksis\ProsesProduksiResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProsesProduksi extends EditRecord
{
    protected static string $resource = ProsesProduksiResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
