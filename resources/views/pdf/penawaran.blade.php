@php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); @endphp
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Penawaran {{ $p->nomor }}</title>@include('pdf._style')</head>
<body>
<div class="head">
    <h1>{{ $pengaturan->nama_perusahaan }}</h1>
    <div class="muted">Penawaran harga stola</div>
</div>
<table style="width:60%;margin-bottom:14px">
    <tr><td>Nomor</td><td>{{ $p->nomor }}</td></tr>
    <tr><td>Tanggal</td><td>{{ $p->created_at->format('d/m/Y') }}</td></tr>
    @if ($p->catatan)<tr><td>Keterangan</td><td>{{ $p->catatan }}</td></tr>@endif
</table>
<table>
    <thead><tr><th>Barang</th><th class="r">Jumlah</th><th class="r">Harga satuan</th><th class="r">Total</th></tr></thead>
    <tbody>
        <tr>
            <td>{{ $p->jenisStola->nama }}@if ($p->jenisStola->ukuran)<br><span class="muted">Ukuran {{ $p->jenisStola->ukuran }}</span>@endif</td>
            <td class="r">{{ $p->jumlah }}</td>
            <td class="r">{{ $rp($p->harga_jual_per_unit) }}</td>
            <td class="r">{{ $rp($p->total_penjualan) }}</td>
        </tr>
        @if ($pengaturan->ppn_persen > 0)
            <tr><td colspan="3" class="r">PPN {{ rtrim(rtrim(number_format($pengaturan->ppn_persen, 2, ',', '.'), '0'), ',') }}%</td><td class="r">{{ $rp($p->total_penjualan * $pengaturan->ppn_persen / 100) }}</td></tr>
        @endif
    </tbody>
    <tfoot><tr class="tot"><td colspan="3" class="r">Total</td><td class="r">{{ $rp($p->total_penjualan * (1 + $pengaturan->ppn_persen / 100)) }}</td></tr></tfoot>
</table>
<p class="muted" style="margin-top:24px">Hormat kami,<br><br><br>{{ $pengaturan->nama_perusahaan }}</p>
</body></html>
