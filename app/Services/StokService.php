<?php

namespace App\Services;

use App\Models\MutasiStok;
use App\Models\Pesanan;
use Illuminate\Support\Facades\DB;

class StokService
{
    /** Status saat bahan dianggap sudah terpakai. */
    public const STATUS_PRODUKSI = ['potong', 'bordir', 'jahit', 'selesai', 'dikirim'];

    /** Kurangi stok sesuai komposisi produk × jumlah pesanan (sekali per pesanan). */
    public function potongUntukPesanan(Pesanan $pesanan): void
    {
        if ($pesanan->stok_dipotong) {
            return;
        }

        DB::transaction(function () use ($pesanan) {
            $pesanan->load('items.jenisStola.komposisiBahan.bahanBaku');
            foreach ($pesanan->items as $item) {
                foreach ($item->jenisStola->komposisiBahan as $k) {
                    $jumlah = (float) $k->jumlah * (1 + (float) $k->persen_susut / 100) * $item->jumlah;
                    MutasiStok::create([
                        'bahan_baku_id' => $k->bahan_baku_id,
                        'tipe' => 'keluar',
                        'jumlah' => -round($jumlah, 4),
                        'harga_satuan' => $k->bahanBaku->harga_per_satuan,
                        'pesanan_id' => $pesanan->id,
                        'keterangan' => "Produksi {$pesanan->nomor}: {$item->jenisStola->nama} × {$item->jumlah}",
                    ]);
                }
            }
            $pesanan->forceFill(['stok_dipotong' => true])->saveQuietly();
        });
    }

    /** Kembalikan bahan yang belum terpakai ketika pesanan dibatalkan. */
    public function kembalikanUntukPesanan(Pesanan $pesanan): void
    {
        if (! $pesanan->stok_dipotong) {
            return;
        }

        DB::transaction(function () use ($pesanan) {
            $per = MutasiStok::where('pesanan_id', $pesanan->id)->get()->groupBy('bahan_baku_id');
            foreach ($per as $bahanId => $rows) {
                $bersih = (float) $rows->sum('jumlah');
                if (abs($bersih) > 0.00001) {
                    MutasiStok::create([
                        'bahan_baku_id' => $bahanId,
                        'tipe' => 'penyesuaian',
                        'jumlah' => -$bersih,
                        'harga_satuan' => $rows->first()->harga_satuan,
                        'pesanan_id' => $pesanan->id,
                        'keterangan' => "Pembatalan {$pesanan->nomor}: bahan dikembalikan",
                    ]);
                }
            }
            $pesanan->forceFill(['stok_dipotong' => false])->saveQuietly();
        });
    }
}
