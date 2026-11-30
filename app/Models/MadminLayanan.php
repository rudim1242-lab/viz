<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model Kelola Katalog Layanan (Admin — S2-2-a & S2-2-b).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class MadminLayanan
{
    public function tabelTersedia(): bool
    {
        try {
            return Schema::hasTable('katalog_layanan');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function ambilSemua(?string $cari = null, ?string $kategori = null): Collection
    {
        if (!$this->tabelTersedia()) {
            return collect();
        }

        $query = DB::table('katalog_layanan');

        if (!empty($cari)) {
            $query->where(function ($q) use ($cari) {
                $q->where('nama_layanan', 'like', '%' . $cari . '%')
                  ->orWhere('deskripsi', 'like', '%' . $cari . '%');
            });
        }

        if (!empty($kategori)) {
            $query->where('kategori', $kategori);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function buatKodeLayanan(): string
    {
        $terakhir = DB::table('katalog_layanan')
            ->orderBy('id_layanan', 'desc')
            ->first();

        if (!$terakhir || empty($terakhir->id_layanan)) {
            return 'LYN-0001';
        }

        $nomorTerakhir = (int) substr($terakhir->id_layanan, 4);
        return 'LYN-' . str_pad((string) ($nomorTerakhir + 1), 4, '0', STR_PAD_LEFT);
    }

    public function simpan(array $data): int
    {
        return (int) DB::table('katalog_layanan')->insertGetId([
            'id_layanan'    => $this->buatKodeLayanan(),
            'kategori'      => $data['kategori'],
            'nama_layanan'  => $data['nama'],
            'deskripsi'     => $data['deskripsi'],
            'harga'         => (int) $data['harga'],
            'estimasi_hari' => (int) $data['estimasi'],
            'status_aktif'  => 1,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
    }

    public function ubah(int $id, array $data): int
    {
        return DB::table('katalog_layanan')
            ->where('id', $id)
            ->update([
                'kategori'      => $data['kategori'],
                'nama_layanan'  => $data['nama'],
                'deskripsi'     => $data['deskripsi'],
                'harga'         => (int) $data['harga'],
                'estimasi_hari' => (int) $data['estimasi'],
                'updated_at'    => now(),
            ]);
    }

    public function hapus(int $id): int
    {
        return DB::table('katalog_layanan')
            ->where('id', $id)
            ->delete();
    }
}
