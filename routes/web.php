<?php

use App\Http\Controllers\CdesainerPorto;
use App\Http\Controllers\Cregistrasi;
use Illuminate\Support\Facades\Route;

// ===== Modul #1: Registrasi & Autentikasi Multi-Role (S5-3, S5-4, S4-11, Login) =====
Route::get('/register', [Cregistrasi::class, 'formKlien'])->name('register');
Route::get('/register/klien', [Cregistrasi::class, 'formKlien'])->name('register.klien');
Route::post('/register/klien', [Cregistrasi::class, 'simpanKlien'])->name('register.klien.simpan');
Route::get('/register/desainer', [Cregistrasi::class, 'formDesainer'])->name('register.desainer');
Route::post('/register/desainer', [Cregistrasi::class, 'simpanDesainer'])->name('register.desainer.simpan');
Route::get('/login', [Cregistrasi::class, 'formLogin'])->name('login');
Route::post('/login', [Cregistrasi::class, 'prosesLogin'])->name('login.proses');
Route::post('/logout', [Cregistrasi::class, 'logout'])->name('logout');

// ===== Panel Admin — Wireframe 1: Katalog Layanan, Portofolio, Chatbot, Verifikasi & Akun Desainer (S2-2 s/d S2-7) =====
Route::redirect('/admin', '/admin/layanan');
Route::view('/admin/layanan', 'admin.layanan')->name('admin.layanan');
Route::view('/admin/portofolio', 'admin.portofolio')->name('admin.portofolio');
Route::view('/admin/chatbot', 'admin.chatbot')->name('admin.chatbot');
Route::view('/admin/verifikasi-desainer', 'admin.verifikasi-desainer')->name('admin.verifikasi-desainer');
Route::view('/admin/akun-desainer', 'admin.akun-desainer')->name('admin.akun-desainer');

// ===== Modul #3: Melihat Informasi & Bertanya ke ChatBot (S5-1-a, S4-1-a, S5-1-b, S4-1-b, S5-2-a, S4-4-a) =====
Route::view('/', 'publik.beranda')->name('publik.beranda');
Route::view('/beranda', 'publik.beranda')->name('preview.beranda');
Route::view('/portofolio', 'publik.portofolio')->name('publik.portofolio');
Route::view('/assistant', 'publik.assistant')->name('publik.assistant');
Route::view('/chatbot', 'publik.assistant')->name('preview.chatbot');

// ===== Modul #2: Mengelola Portofolio Desainer (S3-7-a, S3-7-b, S3-8-a) =====
Route::get('/desainer/portofolio', [CdesainerPorto::class, 'index'])->name('desainer.portofolio');
Route::post('/desainer/portofolio/simpan', [CdesainerPorto::class, 'store'])->name('desainer.portofolio.simpan');
Route::put('/desainer/portofolio/{id}/update', [CdesainerPorto::class, 'update'])->name('desainer.portofolio.update');
Route::delete('/desainer/portofolio/{id}/hapus', [CdesainerPorto::class, 'destroy'])->name('desainer.portofolio.hapus');
Route::put('/desainer/portofolio/ketersediaan', [CdesainerPorto::class, 'updateKetersediaan'])->name('desainer.portofolio.ketersediaan');
