<?php

namespace App\Filament\Widgets;

use App\Models\JenisStola;
use App\Models\Perhitungan;
use App\Services\HppCalculator;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RingkasanStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $calc = app(HppCalculator::class);
        $rp = fn ($n) => 'Rp '.number_format((float) $n, 0, ',', '.');
        $jenis = JenisStola::where('aktif', true)->get();
        $hpp = $jenis->map(fn ($j) => $calc->hitungHpp($j)['hpp']);
        $bulanIni = Perhitungan::where('created_at', '>=', now()->startOfMonth());

        return [
            Stat::make('Jenis stola aktif', $jenis->count()),
            Stat::make('HPP rata-rata per stola', $rp($hpp->avg() ?? 0)),
            Stat::make('Overhead bulanan', $rp($calc->totalOverheadBulanan()))->description('Termasuk penyusutan mesin'),
            Stat::make('Penjualan dihitung bulan ini', $rp((clone $bulanIni)->sum('total_penjualan')))
                ->description('Laba '.$rp((clone $bulanIni)->sum('total_laba'))),
        ];
    }
}
