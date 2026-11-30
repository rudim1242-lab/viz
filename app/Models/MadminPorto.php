<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Model Mengawasi & Moderasi Portofolio Desainer (Admin — S2-2-c & S2-2-d).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class MadminPorto
{
    private function tabelTersedia(string $namaTabel): bool
    {
        try {
            return Schema::hasTable($namaTabel);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function ambilSemua(?string $cari = null, ?string $kategori = null, ?string $desainer = null, string $urutan = 'terbaru'): Collection
    {
        if (!$this->tabelTersedia('mengelola_portofolio')) {
            return collect();
        }

        $query = DB::table('mengelola_portofolio')
            ->leftJoin('users', 'mengelola_portofolio.id_desainer', '=', 'users.id')
            ->select(
                'mengelola_portofolio.id',
                'mengelola_portofolio.id_portofolio',
                'mengelola_portofolio.id_desainer',
                'mengelola_portofolio.kategori',
                'mengelola_portofolio.nama_karya',
                'mengelola_portofolio.deskripsi',
                'mengelola_portofolio.file_karya as gambar_karya',
                'mengelola_portofolio.tipe_file',
                'mengelola_portofolio.created_at',
                'users.name as nama_desainer'
            );

        if (!empty($cari)) {
            $query->where(function ($q) use ($cari) {
                $q->where('mengelola_portofolio.nama_karya', 'like', '%' . $cari . '%')
                  ->orWhere('users.name', 'like', '%' . $cari . '%');
            });
        }

        if (!empty($kategori)) {
            $query->where('mengelola_portofolio.kategori', $kategori);
        }

        if (!empty($desainer)) {
            $query->where('users.name', $desainer);
        }

        $arah = $urutan === 'terlama' ? 'asc' : 'desc';

        return $query->orderBy('mengelola_portofolio.created_at', $arah)->get();
    }

    public function hapus(int $id): bool
    {
        if (!$this->tabelTersedia('mengelola_portofolio')) {
            return false;
        }

        $karya = DB::table('mengelola_portofolio')->where('id', $id)->first();
        if (!$karya) {
            return false;
        }

        if (!empty($karya->file_karya) && File::exists(public_path($karya->file_karya))) {
            File::delete(public_path($karya->file_karya));
        }

        DB::table('mengelola_portofolio')->where('id', $id)->delete();

        return true;
    }
}
