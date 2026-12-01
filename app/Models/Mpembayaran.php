<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

/**
 * Model Transaksi Pembayaran Pesanan (S4-2-d).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class Mpembayaran
{
    public function simpanTransaksi(array $data): int
    {
        $kolom = [
            'id_pesanan'          => $data['id_pesanan'],
            'metode_pembayaran'   => $data['metode_pembayaran'],
            'penyedia_pembayaran' => $data['penyedia_pembayaran'],
            'jumlah_bayar'        => $data['jumlah_bayar'],
            'status_verifikasi'   => $data['status_verifikasi'] ?? 'Terverifikasi',
            'waktu_bayar'         => array_key_exists('waktu_bayar', $data) ? $data['waktu_bayar'] : now(),
            'created_at'          => now(),
            'updated_at'          => now(),
        ];

        if (array_key_exists('snap_token', $data)) {
            $kolom['snap_token'] = $data['snap_token'];
        }

        return (int) DB::table('pembayaran')->insertGetId($kolom);
    }

    public function simpanSnapToken(int $idPesanan, string $snapToken): void
    {
        DB::table('pembayaran')
            ->where('id_pesanan', $idPesanan)
            ->update([
                'snap_token' => $snapToken,
                'updated_at' => now(),
            ]);
    }

    public function cariByPesananId(int $idPesanan): ?object
    {
        return DB::table('pembayaran')
            ->where('id_pesanan', $idPesanan)
            ->orderBy('id', 'desc')
            ->first();
    }

    public function perbaruiStatusVerifikasi(int $idPesanan, string $status, ?string $metodeMidtrans = null): void
    {
        $update = [
            'status_verifikasi' => $status,
            'updated_at'        => now(),
        ];

        if ($status === 'Terverifikasi') {
            $update['waktu_bayar'] = now();
        }

        if ($metodeMidtrans !== null && trim($metodeMidtrans) !== '') {
            $update['penyedia_pembayaran'] = $metodeMidtrans;
        }

        DB::table('pembayaran')
            ->where('id_pesanan', $idPesanan)
            ->update($update);
    }
}
