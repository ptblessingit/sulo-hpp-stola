<?php

use App\Http\Controllers\PdfController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::middleware('auth')->prefix('admin/cetak')->group(function () {
    Route::get('penawaran/{perhitungan}', [PdfController::class, 'penawaran'])->name('penawaran.pdf');
    Route::get('laporan.pdf', [PdfController::class, 'laporanPdf'])->name('laporan.pdf');
    Route::get('laporan.xlsx', [PdfController::class, 'laporanExcel'])->name('laporan.excel');
});
