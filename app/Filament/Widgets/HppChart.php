<?php

namespace App\Filament\Widgets;

use App\Models\JenisStola;
use App\Services\HppCalculator;
use Filament\Widgets\ChartWidget;

class HppChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'HPP dan harga jual (markup 40%) per jenis stola';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    protected function getData(): array
    {
        $calc = app(HppCalculator::class);
        $jenis = JenisStola::where('aktif', true)->orderBy('kode')->get();
        $hpp = $jenis->map(fn ($j) => $calc->hitungHpp($j)['hpp']);

        return [
            'datasets' => [
                ['label' => 'HPP', 'data' => $hpp->values(), 'backgroundColor' => '#9ca3af'],
                ['label' => 'Harga jual (markup 40%)', 'data' => $hpp->map(fn ($h) => $calc->hargaJual($h, 'markup', 40))->values(), 'backgroundColor' => '#d97706'],
            ],
            'labels' => $jenis->pluck('nama'),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
