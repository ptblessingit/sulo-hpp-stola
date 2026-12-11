@php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); @endphp
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Laporan HPP stola</title>@include('pdf._style')</head>
<body>
<div class="head">
    <h1>{{ $pengaturan->nama_perusahaan }}: Laporan HPP dan harga jual stola</h1>
    <div class="muted">Periode {{ $dari->format('d/m/Y') }} sampai {{ $sampai->format('d/m/Y') }} · dicetak {{ now()->format('d/m/Y H:i') }} · overhead bulanan {{ $rp($overhead) }}</div>
</div>

<h2>Simulasi harga jual per markup</h2>
<table>
    <thead><tr><th>Jenis stola</th><th class="r">Bahan</th><th class="r">Upah</th><th class="r">Overhead</th><th class="r">HPP</th>
        @foreach ($markup as $m)<th class="r">Markup {{ $m }}%</th>@endforeach</tr></thead>
    <tbody>
    @foreach ($simulasi as $s)
        <tr><td>{{ $s['nama'] }}</td><td class="r">{{ $rp($s['bahan']) }}</td><td class="r">{{ $rp($s['upah']) }}</td><td class="r">{{ $rp($s['overhead']) }}</td><td class="r"><b>{{ $rp($s['hpp']) }}</b></td>
            @foreach ($markup as $m)
                <td class="r">{{ $rp($s['skenario'][$m]['harga']) }}<br><span class="muted">margin {{ number_format($s['skenario'][$m]['margin'], 1, ',', '.') }}% · BEP {{ $s['skenario'][$m]['bep'] ?? '-' }}</span></td>
            @endforeach
        </tr>
    @endforeach
    </tbody>
</table>

@if ($bep)
<h2>Analisis titik impas (BEP) per bulan · {{ $bep['strategi'] }}</h2>
<p class="muted" style="margin:0 0 6px">Biaya tetap {{ $rp($bep['biaya_tetap']) }} per bulan. Biaya variabel = bahan + upah. BEP = biaya tetap ÷ (harga jual − biaya variabel).</p>
<table>
    <thead><tr><th>Jenis stola</th><th class="r">Harga jual</th><th class="r">Biaya variabel</th><th class="r">Margin kontribusi</th><th class="r">BEP (stola)</th><th class="r">BEP (Rp)</th>@if ($bep['target_laba'] > 0)<th class="r">Untuk laba {{ $rp($bep['target_laba']) }}</th>@endif</tr></thead>
    <tbody>
    @foreach ($bep['rows'] as $r)
        <tr><td>{{ $r['nama'] }}</td><td class="r">{{ $rp($r['harga']) }}</td><td class="r">{{ $rp($r['variabel']) }}</td><td class="r">{{ $rp($r['kontribusi']) }}</td><td class="r"><b>{{ $r['bep_unit'] ?? '-' }}</b></td><td class="r">{{ $r['bep_rp'] !== null ? $rp($r['bep_rp']) : '-' }}</td>@if ($bep['target_laba'] > 0)<td class="r">{{ $r['unit_target'] ?? '-' }}</td>@endif</tr>
    @endforeach
    </tbody>
</table>
@if ($c = $bep['campuran'])
<p style="margin:8px 0 4px"><b>BEP gabungan:</b> {{ $c['bep_total'] ?? '-' }} stola per bulan (≈ {{ $rp($c['bep_rp']) }}). Perkiraan penjualan {{ $c['total_porsi'] }} stola, laba {{ $rp($c['laba_perkiraan']) }}, margin keamanan {{ $c['margin_keamanan'] !== null ? number_format($c['margin_keamanan'], 1, ',', '.') . '%' : '-' }}.</p>
<table>
    <thead><tr><th>Jenis stola</th><th class="r">Porsi</th><th class="r">Harus terjual agar BEP</th>@if ($bep['target_laba'] > 0)<th class="r">Untuk target laba</th>@endif</tr></thead>
    <tbody>
    @foreach ($c['per_jenis'] as $r)
        <tr><td>{{ $r['nama'] }}</td><td class="r">{{ number_format($r['persen'], 1, ',', '.') }}%</td><td class="r">{{ $r['bep'] ?? '-' }}</td>@if ($bep['target_laba'] > 0)<td class="r">{{ $r['target'] ?? '-' }}</td>@endif</tr>
    @endforeach
    </tbody>
</table>
@endif
@endif

<h2>Rekap perhitungan tersimpan</h2>
<table>
    <thead><tr><th>Jenis stola</th><th class="r">Perhitungan</th><th class="r">Stola</th><th class="r">Total penjualan</th><th class="r">Total laba</th></tr></thead>
    <tbody>
    @forelse ($rekap['per_jenis'] as $r)
        <tr><td>{{ $r['nama'] }}</td><td class="r">{{ $r['jumlah_perhitungan'] }}</td><td class="r">{{ $r['jumlah_stola'] }}</td><td class="r">{{ $rp($r['total_penjualan']) }}</td><td class="r">{{ $rp($r['total_laba']) }}</td></tr>
    @empty
        <tr><td colspan="5" class="muted">Belum ada perhitungan pada periode ini.</td></tr>
    @endforelse
    </tbody>
    <tfoot><tr class="tot"><td>Total</td><td></td><td class="r">{{ $rekap['jumlah_stola'] }}</td><td class="r">{{ $rp($rekap['total_penjualan']) }}</td><td class="r">{{ $rp($rekap['total_laba']) }}</td></tr></tfoot>
</table>

<h2>Riwayat harga bahan</h2>
<table>
    <thead><tr><th>Tanggal</th><th>Bahan</th><th class="r">Harga lama</th><th class="r">Harga baru</th><th class="r">Perubahan</th></tr></thead>
    <tbody>
    @forelse ($riwayat as $r)
        <tr><td>{{ $r['tanggal'] }}</td><td>{{ $r['bahan'] }}</td><td class="r">{{ $rp($r['lama']) }}</td><td class="r">{{ $rp($r['baru']) }}</td><td class="r">{{ $r['persen'] !== null ? number_format($r['persen'], 1, ',', '.') . '%' : '-' }}</td></tr>
    @empty
        <tr><td colspan="5" class="muted">Belum ada perubahan harga.</td></tr>
    @endforelse
    </tbody>
</table>
</body></html>
