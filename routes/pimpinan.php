<?php

use App\Http\Controllers\PimpinanRTPUController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Modul Pimpinan RTPU & Direktur PNJ (Batch 2C)
|--------------------------------------------------------------------------
| - Portal Pimpinan RTPU (Action-First Command Center): /pimpinan/*
| - Portal Direktur / Wadir (Monitoring-First Read-Only): /pimpinan/direktur & /direktur
| - Entry-point otomatis dari AuthController (`/dashboard-pimpinan`) memisahkan
|   role `pimpinan_rtpu` dan `direktur` secara aman tanpa mengubah AuthController.
*/

Route::middleware(['auth'])->group(function () {
    // Override entry-point autentikasi dari web.php agar Pimpinan RTPU & Direktur langsung masuk ke portal masing-masing
    Route::get('/dashboard-pimpinan', [PimpinanRTPUController::class, 'entryPoint'])->name('pimpinan.entry');
    Route::get('/pimpinan', [PimpinanRTPUController::class, 'entryPoint'])->name('pimpinan.index');
    Route::get('/pimpinan/ringkasan-eksekutif', [PimpinanRTPUController::class, 'entryPoint'])->name('pimpinan.ringkasan');

    // Alias langsung untuk Portal Direktur / Wadir (100% Read-Only)
    Route::get('/direktur', [PimpinanRTPUController::class, 'direktur'])->name('direktur.dashboard');

    // Grup Utama Modul Pimpinan RTPU & Direktur di bawah prefix /pimpinan
    Route::prefix('pimpinan')
        ->name('pimpinan.')
        ->group(function () {
            // =================================================================
            // A. PORTAL PIMPINAN RTPU — Action-First Command Center
            // =================================================================
            Route::get('/dashboard', [PimpinanRTPUController::class, 'dashboard'])->name('dashboard');

            // Otorisasi SK Tarif & HPP (Modal 31 + Aksi Nyata DB + Cetak SK A4)
            Route::get('/sk-tarif', [PimpinanRTPUController::class, 'skTarif'])->name('sk-tarif');
            Route::post('/sk-tarif/{product}/approve', [PimpinanRTPUController::class, 'approveSkTarif'])->name('sk-tarif.approve');
            Route::post('/sk-tarif/{product}/revise', [PimpinanRTPUController::class, 'reviseSkTarif'])->name('sk-tarif.revise');
            Route::get('/sk-tarif/{product}/cetak', [PimpinanRTPUController::class, 'printSkTarif'])->name('sk-tarif.print');

            // Approval Pre-Order & Kemitraan B2B
            Route::get('/approval-b2b', [PimpinanRTPUController::class, 'approvalB2b'])->name('approval-b2b');
            Route::post('/approval-b2b/{order}/approve', [PimpinanRTPUController::class, 'approveB2b'])->name('approval-b2b.approve');
            Route::post('/approval-b2b/{order}/revise', [PimpinanRTPUController::class, 'reviseB2b'])->name('approval-b2b.revise');

            // Laporan Pendapatan BLU (Filter, CSV ; UTF-8 BOM, PDF 1 Halaman A4)
            Route::get('/laporan', [PimpinanRTPUController::class, 'laporan'])->name('laporan');
            Route::get('/laporan/export-csv', [PimpinanRTPUController::class, 'exportLaporanCsv'])->name('laporan.export-csv');
            Route::get('/laporan/cetak', [PimpinanRTPUController::class, 'printLaporan'])->name('laporan.print');

            // =================================================================
            // B. PORTAL DIREKTUR / WADIR — Monitoring-First Read-Only (Mockup 32)
            // =================================================================
            Route::get('/direktur', [PimpinanRTPUController::class, 'direktur'])->name('direktur');
            Route::get('/direktur/export-csv', [PimpinanRTPUController::class, 'exportDirekturCsv'])->name('direktur.export-csv');
            Route::get('/direktur/cetak', [PimpinanRTPUController::class, 'printDirekturLaporan'])->name('direktur.print');
        });

    // Backward-compatible redirect prefix /eksekutif
    Route::prefix('eksekutif')
        ->name('eksekutif.')
        ->group(function () {
            Route::get('/', [PimpinanRTPUController::class, 'entryPoint'])->name('index');
        });
});
