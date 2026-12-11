<?php

namespace App\Filament\Resources\Pesanans\Schemas;

use App\Filament\Resources\Pelanggans\Schemas\PelangganForm;
use App\Models\JenisStola;
use App\Models\Pengaturan;
use App\Models\Pesanan;
use App\Models\StrategiMargin;
use App\Services\HppCalculator;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PesananForm
{
    public static function rp(float|int|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }

    /** Isi HPP dan harga satuan item dari kalkulator HPP. */
    public static function isiHarga(Get $get, Set $set): void
    {
        $jenis = JenisStola::find($get('jenis_stola_id'));
        $strategi = StrategiMargin::find($get('strategi_margin_id'));
        if (! $jenis) {
            return;
        }
        $calc = app(HppCalculator::class);
        $rinci = $calc->hitungHpp($jenis);
        $hpp = $rinci['hpp'];
        $set('hpp_per_unit', $hpp);
        $set('bahan_per_unit', $rinci['biaya_bahan']);
        $set('upah_per_unit', $rinci['biaya_upah']);
        $set('overhead_per_unit', $rinci['biaya_overhead']);
        if ($strategi) {
            $set('harga_satuan', $calc->hargaJual($hpp, $strategi->tipe, (float) $strategi->nilai, (int) $strategi->pembulatan));
        }
    }

    /** Ringkasan total dari isi form (belum tersimpan). */
    public static function ringkasan(Get $get): array
    {
        $items = collect($get('items') ?? []);
        $subtotal = $items->sum(fn ($i) => (float) ($i['harga_satuan'] ?? 0) * (int) ($i['jumlah'] ?? 0));
        $hpp = $items->sum(fn ($i) => (float) ($i['hpp_per_unit'] ?? 0) * (int) ($i['jumlah'] ?? 0));
        $setelahDiskon = max(0, $subtotal - (float) $get('diskon'));
        $total = round($setelahDiskon * (1 + (float) $get('ppn_persen') / 100));

        return [
            'subtotal' => $subtotal,
            'total' => $total,
            'laba' => $setelahDiskon - $hpp,
            'margin' => $setelahDiskon > 0 ? ($setelahDiskon - $hpp) / $setelahDiskon * 100 : 0,
            'sisa' => max(0, $total - (float) $get('dibayar')),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        $strategiDefault = fn () => StrategiMargin::where('aktif', true)->where('nama', 'like', '%40%')->value('id')
            ?? StrategiMargin::where('aktif', true)->value('id');

        return $schema->columns(1)->components([
            Section::make('Data pesanan')->columns(4)->schema([
                Select::make('pelanggan_id')->label('Pelanggan')->relationship('pelanggan', 'nama')
                    ->searchable()->preload()->required()->createOptionForm(PelangganForm::fields())->columnSpan(2),
                DatePicker::make('tanggal')->default(now())->required(),
                DatePicker::make('tanggal_kirim')->label('Target selesai/kirim'),
                Select::make('status')->options(Pesanan::STATUS)->default('penawaran')->required()->native(false)
                    ->helperText('Bisa juga dimajukan dari daftar pesanan.'),
                TextEntry::make('nomor')->label('Nomor')->state(fn ($record) => $record?->nomor ?? 'Dibuat otomatis'),
            ]),

            Section::make('Item pesanan')->schema([
                Repeater::make('items')->relationship()->hiddenLabel()->columns(12)->defaultItems(1)->live()
                    ->addActionLabel('Tambah item')
                    ->schema([
                        Select::make('jenis_stola_id')->label('Produk')
                            ->options(fn () => JenisStola::where('aktif', true)->orderBy('kategori')->orderBy('nama')->get()
                                ->mapWithKeys(fn ($j) => [$j->id => $j->nama.' · '.(JenisStola::KATEGORI[$j->kategori] ?? $j->kategori)])->all())->searchable()
                            ->required()->live()->afterStateUpdated(fn (Get $get, Set $set) => self::isiHarga($get, $set))
                            ->columnSpan(3),
                        Select::make('strategi_margin_id')->label('Strategi harga')
                            ->options(fn () => StrategiMargin::where('aktif', true)->pluck('nama', 'id'))
                            ->default($strategiDefault)->live()->afterStateUpdated(fn (Get $get, Set $set) => self::isiHarga($get, $set))
                            ->columnSpan(3),
                        TextInput::make('jumlah')->integer()->minValue(1)->default(1)->required()->live(debounce: 500)->columnSpan(2),
                        TextInput::make('harga_satuan')->label('Harga satuan')->numeric()->minValue(0)->prefix('Rp')->required()
                            ->live(debounce: 500)->helperText(fn (Get $get) => $get('hpp_per_unit') ? 'HPP '.self::rp($get('hpp_per_unit')) : null)
                            ->columnSpan(2),
                        TextEntry::make('subtotal_tampil')->label('Subtotal')
                            ->state(fn (Get $get) => self::rp((float) $get('harga_satuan') * (int) $get('jumlah')))->columnSpan(2),
                        TextInput::make('keterangan')->placeholder('Warna, tulisan bordir, ukuran, bahan khusus')->columnSpan(12),
                        Hidden::make('hpp_per_unit')->default(0),
                        Hidden::make('bahan_per_unit')->default(0),
                        Hidden::make('upah_per_unit')->default(0),
                        Hidden::make('overhead_per_unit')->default(0),
                    ]),
            ]),

            Section::make('Harga dan pembayaran')->columns(4)->schema([
                TextInput::make('diskon')->numeric()->minValue(0)->default(0)->prefix('Rp')->live(debounce: 500),
                TextInput::make('ppn_persen')->label('PPN')->numeric()->minValue(0)->maxValue(100)->suffix('%')
                    ->default(fn () => (float) Pengaturan::aktif()->ppn_persen)->live(debounce: 500),
                TextInput::make('uang_muka')->label('Uang muka diminta')->numeric()->minValue(0)->default(0)->prefix('Rp'),
                TextInput::make('dibayar')->label('Sudah dibayar')->numeric()->minValue(0)->default(0)->prefix('Rp')->live(debounce: 500),
                TextEntry::make('r_subtotal')->label('Subtotal')->state(fn (Get $get) => self::rp(self::ringkasan($get)['subtotal'])),
                TextEntry::make('r_total')->label('Total tagihan')->weight('bold')->state(fn (Get $get) => self::rp(self::ringkasan($get)['total'])),
                TextEntry::make('r_sisa')->label('Sisa bayar')->state(fn (Get $get) => self::rp(self::ringkasan($get)['sisa'])),
                TextEntry::make('r_laba')->label('Perkiraan laba')->state(function (Get $get) {
                    $r = self::ringkasan($get);

                    return self::rp($r['laba']).' ('.number_format($r['margin'], 1, ',', '.').'%)';
                }),
                Textarea::make('catatan')->rows(2)->columnSpanFull(),
            ]),

            Section::make('Biaya aktual dan laba')
                ->description('Bahan aktual dihitung dari pemakaian stok untuk pesanan ini. Isi upah yang benar-benar dibayar dan biaya lain (ongkir, jasa luar) setelah produksi.')
                ->visibleOn('edit')->collapsible()->columns(3)->schema([
                    TextInput::make('upah_aktual')->label('Upah aktual dibayar')->numeric()->minValue(0)->prefix('Rp')
                        ->helperText('Kosongkan bila sama dengan perkiraan.'),
                    TextInput::make('biaya_lain_aktual')->label('Biaya lain')->numeric()->minValue(0)->default(0)->prefix('Rp'),
                    TextInput::make('catatan_biaya')->label('Keterangan biaya')->maxLength(255),
                    TextEntry::make('perbandingan')->label('Perkiraan vs aktual')->columnSpanFull()->html()
                        ->state(fn ($record) => $record ? view('filament.partials.perbandingan-biaya', ['a' => $record->analisisBiaya()])->render() : ''),
                ]),
        ]);
    }
}
