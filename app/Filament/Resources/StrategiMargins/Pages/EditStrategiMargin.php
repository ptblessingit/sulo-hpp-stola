<?php

namespace App\Filament\Resources\StrategiMargins\Pages;

use App\Filament\Resources\StrategiMargins\StrategiMarginResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStrategiMargin extends EditRecord
{
    protected static string $resource = StrategiMarginResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
