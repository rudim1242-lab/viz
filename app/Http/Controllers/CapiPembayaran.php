<?php

namespace App\Http\Controllers;

use App\Models\Mpembayaran;
use App\Models\Mpesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

/**
 * Controller REST API Modul #4 — Integrasi Pembayaran Midtrans Snap API (Mode Sandbox)
 * Mengikuti standar arsitektur REST API dosen:
 * - Versioning: /api/v1/pembayaran/...
 * - Validasi: Validator::make() -> 422 Unprocessable Entity
 * - Response Wrapper: status, message, data (JSON_PRETTY_PRINT)
 * - Database: 100% Query Builder (DB::table) melalui Mpesanan & Mpembayaran (tanpa Eloquent)
 */
class CapiPembayaran extends Controller
{
    /**
     * Helper Response Wrapper JSON konsisten (JSON_PRETTY_PRINT).
     */
    private function jsonResponse(string $status, string $message, mixed $data = null, int $httpCode = 200, ?array $extra = null): JsonResponse
    {
        $payload = [
            'status'  => $status,
            'message' => $message,
        ];

        if ($data !== null) {
            $payload['data'] = $data;
        }

        if ($extra !== null) {
            $payload = array_merge($payload, $extra);
        }

        return response()->json($payload, $httpCode, [], JSON_PRETTY_PRINT);
    }

    /**
     * Ambil Midtrans Server Key yang sudah dibersihkan dari spasi maupun tanda kutip.
     */
    private function ambilServerKey(): string
    {
        return trim((string) config('services.midtrans.server_key'), " \t\n\r\0\x0B\"'");
    }


    private function isSandbox(string $serverKey): bool
    {
        if (str_contains($serverKey, '*')) {
            Log::error('Midtrans API gagal: MIDTRANS_SERVER_KEY mengandung karakter sensor (*).');
            return $this->jsonResponse(
                'error',
                'MIDTRANS_SERVER_KEY di file .env masih mengandung karakter sensor (*). Salin Server Key penuh (tanpa sensor) dari Midtrans Dashboard -> Settings -> Access Keys.',
                null,
                422
            );
        }

        $isProduction = filter_var(config('services.midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN);
        return !$isProduction || str_starts_with($serverKey, 'SB-');
    }

    /**
     * Validasi ketersediaan & format MIDTRANS_SERVER_KEY sesuai mode Sandbox/Production.
     */
    private function validasiServerKey(string $serverKey): ?JsonResponse
    {
        if ($serverKey === '') {
            Log::error('Midtrans API gagal: MIDTRANS_SERVER_KEY kosong pada konfigurasi .env.');
            return $this->jsonResponse(
                'error',
                'Konfigurasi MIDTRANS_SERVER_KEY di file .env masih kosong. Isi dengan Server Key Sandbox (diawali SB-Mid-server-) lalu jalankan php artisan config:clear.',
                null,
                500
            );
        }

        if (str_contains($serverKey, '*')) {
            Log::error('Midtrans API gagal: MIDTRANS_SERVER_KEY mengandung karakter sensor (*).');
            return $this->jsonResponse(
                'error',
                'MIDTRANS_SERVER_KEY di file .env masih mengandung karakter sensor (*). Salin Server Key penuh (tanpa sensor) dari Midtrans Dashboard -> Settings -> Access Keys.',
                null,
                422
            );
        }

        $isProduction = filter_var(config('services.midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN);
        if (!$isProduction && !str_starts_with($serverKey, 'SB-Mid-server-')) {
            Log::error('Midtrans API gagal: format MIDTRANS_SERVER_KEY tidak sesuai mode Sandbox.', [
                'prefix' => substr($serverKey, 0, 14),
            ]);

            return $this->jsonResponse(
                'error',
                'Format MIDTRANS_SERVER_KEY di file .env tidak valid untuk mode Sandbox. Server Key Sandbox Midtrans wajib diawali "SB-Mid-server-" (bukan Client Key atau key Production).',
                null,
                422
            );
        }

        return null;
    }

    /**
     * Susun pesan error asli dari respons gagal Midtrans (status_message / error_messages / body mentah).
     */
    private function ekstrakPesanErrorMidtrans(\Illuminate\Http\Client\Response $response): array
    {
        $httpCode      = $response->status();
        $rawBody       = trim((string) $response->body());
        $statusMessage = $response->json('status_message');
        $errorMessages = $response->json('error_messages');
        $jsonError     = $response->json('error');
        $jsonMessage   = $response->json('message');

        $bagianPesan = [];

        if (is_string($statusMessage) && trim($statusMessage) !== '') {
            $bagianPesan[] = trim($statusMessage);
        }

        if (is_array($errorMessages) && !empty($errorMessages)) {
            $teksErrors = implode('; ', array_filter(array_map('strval', $errorMessages)));
            if ($teksErrors !== '' && !in_array($teksErrors, $bagianPesan, true)) {
                $bagianPesan[] = $teksErrors;
            }
        } elseif (is_string($errorMessages) && trim($errorMessages) !== '') {
            $bagianPesan[] = trim($errorMessages);
        }

        if (empty($bagianPesan) && is_string($jsonMessage) && trim($jsonMessage) !== '') {
            $bagianPesan[] = trim($jsonMessage);
        }

        if (empty($bagianPesan) && is_string($jsonError) && trim($jsonError) !== '') {
            $bagianPesan[] = trim($jsonError);
        }

        if (empty($bagianPesan) && $rawBody !== '') {
            $teksBersih = trim(strip_tags($rawBody));
            if ($teksBersih !== '') {
                $bagianPesan[] = mb_substr($teksBersih, 0, 300);
            }
        }

        $pesanFinal = !empty($bagianPesan)
            ? implode(' — ', $bagianPesan)
            : ($httpCode === 401
                ? 'Midtrans mengembalikan HTTP 401 Unauthorized (respons kosong). Pastikan MIDTRANS_SERVER_KEY Sandbox pada .env aktif dan restart server lokal.'
                : 'Midtrans mengembalikan error HTTP ' . $httpCode . ' tanpa isi pesan.');

        return [
            'message'        => $pesanFinal,
            'http_code'      => $httpCode,
            'status_message' => $statusMessage,
            'error_messages' => $errorMessages,
            'raw_body'       => $rawBody !== '' ? mb_substr($rawBody, 0, 500) : null,
        ];
    }

    /**
     * Tentukan kuota revisi bawaan berdasarkan nama paket layanan.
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

    /**
     * Format payment_type Midtrans agar mudah dibaca di tabel pembayaran.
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
     * POST /api/v1/pembayaran/snap
     * Buat pesanan baru (Menunggu Pembayaran), simpan pembayaran Pending, lalu minta Snap Token ke Midtrans Sandbox.
     */
    public function buatSnap(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'id_layanan'      => 'required|integer',
            'kategori'        => 'required|in:Desain Grafis,3D Modelling',
            'jenis_pekerjaan' => 'required|string|max:120',
            'nama_proyek'     => 'required|string|max:150',
            'deskripsi'       => 'required|string|max:2000',
            'tenggat'         => 'required|date|after:today',
            'format_hasil'    => 'required|string|max:120',
            'mode_desainer'   => 'required|in:Otomatis,Pilih Sendiri',
            'id_desainer'     => 'nullable|integer',
            'id_klien'        => 'nullable|integer',
            'file_referensi'  => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'link_referensi'  => 'nullable|url|max:500',
            'metode_bayar'    => 'nullable|in:Transfer Bank,E-Wallet,QRIS',
            'penyedia_bayar'  => 'nullable|string|max:120',
        ], [
            'id_layanan.required'      => 'Silakan pilih paket layanan yang tersedia.',
            'kategori.required'        => 'Kategori layanan wajib dipilih.',
            'jenis_pekerjaan.required' => 'Jenis pekerjaan wajib dipilih.',
            'nama_proyek.required'     => 'Nama proyek wajib diisi.',
            'deskripsi.required'       => 'Deskripsi brief proyek wajib diisi.',
            'tenggat.required'         => 'Tenggat yang diinginkan wajib dipilih.',
            'tenggat.after'            => 'Tenggat pengerjaan minimal H+1 dari hari ini.',
            'format_hasil.required'    => 'Format hasil akhir wajib dipilih.',
            'mode_desainer.required'   => 'Mode pemilihan desainer wajib dipilih.',
            'file_referensi.mimes'     => 'File referensi harus berformat JPG, PNG, atau PDF.',
            'file_referensi.max'       => 'Ukuran file referensi maksimal 10 MB.',
            'link_referensi.url'       => 'Link referensi harus berupa URL yang valid (http:// atau https://).',
        ]);

        if ($validator->fails()) {
            return $this->jsonResponse(
                'error',
                'Validasi gagal',
                null,
                422,
                ['errors' => $validator->errors()]
            );
        }

        $validated = $validator->validated();
        $mpesanan = new Mpesanan();

        // 1. Validasi layanan aktif di katalog_layanan
        $layananDb = $mpesanan->cariLayananById((int) $validated['id_layanan']);
        if (!$layananDb) {
            return $this->jsonResponse(
                'error',
                'Paket layanan tidak ditemukan atau sedang nonaktif.',
                null,
                404
            );
        }

        // 2. Cek konfigurasi & format Server Key Midtrans
        $serverKey = $this->ambilServerKey();
        if ($errKey = $this->validasiServerKey($serverKey)) {
            return $errKey;
        }

        // 3. Tentukan ID klien (dari parameter valid, sesi login, atau fallback klien)
        $idKlien = null;
        if (!empty($validated['id_klien'])) {
            $idKlien = $mpesanan->cariKlienValidById((int) $validated['id_klien']);
        }
        if ($idKlien === null && Auth::id()) {
            $idKlien = (int) Auth::id();
        }
        if ($idKlien === null) {
            $idKlien = $mpesanan->ambilIdKlienFallback();
        }
        if (!$idKlien) {
            return $this->jsonResponse(
                'error',
                'Akun klien belum tersedia di tabel users.',
                null,
                422
            );
        }

        // 4. Simpan file_referensi bila diunggah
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

        // 5. Penugasan desainer otomatis / pilihan klien
        $idDesainerPilihan = $validated['mode_desainer'] === 'Pilih Sendiri' && !empty($validated['id_desainer'])
            ? (int) $validated['id_desainer']
            : null;

        $penugasan = $mpesanan->tetapkanDesainer(
            $layananDb->kategori,
            $validated['mode_desainer'],
            $idDesainerPilihan
        );

        // 6. Generate nomor pesanan & simpan transaksi awal (Menunggu Pembayaran / Pending)
        $noPesanan   = $mpesanan->buatNoPesanan();
        $paketLabel  = $this->deteksiPaket($layananDb->nama_layanan);
        $kuotaRevisi = $this->hitungKuotaRevisi($layananDb->nama_layanan);
        $totalHarga  = (int) $layananDb->harga;
        $metodeBayar = $validated['metode_bayar'] ?? 'Transfer Bank';
        $penyedia    = $validated['penyedia_bayar'] ?? 'Midtrans Snap Sandbox';

        $ketRiwayat = $penugasan['id_desainer'] !== null
            ? 'Pesanan dibuat (Menunggu Pembayaran Midtrans). Calon desainer: ' . $penugasan['nama_desainer'] . '.'
            : 'Pesanan dibuat (Menunggu Pembayaran Midtrans). Masuk antrean penugasan Admin.';

        $idPesanan = $mpesanan->simpanPesananLengkap(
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
                'status_bayar'      => 'Menunggu Pembayaran',
                'status_pengerjaan' => $penugasan['status_pengerjaan'],
            ],
            [
                'metode_pembayaran'   => $metodeBayar,
                'penyedia_pembayaran' => $penyedia,
                'jumlah_bayar'        => $totalHarga,
                'status_verifikasi'   => 'Pending',
                'waktu_bayar'         => null,
            ],
            $ketRiwayat
        );

        // 7. Siapkan payload & panggil Midtrans Snap API (Sandbox / Production)
        $klienData = $mpesanan->ambilDataKlienById($idKlien);
        $snapUrl = $this->isSandbox($serverKey)
            ? 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            : 'https://app.midtrans.com/snap/v1/transactions';

        $namaItem = mb_substr($layananDb->kategori . ' - ' . $layananDb->nama_layanan, 0, 50);

        $payloadMidtrans = [
            'transaction_details' => [
                'order_id'     => $noPesanan,
                'gross_amount' => $totalHarga,
            ],
            'item_details' => [
                [
                    'id'       => 'LAY-' . $layananDb->id,
                    'price'    => $totalHarga,
                    'quantity' => 1,
                    'name'     => $namaItem,
                ],
            ],
            'customer_details' => [
                'first_name' => $klienData->name ?? 'Klien Viz3D',
                'email'      => $klienData->email ?? 'klien@viz3d.id',
            ],
            'callbacks' => [
                'finish' => $request->getSchemeAndHttpHost() . '/pesanan/pembayaran-selesai',
            ],
        ];

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->withoutVerifying()
                ->acceptJson()
                ->asJson()
                ->timeout(20)
                ->post($snapUrl, $payloadMidtrans);
        } catch (\Throwable $e) {
            Log::error('Midtrans Snap API koneksi gagal', [
                'no_pesanan' => $noPesanan,
                'endpoint'   => $snapUrl,
                'error'      => $e->getMessage(),
            ]);

            return $this->jsonResponse(
                'error',
                'Gagal terhubung ke server Midtrans Snap API: ' . $e->getMessage(),
                ['no_pesanan' => $noPesanan],
                502
            );
        }

        if ($response->failed() || empty($response->json('token'))) {
            $detail = $this->ekstrakPesanErrorMidtrans($response);

            Log::error('Midtrans Snap API mengembalikan error', [
                'no_pesanan'     => $noPesanan,
                'endpoint'       => $snapUrl,
                'http_status'    => $detail['http_code'],
                'status_message' => $detail['status_message'],
                'error_messages' => $detail['error_messages'],
                'response_body'  => $detail['raw_body'],
            ]);

            $kodeKembali = in_array($detail['http_code'], [400, 401, 403, 404, 422], true)
                ? $detail['http_code']
                : 502;

            return $this->jsonResponse(
                'error',
                $detail['message'],
                [
                    'no_pesanan'     => $noPesanan,
                    'midtrans_code'  => $detail['http_code'],
                    'status_message' => $detail['status_message'],
                    'error_messages' => $detail['error_messages'],
                ],
                $kodeKembali
            );
        }

        $body = $response->json() ?? [];

        // 8. Simpan Snap Token ke tabel pembayaran via Query Builder
        $snapToken = (string) $body['token'];
        $mpembayaran = new Mpembayaran();
        $mpembayaran->simpanSnapToken($idPesanan, $snapToken);

        return $this->jsonResponse(
            'success',
            'Transaksi pesanan & Midtrans Snap Token berhasil dibuat',
            [
                'id_pesanan'        => $idPesanan,
                'no_pesanan'        => $noPesanan,
                'snap_token'        => $snapToken,
                'redirect_url'      => $body['redirect_url'] ?? null,
                'total_harga'       => $totalHarga,
                'status_bayar'      => 'Menunggu Pembayaran',
                'status_pengerjaan' => $penugasan['status_pengerjaan'],
                'desainer'          => $penugasan['nama_desainer'] ?? 'Antrean Penugasan Admin',
                'mode'              => $this->isSandbox($serverKey) ? 'sandbox' : 'production',
            ],
            201
        );
    }

    /**
     * GET /api/v1/pembayaran/{no_pesanan}/status
     * Cek status transaksi langsung ke Midtrans v2 Status API dan sinkronkan ke MySQL via Query Builder.
     */
    public function cekStatus(string $no_pesanan): JsonResponse
    {
        $noPesanan = trim($no_pesanan);
        $mpesanan  = new Mpesanan();
        $pesanan   = $mpesanan->cariPesananByNo($noPesanan);

        if (!$pesanan) {
            return $this->jsonResponse(
                'error',
                'Nomor pesanan ' . $noPesanan . ' tidak ditemukan di database.',
                null,
                404
            );
        }

        $serverKey = $this->ambilServerKey();
        if ($errKey = $this->validasiServerKey($serverKey)) {
            return $errKey;
        }

        $statusUrl = $this->isSandbox($serverKey)
            ? 'https://api.sandbox.midtrans.com/v2/' . urlencode($noPesanan) . '/status'
            : 'https://api.midtrans.com/v2/' . urlencode($noPesanan) . '/status';

        try {
            $response = Http::withBasicAuth($serverKey, '')
                ->withoutVerifying()
                ->acceptJson()
                ->timeout(15)
                ->get($statusUrl);
        } catch (\Throwable $e) {
            Log::error('Midtrans Status API koneksi gagal', [
                'no_pesanan' => $noPesanan,
                'endpoint'   => $statusUrl,
                'error'      => $e->getMessage(),
            ]);

            return $this->jsonResponse(
                'error',
                'Gagal terhubung ke Midtrans Status API: ' . $e->getMessage(),
                null,
                502
            );
        }

        $body = $response->json() ?? [];
        $httpMidtrans = $response->status();

        // Midtrans mengembalikan 404 (status_code "404") bila klien belum memilih metode di popup Snap
        if ($httpMidtrans === 404 || ($body['status_code'] ?? '') === '404') {
            $lunasDb = ($pesanan->status_bayar === 'Lunas');
            return $this->jsonResponse(
                'success',
                $lunasDb ? 'Pembayaran sudah lunas.' : 'Transaksi belum diselesaikan di halaman pembayaran Midtrans.',
                [
                    'no_pesanan'         => $pesanan->no_pesanan,
                    'lunas'              => $lunasDb,
                    'status_bayar'       => $pesanan->status_bayar,
                    'transaction_status' => $lunasDb ? 'settlement' : 'pending',
                    'payment_type'       => null,
                    'desainer'           => $pesanan->nama_desainer ?: 'Antrean Penugasan Admin',
                    'status_pengerjaan'  => $pesanan->status_pengerjaan,
                ],
                200
            );
        }

        if ($response->failed()) {
            $detail = $this->ekstrakPesanErrorMidtrans($response);

            Log::error('Midtrans Status API mengembalikan error', [
                'no_pesanan'     => $noPesanan,
                'endpoint'       => $statusUrl,
                'http_status'    => $detail['http_code'],
                'status_message' => $detail['status_message'],
                'error_messages' => $detail['error_messages'],
                'response_body'  => $detail['raw_body'],
            ]);

            return $this->jsonResponse(
                'error',
                $detail['message'],
                [
                    'no_pesanan'     => $noPesanan,
                    'midtrans_code'  => $detail['http_code'],
                    'status_message' => $detail['status_message'],
                    'error_messages' => $detail['error_messages'],
                ],
                in_array($detail['http_code'], [400, 401, 403], true) ? $detail['http_code'] : 502
            );
        }

        $transactionStatus = strtolower((string) ($body['transaction_status'] ?? 'pending'));
        $fraudStatus       = strtolower((string) ($body['fraud_status'] ?? ''));
        $paymentType       = isset($body['payment_type']) ? (string) $body['payment_type'] : null;

        $isLunas = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'));

        if ($isLunas) {
            $mpesanan->tandaiPembayaranLunas((int) $pesanan->id, $this->formatMetodeMidtrans($paymentType));
            $pesanan = $mpesanan->cariPesananByNo($noPesanan) ?? $pesanan;
        } elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
            $mpembayaran = new Mpembayaran();
            $mpembayaran->perbaruiStatusVerifikasi((int) $pesanan->id, 'Ditolak', $this->formatMetodeMidtrans($paymentType));
        }

        $lunasFinal = ($pesanan->status_bayar === 'Lunas') || $isLunas;

        return $this->jsonResponse(
            'success',
            $lunasFinal
                ? 'Pembayaran terverifikasi lunas oleh Midtrans.'
                : 'Status pembayaran saat ini: ' . strtoupper($transactionStatus) . '.',
            [
                'no_pesanan'         => $pesanan->no_pesanan,
                'lunas'              => $lunasFinal,
                'status_bayar'       => $lunasFinal ? 'Lunas' : $pesanan->status_bayar,
                'transaction_status' => $transactionStatus,
                'payment_type'       => $paymentType,
                'desainer'           => $pesanan->nama_desainer ?: 'Antrean Penugasan Admin',
                'status_pengerjaan'  => $pesanan->status_pengerjaan,
            ],
            200
        );
    }

    /**
     * POST /api/v1/pembayaran/midtrans-callback
     * Webhook Notification dari Midtrans dengan verifikasi signature SHA-512.
     */
    public function midtransCallback(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id'           => 'required|string|max:60',
            'status_code'        => 'required',
            'gross_amount'       => 'required',
            'signature_key'      => 'required|string',
            'transaction_status' => 'required|string',
        ]);

        if ($validator->fails()) {
            return $this->jsonResponse(
                'error',
                'Validasi gagal',
                null,
                422,
                ['errors' => $validator->errors()]
            );
        }

        $serverKey = $this->ambilServerKey();
        if ($serverKey === '') {
            Log::error('Midtrans Callback gagal: MIDTRANS_SERVER_KEY belum dikonfigurasi.');
            return $this->jsonResponse('error', 'Server key Midtrans belum dikonfigurasi.', null, 500);
        }

        $orderId           = (string) $request->input('order_id');
        $statusCode        = (string) $request->input('status_code');
        $grossAmount       = (string) $request->input('gross_amount');
        $signatureDiterima = (string) $request->input('signature_key');
        $signatureValid    = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if (!hash_equals($signatureValid, $signatureDiterima)) {
            Log::warning('Midtrans Callback ditolak: signature_key tidak valid', [
                'order_id' => $orderId,
            ]);

            return $this->jsonResponse(
                'error',
                'Signature key Midtrans tidak valid (Unauthorized).',
                null,
                401
            );
        }

        $mpesanan = new Mpesanan();
        $pesanan  = $mpesanan->cariPesananByNo($orderId);

        if (!$pesanan) {
            return $this->jsonResponse(
                'error',
                'Pesanan ' . $orderId . ' tidak ditemukan.',
                null,
                404
            );
        }

        $transactionStatus = strtolower((string) $request->input('transaction_status'));
        $fraudStatus       = strtolower((string) $request->input('fraud_status', ''));
        $paymentType       = $request->input('payment_type') ? (string) $request->input('payment_type') : null;

        if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'))) {
            $mpesanan->tandaiPembayaranLunas((int) $pesanan->id, $this->formatMetodeMidtrans($paymentType));
        } elseif (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
            $mpembayaran = new Mpembayaran();
            $mpembayaran->perbaruiStatusVerifikasi((int) $pesanan->id, 'Ditolak', $this->formatMetodeMidtrans($paymentType));
        }

        return $this->jsonResponse(
            'success',
            'Notifikasi webhook Midtrans berhasil diverifikasi dan diproses.',
            [
                'order_id'           => $orderId,
                'transaction_status' => $transactionStatus,
                'payment_type'       => $paymentType,
            ],
            200
        );
    }
}
