<?php

namespace Tests\Feature;

use App\Models\BahanBaku;
use App\Models\JenisStola;
use App\Models\Pengaturan;
use App\Models\RiwayatHargaBahan;
use App\Models\StrategiMargin;
use App\Services\HppCalculator;
use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HppCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContohDataSeeder::class);
    }

    public function test_contoh_dokumen_rancangan_stola_bordir_standar(): void
    {
        $hasil = (new HppCalculator)->hitung(
            JenisStola::where('kode', 'ST-02')->first(),
            StrategiMargin::where('nama', 'Markup 40%')->first(),
            40,
        );

        $this->assertEquals(108334, $hasil['biaya_bahan']);
        $this->assertEquals(40000, $hasil['biaya_upah']);
        $this->assertEquals(35000, $hasil['biaya_overhead']);
        $this->assertEquals(183334, $hasil['hpp']);
        $this->assertEquals(257000, $hasil['harga_jual']);
        $this->assertEquals(73666, $hasil['laba']);
        $this->assertEquals(28.7, $hasil['margin_persen']);
        $this->assertEquals(65, $hasil['bep_unit']);
        $this->assertEquals(257000 * 40, $hasil['total_penjualan']);
    }

    public function test_tipe_margin_dan_nominal(): void
    {
        $calc = new HppCalculator;
        $this->assertEquals(200000, $calc->hargaJual(130000, 'margin', 35));
        $this->assertEquals(150000, $calc->hargaJual(100000, 'nominal', 50000));
        $this->assertEquals(140000, $calc->hargaJual(100000, 'markup', 40));
    }

    public function test_overhead_per_menit(): void
    {
        Pengaturan::aktif()->update(['metode_alokasi_overhead' => 'per_menit', 'total_menit_produksi_per_bulan' => 28000]);
        $hasil = (new HppCalculator(Pengaturan::aktif()))->hitungHpp(JenisStola::where('kode', 'ST-02')->first());
        // 7.000.000 ÷ 28.000 menit × 120 menit
        $this->assertEquals(30000, $hasil['biaya_overhead']);
    }

    public function test_perubahan_harga_bahan_tercatat(): void
    {
        $kain = BahanBaku::where('kode', 'BB-01')->first();
        $kain->update(['harga_per_satuan' => 65000]);
        $r = RiwayatHargaBahan::first();
        $this->assertEquals(60000, (float) $r->harga_lama);
        $this->assertEquals(65000, (float) $r->harga_baru);
    }
}
