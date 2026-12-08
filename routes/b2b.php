<?php

use App\Http\Controllers\DataPrivacyController;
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
        Route::post('/checkout/ready-stock/{product}/ajukan-ongkir', [MitraB2BController::class, 'submitShippingNegotiation'])->name('checkout.ready-stock.nego.submit');
        Route::get('/checkout/ready-stock/{product}/status-ongkir', [MitraB2BController::class, 'checkShippingNegotiationStatus'])->name('checkout.ready-stock.nego.status');

        // Checkout Pre-Order B2B
        Route::get('/checkout/pre-order/{product}', [MitraB2BController::class, 'checkoutPreOrder'])->name('checkout.pre-order');
        Route::post('/checkout/pre-order/{product}', [MitraB2BController::class, 'storePreOrder'])->name('checkout.pre-order.store');

        // Reservasi Fasilitas Lab B2B (09, 09b-09e) & Pelacakan State 1-4 (10a-12a)
        Route::get('/reservasi-lab', [MitraB2BController::class, 'reservasiLabIndex'])->name('reservasi.index');
        Route::get('/reservasi-lab/{product}/ketersediaan', [MitraB2BController::class, 'reservasiLabAvailability'])->name('reservasi.availability');
        Route::post('/reservasi-lab/{product}', [MitraB2BController::class, 'storeReservasiLab'])->name('reservasi.store');
        Route::get('/reservasi/{order}', [MitraB2BController::class, 'reservasiDetail'])->name('reservasi.detail');
        Route::post('/reservasi/{order}/batal', [MitraB2BController::class, 'batalReservasiLab'])->name('reservasi.batal');
        Route::post('/reservasi/{order}/selesai', [MitraB2BController::class, 'selesaiReservasiLab'])->name('reservasi.selesai');

        // Status Pesanan, Riwayat Transaksi, & Pelacakan Multi-State (A-E)
        Route::get('/pesanan', [MitraB2BController::class, 'pesananIndex'])->name('pesanan.index');
        Route::get('/pesanan/export', [MitraB2BController::class, 'pesananExport'])->name('pesanan.export');
        Route::get('/pesanan/{order}', [MitraB2BController::class, 'pesananDetail'])->name('pesanan.detail');
        Route::post('/pesanan/{order}/bayar', [MitraB2BController::class, 'bayarPesanan'])->name('pesanan.bayar');
        Route::post('/pesanan/{order}/terima', [MitraB2BController::class, 'terimaPesanan'])->name('pesanan.terima');
        Route::post('/pesanan/{order}/ulasan', [MitraB2BController::class, 'kirimUlasan'])->name('pesanan.ulasan');

        // Pusat Notifikasi Mitra B2B (13, 13a, 13b)
        Route::get('/notifikasi', [MitraB2BController::class, 'notifikasiIndex'])->name('notifikasi.index');
        Route::post('/notifikasi/baca-semua', [MitraB2BController::class, 'notifikasiMarkAllRead'])->name('notifikasi.read-all');
        Route::post('/notifikasi/{id}/baca', [MitraB2BController::class, 'notifikasiMarkRead'])->name('notifikasi.read');

        // Inbox Pesan & Diskusi Sinkron Dua Arah Admin RTPU (14)
        Route::get('/inbox', [MitraB2BController::class, 'inboxIndex'])->name('inbox.index');
        Route::post('/inbox/kirim', [MitraB2BController::class, 'inboxSend'])->name('inbox.send');
        Route::post('/inbox/baru', [MitraB2BController::class, 'inboxCreateThread'])->name('inbox.create');

        // Pusat Bantuan Mitra B2B (15)
        Route::get('/bantuan', [MitraB2BController::class, 'bantuanIndex'])->name('bantuan.index');

        // Pengaturan Akun & Profil Perusahaan Mitra B2B (16)
        Route::get('/profil', [MitraB2BController::class, 'profil'])->name('profil');
        Route::patch('/profil', [MitraB2BController::class, 'updateProfil'])->name('profil.update');
        Route::patch('/profil/password', [MitraB2BController::class, 'updatePassword'])->name('profil.password');
        Route::get('/pengaturan', [MitraB2BController::class, 'profil'])->name('pengaturan');
        Route::patch('/pengaturan', [MitraB2BController::class, 'updateProfil'])->name('pengaturan.update');
        Route::patch('/pengaturan/password', [MitraB2BController::class, 'updatePassword'])->name('pengaturan.password');

        // Privasi Data & Penghapusan Data Pribadi (UU PDP / UU No. 27 Tahun 2022)
        Route::get('/privasi-data', [DataPrivacyController::class, 'index'])->name('privasi.index');
        Route::post('/privasi-data', [DataPrivacyController::class, 'store'])->name('privasi.store');
        Route::delete('/privasi-data/{deletionRequest}', [DataPrivacyController::class, 'cancel'])->name('privasi.cancel');
    });
