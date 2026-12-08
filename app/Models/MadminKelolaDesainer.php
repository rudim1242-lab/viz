<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model Kelola Akun Desainer (S2-7-d) — 100% Query Builder (Tanpa Eloquent ORM).
 */
class MadminKelolaDesainer
{
    public const STATUS_AKTIF    = 'Aktif';
    public const STATUS_NONAKTIF = 'Nonaktif';

    private string $tabel = 'kelola_desainer';

    /**
     * Cek ketersediaan tabel secara aman.
     */
    public function tabelTersedia(string $namaTabel = 'kelola_desainer'): bool
    {
        try {
            return Schema::hasTable($namaTabel);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Ambil seluruh data akun desainer beserta jumlah pesanan aktif aktual.
     */
    public function ambilSemua(?string $cari = null): Collection
    {
        if (!$this->tabelTersedia($this->tabel)) {
            return collect();
        }

        $query = DB::table($this->tabel);

        if ($cari !== null && trim($cari) !== '') {
            $kata = trim($cari);
            $query->where(function ($q) use ($kata) {
                $q->where('nama', 'like', '%' . $kata . '%')
                  ->orWhere('email', 'like', '%' . $kata . '%')
                  ->orWhere('tipe_desainer', 'like', '%' . $kata . '%');
            });
        }

        $daftar = $query->orderBy('nama', 'asc')->get();

        // Hitung jumlah pesanan aktif aktual dari tabel pesanan (bila tersedia)
        $pesananAktifPerUser = [];
        if ($this->tabelTersedia('pesanan')) {
            $barisPesanan = DB::table('pesanan')
                ->select('id_desainer', DB::raw('COUNT(*) as total'))
                ->whereNotNull('id_desainer')
                ->whereIn('status_pengerjaan', ['Antrean', 'Dikerjakan', 'Revisi'])
                ->groupBy('id_desainer')
                ->get();

            foreach ($barisPesanan as $bp) {
                $pesananAktifPerUser[(int) $bp->id_desainer] = (int) $bp->total;
            }
        }

        return $daftar->map(function ($row) use ($pesananAktifPerUser) {
            $idUser = $row->id_user ? (int) $row->id_user : null;
            if ($idUser !== null && array_key_exists($idUser, $pesananAktifPerUser)) {
                $row->pesanan_aktif = $pesananAktifPerUser[$idUser];
            } else {
                $row->pesanan_aktif = (int) ($row->pesanan_aktif ?? 0);
            }

            return $row;
        });
    }

    /**
     * Cari satu baris akun desainer berdasarkan ID kelola_desainer.
     */
    public function cariById(int $id): ?object
    {
        if (!$this->tabelTersedia($this->tabel)) {
            return null;
        }

        return DB::table($this->tabel)->where('id', $id)->first();
    }

    /**
     * Hitung jumlah pesanan aktif milik desainer (aturan S2-7.7d).
     */
    public function hitungPesananAktif(object $desainer): int
    {
        $idUser = $desainer->id_user ? (int) $desainer->id_user : null;

        if ($idUser === null && !empty($desainer->email) && $this->tabelTersedia('users')) {
            $userCocok = DB::table('users')
                ->select('id')
                ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $desainer->email))])
                ->first();
            if ($userCocok) {
                $idUser = (int) $userCocok->id;
            }
        }

        if ($idUser !== null && $this->tabelTersedia('pesanan')) {
            $jumlahLive = (int) DB::table('pesanan')
                ->where('id_desainer', $idUser)
                ->whereIn('status_pengerjaan', ['Antrean', 'Dikerjakan', 'Revisi'])
                ->count();

            if ($jumlahLive > 0) {
                return $jumlahLive;
            }
        }

        return (int) ($desainer->pesanan_aktif ?? 0);
    }

    /**
     * Ubah status akun desainer (Aktif <-> Nonaktif) secara konsisten
     * pada tabel kelola_desainer DAN tabel users.
     */
    public function ubahStatusAkun(int $id, bool $akanNonaktif, ?string $alasan = null): ?object
    {
        $desainer = $this->cariById($id);
        if (!$desainer) {
            return null;
        }

        $statusBaru = $akanNonaktif ? self::STATUS_NONAKTIF : self::STATUS_AKTIF;
        $sekarang   = now();

        DB::transaction(function () use ($desainer, $akanNonaktif, $statusBaru, $alasan, $sekarang) {
            $idUserTarget = $desainer->id_user ? (int) $desainer->id_user : null;

            // Jika id_user belum tertaut, cari user berdasarkan email (case-insensitive)
            if ($idUserTarget === null && !empty($desainer->email) && $this->tabelTersedia('users')) {
                $userCocok = DB::table('users')
                    ->select('id')
                    ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $desainer->email))])
                    ->first();

                if ($userCocok) {
                    $idUserTarget = (int) $userCocok->id;
                }
            }

            $dataKelola = [
                'status_akun'     => $statusBaru,
                'alasan_nonaktif' => $akanNonaktif ? ($alasan !== null && trim($alasan) !== '' ? trim($alasan) : null) : null,
                'updated_at'      => $sekarang,
            ];

            if ($idUserTarget !== null && empty($desainer->id_user)) {
                $dataKelola['id_user'] = $idUserTarget;
            }

            DB::table($this->tabel)
                ->where('id', (int) $desainer->id)
                ->update($dataKelola);

            if ($this->tabelTersedia('users')) {
                if ($idUserTarget !== null) {
                    DB::table('users')
                        ->where('id', $idUserTarget)
                        ->update([
                            'status_akun' => $statusBaru,
                            'updated_at'  => $sekarang,
                        ]);
                } elseif (!empty($desainer->email)) {
                    DB::table('users')
                        ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $desainer->email))])
                        ->update([
                            'status_akun' => $statusBaru,
                            'updated_at'  => $sekarang,
                        ]);
                }
            }
        });

        return $this->cariById($id);
    }

    /**
     * Periksa secara live di database apakah akun desainer berstatus Nonaktif
     * pada tabel users maupun tabel kelola_desainer.
     */
    public static function apakahDesainerNonaktif(int $idUser, ?string $email = null): bool
    {
        try {
            if (Schema::hasTable('users')) {
                $userRow = DB::table('users')
                    ->select('status_akun')
                    ->where('id', $idUser)
                    ->first();

                if ($userRow && strtolower(trim((string) ($userRow->status_akun ?? ''))) === 'nonaktif') {
                    return true;
                }
            }

            if (Schema::hasTable('kelola_desainer')) {
                $desainerRow = DB::table('kelola_desainer')
                    ->select('status_akun')
                    ->where('id_user', $idUser)
                    ->first();

                if (!$desainerRow && $email !== null && trim($email) !== '') {
                    $desainerRow = DB::table('kelola_desainer')
                        ->select('status_akun')
                        ->whereRaw('LOWER(email) = ?', [strtolower(trim($email))])
                        ->first();
                }

                if ($desainerRow && strtolower(trim((string) ($desainerRow->status_akun ?? ''))) === 'nonaktif') {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            return false;
        }

        return false;
    }

    /**
     * Ambil status akun live dari tabel users (dan kelola_desainer bila ada).
     */
    public static function ambilStatusAkunLive(int $idUser, ?string $email = null): ?string
    {
        if (self::apakahDesainerNonaktif($idUser, $email)) {
            return self::STATUS_NONAKTIF;
        }

        try {
            if (Schema::hasTable('users')) {
                $userRow = DB::table('users')
                    ->select('status_akun')
                    ->where('id', $idUser)
                    ->first();

                if ($userRow) {
                    return (string) ($userRow->status_akun ?? self::STATUS_AKTIF);
                }
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }
}
