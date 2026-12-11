<?php

namespace App\Filament\Resources\Pesanans\Actions;

use App\Models\Pesanan;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class PesananActions
{
    public static function lanjut(): Action
    {
        return Action::make('lanjut')
            ->label(fn (Pesanan $record) => 'Lanjut: '.(Pesanan::STATUS[$record->statusBerikutnya()] ?? ''))
            ->icon(Heroicon::OutlinedArrowRight)->color('primary')
            ->visible(fn (Pesanan $record) => $record->status !== 'dibatalkan' && $record->statusBerikutnya() !== null)
            ->schema([Textarea::make('catatan')->label('Catatan (opsional)')->rows(2)])
            ->modalHeading(fn (Pesanan $record) => "Pindahkan {$record->nomor} ke tahap ".Pesanan::STATUS[$record->statusBerikutnya()].'?')
            ->action(function (Pesanan $record, array $data) {
                $baru = $record->statusBerikutnya();
                $record->updateQuietly(['status' => $baru]);
                $record->catatStatus($baru, $data['catatan'] ?? null);
                Notification::make()->title("{$record->nomor}: ".Pesanan::STATUS[$baru])->success()->send();
            });
    }

    public static function bayar(): Action
    {
        return Action::make('bayar')->label('Catat pembayaran')->icon(Heroicon::OutlinedBanknotes)->color('success')
            ->visible(fn (Pesanan $record) => $record->status !== 'dibatalkan' && $record->sisa_bayar > 0)
            ->schema([
                TextInput::make('jumlah')->label('Jumlah dibayar')->numeric()->minValue(1)->prefix('Rp')->required()
                    ->default(fn (Pesanan $record) => $record->sisa_bayar),
                Textarea::make('catatan')->placeholder('Transfer BRI, tunai, dll.')->rows(2),
            ])
            ->action(function (Pesanan $record, array $data) {
                $record->update(['dibayar' => (float) $record->dibayar + (float) $data['jumlah']]);
                $record->catatStatus($record->status, 'Pembayaran Rp '.number_format((float) $data['jumlah'], 0, ',', '.').($data['catatan'] ? ' · '.$data['catatan'] : ''));
                Notification::make()->title('Pembayaran dicatat. Status: '.$record->status_bayar)->success()->send();
            });
    }

    public static function penawaran(): Action
    {
        return Action::make('penawaran_pdf')->label('Surat penawaran')->icon(Heroicon::OutlinedDocumentText)->color('gray')
            ->url(fn (Pesanan $record) => route('pesanan.penawaran', $record))->openUrlInNewTab();
    }

    public static function invoice(): Action
    {
        return Action::make('invoice_pdf')->label('Invoice')->icon(Heroicon::OutlinedReceiptPercent)->color('gray')
            ->visible(fn (Pesanan $record) => ! in_array($record->status, ['penawaran', 'dibatalkan'], true))
            ->url(fn (Pesanan $record) => route('pesanan.invoice', $record))->openUrlInNewTab();
    }

    public static function batal(): Action
    {
        return Action::make('batal')->label('Batalkan')->icon(Heroicon::OutlinedXCircle)->color('danger')
            ->visible(fn (Pesanan $record) => ! in_array($record->status, ['dikirim', 'dibatalkan'], true))
            ->requiresConfirmation()->schema([Textarea::make('catatan')->label('Alasan')->rows(2)])
            ->action(function (Pesanan $record, array $data) {
                $record->updateQuietly(['status' => 'dibatalkan']);
                $record->catatStatus('dibatalkan', $data['catatan'] ?? null);
            });
    }
}
