<?php

use App\Http\Controllers\CadminBot;
use App\Http\Controllers\CadminKelolaDesainer;
use App\Http\Controllers\CadminLayanan;
use App\Http\Controllers\CadminPorto;
use App\Http\Controllers\CadminVerifikasi;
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

// ===== Panel Admin (S2-2-a s/d S2-7-d) =====
Route::redirect('/admin', '/admin/layanan');
Route::get('/admin/layanan', [CadminLayanan::class, 'index'])->name('admin.layanan');
Route::post('/admin/layanan/simpan', [CadminLayanan::class, 'store'])->name('admin.layanan.simpan');
Route::put('/admin/layanan/{id}/update', [CadminLayanan::class, 'update'])->name('admin.layanan.update');
Route::delete('/admin/layanan/{id}/hapus', [CadminLayanan::class, 'destroy'])->name('admin.layanan.hapus');

Route::get('/admin/portofolio', [CadminPorto::class, 'index'])->name('admin.portofolio');
Route::delete('/admin/portofolio/{id}/hapus', [CadminPorto::class, 'destroy'])->name('admin.portofolio.hapus');

Route::get('/admin/chatbot', [CadminBot::class, 'index'])->name('admin.chatbot');
Route::put('/admin/chatbot/toggle', [CadminBot::class, 'toggleStatus'])->name('admin.chatbot.toggle');
Route::post('/admin/chatbot/simpan', [CadminBot::class, 'store'])->name('admin.chatbot.simpan');
Route::put('/admin/chatbot/{id}/update', [CadminBot::class, 'update'])->name('admin.chatbot.update');
Route::delete('/admin/chatbot/{id}/hapus', [CadminBot::class, 'destroy'])->name('admin.chatbot.hapus');

Route::get('/admin/verifikasi-desainer', [CadminVerifikasi::class, 'index'])->name('admin.verifikasi-desainer');
Route::put('/admin/verifikasi-desainer/{id}/setujui', [CadminVerifikasi::class, 'setujui'])->name('admin.verifikasi-desainer.setujui');
Route::put('/admin/verifikasi-desainer/{id}/tolak', [CadminVerifikasi::class, 'tolak'])->name('admin.verifikasi-desainer.tolak');

Route::get('/admin/akun-desainer', [CadminKelolaDesainer::class, 'index'])->name('admin.akun-desainer');
Route::put('/admin/akun-desainer/{id}/toggle', [CadminKelolaDesainer::class, 'toggleStatus'])->name('admin.akun-desainer.toggle');

// ===== Modul #5: Mengelola Pesanan Admin (UI-First — S2-1-a, S2-1-d, S2-4-a, S2-4-c) =====
Route::view('/admin/pesanan', 'admin.pesanan')->name('admin.pesanan');

// ===== Modul #4: Memesan & Membayar Layanan (Klien — S4-2-b, S4-8-a, S4-2-d) =====
Route::view('/pesanan/buat', 'klien.buat-pesanan')->name('klien.pesanan.buat');

// ===== Modul #7: Meninjau Hasil & Mengajukan Revisi (Klien — S4-3-d, S4-7-a, S4-9-a) =====
Route::view('/pesanan/tinjau-hasil', 'klien.tinjau-hasil')->name('klien.pesanan.tinjau');

// ===== Modul #9: Melacak Progres Pesanan (Klien — S4-3-b) =====
Route::view('/pesanan/lacak', 'klien.lacak-pesanan')->name('klien.pesanan.lacak');

// ===== Modul #13: Mengunduh Hasil Final (Klien — S4-6-a) =====
Route::view('/pesanan/hasil-final', 'klien.hasil-final')->name('klien.pesanan.final');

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

// ===== Modul #6: Mengerjakan Pesanan Desainer (UI-First — S3-1-a, S3-1-b, S3-2-a, S3-3-a, S3-6-b) =====
Route::view('/desainer/tugas', 'desainer.tugas')->name('desainer.tugas');
Route::view('/desainer/tugas/detail', 'desainer.tugas-detail')->name('desainer.tugas.detail');

// ===== Modul #8: Mengerjakan Revisi Desainer (UI-First — S3-4-a, S3-4-b) =====
Route::view('/desainer/revisi', 'desainer.revisi')->name('desainer.revisi');
