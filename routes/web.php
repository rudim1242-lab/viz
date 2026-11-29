<?php

use App\Http\Controllers\CdesainerPorto;
use Illuminate\Support\Facades\Route;

// ===== Modul #3: Melihat Informasi & Bertanya ke ChatBot (S5-1-a, S4-1-a, S5-1-b, S4-1-b, S5-2-a, S4-4-a) =====
Route::view('/', 'publik.beranda')->name('publik.beranda');
Route::view('/beranda', 'publik.beranda')->name('preview.beranda');
Route::view('/assistant', 'publik.assistant')->name('publik.assistant');
Route::view('/chatbot', 'publik.assistant')->name('preview.chatbot');

// ===== Modul #2: Mengelola Portofolio Desainer (S3-7-a, S3-7-b, S3-8-a) =====
Route::get('/desainer/portofolio', [CdesainerPorto::class, 'index'])->name('desainer.portofolio');
Route::post('/desainer/portofolio/simpan', [CdesainerPorto::class, 'store'])->name('desainer.portofolio.simpan');
Route::put('/desainer/portofolio/{id}/update', [CdesainerPorto::class, 'update'])->name('desainer.portofolio.update');
Route::delete('/desainer/portofolio/{id}/hapus', [CdesainerPorto::class, 'destroy'])->name('desainer.portofolio.hapus');
Route::put('/desainer/portofolio/ketersediaan', [CdesainerPorto::class, 'updateKetersediaan'])->name('desainer.portofolio.ketersediaan');
