@php
    $h = $this->hasil;
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 4, ',', '.'), '0'), ',');
@endphp
<x-filament-panels::page>
    <x-filament::section>
        {{ $this->form }}
    </x-filament::section>

    @if ($h)
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem">
            @foreach ([
                ['HPP per stola', $rp($h['hpp'])],
                ['Harga jual per stola', $rp($h['harga_jual']) . ($h['ppn_persen'] > 0 ? ' (+PPN ' . $rp($h['harga_jual_ppn']) . ')' : '')],
                ['Laba per stola (margin ' . number_format($h['margin_persen'], 1, ',', '.') . '%)', $rp($h['laba'])],
                ['Total penjualan (' . $h['jumlah'] . ' stola)', $rp($h['total_penjualan'])],
                ['Total laba pesanan', $rp($h['total_laba'])],
                ['Titik impas per bulan', $h['bep_unit'] ? $h['bep_unit'] . ' stola' : 'Harga di bawah biaya variabel'],
            ] as [$label, $nilai])
                <x-filament::section>
                    <div style="font-size:.85rem;opacity:.75">{{ $label }}</div>
                    <div style="font-size:1.35rem;font-weight:700;margin-top:.25rem">{{ $nilai }}</div>
                </x-filament::section>
            @endforeach
        </div>

        <x-filament::section heading="Rincian HPP: {{ $h['jenis_stola'] }}">
            <div style="overflow-x:auto">
                <table style="width:100%;font-size:.9rem;border-collapse:collapse">
                    <thead>
                        <tr style="text-align:left;border-bottom:1px solid rgba(127,127,127,.3)">
                            <th style="padding:.5rem">Komponen</th><th style="padding:.5rem">Hitungan</th><th style="padding:.5rem;text-align:right">Biaya</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($h['rincian_bahan'] as $b)
                            <tr>
                                <td style="padding:.5rem">{{ $b['bahan'] }}</td>
                                <td style="padding:.5rem;opacity:.8">{{ $num($b['jumlah']) }} {{ $b['satuan'] }}@if ($b['persen_susut'] > 0) + susut {{ $num($b['persen_susut']) }}%@endif × {{ 'Rp ' . number_format($b['harga'], fmod($b['harga'], 1) ? 2 : 0, ',', '.') }}</td>
                                <td style="padding:.5rem;text-align:right">{{ $rp($b['biaya']) }}</td>
                            </tr>
                        @endforeach
                        <tr style="font-weight:600;border-top:1px solid rgba(127,127,127,.3)"><td style="padding:.5rem">Total bahan</td><td></td><td style="padding:.5rem;text-align:right">{{ $rp($h['biaya_bahan']) }}</td></tr>
                        @foreach ($h['rincian_upah'] as $u)
                            <tr>
                                <td style="padding:.5rem">Upah: {{ $u['proses'] }}</td>
                                <td style="padding:.5rem;opacity:.8">
                                    @if ($u['upah_borongan'] !== null) Borongan per stola @else {{ $u['menit'] }} menit ÷ 60 × {{ $rp($u['tarif_per_jam']) }}/jam @endif
                                </td>
                                <td style="padding:.5rem;text-align:right">{{ $rp($u['biaya']) }}</td>
                            </tr>
                        @endforeach
                        <tr style="font-weight:600;border-top:1px solid rgba(127,127,127,.3)"><td style="padding:.5rem">Total upah</td><td></td><td style="padding:.5rem;text-align:right">{{ $rp($h['biaya_upah']) }}</td></tr>
                        <tr>
                            <td style="padding:.5rem">Overhead</td>
                            <td style="padding:.5rem;opacity:.8">{{ $rp($h['overhead_bulanan']) }} per bulan, metode {{ $h['metode_overhead'] === 'per_menit' ? 'per menit produksi' : 'per unit' }}</td>
                            <td style="padding:.5rem;text-align:right">{{ $rp($h['biaya_overhead']) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr style="font-weight:700;border-top:2px solid rgba(127,127,127,.4)"><td style="padding:.5rem">HPP per stola</td><td></td><td style="padding:.5rem;text-align:right">{{ $rp($h['hpp']) }}</td></tr>
                        <tr style="font-weight:700"><td style="padding:.5rem">Harga jual ({{ $h['strategi'] }})</td><td></td><td style="padding:.5rem;text-align:right">{{ $rp($h['harga_jual']) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </x-filament::section>
    @else
        <x-filament::section>Pilih jenis stola dan strategi margin. Bila daftarnya kosong, isi dulu di menu Master data.</x-filament::section>
    @endif
</x-filament-panels::page>
