<?php

namespace App\Http\Controllers;

use App\Models\MklienLacak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Controller Modul #9 — Melacak Progres Pesanan (Role Klien)
 * - S4-3-b : Melacak Progres Pesanan Real-Time, Stepper, & Kronologi Riwayat Status
 */
class CklienLacak extends Controller
{
    private function idKlienLogin(): int
    {
        return (int) Auth::id();
    }

    /**
     * Halaman utama daftar & pelacakan progres pesanan milik klien yang sedang login.
     */
    public function index(Request $request)
    {
        $judul = 'Lacak Progres Pesanan — Viz3D';
        $idKlien = $this->idKlienLogin();
        $mlacak = new MklienLacak();

        $daftarPesananLacak = $mlacak->ambilDaftarPesananKlien(
            $idKlien,
            $request->query('cari'),
            $request->query('status')
        );

        $pesananAwal = null;
        if ($request->filled('no')) {
            $pesananAwal = $mlacak->ambilDetailByNo($idKlien, (string) $request->query('no'));
        }
        if (!$pesananAwal && !empty($daftarPesananLacak)) {
            $pesananAwal = $daftarPesananLacak[0];
        }

        return view('klien.lacak-pesanan', compact('judul', 'daftarPesananLacak', 'pesananAwal'));
    }

    /**
     * Endpoint JSON pencarian nomor pesanan milik klien login.
     */
    public function cari(Request $request)
    {
        $validated = $request->validate([
            'no_pesanan' => 'required|string|max:40',
        ], [
            'no_pesanan.required' => 'Nomor pesanan wajib diisi sebelum mencari.',
        ]);

        $idKlien = $this->idKlienLogin();
        $mlacak = new MklienLacak();
        $pesanan = $mlacak->ambilDetailByNo($idKlien, $validated['no_pesanan']);

        if (!$pesanan) {
            return response()->json([
                'ditemukan' => false,
                'pesan'     => 'Nomor pesanan "' . trim($validated['no_pesanan']) . '" tidak ditemukan atau bukan milik akun Anda. Silakan periksa kembali nomor pesanan.',
            ], 404);
        }

        return response()->json([
            'ditemukan' => true,
            'data'      => $pesanan,
        ]);
    }

    /**
     * Endpoint JSON detail pelacakan & kronologi riwayat status terbaru untuk 1 pesanan milik klien.
     */
    public function detail($id)
    {
        $idKlien = $this->idKlienLogin();
        $mlacak = new MklienLacak();
        $pesanan = $mlacak->ambilDetailById($idKlien, (int) $id);

        if (!$pesanan) {
            return response()->json([
                'ditemukan' => false,
                'pesan'     => 'Data pesanan tidak ditemukan atau bukan milik akun Anda.',
            ], 404);
        }

        return response()->json([
            'ditemukan' => true,
            'data'      => $pesanan,
        ]);
    }
}
