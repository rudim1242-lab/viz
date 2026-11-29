<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ===== Route Preview UI (tanpa login/middleware) =====
// Panel Desainer — Modul #2 Mengelola Portofolio (S3-7-a, S3-7-b, S3-8-a)

// ===== Route Utama (dengan login/middleware) =====
// Panel Desainer — Modul #2 Mengelola Portofolio (S3-7-a, S3-7-b, S3-8-a)
Route::get('/desainer/portofolio', function () {
    return view('desainer.portofolio');
})->name('desainer.portofolio');