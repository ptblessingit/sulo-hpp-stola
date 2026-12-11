@php
    $r = $this->ringkasan;
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $warna = fn ($n, $kebalik = false) => abs($n) < 0.5 ? 'inherit' : ((($n > 0) xor $kebalik) ? '#15803d' : '#b91c1c');
    $tanda = fn ($n) => ($n > 0 ? '+' : '') . 'Rp ' . number_format((float) $n, 0, ',', '.');
    $th = 'padding:.6rem .5rem;text-align:left;border-bottom:1px solid rgba(127,127,127,.3);white-space:nowrap;font-weight:600';
    $td = 'padding:.6rem .5rem;border-bottom:1px solid rgba(127,127,127,.15)';
@endphp
<x-filament-panels::page>
    <x-filament::section>{{ $this->form }}</x-filament::section>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem">
        @foreach ([['Pendapatan', $rp($r['total']['pendapatan']), 'inherit'], ['Laba perkiraan', $rp($r['total']['laba_perkiraan']), 'inherit'], ['Laba aktual', $rp($r['total']['laba_aktual']), 'inherit'], ['Selisih laba', $tanda($r['total']['selisih']), $warna($r['total']['selisih'])]] as [$l, $v, $c])
            <x-filament::section>
                <div style="font-size:.85rem;opacity:.75">{{ $l }}</div>
                <div style="font-size:1.4rem;font-weight:700;margin-top:.25rem;color:{{ $c }}">{{ $v }}</div>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section heading="Dari mana selisihnya" description="Selisih positif pada biaya berarti biaya aktual lebih besar dari perkiraan (mengurangi laba).">
        <table style="width:100%;font-size:.875rem;border-collapse:collapse">
            <thead><tr><th style="{{ $th }}">Komponen</th><th style="{{ $th }};text-align:right">Perkiraan</th><th style="{{ $th }};text-align:right">Aktual</th><th style="{{ $th }};text-align:right">Selisih</th></tr></thead>
            <tbody>
            @foreach ($r['komponen'] as $k)
                <tr><td style="{{ $td }}">{{ $k['nama'] }}</td><td style="{{ $td }};text-align:right">{{ $rp($k['perkiraan']) }}</td><td style="{{ $td }};text-align:right">{{ $rp($k['aktual']) }}</td>
                    <td style="{{ $td }};text-align:right;color:{{ $warna($k['selisih'], true) }}">{{ $tanda($k['selisih']) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </x-filament::section>

    <x-filament::section heading="Per pesanan">
        <div style="overflow-x:auto">
            <table style="width:100%;font-size:.875rem;border-collapse:collapse">
                <thead><tr>
                    <th style="{{ $th }}">Pesanan</th><th style="{{ $th }}">Pelanggan</th>
                    <th style="{{ $th }};text-align:right">Pendapatan</th><th style="{{ $th }};text-align:right">Laba perkiraan</th>
                    <th style="{{ $th }};text-align:right">Laba aktual</th><th style="{{ $th }};text-align:right">Selisih</th>
                </tr></thead>
                <tbody>
                @forelse ($r['rows'] as $x)
                    @php $a = $x['a']; $p = $x['p']; @endphp
                    <tr>
                        <td style="{{ $td }}"><a href="{{ \App\Filament\Resources\Pesanans\PesananResource::getUrl('edit', ['record' => $p]) }}" style="font-weight:600;text-decoration:underline">{{ $p->nomor }}</a><br><span style="font-size:.75rem;opacity:.7">{{ $p->tanggal->translatedFormat('d M Y') }} · {{ \App\Models\Pesanan::STATUS[$p->status] }}</span></td>
                        <td style="{{ $td }}">{{ $p->pelanggan->nama }}
                            @if (! $a['bahan_tercatat'] || ! $a['upah_tercatat'])<br><span style="font-size:.75rem;color:#b45309">{{ ! $a['upah_tercatat'] ? 'Upah aktual belum diisi' : 'Belum ada pemakaian stok' }}</span>@endif</td>
                        <td style="{{ $td }};text-align:right">{{ $rp($a['pendapatan']) }}</td>
                        <td style="{{ $td }};text-align:right">{{ $rp($a['laba_perkiraan']) }}</td>
                        <td style="{{ $td }};text-align:right;font-weight:600">{{ $rp($a['laba_aktual']) }}<br><span style="font-size:.75rem;opacity:.7">{{ $a['pendapatan'] > 0 ? number_format($a['laba_aktual'] / $a['pendapatan'] * 100, 1, ',', '.') : 0 }}%</span></td>
                        <td style="{{ $td }};text-align:right;color:{{ $warna($a['selisih']) }}">{{ $tanda($a['selisih']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="{{ $td }};opacity:.7">Belum ada pesanan pada periode dan cakupan ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
