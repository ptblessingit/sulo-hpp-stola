@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $baris = [
        ['Bahan', $a['perkiraan']['bahan'], $a['aktual']['bahan'], $a['bahan_tercatat'] ? '' : 'belum ada pemakaian stok'],
        ['Upah', $a['perkiraan']['upah'], $a['aktual']['upah'], $a['upah_tercatat'] ? '' : 'belum diisi, dianggap sama'],
        ['Biaya lain', 0, $a['aktual']['lain'], ''],
        ['Overhead (alokasi)', $a['perkiraan']['overhead'], $a['aktual']['overhead'], ''],
    ];
    $s = 'padding:.4rem .5rem;border-bottom:1px solid rgba(127,127,127,.2)';
@endphp
<table style="width:100%;font-size:.875rem;border-collapse:collapse">
    <thead><tr style="text-align:left"><th style="{{ $s }}">Komponen</th><th style="{{ $s }};text-align:right">Perkiraan</th><th style="{{ $s }};text-align:right">Aktual</th><th style="{{ $s }};text-align:right">Selisih</th></tr></thead>
    <tbody>
    @foreach ($baris as [$nama, $k, $ak, $ket])
        <tr><td style="{{ $s }}">{{ $nama }} @if ($ket)<span style="opacity:.6;font-size:.75rem">({{ $ket }})</span>@endif</td>
            <td style="{{ $s }};text-align:right">{{ $rp($k) }}</td><td style="{{ $s }};text-align:right">{{ $rp($ak) }}</td>
            <td style="{{ $s }};text-align:right;color:{{ $ak - $k > 0.5 ? '#b91c1c' : ($ak - $k < -0.5 ? '#15803d' : 'inherit') }}">{{ $ak - $k > 0 ? '+' : '' }}{{ $rp($ak - $k) }}</td></tr>
    @endforeach
    <tr style="font-weight:600"><td style="{{ $s }}">Pendapatan (setelah diskon, tanpa PPN)</td><td style="{{ $s }};text-align:right">{{ $rp($a['pendapatan']) }}</td><td style="{{ $s }};text-align:right">{{ $rp($a['pendapatan']) }}</td><td style="{{ $s }}"></td></tr>
    <tr style="font-weight:700"><td style="padding:.5rem">Laba</td><td style="padding:.5rem;text-align:right">{{ $rp($a['laba_perkiraan']) }}</td><td style="padding:.5rem;text-align:right">{{ $rp($a['laba_aktual']) }}</td>
        <td style="padding:.5rem;text-align:right;color:{{ $a['selisih'] < -0.5 ? '#b91c1c' : ($a['selisih'] > 0.5 ? '#15803d' : 'inherit') }}">{{ $a['selisih'] > 0 ? '+' : '' }}{{ $rp($a['selisih']) }}</td></tr>
    </tbody>
</table>
