<?php

namespace App\Filament\Resources\Perhitungans\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PerhitunganForm
{
    /** Tampilan rincian (read-only). Perhitungan dibuat dari halaman Kalkulator. */
    public static function configure(Schema $schema): Schema
    {
        $rp = fn ($s) => 'Rp '.number_format((float) $s, 0, ',', '.');

        return $schema->columns(3)->components([
            TextEntry::make('nomor'),
            TextEntry::make('created_at')->label('Tanggal')->dateTime('d M Y H:i'),
            TextEntry::make('user.name')->label('Dibuat oleh')->placeholder('-'),
            TextEntry::make('jenisStola.nama')->label('Jenis stola'),
            TextEntry::make('strategiMargin.nama')->label('Strategi')->placeholder('-'),
            TextEntry::make('jumlah')->suffix(' stola'),
            TextEntry::make('biaya_bahan')->formatStateUsing($rp),
            TextEntry::make('biaya_upah')->formatStateUsing($rp),
            TextEntry::make('biaya_overhead')->formatStateUsing($rp),
            TextEntry::make('hpp_per_unit')->label('HPP per stola')->formatStateUsing($rp),
            TextEntry::make('harga_jual_per_unit')->label('Harga jual per stola')->formatStateUsing($rp),
            TextEntry::make('laba_per_unit')->label('Laba per stola')->formatStateUsing($rp),
            TextEntry::make('total_penjualan')->formatStateUsing($rp),
            TextEntry::make('total_laba')->formatStateUsing($rp),
            TextEntry::make('catatan')->placeholder('-'),
        ]);
    }
}
