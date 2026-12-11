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
