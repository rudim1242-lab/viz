<?php

use App\Http\Controllers\CapiPembayaran;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/pembayaran/snap', [CapiPembayaran::class, 'buatSnap'])
        ->name('api.v1.pembayaran.snap');

    Route::get('/pembayaran/{no_pesanan}/status', [CapiPembayaran::class, 'cekStatus'])
        ->name('api.v1.pembayaran.status');

    Route::post('/pembayaran/midtrans-callback', [CapiPembayaran::class, 'midtransCallback'])
        ->name('api.v1.pembayaran.callback');
});
