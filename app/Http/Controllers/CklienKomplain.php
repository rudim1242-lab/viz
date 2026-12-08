<?php

namespace App\Http\Controllers;

use App\Models\MklienKomplain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

/**
 * Controller Modul #10: Mengajukan Komplain (Role Klien)
 * - S4-7-a : Mengajukan Komplain Pesanan + Unggah Bukti File Pendukung
 * - S4-7-c : Memantau Daftar, Pencarian, Filter Status, & Detail Tanggapan Komplain
 */
class CklienKomplain extends Controller
{
    private function idKlienLogin(): int
    {
        return (int) Auth::id();
    }

    /**
     * Halaman utama KOMPLAIN SAYA sesuai Wireframe #10.
     */
    public function index(Request $request)
    {
        $judul   = 'Komplain Saya — Viz3D Studio';
        $idKlien = $this->idKlienLogin();
        $mkomp   = new MklienKomplain();

        $cari   = $request->filled('cari') ? (string) $request->query('cari') : null;
        $status = $request->filled('status') ? (string) $request->query('status') : null;

        $daftarKomplain  = $mkomp->ambilDaftarKomplainKlien($idKlien, $cari, $status);
        $pesananTersedia = $mkomp->ambilPesananLayakKomplain($idKlien);
        $pesananPraPilih = $request->filled('pesanan_id') ? (int) $request->query('pesanan_id') : null;

        return view('klien.komplain', compact(
            'judul',
            'daftarKomplain',
            'pesananTersedia',
            'pesananPraPilih'
        ));
    }

    /**
     * S4-7-a: Simpan pengajuan komplain baru ke MySQL (validasi inline di Controller).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_pesanan'        => 'required|integer',
            'kategori_komplain' => 'nullable|in:Ketidaksesuaian Hasil,Keterlambatan Pengerjaan,Kualitas File/Render,Komunikasi Desainer,Lainnya',
            'deskripsi'         => 'required|string|min:10|max:2000',
            'bukti_lampiran'    => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf,zip|max:10240',
        ], [
            'id_pesanan.required'  => 'Silakan pilih pesanan yang ingin dikomplain.',
            'deskripsi.required'   => 'Detail masalah wajib diisi.',
            'deskripsi.min'        => 'Detail masalah minimal 10 karakter agar Admin mudah meninjau.',
            'deskripsi.max'        => 'Detail masalah maksimal 2000 karakter.',
            'bukti_lampiran.mimes' => 'Bukti file pendukung harus berformat JPG, PNG, WEBP, PDF, atau ZIP.',
            'bukti_lampiran.max'   => 'Ukuran bukti file pendukung maksimal 10 MB.',
        ]);

        $idKlien = $this->idKlienLogin();
        $mkomp   = new MklienKomplain();

        // 1. Verifikasi ketat kepemilikan pesanan milik klien login
        $pesanan = $mkomp->cariPesananMilikKlien($idKlien, (int) $validated['id_pesanan']);
        if (!$pesanan) {
            return back()
                ->withErrors(['id_pesanan' => 'Pesanan tidak ditemukan atau bukan milik akun Anda.'])
                ->withInput();
        }

        if ($pesanan->status_bayar !== 'Lunas') {
            return back()
                ->withErrors(['id_pesanan' => 'Komplain hanya dapat diajukan untuk pesanan yang sudah lunas.'])
                ->withInput();
        }

        // 2. Cegah komplain ganda aktif pada pesanan yang sama
        $komplainAktif = $mkomp->cekKomplainAktifPesanan((int) $pesanan->id);
        if ($komplainAktif) {
            return redirect()->route('klien.komplain')->with('status', [
                'judul' => 'Komplain Masih Aktif',
                'pesan' => "Pesanan {$pesanan->no_pesanan} sudah memiliki tiket komplain aktif ({$komplainAktif->no_tiket} — {$komplainAktif->status_komplain}).",
                'icon'  => 'warning',
            ]);
        }

        // 3. Simpan file bukti lampiran ke public/uploads/komplain/ bila diunggah
        $pathBukti = null;
        if ($request->hasFile('bukti_lampiran')) {
            $file = $request->file('bukti_lampiran');
            $ekstensi = strtolower($file->getClientOriginalExtension());
            $namaFile = 'bukti_' . date('YmdHis') . '_' . uniqid() . '.' . $ekstensi;
            $folderTujuan = public_path('uploads/komplain');

            if (!File::isDirectory($folderTujuan)) {
                File::makeDirectory($folderTujuan, 0755, true);
            }

            $file->move($folderTujuan, $namaFile);
            $pathBukti = 'uploads/komplain/' . $namaFile;
        }

        // 4. Simpan komplain & catat log riwayat_status_pesanan via Query Builder
        $kategori = $validated['kategori_komplain'] ?? 'Ketidaksesuaian Hasil';
        $hasil = $mkomp->simpanKomplain([
            'id_pesanan'        => (int) $pesanan->id,
            'id_klien'          => $idKlien,
            'id_desainer'       => $pesanan->id_desainer,
            'kategori_komplain' => $kategori,
            'deskripsi'         => trim($validated['deskripsi']),
            'bukti_lampiran'    => $pathBukti,
            'status_pengerjaan' => $pesanan->status_pengerjaan,
        ]);

        return redirect()->route('klien.komplain')
            ->with('komplain_sukses', [
                'no_tiket'   => $hasil['no_tiket'],
                'no_pesanan' => $pesanan->no_pesanan,
            ])
            ->with('status', [
                'judul' => 'Komplain Dikirim',
                'pesan' => "Komplain berhasil dikirim dengan {$hasil['no_tiket']}, notifikasi diteruskan ke Admin.",
                'icon'  => 'success',
            ]);
    }

    /**
     * Endpoint JSON detail 1 komplain milik klien login untuk modal Detail Komplain.
     */
    public function detail($id)
    {
        $idKlien = $this->idKlienLogin();
        $mkomp   = new MklienKomplain();
        $detail  = $mkomp->ambilDetailKomplain($idKlien, (int) $id);

        if (!$detail) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Data komplain tidak ditemukan atau bukan milik akun Anda.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $detail,
        ]);
    }

    /**
     * Unduh file bukti lampiran komplain secara aman milik klien login.
     */
    public function downloadBukti($id)
    {
        $idKlien  = $this->idKlienLogin();
        $mkomp    = new MklienKomplain();
        $komplain = $mkomp->cariMilikKlien($idKlien, (int) $id);

        if (!$komplain || empty($komplain->bukti_lampiran) || !File::exists(public_path($komplain->bukti_lampiran))) {
            return redirect()->route('klien.komplain')->with('status', [
                'judul' => 'File Tidak Ditemukan',
                'pesan' => 'Bukti lampiran komplain tidak tersedia di server.',
                'icon'  => 'warning',
            ]);
        }

        return response()->download(public_path($komplain->bukti_lampiran), basename($komplain->bukti_lampiran));
    }
}
