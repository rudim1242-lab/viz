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
        return (int) DB::table('pembayaran')->insertGetId([
            'id_pesanan'          => $data['id_pesanan'],
            'metode_pembayaran'   => $data['metode_pembayaran'],
            'penyedia_pembayaran' => $data['penyedia_pembayaran'],
            'jumlah_bayar'        => $data['jumlah_bayar'],
            'status_verifikasi'   => $data['status_verifikasi'] ?? 'Terverifikasi',
            'waktu_bayar'         => $data['waktu_bayar'] ?? now(),
            'created_at'          => now(),
            'updated_at'          => now(),
        ]);
    }
}
