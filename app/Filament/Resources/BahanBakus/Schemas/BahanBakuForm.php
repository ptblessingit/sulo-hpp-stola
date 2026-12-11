<?php

namespace App\Filament\Resources\BahanBakus\Schemas;

use App\Models\BahanBaku;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class BahanBakuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')->required()->unique(ignoreRecord: true)->maxLength(20),
            TextInput::make('nama')->required()->maxLength(255),
            Select::make('kategori')->options(BahanBaku::KATEGORI)->required()->native(false),
            TextInput::make('satuan')->required()->placeholder('m, gulung, motif, kWh')->maxLength(20),
            TextInput::make('harga_per_satuan')->label('Harga per satuan')->required()->numeric()->minValue(0)->prefix('Rp')
                ->helperText('Setiap perubahan harga dicatat otomatis di riwayat harga.'),
            Toggle::make('aktif')->default(true),
            Section::make('Stok')->columns(3)->columnSpanFull()->schema([
                Toggle::make('lacak_stok')->label('Lacak stok bahan ini')->default(true)->live()
                    ->helperText('Matikan untuk listrik atau jasa yang tidak disimpan di gudang.'),
                TextInput::make('stok_minimum')->label('Batas stok minimum')->numeric()->minValue(0)->default(0)
                    ->helperText('Peringatan muncul bila stok sama atau di bawah angka ini.')->visible(fn (Get $get) => $get('lacak_stok')),
                TextInput::make('stok_awal')->label('Stok awal')->numeric()->minValue(0)->default(0)->dehydrated(false)
                    ->visible(fn (Get $get, string $operation) => $operation === 'create' && $get('lacak_stok')),
                TextEntry::make('stok')->label('Stok saat ini')->visibleOn('edit')
                    ->state(fn ($record) => $record ? rtrim(rtrim(number_format((float) $record->stok, 2, ',', '.'), '0'), ',').' '.$record->satuan : '-')
                    ->helperText('Diubah lewat tombol Stok masuk atau Penyesuaian di daftar bahan.'),
            ]),
        ]);
    }
}
