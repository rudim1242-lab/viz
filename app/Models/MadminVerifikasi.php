<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model Pendaftaran & Verifikasi Desainer Freelance (S5-4, S4-11, S2-7-b).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class MadminVerifikasi
{
    public const STATUS_MENUNGGU = 'Menunggu Verifikasi Admin';

    private function tabelTersedia(string $namaTabel): bool
    {
        try {
            return Schema::hasTable($namaTabel);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Simpan pengajuan pendaftaran desainer ke tabel users DAN verifikasi_desainer dalam 1 transaksi DB.
     */
    public function simpanPengajuanDesainer(array $dataUser, array $dataVerifikasi): int
    {
        return (int) DB::transaction(function () use ($dataUser, $dataVerifikasi) {
            $idUser = null;

            if ($this->tabelTersedia('users')) {
                $idUser = (int) DB::table('users')->insertGetId(array_merge($dataUser, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }

            if ($this->tabelTersedia('verifikasi_desainer')) {
                return (int) DB::table('verifikasi_desainer')->insertGetId(array_merge($dataVerifikasi, [
                    'id_user'           => $idUser,
                    'status_verifikasi' => self::STATUS_MENUNGGU,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]));
            }

            return (int) ($idUser ?? 0);
        });
    }

    /**
     * Ambil seluruh pengajuan desainer yang menunggu verifikasi dari verifikasi_desainer
     * (sekaligus sinkronisasi otomatis bila ada pendaftar lama di tabel users yang belum masuk verifikasi_desainer).
     */
    public function ambilMenungguVerifikasi(?string $cari = null): Collection
    {
        if (!$this->tabelTersedia('verifikasi_desainer')) {
            return collect();
        }

        // Sinkronisasi ringan: pendaftar lama di tabel users yang menunggu verifikasi tapi belum ada di verifikasi_desainer
        if ($this->tabelTersedia('users')) {
            $idSudahAda = DB::table('verifikasi_desainer')
                ->whereNotNull('id_user')
                ->pluck('id_user')
                ->all();

            $userMenunggu = DB::table('users')
                ->where('level', 'desainer')
                ->whereIn('status_akun', [self::STATUS_MENUNGGU, 'Menunggu Verifikasi'])
                ->when(!empty($idSudahAda), fn ($q) => $q->whereNotIn('id', $idSudahAda))
                ->get();

            foreach ($userMenunggu as $u) {
                DB::table('verifikasi_desainer')->insert([
                    'id_user'           => $u->id,
                    'nama'              => $u->name,
                    'no_whatsapp'       => $u->no_whatsapp ?: '-',
                    'email'             => $u->email,
                    'spesialisasi'      => $u->spesialisasi ?: 'Desain Grafis',
                    'sampel_portofolio' => $u->sampel_portofolio,
                    'komisi_persen'     => $u->komisi_persen ?: 75,
                    'status_verifikasi' => self::STATUS_MENUNGGU,
                    'created_at'        => $u->created_at ?? now(),
                    'updated_at'        => now(),
                ]);
            }
        }

        $query = DB::table('verifikasi_desainer')
            ->whereIn('status_verifikasi', [self::STATUS_MENUNGGU, 'Menunggu Verifikasi']);

        if (!empty($cari)) {
            $query->where(function ($q) use ($cari) {
                $q->where('nama', 'like', '%' . $cari . '%')
                  ->orWhere('email', 'like', '%' . $cari . '%')
                  ->orWhere('spesialisasi', 'like', '%' . $cari . '%');
            });
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * S2-7-b: Setujui pendaftaran desainer -> aktifkan di verifikasi_desainer, kelola_desainer, & users.
     */
    public function setujui(int $id, int $komisi): ?object
    {
        if (!$this->tabelTersedia('verifikasi_desainer')) {
            return null;
        }

        $pengajuan = DB::table('verifikasi_desainer')->where('id', $id)->first();
        if (!$pengajuan) {
            return null;
        }

        DB::transaction(function () use ($pengajuan, $komisi) {
            DB::table('verifikasi_desainer')
                ->where('id', $pengajuan->id)
                ->update([
                    'status_verifikasi' => 'Disetujui',
                    'komisi_persen'     => $komisi,
                    'updated_at'        => now(),
                ]);

            if ($this->tabelTersedia('kelola_desainer')) {
                DB::table('kelola_desainer')->updateOrInsert(
                    ['email' => $pengajuan->email],
                    [
                        'id_user'             => $pengajuan->id_user,
                        'nama'                => $pengajuan->nama,
                        'no_whatsapp'         => $pengajuan->no_whatsapp,
                        'tipe_desainer'       => 'Freelance',
                        'spesialisasi'        => $pengajuan->spesialisasi,
                        'komisi_persen'       => $komisi,
                        'pesanan_aktif'       => 0,
                        'status_ketersediaan' => 'Tersedia',
                        'status_akun'         => 'Aktif',
                        'updated_at'          => now(),
                        'created_at'          => now(),
                    ]
                );
            }

            if ($this->tabelTersedia('users')) {
                $qUser = DB::table('users');
                if (!empty($pengajuan->id_user)) {
                    $qUser->where('id', $pengajuan->id_user);
                } else {
                    $qUser->where('email', $pengajuan->email);
                }

                $qUser->update([
                    'level'               => 'desainer',
                    'tipe_desainer'       => 'freelance',
                    'status_akun'         => 'Aktif',
                    'status_ketersediaan' => 'Tersedia',
                    'komisi_persen'       => $komisi,
                    'updated_at'          => now(),
                ]);
            }
        });

        return $pengajuan;
    }

    /**
     * S2-7-b: Tolak pendaftaran desainer -> ubah status di verifikasi_desainer & users menjadi 'Ditolak'.
     */
    public function tolak(int $id, ?string $alasan = null): ?object
    {
        if (!$this->tabelTersedia('verifikasi_desainer')) {
            return null;
        }

        $pengajuan = DB::table('verifikasi_desainer')->where('id', $id)->first();
        if (!$pengajuan) {
            return null;
        }

        DB::transaction(function () use ($pengajuan, $alasan) {
            DB::table('verifikasi_desainer')
                ->where('id', $pengajuan->id)
                ->update([
                    'status_verifikasi' => 'Ditolak',
                    'alasan_tolak'      => $alasan,
                    'updated_at'        => now(),
                ]);

            if ($this->tabelTersedia('users')) {
                $qUser = DB::table('users');
                if (!empty($pengajuan->id_user)) {
                    $qUser->where('id', $pengajuan->id_user);
                } else {
                    $qUser->where('email', $pengajuan->email);
                }

                $qUser->update([
                    'status_akun' => 'Ditolak',
                    'updated_at'  => now(),
                ]);
            }
        });

        return $pengajuan;
    }
}
