<?php

use App\Http\Controllers\MitraB2BController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Modul B2B (Mitra Industri & Korporat)
|--------------------------------------------------------------------------
| File ini dikhususkan untuk pengembangan fitur Mitra B2B (dashboard,
| katalog produk & layanan riset B2B, detail produk/tax readiness, profil).
*/

Route::middleware(['auth'])
    ->prefix('b2b')
    ->name('b2b.')
    ->group(function () {
        Route::get('/dashboard', [MitraB2BController::class, 'dashboard'])->name('dashboard');
        Route::get('/katalog', [MitraB2BController::class, 'katalog'])->name('katalog');
        Route::get('/katalog/{product}', [MitraB2BController::class, 'detail'])->name('detail');

        // Checkout Ready Stock B2B (Jalur Otomatis & Manual/Nego Ongkir)
        Route::get('/checkout/ready-stock/{product}', [MitraB2BController::class, 'checkoutReadyStock'])->name('checkout.ready-stock');
        Route::post('/checkout/ready-stock/{product}', [MitraB2BController::class, 'storeReadyStock'])->name('checkout.ready-stock.store');

        // Checkout Pre-Order B2B
        Route::get('/checkout/pre-order/{product}', [MitraB2BController::class, 'checkoutPreOrder'])->name('checkout.pre-order');
        Route::post('/checkout/pre-order/{product}', [MitraB2BController::class, 'storePreOrder'])->name('checkout.pre-order.store');

        // Status Pesanan, Riwayat Transaksi, & Pelacakan Multi-State (A-E)
        Route::get('/pesanan', [MitraB2BController::class, 'pesananIndex'])->name('pesanan.index');
        Route::get('/pesanan/export', [MitraB2BController::class, 'pesananExport'])->name('pesanan.export');
        Route::get('/pesanan/{order}', [MitraB2BController::class, 'pesananDetail'])->name('pesanan.detail');
        Route::post('/pesanan/{order}/bayar', [MitraB2BController::class, 'bayarPesanan'])->name('pesanan.bayar');
        Route::post('/pesanan/{order}/terima', [MitraB2BController::class, 'terimaPesanan'])->name('pesanan.terima');
        Route::post('/pesanan/{order}/ulasan', [MitraB2BController::class, 'kirimUlasan'])->name('pesanan.ulasan');

        Route::get('/profil', [MitraB2BController::class, 'profil'])->name('profil');
        Route::patch('/profil', [MitraB2BController::class, 'updateProfil'])->name('profil.update');
    });
