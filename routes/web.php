<?php

use App\Http\Controllers\CadminBot;
use App\Http\Controllers\CadminKelolaDesainer;
use App\Http\Controllers\CadminKomplain;
use App\Http\Controllers\CadminLayanan;
use App\Http\Controllers\CadminPesanan;
use App\Http\Controllers\CadminPorto;
use App\Http\Controllers\CadminVerifikasi;
use App\Http\Controllers\Cassistant;
use App\Http\Controllers\Cberanda;
use App\Http\Controllers\CdesainerHasilFinal;
use App\Http\Controllers\CdesainerPesanan;
use App\Http\Controllers\CdesainerPorto;
use App\Http\Controllers\CdesainerRevisi;
use App\Http\Controllers\CklienHasil;
use App\Http\Controllers\CklienHasilFinal;
use App\Http\Controllers\CklienKomplain;
use App\Http\Controllers\CklienLacak;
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
    Route::get('/admin/pesanan', [CadminPesanan::class, 'index'])->name('admin.pesanan');
    Route::get('/admin/pesanan/{id}/detail', [CadminPesanan::class, 'detail'])->name('admin.pesanan.detail');
    Route::put('/admin/pesanan/{id}/status', [CadminPesanan::class, 'updateStatus'])->name('admin.pesanan.status');
    Route::put('/admin/pesanan/{id}/tugaskan', [CadminPesanan::class, 'tugaskanDesainer'])->name('admin.pesanan.tugaskan');
    Route::put('/admin/pesanan/{id}/pembayaran', [CadminPesanan::class, 'verifikasiPembayaran'])->name('admin.pesanan.pembayaran');
    Route::put('/admin/pesanan/{id}/batal', [CadminPesanan::class, 'batalkan'])->name('admin.pesanan.batal');

    // Modul #11: Mengelola / Menindaklanjuti Komplain (S2-5-a, S2-5-b, S2-5-c, S2-5-d)
    Route::get('/admin/komplain', [CadminKomplain::class, 'index'])->name('admin.komplain');
    Route::get('/admin/komplain/{id}/detail', [CadminKomplain::class, 'detail'])->name('admin.komplain.detail');
    Route::get('/admin/komplain/{id}/bukti', [CadminKomplain::class, 'downloadBukti'])->name('admin.komplain.bukti');
    Route::put('/admin/komplain/{id}/status', [CadminKomplain::class, 'updateStatus'])->name('admin.komplain.status');
    Route::put('/admin/komplain/{id}/refund', [CadminKomplain::class, 'prosesRefund'])->name('admin.komplain.refund');
    Route::put('/admin/komplain/{id}/reassign', [CadminKomplain::class, 'reassignDesainer'])->name('admin.komplain.reassign');
});

// ===== Fitur Pesanan Klien (Wajib Login & Role: klien) =====
Route::middleware(['auth', 'role:klien'])->group(function () {
    // Modul #4: Memesan & Membayar Layanan (S4-2-b, S4-8-a, S4-2-d)
    Route::get('/pesanan/buat', [Cpesanan::class, 'create'])->name('klien.pesanan.buat');
    Route::post('/pesanan/buat', [Cpesanan::class, 'store'])->name('pesanan.store');
    Route::post('/pesanan/cek-pembayaran', [Cpesanan::class, 'cekStatusPembayaran'])->name('pesanan.cek-pembayaran');
    Route::get('/pesanan/pembayaran-selesai', [Cpesanan::class, 'pembayaranSelesai'])->name('pesanan.pembayaran.selesai');

    // Modul #7: Meninjau Hasil & Mengajukan Revisi (S4-3-d, S4-7-a, S4-9-a)
    Route::get('/pesanan/tinjau-hasil/{id?}', [CklienHasil::class, 'index'])->name('klien.pesanan.tinjau');
    Route::put('/pesanan/tinjau-hasil/{id}/setujui', [CklienHasil::class, 'setujui'])->name('klien.pesanan.tinjau.setujui');
    Route::post('/pesanan/tinjau-hasil/{id}/revisi', [CklienHasil::class, 'ajukanRevisi'])->name('klien.pesanan.tinjau.revisi');
    Route::post('/pesanan/tinjau-hasil/{id}/isi-ulang-kuota', [CklienHasil::class, 'isiUlangKuota'])->name('klien.pesanan.tinjau.kuota');
    Route::get('/pesanan/tinjau-hasil/{id}/unduh', [CklienHasil::class, 'downloadHasil'])->name('klien.pesanan.tinjau.unduh');

    // Modul #9: Melacak Progres Pesanan (S4-3-b)
    Route::get('/pesanan/lacak', [CklienLacak::class, 'index'])->name('klien.pesanan.lacak');
    Route::post('/pesanan/lacak/cari', [CklienLacak::class, 'cari'])->name('klien.pesanan.lacak.cari');
    Route::get('/pesanan/lacak/{id}/detail', [CklienLacak::class, 'detail'])->name('klien.pesanan.lacak.detail');

    // Modul #10: Mengajukan & Memantau Komplain (S4-7-a & S4-7-c)
    Route::get('/komplain', [CklienKomplain::class, 'index'])->name('klien.komplain');
    Route::post('/komplain/simpan', [CklienKomplain::class, 'store'])->name('klien.komplain.simpan');
    Route::get('/komplain/{id}/detail', [CklienKomplain::class, 'detail'])->name('klien.komplain.detail');
    Route::get('/komplain/{id}/bukti', [CklienKomplain::class, 'downloadBukti'])->name('klien.komplain.bukti');

    // Modul #13: Mengunduh Hasil Final (S4-6-a & S4-5)
    Route::get('/pesanan/hasil-final/{id?}', [CklienHasilFinal::class, 'index'])->name('klien.pesanan.final');
    Route::get('/pesanan/hasil-final/{id}/unduh/{index?}', [CklienHasilFinal::class, 'download'])->name('klien.pesanan.final.unduh');
    Route::post('/pesanan/hasil-final/{id}/rating', [CklienHasilFinal::class, 'simpanRating'])->name('klien.pesanan.final.rating');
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
    Route::get('/desainer/tugas', [CdesainerPesanan::class, 'index'])->name('desainer.tugas');
    Route::get('/desainer/tugas/{id}', [CdesainerPesanan::class, 'detail'])->name('desainer.tugas.detail');
    Route::get('/desainer/tugas/{id}/referensi', [CdesainerPesanan::class, 'downloadReferensi'])->name('desainer.tugas.referensi');
    Route::put('/desainer/tugas/{id}/status', [CdesainerPesanan::class, 'updateStatus'])->name('desainer.tugas.status');
    Route::post('/desainer/tugas/{id}/hasil-awal', [CdesainerPesanan::class, 'uploadHasilAwal'])->name('desainer.tugas.hasil-awal');

    // Modul #8: Mengerjakan Revisi Desainer (S3-4-a, S3-4-b)
    Route::get('/desainer/revisi', [CdesainerRevisi::class, 'index'])->name('desainer.revisi');
    Route::get('/desainer/revisi/{id}/lampiran', [CdesainerRevisi::class, 'downloadLampiranKlien'])->name('desainer.revisi.lampiran');
    Route::post('/desainer/revisi/{id}/kirim', [CdesainerRevisi::class, 'kirimRevisi'])->name('desainer.revisi.kirim');

    // Modul #12: Mengunggah Hasil Final Desainer (S3-3-b)
    Route::get('/desainer/hasil-final', [CdesainerHasilFinal::class, 'index'])->name('desainer.hasil-final');
    Route::get('/desainer/hasil-final/{id}/detail', [CdesainerHasilFinal::class, 'detail'])->name('desainer.hasil-final.detail');
    Route::post('/desainer/hasil-final/{id}/unggah', [CdesainerHasilFinal::class, 'unggah'])->name('desainer.hasil-final.unggah');
    Route::get('/desainer/hasil-final/{id}/unduh/{index?}', [CdesainerHasilFinal::class, 'download'])->name('desainer.hasil-final.unduh');
});
