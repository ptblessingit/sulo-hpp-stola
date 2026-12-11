<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use App\Models\Perhitungan;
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

    private function dataLaporan(Request $request): array
    {
        $dari = Carbon::parse($request->query('dari', now()->startOfMonth()));
        $sampai = Carbon::parse($request->query('sampai', now()));
        $svc = app(LaporanService::class);

        return [
            'dari' => $dari, 'sampai' => $sampai,
            'simulasi' => $svc->simulasi(),
            'rekap' => $svc->rekapPerhitungan($dari, $sampai),
            'riwayat' => $svc->riwayatHarga(),
            'overhead' => app(HppCalculator::class)->totalOverheadBulanan(),
            'pengaturan' => Pengaturan::aktif(),
            'markup' => LaporanService::MARKUP_SIMULASI,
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
