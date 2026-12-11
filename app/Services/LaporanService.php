<?php

namespace App\Services;

use App\Models\JenisStola;
use App\Models\Perhitungan;
use App\Models\RiwayatHargaBahan;
use Illuminate\Support\Carbon;

class LaporanService
{
    public const MARKUP_SIMULASI = [20, 30, 40, 50];

    public function __construct(private HppCalculator $calc) {}

    /** Simulasi harga jual tiap jenis stola untuk beberapa markup. */
    public function simulasi(): array
    {
        return JenisStola::where('aktif', true)->orderBy('kode')->get()->map(function (JenisStola $j) {
            $hpp = $this->calc->hitungHpp($j);
            $skenario = [];
            foreach (self::MARKUP_SIMULASI as $m) {
                $harga = $this->calc->hargaJual($hpp['hpp'], 'markup', $m);
                $hasil = $this->calc->lengkapi($hpp, $harga, 1);
                $skenario[$m] = ['harga' => $harga, 'laba' => $hasil['laba'], 'margin' => $hasil['margin_persen'], 'bep' => $hasil['bep_unit']];
            }

            return ['kode' => $j->kode, 'nama' => $j->nama, 'bahan' => $hpp['biaya_bahan'], 'upah' => $hpp['biaya_upah'], 'overhead' => $hpp['biaya_overhead'], 'hpp' => $hpp['hpp'], 'skenario' => $skenario];
        })->all();
    }

    public function rekapPerhitungan(Carbon $dari, Carbon $sampai): array
    {
        $rows = Perhitungan::with('jenisStola')->whereBetween('created_at', [$dari->copy()->startOfDay(), $sampai->copy()->endOfDay()])->get();

        return [
            'per_jenis' => $rows->groupBy('jenisStola.nama')->map(fn ($g, $nama) => [
                'nama' => $nama,
                'jumlah_perhitungan' => $g->count(),
                'jumlah_stola' => $g->sum('jumlah'),
                'total_penjualan' => $g->sum('total_penjualan'),
                'total_laba' => $g->sum('total_laba'),
            ])->values()->all(),
            'total_penjualan' => $rows->sum('total_penjualan'),
            'total_laba' => $rows->sum('total_laba'),
            'jumlah_stola' => $rows->sum('jumlah'),
        ];
    }

    public function riwayatHarga(int $limit = 20): array
    {
        return RiwayatHargaBahan::with('bahanBaku')->latest()->limit($limit)->get()->map(fn ($r) => [
            'tanggal' => $r->berlaku_mulai->format('d/m/Y'),
            'bahan' => $r->bahanBaku->nama,
            'lama' => (float) $r->harga_lama,
            'baru' => (float) $r->harga_baru,
            'persen' => (float) $r->harga_lama > 0 ? round(((float) $r->harga_baru - (float) $r->harga_lama) / (float) $r->harga_lama * 100, 1) : null,
        ])->all();
    }
}
