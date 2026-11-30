<?php

use App\Http\Controllers\CadminBot;
use App\Http\Controllers\CadminKelolaDesainer;
use App\Http\Controllers\CadminLayanan;
use App\Http\Controllers\CadminPorto;
use App\Http\Controllers\CadminVerifikasi;
use App\Http\Controllers\Cassistant;
use App\Http\Controllers\Cberanda;
use App\Http\Controllers\CdesainerPorto;
use App\Http\Controllers\Cpesanan;
use App\Http\Controllers\Cregistrasi;
use Illuminate\Support\Facades\Route;

// ===== Halaman Publik (S5 Pengunjung & S4 Klien — Terhubung Penuh ke Database) =====
Route::get('/', [Cberanda::class, 'index'])->name('publik.beranda');
Route::get('/beranda', [Cberanda::class, 'index'])->name('preview.beranda');
Route::get('/portofolio', [Cberanda::class, 'portofolio'])->name('publik.portofolio');
Route::get('/assistant', [Cassistant::class, 'index'])->name('publik.assistant');
Route::get('/chatbot', [Cassistant::class, 'index'])->name('preview.chatbot');
Route::post('/assistant/tanya', [Cassistant::class, 'kirimPesan'])->name('publik.assistant.tanya');

// ===== Modul #1: Registrasi & Autentikasi Multi-Role (S5-3, S5-4, S4-11, Login) =====
Route::get('/register', [Cregistrasi::class, 'formKlien'])->name('register');
Route::get('/register/klien', [Cregistrasi::class, 'formKlien'])->name('register.klien');
Route::post('/register/klien', [Cregistrasi::class, 'simpanKlien'])->name('register.klien.simpan');
Route::get('/register/desainer', [Cregistrasi::class, 'formDesainer'])->name('register.desainer');
Route::post('/register/desainer', [Cregistrasi::class, 'simpanDesainer'])->name('register.desainer.simpan');
Route::get('/login', [Cregistrasi::class, 'formLogin'])->name('login');
Route::post('/login', [Cregistrasi::class, 'prosesLogin'])->name('login.proses');
Route::post('/logout', [Cregistrasi::class, 'logout'])->middleware('auth')->name('logout');

// ===== Panel Admin (Wajib Login & Role: admin) =====
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::redirect('/admin', '/admin/layanan');

    // S2-2-a & S2-2-b: Kelola Katalog Layanan
    Route::get('/admin/layanan', [CadminLayanan::class, 'index'])->name('admin.layanan');
    Route::post('/admin/layanan/simpan', [CadminLayanan::class, 'store'])->name('admin.layanan.simpan');
    Route::put('/admin/layanan/{id}/update', [CadminLayanan::class, 'update'])->name('admin.layanan.update');
    Route::delete('/admin/layanan/{id}/hapus', [CadminLayanan::class, 'destroy'])->name('admin.layanan.hapus');

    // S2-2-c & S2-2-d: Kelola Portofolio
    Route::get('/admin/portofolio', [CadminPorto::class, 'index'])->name('admin.portofolio');
    Route::delete('/admin/portofolio/{id}/hapus', [CadminPorto::class, 'destroy'])->name('admin.portofolio.hapus');

    // S2-3-a & S2-3-b: Kelola Chatbot
    Route::get('/admin/chatbot', [CadminBot::class, 'index'])->name('admin.chatbot');
    Route::put('/admin/chatbot/toggle', [CadminBot::class, 'toggleStatus'])->name('admin.chatbot.toggle');
    Route::post('/admin/chatbot/simpan', [CadminBot::class, 'store'])->name('admin.chatbot.simpan');
    Route::put('/admin/chatbot/{id}/update', [CadminBot::class, 'update'])->name('admin.chatbot.update');
    Route::delete('/admin/chatbot/{id}/hapus', [CadminBot::class, 'destroy'])->name('admin.chatbot.hapus');

    // S2-7-b: Verifikasi Pendaftaran Desainer Freelance
    Route::get('/admin/verifikasi-desainer', [CadminVerifikasi::class, 'index'])->name('admin.verifikasi-desainer');
    Route::put('/admin/verifikasi-desainer/{id}/setujui', [CadminVerifikasi::class, 'setujui'])->name('admin.verifikasi-desainer.setujui');
    Route::put('/admin/verifikasi-desainer/{id}/tolak', [CadminVerifikasi::class, 'tolak'])->name('admin.verifikasi-desainer.tolak');

    // S2-7-d: Kelola Akun Desainer
    Route::get('/admin/akun-desainer', [CadminKelolaDesainer::class, 'index'])->name('admin.akun-desainer');
    Route::put('/admin/akun-desainer/{id}/toggle', [CadminKelolaDesainer::class, 'toggleStatus'])->name('admin.akun-desainer.toggle');

    // Modul #5: Mengelola Pesanan Admin (S2-1-a, S2-1-d, S2-4-a, S2-4-c)
    Route::view('/admin/pesanan', 'admin.pesanan')->name('admin.pesanan');
});

// ===== Modul #4: Memesan & Membayar Layanan (Klien — Tanpa Middleware Auth untuk Pengujian Langsung) =====
Route::get('/pesanan/buat', [Cpesanan::class, 'create'])->name('klien.pesanan.buat');
Route::post('/pesanan/buat', [Cpesanan::class, 'store'])->name('pesanan.store');

// ===== Fitur Pesanan Klien (Wajib Login & Role: klien) =====
Route::middleware(['auth', 'role:klien'])->group(function () {
    // Modul #7: Meninjau Hasil & Mengajukan Revisi (S4-3-d, S4-7-a, S4-9-a)
    Route::view('/pesanan/tinjau-hasil', 'klien.tinjau-hasil')->name('klien.pesanan.tinjau');

    // Modul #9: Melacak Progres Pesanan (S4-3-b)
    Route::view('/pesanan/lacak', 'klien.lacak-pesanan')->name('klien.pesanan.lacak');

    // Modul #13: Mengunduh Hasil Final (S4-6-a)
    Route::view('/pesanan/hasil-final', 'klien.hasil-final')->name('klien.pesanan.final');
});

// ===== Panel Desainer (Wajib Login & Role: desainer) =====
Route::middleware(['auth', 'role:desainer'])->group(function () {
    // Modul #2: Mengelola Portofolio Desainer (S3-7-a, S3-7-b, S3-8-a)
    Route::get('/desainer/portofolio', [CdesainerPorto::class, 'index'])->name('desainer.portofolio');
    Route::post('/desainer/portofolio/simpan', [CdesainerPorto::class, 'store'])->name('desainer.portofolio.simpan');
    Route::put('/desainer/portofolio/{id}/update', [CdesainerPorto::class, 'update'])->name('desainer.portofolio.update');
    Route::delete('/desainer/portofolio/{id}/hapus', [CdesainerPorto::class, 'destroy'])->name('desainer.portofolio.hapus');
    Route::put('/desainer/portofolio/ketersediaan', [CdesainerPorto::class, 'updateKetersediaan'])->name('desainer.portofolio.ketersediaan');

    // Modul #6: Mengerjakan Pesanan Desainer (S3-1-a, S3-1-b, S3-2-a, S3-3-a, S3-6-b)
    Route::view('/desainer/tugas', 'desainer.tugas')->name('desainer.tugas');
    Route::view('/desainer/tugas/detail', 'desainer.tugas-detail')->name('desainer.tugas.detail');

    // Modul #8: Mengerjakan Revisi Desainer (S3-4-a, S3-4-b)
    Route::view('/desainer/revisi', 'desainer.revisi')->name('desainer.revisi');

    // Modul #12: Mengunggah Hasil Final Desainer (S3-3-b)
    Route::view('/desainer/hasil-final', 'desainer.hasil-final')->name('desainer.hasil-final');
});
