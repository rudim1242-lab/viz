<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model Modul #3 — Informasi Layanan & Galeri Portofolio Publik
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class Mpublik
{
    private function tabelTersedia(string $namaTabel): bool
    {
        try {
            return Schema::hasTable($namaTabel);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * S5-1-a / S4-1-a: Ambil daftar layanan berstatus Aktif dari tabel katalog_layanan (Modul #1).
     */
    public function layananAktif(?string $kategori = null): Collection
    {
        if (!$this->tabelTersedia('katalog_layanan')) {
            return collect();
        }

        try {
            $query = DB::table('katalog_layanan')
                ->where('status_aktif', 1);

            if (!empty($kategori)) {
                $query->where('kategori', $kategori);
            }

            return $query->orderBy('harga', 'asc')->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * S5-1-b / S4-1-b: Ambil karya portofolio publik dengan leftJoin tabel users.
     * Karya milik desainer yang akunnya dinonaktifkan Admin tidak ikut tampil.
     */
    public function portofolioPublik(?string $kategori = null, ?int $limit = null): Collection
    {
        if (!$this->tabelTersedia('mengelola_portofolio')) {
            return collect();
        }

        try {
            $query = DB::table('mengelola_portofolio')
                ->leftJoin('users', 'mengelola_portofolio.id_desainer', '=', 'users.id')
                ->select(
                    'mengelola_portofolio.id',
                    'mengelola_portofolio.id_portofolio',
                    'mengelola_portofolio.id_desainer',
                    'mengelola_portofolio.kategori',
                    'mengelola_portofolio.nama_karya',
                    'mengelola_portofolio.deskripsi',
                    'mengelola_portofolio.file_karya',
                    'mengelola_portofolio.tipe_file',
                    'mengelola_portofolio.created_at',
                    'users.name as nama_desainer',
                    'users.status_akun as status_desainer'
                )
                ->where(function ($q) {
                    $q->whereNull('users.status_akun')
                      ->orWhere('users.status_akun', 'Aktif');
                });

            if (!empty($kategori)) {
                $query->where('mengelola_portofolio.kategori', $kategori);
            }

            $query->orderBy('mengelola_portofolio.created_at', 'desc');

            if ($limit !== null && $limit > 0) {
                $query->limit($limit);
            }

            return $query->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Ambil daftar desainer berstatus Aktif dari tabel users untuk bagian Tim Kami,
     * lengkap dengan skor rata-rata rating (AVG) & jumlah ulasan (COUNT) dari tabel pesanan.
     */
    public function desainerAktif(): Collection
    {
        if (!$this->tabelTersedia('users')) {
            return collect();
        }

        try {
            $desainer = DB::table('users')
                ->select('id', 'name', 'spesialisasi', 'status_ketersediaan', 'tipe_desainer')
                ->where('level', 'desainer')
                ->where('status_akun', 'Aktif')
                ->orderBy('name', 'asc')
                ->get();

            $ratingPerDesainer = [];
            if ($this->tabelTersedia('pesanan') && Schema::hasColumn('pesanan', 'rating_desainer')) {
                $agregat = DB::table('pesanan')
                    ->select(
                        'id_desainer',
                        DB::raw('AVG(rating_desainer) as rata_rating'),
                        DB::raw('COUNT(rating_desainer) as total_ulasan')
                    )
                    ->whereNotNull('id_desainer')
                    ->whereNotNull('rating_desainer')
                    ->groupBy('id_desainer')
                    ->get();

                foreach ($agregat as $ag) {
                    $ratingPerDesainer[(int) $ag->id_desainer] = [
                        'rata_rating'  => round((float) $ag->rata_rating, 1),
                        'total_ulasan' => (int) $ag->total_ulasan,
                    ];
                }
            }

            return $desainer->map(function ($row) use ($ratingPerDesainer) {
                $stat = $ratingPerDesainer[(int) $row->id] ?? ['rata_rating' => 0.0, 'total_ulasan' => 0];
                $row->rata_rating  = $stat['rata_rating'];
                $row->total_ulasan = $stat['total_ulasan'];
                return $row;
            });
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Hitung ringkasan rating keseluruhan studio (AVG & COUNT) dari tabel pesanan.
     */
    public function ringkasanRating(): array
    {
        $hasil = [
            'rata_rating'  => 0.0,
            'total_ulasan' => 0,
        ];

        try {
            if ($this->tabelTersedia('pesanan') && Schema::hasColumn('pesanan', 'rating_desainer')) {
                $row = DB::table('pesanan')
                    ->select(
                        DB::raw('AVG(rating_desainer) as rata_rating'),
                        DB::raw('COUNT(rating_desainer) as total_ulasan')
                    )
                    ->whereNotNull('rating_desainer')
                    ->first();

                if ($row) {
                    $hasil['total_ulasan'] = (int) ($row->total_ulasan ?? 0);
                    $hasil['rata_rating']  = $hasil['total_ulasan'] > 0
                        ? round((float) $row->rata_rating, 1)
                        : 0.0;
                }
            }
        } catch (\Throwable $e) {
            // Biarkan default 0 saat tabel/kolom belum tersedia
        }

        return $hasil;
    }

    /**
     * Ambil daftar ulasan & rating klien dari tabel pesanan untuk seksi Review Proses #3.
     */
    public function daftarUlasanPublik(int $limit = 12): Collection
    {
        if (!$this->tabelTersedia('pesanan')) {
            return collect();
        }

        try {
            if (!Schema::hasColumn('pesanan', 'rating_desainer')) {
                return collect();
            }

            $adaKolomUlasan = Schema::hasColumn('pesanan', 'ulasan_desainer');
            $kolom = [
                'pesanan.id',
                'pesanan.no_pesanan',
                'pesanan.nama_proyek',
                'pesanan.paket_layanan',
                'pesanan.rating_desainer',
                'pesanan.updated_at',
                'klien.name as nama_klien',
                'desainer.name as nama_desainer',
                'katalog_layanan.nama_layanan',
            ];
            if ($adaKolomUlasan) {
                $kolom[] = 'pesanan.ulasan_desainer';
            }

            return DB::table('pesanan')
                ->leftJoin('users as klien', 'pesanan.id_klien', '=', 'klien.id')
                ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
                ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
                ->select($kolom)
                ->whereNotNull('pesanan.rating_desainer')
                ->where(function ($q) {
                    $q->whereNull('desainer.status_akun')
                      ->orWhere('desainer.status_akun', 'Aktif');
                })
                ->orderBy('pesanan.updated_at', 'desc')
                ->limit($limit)
                ->get()
                ->map(function ($row) {
                    $row->rating_desainer = (int) $row->rating_desainer;
                    $row->ulasan_desainer = trim((string) ($row->ulasan_desainer ?? ''));
                    $row->nama_klien      = $row->nama_klien ?: 'Klien Viz3D';
                    $row->nama_desainer   = $row->nama_desainer ?: 'Tim Viz3D';
                    $row->judul_layanan   = $row->nama_layanan ?: ($row->paket_layanan ?: $row->nama_proyek);
                    return $row;
                });
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Hitung statistik ringkas langsung dari database (tanpa angka dummy).
     */
    public function statistikRingkas(): array
    {
        $totalPorto = 0;
        $totalLayanan = 0;
        $totalDesainer = 0;
        $totalKlien = 0;

        try {
            if ($this->tabelTersedia('mengelola_portofolio')) {
                $totalPorto = DB::table('mengelola_portofolio')
                    ->leftJoin('users', 'mengelola_portofolio.id_desainer', '=', 'users.id')
                    ->where(function ($q) {
                        $q->whereNull('users.status_akun')
                          ->orWhere('users.status_akun', 'Aktif');
                    })
                    ->count();
            }
            if ($this->tabelTersedia('katalog_layanan')) {
                $totalLayanan = DB::table('katalog_layanan')->where('status_aktif', 1)->count();
            }
            if ($this->tabelTersedia('users')) {
                $totalDesainer = DB::table('users')
                    ->where('level', 'desainer')
                    ->where('status_akun', 'Aktif')
                    ->count();
                $totalKlien = DB::table('users')
                    ->where('level', 'klien')
                    ->count();
            }
        } catch (\Throwable $e) {
            // Biarkan 0 saat koneksi basis data belum aktif
        }

        return [
            ['angka' => $totalPorto,    'akhiran' => '', 'label' => 'Karya Portofolio'],
            ['angka' => $totalLayanan,  'akhiran' => '', 'label' => 'Layanan Aktif'],
            ['angka' => $totalDesainer, 'akhiran' => '', 'label' => 'Desainer Aktif'],
            ['angka' => $totalKlien,    'akhiran' => '', 'label' => 'Klien Terdaftar'],
        ];
    }
}
