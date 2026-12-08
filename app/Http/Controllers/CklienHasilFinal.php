<?php

namespace App\Http\Controllers;

use App\Models\MklienHasilFinal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

/**
 * Controller Modul #13 — Mengunduh Hasil Final & Rating Desainer (Role Klien: S4-6-a, S4-5)
 * - Menampilkan daftar & detail file hasil final milik klien
 * - Verifikasi 3 lapis saat unduh (kepemilikan klien, Lunas + Selesai, file fisik ada di disk)
 * - Mencatat aktivitas pengunduhan & rating ulasan ke MySQL
 */
class CklienHasilFinal extends Controller
{
    private function idKlienLogin(): int
    {
        return (int) Auth::id();
    }

    /**
     * Halaman daftar & detail unduhan hasil final milik klien yang sedang login.
     */
    public function index(Request $request, ?int $id = null)
    {
        $judul = 'Tinjau Hasil Final — Viz3D Studio';
        $idKlien = $this->idKlienLogin();
        $mfinal = new MklienHasilFinal();

        $daftarPesananFinal = $mfinal->ambilDaftarPesananFinal($idKlien);
        $pesananFinal = null;

        if ($id !== null) {
            $pesananFinal = $mfinal->ambilDetailHasilFinal($idKlien, $id);
            if (!$pesananFinal && !empty($daftarPesananFinal)) {
                return redirect()->route('klien.pesanan.final')->with('status', [
                    'judul' => 'Akses Ditolak / Tidak Ditemukan',
                    'pesan' => 'Pesanan tidak ditemukan atau bukan milik akun Anda.',
                    'icon'  => 'warning',
                ]);
            }
        } elseif (!empty($daftarPesananFinal)) {
            $pesananFinal = $mfinal->ambilDetailHasilFinal($idKlien, (int) $daftarPesananFinal[0]['id']);
        }

        return view('klien.hasil-final', compact('judul', 'daftarPesananFinal', 'pesananFinal'));
    }

    /**
     * S4-6-a: Unduh file master hasil final secara aman dengan verifikasi 3 lapis.
     */
    public function download($id, int $index = 0)
    {
        $idKlien = $this->idKlienLogin();
        $mfinal = new MklienHasilFinal();

        // 1. Verifikasi kepemilikan pesanan milik klien login
        $pesanan = $mfinal->cariMilikKlien($idKlien, (int) $id);
        if (!$pesanan) {
            return redirect()->route('klien.pesanan.final')->with('status', [
                'judul' => 'Akses Ditolak',
                'pesan' => 'Pesanan tidak ditemukan atau bukan milik akun Anda.',
                'icon'  => 'warning',
            ]);
        }

        // 2. Verifikasi status pembayaran Lunas & status pesanan Selesai
        if ($pesanan->status_bayar !== 'Lunas' || $pesanan->status_pengerjaan !== 'Selesai') {
            return back()->with('status', [
                'judul' => 'Unduhan Belum Tersedia',
                'pesan' => 'Syarat pengunduhan belum terpenuhi (status pembayaran harus Lunas dan pesanan berstatus SELESAI).',
                'icon'  => 'warning',
            ]);
        }

        // 3. Verifikasi file fisik benar-benar ada di disk
        $pathRelatif = $mfinal->ambilPathFileFinal($idKlien, (int) $id, $index);
        if (!$pathRelatif || !file_exists(public_path($pathRelatif))) {
            return back()->with('status', [
                'judul' => 'File Tidak Ditemukan',
                'pesan' => 'Berkas hasil final belum diunggah oleh desainer atau tidak ditemukan di server. Hubungi Admin/Desainer.',
                'icon'  => 'warning',
            ]);
        }

        $namaAsli = basename($pathRelatif);
        $mfinal->catatPengunduhan($idKlien, (int) $id, $namaAsli);

        return response()->download(public_path($pathRelatif), $namaAsli);
    }

    /**
     * S4-5: Simpan rating (1-5 bintang) dan ulasan klien untuk desainer.
     */
    public function simpanRating(Request $request, $id)
    {
        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'ulasan' => 'nullable|string|max:500',
        ], [
            'rating.required' => 'Silakan pilih minimal 1 bintang pada Rating Kepuasan Kinerja Desainer.',
            'rating.min'      => 'Rating minimal 1 bintang.',
            'rating.max'      => 'Rating maksimal 5 bintang.',
            'ulasan.max'      => 'Ulasan maksimal 500 karakter.',
        ]);

        $idKlien = $this->idKlienLogin();
        $mfinal = new MklienHasilFinal();

        $pesanan = $mfinal->cariMilikKlien($idKlien, (int) $id);
        if (!$pesanan) {
            return redirect()->route('klien.pesanan.final')->with('status', [
                'judul' => 'Akses Ditolak',
                'pesan' => 'Pesanan tidak ditemukan atau bukan milik akun Anda.',
                'icon'  => 'warning',
            ]);
        }

        $cek = $mfinal->cekKelayakanRating($pesanan);
        if (!$cek['boleh']) {
            return redirect()->route('klien.pesanan.final', (int) $id)->with('status', [
                'judul' => 'Rating Tidak Dapat Diproses',
                'pesan' => $cek['pesan'],
                'icon'  => 'warning',
            ]);
        }

        $noPesanan = $mfinal->simpanRating(
            $idKlien,
            (int) $id,
            (int) $validated['rating'],
            $validated['ulasan'] ?? null
        );

        return redirect()->route('klien.pesanan.final', (int) $id)
            ->with('rating_tersimpan', true)
            ->with('status', [
                'judul' => 'Rating Tersimpan',
                'pesan' => "Terima kasih! Rating {$validated['rating']}/5 bintang untuk pesanan {$noPesanan} berhasil disimpan.",
                'icon'  => 'success',
            ]);
    }
}
