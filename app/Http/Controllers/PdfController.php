<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\Perhitungan;
use App\Models\Pesanan;
use App\Models\StrategiMargin;
use App\Services\HppCalculator;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class PdfController extends Controller
{
    public function penawaran(Perhitungan $perhitungan)
    {
        $perhitungan->load(['jenisStola', 'strategiMargin', 'user']);

        return Pdf::loadView('pdf.penawaran', ['p' => $perhitungan, 'pengaturan' => Pengaturan::aktif()])
            ->stream("penawaran-{$perhitungan->nomor}.pdf");
    }

    public function pesananPenawaran(Pesanan $pesanan)
    {
        return $this->dokumenPesanan($pesanan, 'penawaran');
    }

    public function pesananInvoice(Pesanan $pesanan)
    {
        abort_if(in_array($pesanan->status, ['penawaran', 'dibatalkan'], true), 404, 'Invoice dibuat setelah pesanan dikonfirmasi.');
        $pesanan->buatNomorInvoice();

        return $this->dokumenPesanan($pesanan, 'invoice');
    }

    private function dokumenPesanan(Pesanan $pesanan, string $jenis)
    {
        $pesanan->load(['pelanggan', 'items.jenisStola']);
        $pengaturan = Pengaturan::aktif();
        $logo = $pengaturan->logo && \Storage::disk('public')->exists($pengaturan->logo)
            ? 'data:image/'.pathinfo($pengaturan->logo, PATHINFO_EXTENSION).';base64,'.base64_encode(\Storage::disk('public')->get($pengaturan->logo))
            : null;
        $nomor = $jenis === 'invoice' ? $pesanan->nomor_invoice : $pesanan->nomor;

        return Pdf::loadView('pdf.pesanan', ['p' => $pesanan, 'pengaturan' => $pengaturan, 'jenis' => $jenis, 'logo' => $logo])
            ->stream("{$jenis}-{$nomor}.pdf");
    }

    private function dataLaporan(Request $request): array
    {
        $dari = Carbon::parse($request->query('dari', now()->startOfMonth()));
        $sampai = Carbon::parse($request->query('sampai', now()));
        $svc = app(LaporanService::class);
        $strategi = StrategiMargin::find($request->query('strategi'))
            ?? StrategiMargin::where('aktif', true)->where('nama', 'like', '%40%')->first()
            ?? StrategiMargin::where('aktif', true)->first();
        $porsi = array_map('intval', (array) $request->query('porsi', []));

        return [
            'dari' => $dari, 'sampai' => $sampai,
            'simulasi' => $svc->simulasi(),
            'rekap' => $svc->rekapPerhitungan($dari, $sampai),
            'riwayat' => $svc->riwayatHarga(),
            'overhead' => app(HppCalculator::class)->totalOverheadBulanan(),
            'pengaturan' => Pengaturan::aktif(),
            'markup' => LaporanService::MARKUP_SIMULASI,
            'bep' => $strategi ? $svc->analisisBep($strategi, (float) $request->query('target', 0), $porsi) : null,
        ];
    }

    public function laporanPdf(Request $request)
    {
        return Pdf::loadView('pdf.laporan', $this->dataLaporan($request))->setPaper('a4', 'landscape')
            ->stream('laporan-hpp-stola.pdf');
    }

    public function laporanExcel(Request $request)
    {
        $d = $this->dataLaporan($request);
        $path = tempnam(sys_get_temp_dir(), 'lap').'.xlsx';
        $w = new Writer;
        $w->openToFile($path);

        $w->getCurrentSheet()->setName('Simulasi harga');
        $head = ['Kode', 'Jenis stola', 'Biaya bahan', 'Biaya upah', 'Overhead', 'HPP'];
        foreach ($d['markup'] as $m) {
            array_push($head, "Harga markup {$m}%", "Margin {$m}%", "BEP {$m}% (stola/bln)");
        }
        $w->addRow(Row::fromValues($head));
        foreach ($d['simulasi'] as $s) {
            $row = [$s['kode'], $s['nama'], $s['bahan'], $s['upah'], $s['overhead'], $s['hpp']];
            foreach ($d['markup'] as $m) {
                array_push($row, $s['skenario'][$m]['harga'], $s['skenario'][$m]['margin'], $s['skenario'][$m]['bep']);
            }
            $w->addRow(Row::fromValues($row));
        }

        if ($b = $d['bep']) {
            $w->addNewSheetAndMakeItCurrent()->setName('Analisis BEP');
            $w->addRow(Row::fromValues(['Strategi', $b['strategi']]));
            $w->addRow(Row::fromValues(['Biaya tetap per bulan', $b['biaya_tetap']]));
            $w->addRow(Row::fromValues(['Target laba per bulan', $b['target_laba']]));
            $w->addRow(Row::fromValues([]));
            $w->addRow(Row::fromValues(['Jenis stola', 'Harga jual', 'Biaya variabel', 'Margin kontribusi', 'Rasio kontribusi %', 'BEP (stola/bulan)', 'BEP (Rp)', 'Stola untuk target laba']));
            foreach ($b['rows'] as $r) {
                $w->addRow(Row::fromValues([$r['nama'], $r['harga'], $r['variabel'], $r['kontribusi'], $r['rasio'], $r['bep_unit'], $r['bep_rp'], $r['unit_target']]));
            }
            if ($c = $b['campuran']) {
                $w->addRow(Row::fromValues([]));
                $w->addRow(Row::fromValues(['BEP gabungan (stola/bulan)', $c['bep_total'], 'Perkiraan laba', $c['laba_perkiraan'], 'Margin keamanan %', $c['margin_keamanan']]));
                $w->addRow(Row::fromValues(['Jenis stola', 'Porsi %', 'Harus terjual agar BEP', 'Untuk target laba']));
                foreach ($c['per_jenis'] as $r) {
                    $w->addRow(Row::fromValues([$r['nama'], $r['persen'], $r['bep'], $r['target']]));
                }
            }
        }

        $w->addNewSheetAndMakeItCurrent()->setName('Rekap perhitungan');
        $w->addRow(Row::fromValues(['Periode', $d['dari']->format('d/m/Y').' - '.$d['sampai']->format('d/m/Y')]));
        $w->addRow(Row::fromValues(['Jenis stola', 'Jumlah perhitungan', 'Jumlah stola', 'Total penjualan', 'Total laba']));
        foreach ($d['rekap']['per_jenis'] as $r) {
            $w->addRow(Row::fromValues(array_values($r)));
        }

        $w->addNewSheetAndMakeItCurrent()->setName('Riwayat harga bahan');
        $w->addRow(Row::fromValues(['Tanggal', 'Bahan', 'Harga lama', 'Harga baru', 'Perubahan %']));
        foreach ($d['riwayat'] as $r) {
            $w->addRow(Row::fromValues(array_values($r)));
        }
        $w->close();

        return response()->download($path, 'laporan-hpp-stola.xlsx')->deleteFileAfterSend();
    }
}
