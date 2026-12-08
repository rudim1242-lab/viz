<?php

namespace App\Http\Controllers;

use App\Models\Massistant;
use App\Models\Mpublik;
use Illuminate\Http\Request;

/**
 * Controller Modul #3 — Halaman Utama Publik & Galeri Portofolio
 * - S5-1-a / S4-1-a : Melihat Informasi Layanan (dari katalog_layanan aktif)
 * - S5-1-b / S4-1-b : Melihat Portofolio (dari mengelola_portofolio + users aktif)
 */
class Cberanda extends Controller
{
    public function index()
    {
        $mpublik = new Mpublik();
        $massistant = new Massistant();

        $judul = 'Viz3D — Informasi Layanan, Portofolio & Virtual Assistant';
        $statistik = $mpublik->statistikRingkas();
        $layananGrafis = $mpublik->layananAktif('Desain Grafis');
        $layanan3d = $mpublik->layananAktif('3D Modelling');
        $portoGrafis = $mpublik->portofolioPublik('Desain Grafis', 6);
        $porto3d = $mpublik->portofolioPublik('3D Modelling', 6);
        $daftarDesainer = $mpublik->desainerAktif();
        $ringkasanRating = $mpublik->ringkasanRating();
        $daftarUlasan = $mpublik->daftarUlasanPublik(12);
        $chatbotAktif = $massistant->statusOperasional();

        return view('publik.beranda', compact(
            'judul',
            'statistik',
            'layananGrafis',
            'layanan3d',
            'portoGrafis',
            'porto3d',
            'daftarDesainer',
            'ringkasanRating',
            'daftarUlasan',
            'chatbotAktif'
        ));
    }

    public function portofolio(Request $request)
    {
        $mpublik = new Mpublik();

        $judul = 'Portofolio Kami — Viz3D Studio';
        $kategoriAwal = $request->query('kategori', 'Semua');
        $daftarPortofolio = $mpublik->portofolioPublik();

        return view('publik.portofolio', compact('judul', 'kategoriAwal', 'daftarPortofolio'));
    }
}
