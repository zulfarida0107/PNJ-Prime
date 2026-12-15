<?php

use App\Http\Controllers\AdminRTPUController;
use App\Http\Controllers\AdminRTPUDataPrivacyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Modul Admin RTPU — Batch 1 (Manajemen Operasional & Keuangan)
|--------------------------------------------------------------------------
| Prefix: /admin-rtpu | Name: admin.rtpu.*
| Terhubung otomatis dengan redirect akun demo admin.rtpu@pnj.ac.id (role: rtpu).
*/

Route::middleware(['auth'])
    ->prefix('admin-rtpu')
    ->name('admin.rtpu.')
    ->group(function () {
        // 1. Dashboard Eksekutif Admin RTPU
        Route::get('/', [AdminRTPUController::class, 'dashboard'])->name('index');
        Route::get('/dashboard', [AdminRTPUController::class, 'dashboard'])->name('dashboard');

        // 2. Daftar Antrean Pesanan Terpadu (B2C & B2B)
        Route::get('/antrean', [AdminRTPUController::class, 'antrean'])->name('antrean');
        Route::get('/antrean/ekspor-csv', [AdminRTPUController::class, 'exportCsv'])->name('export.csv');

        // 3. Detail & Validasi Pesanan B2C
        Route::get('/validasi-b2c', [AdminRTPUController::class, 'validasiB2cIndex'])->name('validasi-b2c.index');
        Route::get('/validasi-b2c/{order}', [AdminRTPUController::class, 'validasiB2c'])->name('validasi-b2c');
        Route::post('/validasi-b2c/{order}/aksi', [AdminRTPUController::class, 'actionB2c'])->name('validasi-b2c.action');

        // 4. Detail & Validasi Pesanan B2B + Penerbitan Invoice Resmi BLU (100% Lunas)
        Route::get('/validasi-b2b', [AdminRTPUController::class, 'validasiB2bIndex'])->name('validasi-b2b.index');
        Route::get('/validasi-b2b/{order}', [AdminRTPUController::class, 'validasiB2b'])->name('validasi-b2b');
        Route::post('/validasi-b2b/{order}/invoice', [AdminRTPUController::class, 'issueInvoiceB2b'])->name('validasi-b2b.invoice');
        Route::post('/validasi-b2b/{order}/aksi', [AdminRTPUController::class, 'actionB2b'])->name('validasi-b2b.action');

        // 5. Dokumen Cetak / PDF Resmi (Tab Baru, Auto-Print)
        Route::get('/cetak/laporan', [AdminRTPUController::class, 'printReport'])->name('print.laporan');
        Route::get('/cetak/invoice/{order}', [AdminRTPUController::class, 'printInvoice'])->name('print.invoice');

        // =================================================================
        // Batch 2A — 3 Menu Operasional Inti Admin RTPU
        // =================================================================

        // 6. Kurasi Produk (Frame 04, 04a, 04b)
        Route::get('/kurasi', [AdminRTPUController::class, 'kurasi'])->name('kurasi');
        Route::post('/kurasi/{product}/approve', [AdminRTPUController::class, 'approveKurasi'])->name('kurasi.approve');
        Route::post('/kurasi/{product}/reject', [AdminRTPUController::class, 'rejectKurasi'])->name('kurasi.reject');

        // 7. Manajemen Katalog Produk (Frame 05, 05a–05g)
        Route::get('/katalog', [AdminRTPUController::class, 'katalog'])->name('katalog');
        Route::post('/katalog', [AdminRTPUController::class, 'storeKatalog'])->name('katalog.store');
        Route::match(['put', 'patch'], '/katalog/{product}', [AdminRTPUController::class, 'updateKatalog'])->name('katalog.update');
        Route::patch('/katalog/{product}/toggle-price', [AdminRTPUController::class, 'togglePriceKatalog'])->name('katalog.toggle-price');
        Route::patch('/katalog/{product}/toggle-status', [AdminRTPUController::class, 'toggleStatusKatalog'])->name('katalog.toggle-status');
        Route::delete('/katalog/{product}', [AdminRTPUController::class, 'destroyKatalog'])->name('katalog.destroy');

        // 8. Laporan Keuangan & Ekspor (Frame 06)
        Route::get('/laporan-keuangan', [AdminRTPUController::class, 'laporanKeuangan'])->name('laporan-keuangan');
        Route::get('/laporan-keuangan/export-csv', [AdminRTPUController::class, 'exportLaporanKeuanganCsv'])->name('laporan-keuangan.export-csv');
        Route::get('/laporan/cetak', [AdminRTPUController::class, 'printReport'])->name('laporan.cetak');

        // =================================================================
        // Batch 2B — 4 Menu Terakhir Admin RTPU
        // =================================================================

        // 9. Validasi Mitra (KYC) (Frame 07)
        Route::get('/validasi-mitra', [AdminRTPUController::class, 'validasiMitra'])->name('validasi-mitra');
        Route::post('/validasi-mitra/{user}/approve', [AdminRTPUController::class, 'approveMitra'])->name('validasi-mitra.approve');
        Route::post('/validasi-mitra/{user}/reject', [AdminRTPUController::class, 'rejectMitra'])->name('validasi-mitra.reject');

        // 10. Pusat Pesan & Nego Ongkir B2B (Frame 08)
        Route::get('/pusat-pesan', [AdminRTPUController::class, 'pusatPesan'])->name('pusat-pesan');
        Route::post('/pusat-pesan/send', [AdminRTPUController::class, 'sendPesan'])->name('pusat-pesan.send');
        Route::post('/pusat-pesan/adjust-shipping', [AdminRTPUController::class, 'adjustShipping'])->name('pusat-pesan.adjust-shipping');
        Route::post('/pusat-pesan/resolve', [AdminRTPUController::class, 'resolveThread'])->name('pusat-pesan.resolve');
        Route::post('/pusat-pesan/reopen', [AdminRTPUController::class, 'reopenThread'])->name('pusat-pesan.reopen');
        Route::delete('/pusat-pesan/delete', [AdminRTPUController::class, 'deleteThread'])->name('pusat-pesan.delete');

        // 11. Master Data (Unit Pengelola, Kategori, & Sub-Kategori) (Frame 09)
        Route::get('/master-data', [AdminRTPUController::class, 'masterData'])->name('master-data');
        Route::post('/master-data/units', [AdminRTPUController::class, 'storeUnit'])->name('master-data.units.store');
        Route::match(['put', 'patch'], '/master-data/units/{unit}', [AdminRTPUController::class, 'updateUnit'])->name('master-data.units.update');
        Route::delete('/master-data/units/{unit}', [AdminRTPUController::class, 'destroyUnit'])->name('master-data.units.destroy');

        Route::post('/master-data/categories', [AdminRTPUController::class, 'storeCategory'])->name('master-data.categories.store');
        Route::match(['put', 'patch'], '/master-data/categories/{category}', [AdminRTPUController::class, 'updateCategory'])->name('master-data.categories.update');
        Route::delete('/master-data/categories/{category}', [AdminRTPUController::class, 'destroyCategory'])->name('master-data.categories.destroy');

        Route::post('/master-data/sub-categories', [AdminRTPUController::class, 'storeSubCategory'])->name('master-data.sub-categories.store');
        Route::match(['put', 'patch'], '/master-data/sub-categories/{subCategory}', [AdminRTPUController::class, 'updateSubCategory'])->name('master-data.sub-categories.update');
        Route::delete('/master-data/sub-categories/{subCategory}', [AdminRTPUController::class, 'destroySubCategory'])->name('master-data.sub-categories.destroy');

        // 12. Pengaturan Admin & Konfigurasi BLU (Frame 10)
        Route::get('/pengaturan', [AdminRTPUController::class, 'pengaturan'])->name('pengaturan');
        Route::post('/pengaturan/profil', [AdminRTPUController::class, 'updateProfil'])->name('pengaturan.profil');
        Route::post('/pengaturan/password', [AdminRTPUController::class, 'updatePassword'])->name('pengaturan.password');
        Route::post('/pengaturan/blu', [AdminRTPUController::class, 'updateBluConfig'])->name('pengaturan.blu');
        Route::post('/pengaturan/users', [AdminRTPUController::class, 'storeStaffUser'])->name('pengaturan.users.store');
        Route::post('/pengaturan/users/{user}/toggle-status', [AdminRTPUController::class, 'toggleStaffStatus'])->name('pengaturan.users.toggle-status');

        // 13. Privasi Data & Penghapusan Data Pribadi (UU PDP / UU No. 27 Tahun 2022)
        Route::get('/privasi-data', [AdminRTPUDataPrivacyController::class, 'index'])->name('privasi-data');
        Route::post('/privasi-data/{deletionRequest}/approve', [AdminRTPUDataPrivacyController::class, 'approve'])->name('privasi-data.approve');
        Route::post('/privasi-data/{deletionRequest}/reject', [AdminRTPUDataPrivacyController::class, 'reject'])->name('privasi-data.reject');
    });
