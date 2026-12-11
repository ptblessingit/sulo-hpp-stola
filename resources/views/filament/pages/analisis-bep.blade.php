@php
    $a = $this->analisis;
    $rp = fn ($n) => $n === null ? '-' : 'Rp ' . number_format((float) $n, 0, ',', '.');
    $n = fn ($v, $s = ' stola') => $v === null ? 'Tidak tercapai' : number_format($v, 0, ',', '.') . $s;
    $th = 'padding:.6rem .5rem;text-align:left;border-bottom:1px solid rgba(127,127,127,.3);white-space:nowrap;font-weight:600';
    $td = 'padding:.6rem .5rem;border-bottom:1px solid rgba(127,127,127,.15)';
    $card = 'font-size:.85rem;opacity:.75';
    $big = 'font-size:1.4rem;font-weight:700;margin-top:.25rem';
@endphp
<x-filament-panels::page>
    {{ $this->form }}

    @if ($a)
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem">
            <x-filament::section>
                <div style="{{ $card }}">Biaya tetap per bulan</div>
                <div style="{{ $big }}">{{ $rp($a['biaya_tetap']) }}</div>
                <div style="font-size:.8rem;opacity:.7;margin-top:.25rem">Overhead + penyusutan mesin</div>
            </x-filament::section>
            @if ($a['campuran'])
                <x-filament::section>
                    <div style="{{ $card }}">BEP gabungan per bulan</div>
                    <div style="{{ $big }}">{{ $n($a['campuran']['bep_total']) }}</div>
                    <div style="font-size:.8rem;opacity:.7;margin-top:.25rem">≈ {{ $rp($a['campuran']['bep_rp']) }} penjualan</div>
                </x-filament::section>
                <x-filament::section>
                    <div style="{{ $card }}">Perkiraan laba per bulan</div>
                    <div style="{{ $big }};color:{{ $a['campuran']['laba_perkiraan'] >= 0 ? '#15803d' : '#b91c1c' }}">{{ $rp($a['campuran']['laba_perkiraan']) }}</div>
                    <div style="font-size:.8rem;opacity:.7;margin-top:.25rem">Dari {{ $a['campuran']['total_porsi'] }} stola, penjualan {{ $rp($a['campuran']['penjualan_perkiraan']) }}</div>
                </x-filament::section>
                <x-filament::section>
                    <div style="{{ $card }}">Margin keamanan</div>
                    <div style="{{ $big }}">{{ $a['campuran']['margin_keamanan'] !== null ? number_format($a['campuran']['margin_keamanan'], 1, ',', '.') . '%' : '-' }}</div>
                    <div style="font-size:.8rem;opacity:.7;margin-top:.25rem">{{ ($a['campuran']['margin_keamanan'] ?? -1) >= 0 ? 'Penjualan boleh turun sebanyak ini sebelum rugi' : 'Perkiraan penjualan masih di bawah BEP' }}</div>
                </x-filament::section>
            @endif
        </div>

        <x-filament::section heading="BEP per jenis stola ({{ $a['strategi'] }})" description="Berapa stola harus terjual per bulan bila hanya jenis itu yang dijual.">
            <div style="overflow-x:auto">
                <table style="width:100%;font-size:.875rem;border-collapse:collapse">
                    <thead><tr>
                        <th style="{{ $th }}">Jenis stola</th>
                        <th style="{{ $th }};text-align:right">Harga jual</th>
                        <th style="{{ $th }};text-align:right">Biaya variabel</th>
                        <th style="{{ $th }};text-align:right">Margin kontribusi</th>
                        <th style="{{ $th }};text-align:right">BEP (stola)</th>
                        <th style="{{ $th }};text-align:right">BEP (Rp)</th>
                        @if ($a['target_laba'] > 0)<th style="{{ $th }};text-align:right">Untuk laba {{ $rp($a['target_laba']) }}</th>@endif
                    </tr></thead>
                    <tbody>
                    @foreach ($a['rows'] as $r)
                        <tr>
                            <td style="{{ $td }};font-weight:600">{{ $r['nama'] }}</td>
                            <td style="{{ $td }};text-align:right">{{ $rp($r['harga']) }}</td>
                            <td style="{{ $td }};text-align:right">{{ $rp($r['variabel']) }}</td>
                            <td style="{{ $td }};text-align:right">{{ $rp($r['kontribusi']) }}<br><span style="font-size:.75rem;opacity:.7">{{ number_format($r['rasio'], 1, ',', '.') }}% dari harga</span></td>
                            <td style="{{ $td }};text-align:right;font-weight:700">{{ $n($r['bep_unit']) }}</td>
                            <td style="{{ $td }};text-align:right">{{ $rp($r['bep_rp']) }}</td>
                            @if ($a['target_laba'] > 0)<td style="{{ $td }};text-align:right;font-weight:600">{{ $n($r['unit_target']) }}</td>@endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        @if ($a['campuran'])
            <x-filament::section heading="BEP gabungan sesuai perkiraan komposisi penjualan" description="Margin kontribusi rata-rata {{ $rp($a['campuran']['kontribusi_rata']) }} per stola.">
                <div style="overflow-x:auto">
                    <table style="width:100%;font-size:.875rem;border-collapse:collapse">
                        <thead><tr>
                            <th style="{{ $th }}">Jenis stola</th><th style="{{ $th }};text-align:right">Porsi</th>
                            <th style="{{ $th }};text-align:right">Harus terjual agar BEP</th>
                            @if ($a['target_laba'] > 0)<th style="{{ $th }};text-align:right">Untuk target laba</th>@endif
                        </tr></thead>
                        <tbody>
                        @foreach ($a['campuran']['per_jenis'] as $c)
                            <tr>
                                <td style="{{ $td }}">{{ $c['nama'] }}</td>
                                <td style="{{ $td }};text-align:right">{{ number_format($c['persen'], 1, ',', '.') }}%</td>
                                <td style="{{ $td }};text-align:right;font-weight:600">{{ $n($c['bep']) }}</td>
                                @if ($a['target_laba'] > 0)<td style="{{ $td }};text-align:right">{{ $n($c['target']) }}</td>@endif
                            </tr>
                        @endforeach
                        </tbody>
                        <tfoot><tr style="font-weight:700">
                            <td style="padding:.6rem .5rem">Total</td><td style="padding:.6rem .5rem;text-align:right">100%</td>
                            <td style="padding:.6rem .5rem;text-align:right">{{ $n($a['campuran']['bep_total']) }}</td>
                            @if ($a['target_laba'] > 0)<td style="padding:.6rem .5rem;text-align:right">{{ $n($a['campuran']['target_total']) }}</td>@endif
                        </tr></tfoot>
                    </table>
                </div>
            </x-filament::section>
        @endif

        <x-filament::section heading="Cara membaca" collapsible collapsed>
            <ul style="list-style:disc;padding-left:1.25rem;font-size:.875rem;line-height:1.6">
                <li><b>Biaya tetap</b> tetap dibayar berapa pun stola yang terjual: sewa, gaji admin, penyusutan mesin, dan sebagainya (menu Biaya overhead dan Mesin).</li>
                <li><b>Biaya variabel</b> per stola = bahan + upah. Overhead tidak dihitung lagi di sini karena sudah termasuk biaya tetap.</li>
                <li><b>Margin kontribusi</b> = harga jual − biaya variabel, yaitu bagian tiap stola yang menutup biaya tetap lalu menjadi laba.</li>
                <li><b>BEP</b> = biaya tetap ÷ margin kontribusi. Di bawah angka ini SULO rugi, di atasnya untung.</li>
                <li>Bila penjahit digaji bulanan (bukan per stola atau per jam), pindahkan gajinya ke Biaya overhead dan kosongkan tarif upahnya.</li>
            </ul>
        </x-filament::section>
    @else
        <x-filament::section>Pilih strategi harga jual. Bila daftarnya kosong, isi dulu di menu Strategi margin.</x-filament::section>
    @endif
</x-filament-panels::page>
