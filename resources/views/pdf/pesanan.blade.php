@php
    $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
    $invoice = $jenis === 'invoice';
    $setelahDiskon = max(0, (float) $p->subtotal - (float) $p->diskon);
    $ppn = $setelahDiskon * (float) $p->ppn_persen / 100;
@endphp
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>{{ $invoice ? 'Invoice ' . $p->nomor_invoice : 'Penawaran ' . $p->nomor }}</title>@include('pdf._style')
<style>
    .kop td { border: 0; padding: 0; vertical-align: middle; }
    .info td { border: 0; padding: 2px 6px 2px 0; }
    .judul { font-size: 16px; font-weight: bold; letter-spacing: 1px; margin: 14px 0 8px; }
    .ringkas td { border: 0; padding: 3px 6px; }
    .kotak { border: 1px solid #ddd; padding: 8px; margin-top: 14px; }
</style></head>
<body>
<div class="head">
    <table class="kop"><tr>
        @if ($logo)<td style="width:70px"><img src="{{ $logo }}" style="max-height:56px;max-width:64px"></td>@endif
        <td>
            <h1>{{ $pengaturan->nama_perusahaan }}</h1>
            @if ($pengaturan->alamat_perusahaan)<div class="muted">{{ $pengaturan->alamat_perusahaan }}</div>@endif
            @if ($pengaturan->telepon_perusahaan)<div class="muted">Telp/WA {{ $pengaturan->telepon_perusahaan }}</div>@endif
        </td>
    </tr></table>
</div>

<div class="judul">{{ $invoice ? 'INVOICE' : 'SURAT PENAWARAN HARGA' }}</div>
<table class="info" style="width:100%;margin-bottom:12px"><tr>
    <td style="width:55%">
        <div class="muted">Kepada Yth.</div>
        <b>{{ $p->pelanggan->nama }}</b>
        @if ($p->pelanggan->kontak_person)<br>u.p. {{ $p->pelanggan->kontak_person }}@endif
        @if ($p->pelanggan->alamat)<br>{{ $p->pelanggan->alamat }}@endif
        @if ($p->pelanggan->telepon)<br>{{ $p->pelanggan->telepon }}@endif
    </td>
    <td>
        <table class="info">
            <tr><td class="muted">Nomor</td><td>{{ $invoice ? $p->nomor_invoice : $p->nomor }}</td></tr>
            @if ($invoice)<tr><td class="muted">No. pesanan</td><td>{{ $p->nomor }}</td></tr>@endif
            <tr><td class="muted">Tanggal</td><td>{{ ($invoice ? now() : $p->tanggal)->format('d/m/Y') }}</td></tr>
            @if (! $invoice)<tr><td class="muted">Berlaku s.d.</td><td>{{ $p->tanggal->copy()->addDays($pengaturan->masa_berlaku_penawaran_hari ?? 14)->format('d/m/Y') }}</td></tr>@endif
            @if ($p->tanggal_kirim)<tr><td class="muted">Target selesai</td><td>{{ $p->tanggal_kirim->format('d/m/Y') }}</td></tr>@endif
        </table>
    </td>
</tr></table>

@if (! $invoice)<p>Dengan hormat, bersama ini kami sampaikan penawaran harga stola sebagai berikut:</p>@endif

<table>
    <thead><tr><th style="width:4%">No</th><th>Barang</th><th class="r" style="width:10%">Jumlah</th><th class="r" style="width:18%">Harga satuan</th><th class="r" style="width:18%">Jumlah harga</th></tr></thead>
    <tbody>
    @foreach ($p->items as $i => $item)
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $item->jenisStola->nama }}@if ($item->jenisStola->ukuran) <span class="muted">({{ $item->jenisStola->ukuran }})</span>@endif
                @if ($item->keterangan)<br><span class="muted">{{ $item->keterangan }}</span>@endif</td>
            <td class="r">{{ $item->jumlah }}</td>
            <td class="r">{{ $rp($item->harga_satuan) }}</td>
            <td class="r">{{ $rp($item->subtotal) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="ringkas" style="width:45%;margin-left:55%;margin-top:6px">
    <tr><td>Subtotal</td><td class="r">{{ $rp($p->subtotal) }}</td></tr>
    @if ((float) $p->diskon > 0)<tr><td>Diskon</td><td class="r">− {{ $rp($p->diskon) }}</td></tr>@endif
    @if ((float) $p->ppn_persen > 0)<tr><td>PPN {{ rtrim(rtrim(number_format($p->ppn_persen, 2, ',', '.'), '0'), ',') }}%</td><td class="r">{{ $rp($ppn) }}</td></tr>@endif
    <tr><td><b>Total</b></td><td class="r"><b>{{ $rp($p->total) }}</b></td></tr>
    @if ($invoice)
        <tr><td>Sudah dibayar</td><td class="r">{{ $rp($p->dibayar) }}</td></tr>
        <tr><td><b>Sisa tagihan</b></td><td class="r"><b>{{ $rp($p->sisa_bayar) }}</b></td></tr>
    @elseif ((float) $p->uang_muka > 0)
        <tr><td>Uang muka</td><td class="r">{{ $rp($p->uang_muka) }}</td></tr>
    @endif
</table>

@if ($p->catatan)<div class="kotak"><b>Catatan:</b> {{ $p->catatan }}</div>@endif
@if ($pengaturan->rekening_bank)<div class="kotak"><b>Pembayaran ke:</b><br>{!! nl2br(e($pengaturan->rekening_bank)) !!}</div>@endif

<p style="margin-top:18px">{{ $invoice ? 'Terima kasih atas kepercayaan Bapak/Ibu.' : 'Demikian penawaran ini kami sampaikan. Atas perhatian dan kerja samanya kami ucapkan terima kasih.' }}</p>
<p style="margin-top:20px">Hormat kami,<br><br><br><br><b>{{ $pengaturan->nama_perusahaan }}</b></p>
</body></html>
