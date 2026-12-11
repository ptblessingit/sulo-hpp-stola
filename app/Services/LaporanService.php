<?php

namespace App\Services;

use App\Models\JenisStola;
use App\Models\Perhitungan;
use App\Models\RiwayatHargaBahan;
use App\Models\StrategiMargin;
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

    /**
     * Analisis titik impas (BEP) per bulan.
     *
     * Biaya tetap = overhead bulanan (biaya overhead aktif + penyusutan mesin).
     * Biaya variabel per stola = bahan + upah (overhead tidak dihitung lagi karena sudah jadi biaya tetap).
     * Margin kontribusi = harga jual - biaya variabel.
     * BEP (stola) = biaya tetap / margin kontribusi; stola untuk target laba = (biaya tetap + target) / margin kontribusi.
     *
     * @param  array<int|string, int|float|string|null>  $porsi  perkiraan penjualan per bulan, dikunci id jenis stola
     */
    public function analisisBep(StrategiMargin $strategi, float $targetLaba = 0, array $porsi = []): array
    {
        $tetap = $this->calc->totalOverheadBulanan();
        $rows = JenisStola::where('aktif', true)->orderBy('kode')->get()->map(function (JenisStola $j) use ($strategi, $tetap, $targetLaba, $porsi) {
            $hpp = $this->calc->hitungHpp($j);
            $harga = $this->calc->hargaJual($hpp['hpp'], $strategi->tipe, (float) $strategi->nilai, (int) $strategi->pembulatan);
            $variabel = $hpp['biaya_bahan'] + $hpp['biaya_upah'];
            $kontribusi = $harga - $variabel;
            $bep = $kontribusi > 0 ? (int) ceil($tetap / $kontribusi) : null;

            return [
                'id' => $j->id,
                'nama' => $j->nama,
                'hpp' => $hpp['hpp'],
                'harga' => $harga,
                'variabel' => $variabel,
                'kontribusi' => $kontribusi,
                'rasio' => $harga > 0 ? round($kontribusi / $harga * 100, 1) : 0,
                'bep_unit' => $bep,
                'bep_rp' => $bep !== null ? $bep * $harga : null,
                'unit_target' => $kontribusi > 0 ? (int) ceil(($tetap + $targetLaba) / $kontribusi) : null,
                'porsi' => max(0, (int) ($porsi[$j->id] ?? 0)),
            ];
        });

        $totalPorsi = $rows->sum('porsi');
        $campuran = null;
        if ($totalPorsi > 0) {
            $kontribusiRata = $rows->sum(fn ($r) => $r['porsi'] * $r['kontribusi']) / $totalPorsi;
            $hargaRata = $rows->sum(fn ($r) => $r['porsi'] * $r['harga']) / $totalPorsi;
            $bepTotal = $kontribusiRata > 0 ? (int) ceil($tetap / $kontribusiRata) : null;
            $targetTotal = $kontribusiRata > 0 ? (int) ceil(($tetap + $targetLaba) / $kontribusiRata) : null;
            $labaPerkiraan = $rows->sum(fn ($r) => $r['porsi'] * $r['kontribusi']) - $tetap;
            $campuran = [
                'total_porsi' => $totalPorsi,
                'kontribusi_rata' => round($kontribusiRata),
                'bep_total' => $bepTotal,
                'bep_rp' => $bepTotal !== null ? round($bepTotal * $hargaRata) : null,
                'target_total' => $targetTotal,
                'per_jenis' => $rows->filter(fn ($r) => $r['porsi'] > 0)->map(fn ($r) => [
                    'nama' => $r['nama'],
                    'persen' => round($r['porsi'] / $totalPorsi * 100, 1),
                    'bep' => $bepTotal !== null ? (int) ceil($bepTotal * $r['porsi'] / $totalPorsi) : null,
                    'target' => $targetTotal !== null ? (int) ceil($targetTotal * $r['porsi'] / $totalPorsi) : null,
                ])->values()->all(),
                'penjualan_perkiraan' => $rows->sum(fn ($r) => $r['porsi'] * $r['harga']),
                'laba_perkiraan' => $labaPerkiraan,
                'margin_keamanan' => $bepTotal !== null ? round(($totalPorsi - $bepTotal) / $totalPorsi * 100, 1) : null,
            ];
        }

        return [
            'strategi' => $strategi->nama,
            'biaya_tetap' => $tetap,
            'target_laba' => $targetLaba,
            'rows' => $rows->values()->all(),
            'campuran' => $campuran,
        ];
    }
}
