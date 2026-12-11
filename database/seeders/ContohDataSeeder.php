<?php

namespace Database\Seeders;

use App\Models\BahanBaku;
use App\Models\BiayaOverhead;
use App\Models\JenisStola;
use App\Models\Mesin;
use App\Models\MutasiStok;
use App\Models\Pengaturan;
use App\Models\ProsesProduksi;
use App\Models\StrategiMargin;
use Illuminate\Database\Seeder;

/** Data contoh (angka ilustrasi) sesuai dokumen rancangan. Ganti dengan harga sebenarnya. */
class ContohDataSeeder extends Seeder
{
    public function run(): void
    {
        Pengaturan::aktif()->update(['kapasitas_produksi_per_bulan' => 200, 'metode_alokasi_overhead' => 'per_unit']);

        $b = fn ($kode, $nama, $kat, $sat, $harga) => BahanBaku::updateOrCreate(['kode' => $kode], ['nama' => $nama, 'kategori' => $kat, 'satuan' => $sat, 'harga_per_satuan' => $harga, 'lacak_stok' => $kat !== 'listrik']);
        $kain = $b('BB-01', 'Kain satin putih', 'kain', 'm', 60000);
        $benang = $b('BB-02', 'Benang jahit polyester', 'benang_jahit', 'gulung', 8000);
        $bordir = $b('BB-03', 'Bahan bordir (benang bordir dan kain pelapis)', 'benang_bordir', 'motif', 15000);
        $listrik = $b('BB-04', 'Listrik PLN', 'listrik', 'kWh', 1444.70);
        $b('BB-05', 'Rumbai emas', 'aksesoris', 'pasang', 12000);
        // Stok awal contoh (angka ilustrasi).
        foreach ([[$kain, 150, 30], [$benang, 60, 10], [$bordir, 80, 20]] as [$bahan, $stok, $min]) {
            if ((float) $bahan->stok == 0 && ! $bahan->mutasiStok()->exists()) {
                $bahan->update(['stok_minimum' => $min]);
                MutasiStok::create(['bahan_baku_id' => $bahan->id, 'tipe' => 'penyesuaian', 'jumlah' => $stok, 'harga_satuan' => $bahan->harga_per_satuan, 'keterangan' => 'Stok awal (contoh)']);
            }
        }

        $mesinBordir = Mesin::updateOrCreate(['nama' => 'Mesin bordir'], ['harga_beli' => 60000000, 'umur_ekonomis_bulan' => 60, 'nilai_sisa' => 0, 'daya_kw' => 0.4]);

        foreach ([['Sewa tempat produksi', 3000000], ['Gaji admin', 2500000], ['Internet dan perlengkapan kantor', 500000]] as [$nama, $nominal]) {
            BiayaOverhead::updateOrCreate(['nama' => $nama], ['nominal_per_bulan' => $nominal]);
        }

        $p = fn ($nama, $mesin = null) => ProsesProduksi::updateOrCreate(['nama' => $nama], ['tarif_per_jam' => 20000, 'mesin_id' => $mesin]);
        $potong = $p('Potong kain');
        $jahit = $p('Jahit');
        $prosesBordir = $p('Bordir', $mesinBordir->id);
        $finishing = $p('Finishing');

        foreach ([['Markup 30%', 'markup', 30], ['Markup 40%', 'markup', 40], ['Margin 35% dari harga jual', 'margin', 35]] as [$nama, $tipe, $nilai]) {
            StrategiMargin::updateOrCreate(['nama' => $nama], ['tipe' => $tipe, 'nilai' => $nilai, 'pembulatan' => 1000]);
        }

        $jenis = [
            ['ST-01', 'Stola Polos', [[$kain, 1.2, 5], [$benang, 1, 0], [$listrik, 0.4, 0]], [[$potong, 15], [$jahit, 60], [$finishing, 15]]],
            ['ST-02', 'Stola Bordir Standar', [[$kain, 1.2, 5], [$benang, 2, 0], [$bordir, 1, 0], [$listrik, 1.2, 0]], [[$potong, 15], [$jahit, 60], [$prosesBordir, 30], [$finishing, 15]]],
            ['ST-03', 'Stola Bordir Penuh', [[$kain, 1.2, 5], [$benang, 2, 0], [$bordir, 3, 0], [$listrik, 2.4, 0]], [[$potong, 15], [$jahit, 60], [$prosesBordir, 90], [$finishing, 15]]],
        ];
        foreach ($jenis as [$kode, $nama, $komposisi, $proses]) {
            $j = JenisStola::updateOrCreate(['kode' => $kode], ['nama' => $nama, 'kategori' => 'stola', 'satuan' => 'pcs', 'ukuran' => '200 × 12 cm']);
            $j->komposisiBahan()->delete();
            $j->prosesStola()->delete();
            foreach ($komposisi as [$bahan, $jumlah, $susut]) {
                $j->komposisiBahan()->create(['bahan_baku_id' => $bahan->id, 'jumlah' => $jumlah, 'persen_susut' => $susut]);
            }
            foreach ($proses as [$pr, $menit]) {
                $j->prosesStola()->create(['proses_produksi_id' => $pr->id, 'menit' => $menit]);
            }
        }
    }
}
