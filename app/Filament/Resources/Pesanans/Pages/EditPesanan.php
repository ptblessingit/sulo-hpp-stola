<?php

namespace App\Filament\Resources\Pesanans\Pages;

use App\Filament\Resources\Pesanans\Actions\PesananActions;
use App\Filament\Resources\Pesanans\PesananResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPesanan extends EditRecord
{
    protected static string $resource = PesananResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PesananActions::lanjut()->after(fn () => $this->refreshFormData(['status'])),
            PesananActions::penawaran(),
            PesananActions::invoice(),
            ActionGroup::make([
                PesananActions::bayar()->after(fn () => $this->refreshFormData(['dibayar'])),
                PesananActions::pakaiBahan(),
                PesananActions::batal()->after(fn () => $this->refreshFormData(['status'])),
                DeleteAction::make(),
            ]),
        ];
    }

    protected function afterSave(): void
    {
        $this->record->hitungUlang();
    }
}
