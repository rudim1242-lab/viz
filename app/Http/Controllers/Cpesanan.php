<?php

namespace App\Http\Controllers;

use App\Models\Mpesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

/**
 * Controller Modul #4: Memesan dan Membayar Layanan (Klien)
 * - S4-2-b : Membuat Pesanan (Wizard Langkah 1 - 4)
 * - S4-8-a : Memilih Desainer (Otomatis / Pilih Sendiri)
 * - S4-2-d : Melakukan Pembayaran Lokal ke MySQL & Popup Pembayaran Berhasil ([No. Pesanan])
 * (Integrasi Midtrans Snap API dinonaktifkan sementara agar berjalan lokal langsung ke MySQL)
 */
class Cpesanan extends Controller
{
    /**
     * Hasilkan nomor pesanan otomatis berurutan (ORD-YYMM0001).
     */
    private function no_pesanan(): string
    {
        $mpesanan = new Mpesanan();
        return $mpesanan->buatNoPesanan();
    }

    /**
     * Tentukan kuota revisi bawaan berdasarkan nama/tingkatan paket layanan.
     */
    private function hitungKuotaRevisi(string $paket): int
    {
        $p = strtolower($paket);
        if (str_contains($p, 'premium')) {
            return 5;
        }
        if (str_contains($p, 'standard') || str_contains($p, 'standar')) {
            return 3;
        }
        return 1;
    }

    /**
     * Tentukan label paket (Basic / Standard / Premium) dari nama layanan DB.
     */
    private function deteksiPaket(string $namaLayanan): string
    {
        $n = strtolower($namaLayanan);
        if (str_contains($n, 'premium')) {
            return 'Premium';
        }
        if (str_contains($n, 'standard') || str_contains($n, 'standar')) {
            return 'Standard';
        }
        return 'Basic';
    }

    public function index(Request $request)
    {
        return $this->create($request);
    }

    /**
     * Tampilkan halaman Buat Pesanan (Wizard 5 Langkah) dengan data asli dari DB.
     */
    public function create(Request $request)
    {
        $mpesanan = new Mpesanan();

        $judul = 'Buat Pesanan — Viz3D Studio';
        $layanan = $mpesanan->ambilLayananAktif();
        $desainer = $mpesanan->ambilDesainerTersedia();

        $kategoriAwal = in_array($request->query('kategori'), ['Desain Grafis', '3D Modelling'], true)
            ? $request->query('kategori')
            : 'Desain Grafis';

        return view('klien.buat-pesanan', compact('judul', 'layanan', 'desainer', 'kategoriAwal'));
    }

    /**
     * Proses simpan pesanan, pembayaran lokal terverifikasi, dan riwayat status awal langsung ke MySQL.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_layanan'      => 'required|integer',
            'kategori'        => 'required|in:Desain Grafis,3D Modelling',
            'jenis_pekerjaan' => 'required|string|max:120',
            'nama_proyek'     => 'required|string|max:150',
            'deskripsi'       => 'required|string|max:2000',
            'tenggat'         => 'required|date|after:today',
            'format_hasil'    => 'required|string|max:120',
            'mode_desainer'   => 'required|in:Otomatis,Pilih Sendiri',
            'id_desainer'     => 'nullable|integer',
            'file_referensi'  => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'link_referensi'  => 'nullable|url|max:500',
            'metode_bayar'    => 'required|in:Transfer Bank,E-Wallet,QRIS',
            'penyedia_bayar'  => 'required|string|max:120',
        ], [
            'id_layanan.required'      => 'Silakan pilih paket layanan yang tersedia.',
            'jenis_pekerjaan.required' => 'Jenis pekerjaan wajib dipilih.',
            'nama_proyek.required'     => 'Nama proyek wajib diisi.',
            'deskripsi.required'       => 'Deskripsi brief proyek wajib diisi.',
            'tenggat.required'         => 'Tenggat yang diinginkan wajib dipilih.',
            'tenggat.after'            => 'Tenggat pengerjaan minimal H+1 dari hari ini.',
            'file_referensi.mimes'     => 'File referensi harus berformat JPG, PNG, atau PDF.',
            'file_referensi.max'       => 'Ukuran file referensi maksimal 10 MB.',
            'link_referensi.url'       => 'Link referensi harus berupa URL yang valid (http:// atau https://).',
            'metode_bayar.required'    => 'Metode pembayaran wajib dipilih.',
            'penyedia_bayar.required'  => 'Penyedia pembayaran wajib dipilih.',
        ]);

        $mpesanan = new Mpesanan();

        // 1. Validasi keberadaan layanan aktif di tabel katalog_layanan
        $layananDb = $mpesanan->cariLayananById((int) $validated['id_layanan']);
        if (!$layananDb) {
            return back()
                ->withErrors(['id_layanan' => 'Paket layanan yang dipilih tidak ditemukan atau sedang nonaktif.'])
                ->withInput();
        }

        // 2. Ambil ID klien login, atau fallback ke user klien pertama di tabel users
        $idKlien = Auth::id() ?? $mpesanan->ambilIdKlienFallback();
        if (!$idKlien) {
            return back()
                ->withErrors(['id_layanan' => 'Akun klien belum tersedia di tabel users. Silakan daftar akun terlebih dahulu.'])
                ->withInput();
        }

        // 3. Simpan file_referensi ke public/uploads/referensi/ bila diunggah
        $pathFileReferensi = null;
        if ($request->hasFile('file_referensi')) {
            $file = $request->file('file_referensi');
            $ekstensi = strtolower($file->getClientOriginalExtension());
            $namaFile = 'ref_' . date('YmdHis') . '_' . uniqid() . '.' . $ekstensi;
            $folderTujuan = public_path('uploads/referensi');

            if (!File::isDirectory($folderTujuan)) {
                File::makeDirectory($folderTujuan, 0755, true);
            }

            $file->move($folderTujuan, $namaFile);
            $pathFileReferensi = 'uploads/referensi/' . $namaFile;
        }

        // 4. Penugasan desainer otomatis / validasi pilihan klien (S2-1-c & S4-8-a)
        $idDesainerPilihan = $validated['mode_desainer'] === 'Pilih Sendiri' && !empty($validated['id_desainer'])
            ? (int) $validated['id_desainer']
            : null;

        $penugasan = $mpesanan->tetapkanDesainer(
            $layananDb->kategori,
            $validated['mode_desainer'],
            $idDesainerPilihan
        );

        // 5. Generate nomor pesanan otomatis & simpan transaksi lokal lengkap ke MySQL
        $noPesanan = $this->no_pesanan();
        $paketLabel = $this->deteksiPaket($layananDb->nama_layanan);
        $kuotaRevisi = $this->hitungKuotaRevisi($layananDb->nama_layanan);
        $totalHarga = (int) $layananDb->harga;

        $ketRiwayat = $penugasan['id_desainer'] !== null
            ? 'Pembayaran lunas (' . $validated['metode_bayar'] . ' - ' . $validated['penyedia_bayar'] . '). Pesanan ditugaskan kepada ' . $penugasan['nama_desainer'] . '.'
            : 'Pembayaran lunas (' . $validated['metode_bayar'] . ' - ' . $validated['penyedia_bayar'] . '). Pesanan masuk antrean penugasan Admin.';

        $mpesanan->simpanPesananLengkap(
            [
                'no_pesanan'        => $noPesanan,
                'id_klien'          => $idKlien,
                'id_layanan'        => $layananDb->id,
                'id_desainer'       => $penugasan['id_desainer'],
                'jenis_pekerjaan'   => $validated['jenis_pekerjaan'],
                'paket_layanan'     => $paketLabel,
                'nama_proyek'       => $validated['nama_proyek'],
                'deskripsi'         => $validated['deskripsi'],
                'deadline'          => $validated['tenggat'],
                'format_hasil'      => $validated['format_hasil'],
                'mode_desainer'     => $validated['mode_desainer'],
                'file_referensi'    => $pathFileReferensi,
                'link_referensi'    => $validated['link_referensi'] ?? null,
                'total_harga'       => $totalHarga,
                'kuota_revisi'      => $kuotaRevisi,
                'status_bayar'      => 'Lunas',
                'status_pengerjaan' => $penugasan['status_pengerjaan'],
            ],
            [
                'metode_pembayaran'   => $validated['metode_bayar'],
                'penyedia_pembayaran' => $validated['penyedia_bayar'],
                'jumlah_bayar'        => $totalHarga,
                'status_verifikasi'   => 'Terverifikasi',
                'waktu_bayar'         => now(),
            ],
            $ketRiwayat
        );

        return redirect()->route('klien.pesanan.buat')->with('pesanan_sukses', [
            'no_pesanan' => $noPesanan,
            'desainer'   => $penugasan['nama_desainer'] ?? 'Antrean Penugasan Admin',
            'status'     => $penugasan['status_pengerjaan'],
        ]);
    }

    /**
     * Cek status pembayaran langsung dari database lokal (tanpa memanggil Midtrans API eksternal).
     */
    public function cekStatusPembayaran(Request $request)
    {
        $validated = $request->validate([
            'no_pesanan' => 'required|string|max:40',
        ]);

        $mpesanan = new Mpesanan();
        $pesanan = $mpesanan->cariPesananByNo(trim($validated['no_pesanan']));

        if (!$pesanan) {
            return response()->json([
                'lunas' => false,
                'pesan' => 'Data pesanan tidak ditemukan di database.',
            ], 404);
        }

        $lunas = ($pesanan->status_bayar === 'Lunas');

        return response()->json([
            'lunas'              => $lunas,
            'transaction_status' => $lunas ? 'settlement' : 'pending',
            'no_pesanan'         => $pesanan->no_pesanan,
            'desainer'           => $pesanan->nama_desainer ?: 'Antrean Penugasan Admin',
            'status'             => $pesanan->status_pengerjaan,
            'pesan'              => $lunas ? 'Pembayaran sudah terverifikasi lunas.' : 'Pembayaran belum lunas.',
        ]);
    }
}
