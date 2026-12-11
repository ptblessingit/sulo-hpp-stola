@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $th = 'padding:.5rem;text-align:left;border-bottom:1px solid rgba(127,127,127,.3);white-space:nowrap';
    $td = 'padding:.5rem;border-bottom:1px solid rgba(127,127,127,.15)';
@endphp
<x-filament-panels::page>
    <x-filament::section>{{ $this->form }}</x-filament::section>

    <x-filament::section heading="Simulasi harga jual per markup" description="Overhead bulanan {{ $rp($overhead) }}. Harga dibulatkan ke atas ke Rp 1.000. BEP = jumlah stola per bulan agar overhead tertutup.">
        <div style="overflow-x:auto">
            <table style="width:100%;font-size:.875rem;border-collapse:collapse">
                <thead><tr>
                    <th style="{{ $th }}">Jenis stola</th><th style="{{ $th }};text-align:right">HPP</th>
                    @foreach ($markup as $m)<th style="{{ $th }};text-align:right">Markup {{ $m }}%</th>@endforeach
                </tr></thead>
                <tbody>
                @foreach ($simulasi as $s)
                    <tr>
                        <td style="{{ $td }};font-weight:600">{{ $s['nama'] }}</td>
                        <td style="{{ $td }};text-align:right">{{ $rp($s['hpp']) }}</td>
                        @foreach ($markup as $m)
                            <td style="{{ $td }};text-align:right">{{ $rp($s['skenario'][$m]['harga']) }}<br>
                                <span style="font-size:.75rem;opacity:.7">margin {{ number_format($s['skenario'][$m]['margin'], 1, ',', '.') }}% · BEP {{ $s['skenario'][$m]['bep'] ?? '-' }}</span></td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </x-filament::section>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(360px,1fr));gap:1.5rem">
        <x-filament::section heading="Rekap perhitungan tersimpan">
            <table style="width:100%;font-size:.875rem;border-collapse:collapse">
                <thead><tr><th style="{{ $th }}">Jenis stola</th><th style="{{ $th }};text-align:right">Stola</th><th style="{{ $th }};text-align:right">Penjualan</th><th style="{{ $th }};text-align:right">Laba</th></tr></thead>
                <tbody>
                @forelse ($rekap['per_jenis'] as $r)
                    <tr><td style="{{ $td }}">{{ $r['nama'] }}</td><td style="{{ $td }};text-align:right">{{ $r['jumlah_stola'] }}</td><td style="{{ $td }};text-align:right">{{ $rp($r['total_penjualan']) }}</td><td style="{{ $td }};text-align:right">{{ $rp($r['total_laba']) }}</td></tr>
                @empty
                    <tr><td colspan="4" style="{{ $td }};opacity:.7">Belum ada perhitungan pada periode ini.</td></tr>
                @endforelse
                </tbody>
                <tfoot><tr style="font-weight:700"><td style="padding:.5rem">Total</td><td style="padding:.5rem;text-align:right">{{ $rekap['jumlah_stola'] }}</td><td style="padding:.5rem;text-align:right">{{ $rp($rekap['total_penjualan']) }}</td><td style="padding:.5rem;text-align:right">{{ $rp($rekap['total_laba']) }}</td></tr></tfoot>
            </table>
        </x-filament::section>

        <x-filament::section heading="Riwayat harga bahan">
            <table style="width:100%;font-size:.875rem;border-collapse:collapse">
                <thead><tr><th style="{{ $th }}">Tanggal</th><th style="{{ $th }}">Bahan</th><th style="{{ $th }};text-align:right">Lama</th><th style="{{ $th }};text-align:right">Baru</th></tr></thead>
                <tbody>
                @forelse ($riwayat as $r)
                    <tr><td style="{{ $td }}">{{ $r['tanggal'] }}</td><td style="{{ $td }}">{{ $r['bahan'] }}</td><td style="{{ $td }};text-align:right">{{ $rp($r['lama']) }}</td><td style="{{ $td }};text-align:right">{{ $rp($r['baru']) }}@if ($r['persen'] !== null) <span style="font-size:.75rem;opacity:.7">({{ $r['persen'] > 0 ? '+' : '' }}{{ number_format($r['persen'], 1, ',', '.') }}%)</span>@endif</td></tr>
                @empty
                    <tr><td colspan="4" style="{{ $td }};opacity:.7">Belum ada perubahan harga.</td></tr>
                @endforelse
                </tbody>
            </table>
        </x-filament::section>
    </div>
</x-filament-panels::page>
