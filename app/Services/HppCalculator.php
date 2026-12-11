<?php

namespace App\Services;

use App\Models\BiayaOverhead;
use App\Models\JenisStola;
use App\Models\Mesin;
use App\Models\Pengaturan;
use App\Models\StrategiMargin;

/**
 * Menghitung HPP, harga jual, laba dan titik impas stola.
 *
 * HPP = biaya bahan + biaya upah + biaya overhead
 * - bahan  = Σ jumlah × (1 + susut%) × harga per satuan (listrik dicatat sebagai bahan, satuan kWh)
 * - upah   = Σ menit ÷ 60 × tarif per jam, atau upah borongan per buah
 * - overhead per unit  = total overhead bulanan ÷ kapasitas produksi per bulan
 *   overhead per menit = total overhead bulanan ÷ total menit produksi per bulan × menit stola
 *   total overhead bulanan = biaya overhead aktif + penyusutan mesin aktif
 */
class HppCalculator
{
    public function __construct(private ?Pengaturan $pengaturan = null)
    {
        $this->pengaturan ??= Pengaturan::aktif();
    }

    public function totalOverheadBulanan(): float
    {
        $biaya = (float) BiayaOverhead::where('aktif', true)->sum('nominal_per_bulan');
        $penyusutan = Mesin::where('aktif', true)->get()->sum(fn (Mesin $m) => $m->penyusutan_per_bulan);

        return round($biaya + $penyusutan, 2);
    }

    /** @return array<string, mixed> */
    public function hitungHpp(JenisStola $jenis): array
    {
        $jenis->loadMissing(['komposisiBahan.bahanBaku', 'prosesStola.prosesProduksi']);

        $rincianBahan = [];
        $biayaBahan = 0.0;
        foreach ($jenis->komposisiBahan as $k) {
            $harga = (float) $k->bahanBaku->harga_per_satuan;
            $biaya = round((float) $k->jumlah * (1 + (float) $k->persen_susut / 100) * $harga);
            $biayaBahan += $biaya;
            $rincianBahan[] = [
                'bahan' => $k->bahanBaku->nama,
                'jumlah' => (float) $k->jumlah,
                'satuan' => $k->bahanBaku->satuan,
                'persen_susut' => (float) $k->persen_susut,
                'harga' => $harga,
                'biaya' => $biaya,
            ];
        }

        $rincianUpah = [];
        $biayaUpah = 0.0;
        $totalMenit = 0;
        foreach ($jenis->prosesStola as $p) {
            $totalMenit += $p->menit;
            $biaya = $p->upah_borongan !== null
                ? (float) $p->upah_borongan
                : round($p->menit / 60 * (float) $p->prosesProduksi->tarif_per_jam);
            $biayaUpah += $biaya;
            $rincianUpah[] = [
                'proses' => $p->prosesProduksi->nama,
                'menit' => $p->menit,
                'tarif_per_jam' => (float) $p->prosesProduksi->tarif_per_jam,
                'upah_borongan' => $p->upah_borongan !== null ? (float) $p->upah_borongan : null,
                'biaya' => $biaya,
            ];
        }

        $overheadBulanan = $this->totalOverheadBulanan();
        if ($this->pengaturan->metode_alokasi_overhead === 'per_menit') {
            $menitBulanan = max(1, (int) $this->pengaturan->total_menit_produksi_per_bulan);
            $biayaOverhead = round($overheadBulanan / $menitBulanan * $totalMenit);
        } else {
            $kapasitas = max(1, (int) $this->pengaturan->kapasitas_produksi_per_bulan);
            $biayaOverhead = round($overheadBulanan / $kapasitas);
        }

        return [
            'jenis_stola' => $jenis->nama,
            'rincian_bahan' => $rincianBahan,
            'rincian_upah' => $rincianUpah,
            'total_menit' => $totalMenit,
            'biaya_bahan' => $biayaBahan,
            'biaya_upah' => $biayaUpah,
            'biaya_overhead' => $biayaOverhead,
            'overhead_bulanan' => $overheadBulanan,
            'metode_overhead' => $this->pengaturan->metode_alokasi_overhead,
            'hpp' => $biayaBahan + $biayaUpah + $biayaOverhead,
        ];
    }

    public function hargaJual(float $hpp, string $tipe, float $nilai, int $pembulatan = 1000): float
    {
        $harga = match ($tipe) {
            'markup' => $hpp * (1 + $nilai / 100),
            'margin' => $nilai >= 100 ? throw new \InvalidArgumentException('Margin harus di bawah 100%.') : $hpp / (1 - $nilai / 100),
            'nominal' => $hpp + $nilai,
            default => throw new \InvalidArgumentException("Tipe strategi tidak dikenal: {$tipe}"),
        };

        // Hindari pembulatan naik akibat galat floating point (mis. 283858.40000001).
        $harga = round($harga, 4);

        return $pembulatan > 1 ? ceil($harga / $pembulatan) * $pembulatan : ceil($harga);
    }

    /** @return array<string, mixed> */
    public function hitung(JenisStola $jenis, StrategiMargin $strategi, int $jumlah = 1): array
    {
        $hpp = $this->hitungHpp($jenis);
        $harga = $this->hargaJual($hpp['hpp'], $strategi->tipe, (float) $strategi->nilai, (int) $strategi->pembulatan);

        return $this->lengkapi($hpp, $harga, $jumlah) + ['strategi' => $strategi->nama];
    }

    /** @return array<string, mixed> */
    public function lengkapi(array $hpp, float $harga, int $jumlah): array
    {
        $jumlah = max(1, $jumlah);
        $laba = $harga - $hpp['hpp'];
        $ppn = (float) $this->pengaturan->ppn_persen;
        $biayaVariabel = $hpp['biaya_bahan'] + $hpp['biaya_upah'];
        $kontribusi = $harga - $biayaVariabel;

        return $hpp + [
            'harga_jual' => $harga,
            'harga_jual_ppn' => $ppn > 0 ? round($harga * (1 + $ppn / 100)) : $harga,
            'ppn_persen' => $ppn,
            'laba' => $laba,
            'margin_persen' => $harga > 0 ? round($laba / $harga * 100, 1) : 0,
            'jumlah' => $jumlah,
            'total_penjualan' => $harga * $jumlah,
            'total_laba' => $laba * $jumlah,
            'bep_unit' => $kontribusi > 0 ? (int) ceil($hpp['overhead_bulanan'] / $kontribusi) : null,
        ];
    }
}
