<?php

namespace App\Http\Controllers;

use App\Models\Mpembayaran;
use App\Models\Mpesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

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

    /**
     * Format payment_type Midtrans agar mudah dibaca pada tabel pembayaran.
     */
    private function formatMetodeMidtrans(?string $paymentType): string
    {
        if (!$paymentType || trim($paymentType) === '') {
            return 'Midtrans Snap';
        }

        $peta = [
            'bank_transfer' => 'Midtrans (Transfer Bank)',
            'echannel'      => 'Midtrans (Mandiri Bill)',
            'permata'       => 'Midtrans (Permata VA)',
            'gopay'         => 'Midtrans (GoPay)',
            'shopeepay'     => 'Midtrans (ShopeePay)',
            'qris'          => 'Midtrans (QRIS)',
            'credit_card'   => 'Midtrans (Kartu Kredit)',
            'cstore'        => 'Midtrans (Minimarket)',
        ];

        $kunci = strtolower(trim($paymentType));
        return $peta[$kunci] ?? ('Midtrans (' . ucwords(str_replace('_', ' ', $kunci)) . ')');
    }

    /**
     * Handler redirect balik (callbacks.finish) setelah pembayaran Midtrans Snap selesai.
     * Memverifikasi status asli langsung ke Midtrans v2 Status API lalu sinkron ke MySQL via Query Builder.
     */
    public function pembayaranSelesai(Request $request)
    {
        $orderId = trim((string) $request->query('order_id', ''));
        $statusQuery = strtolower(trim((string) $request->query('transaction_status', '')));

        if ($orderId === '') {
            return redirect()->route('klien.pesanan.buat')->with('status', [
                'judul' => 'Nomor Pesanan Tidak Ditemukan',
                'pesan' => 'Parameter order_id tidak ditemukan pada tautan pengembalian pembayaran.',
                'icon'  => 'warning',
            ]);
        }

        $mpesanan = new Mpesanan();
        $pesanan  = $mpesanan->cariPesananByNo($orderId);

        if (!$pesanan) {
            return redirect()->route('klien.pesanan.buat')->with('status', [
                'judul' => 'Pesanan Tidak Ditemukan',
                'pesan' => "Data pesanan {$orderId} tidak ditemukan di database.",
                'icon'  => 'error',
            ]);
        }

        $serverKey    = trim((string) config('services.midtrans.server_key'), " \t\n\r\0\x0B\"'");
        $isProduction = filter_var(config('services.midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN);
        $isSandbox    = !$isProduction || str_starts_with($serverKey, 'SB-');

        $transactionStatus = ($pesanan->status_bayar === 'Lunas') ? 'settlement' : ($statusQuery ?: 'pending');
        $fraudStatus       = '';
        $paymentType       = null;

        if ($serverKey !== '' && !str_contains($serverKey, '*')) {
            $statusUrl = $isSandbox
                ? 'https://api.sandbox.midtrans.com/v2/' . urlencode($orderId) . '/status'
                : 'https://api.midtrans.com/v2/' . urlencode($orderId) . '/status';

            try {
                $response = Http::withBasicAuth($serverKey, '')
                    ->withoutVerifying()
                    ->acceptJson()
                    ->timeout(15)
                    ->get($statusUrl);

                if ($response->successful()) {
                    $body = $response->json() ?? [];
                    if (!empty($body['transaction_status'])) {
                        $transactionStatus = strtolower((string) $body['transaction_status']);
                    }
                    $fraudStatus = strtolower((string) ($body['fraud_status'] ?? ''));
                    $paymentType = isset($body['payment_type']) ? (string) $body['payment_type'] : null;
                } else {
                    Log::warning('Verifikasi status Midtrans pada pembayaranSelesai gagal', [
                        'order_id'    => $orderId,
                        'http_status' => $response->status(),
                        'body'        => mb_substr((string) $response->body(), 0, 300),
                    ]);
                }
            } catch (\Throwable $e) {
                Log::error('Koneksi Midtrans gagal pada pembayaranSelesai', [
                    'order_id' => $orderId,
                    'error'    => $e->getMessage(),
                ]);
            }
        }

        $isLunas = ($pesanan->status_bayar === 'Lunas')
            || $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'));

        if ($isLunas) {
            $mpesanan->tandaiPembayaranLunas((int) $pesanan->id, $this->formatMetodeMidtrans($paymentType));
            $pesananTerbaru = $mpesanan->cariPesananByNo($orderId) ?? $pesanan;

            return redirect()->route('klien.pesanan.buat')
                ->with('pesanan_sukses', [
                    'no_pesanan' => $pesananTerbaru->no_pesanan,
                    'desainer'   => $pesananTerbaru->nama_desainer ?: 'Antrean Penugasan Admin',
                    'status'     => $pesananTerbaru->status_pengerjaan,
                ])
                ->with('status', [
                    'judul' => 'Pembayaran Berhasil',
                    'pesan' => "Pembayaran untuk pesanan {$pesananTerbaru->no_pesanan} telah terverifikasi Lunas.",
                    'icon'  => 'success',
                ]);
        }

        if (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
            $mpembayaran = new Mpembayaran();
            $mpembayaran->perbaruiStatusVerifikasi((int) $pesanan->id, 'Ditolak', $this->formatMetodeMidtrans($paymentType));

            return redirect()->route('klien.pesanan.buat')->with('status', [
                'judul' => 'Pembayaran Tidak Selesai',
                'pesan' => "Transaksi pesanan {$pesanan->no_pesanan} berstatus " . strtoupper($transactionStatus) . '. Silakan buat pesanan ulang.',
                'icon'  => 'error',
            ]);
        }

        // Status masih pending -> arahkan ke Lacak Pesanan (jika login klien) atau Buat Pesanan dengan tombol Cek Status
        $dataPending = [
            'no_pesanan' => $pesanan->no_pesanan,
            'desainer'   => $pesanan->nama_desainer ?: 'Antrean Penugasan Admin',
            'status'     => $pesanan->status_pengerjaan,
        ];

        $isKlienLogin = Auth::check() && strtolower(trim((string) (Auth::user()->level ?? ''))) === 'klien';
        $tujuanRoute  = $isKlienLogin ? 'klien.pesanan.lacak' : 'klien.pesanan.buat';

        return redirect()->route($tujuanRoute)
            ->with('midtrans_pending', $dataPending)
            ->with('status', [
                'judul' => 'Menunggu Pembayaran',
                'pesan' => "Pembayaran untuk pesanan {$pesanan->no_pesanan} masih berstatus PENDING. Selesaikan pembayaran lalu klik Cek Status Pembayaran.",
                'icon'  => 'warning',
            ]);
    }
}
