<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model Modul #8 — Mengerjakan Revisi (Role Desainer: S3-4-a & S3-4-b).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class MdesainerRevisi
{
    private function tabelTersedia(string $namaTabel): bool
    {
        try {
            return Schema::hasTable($namaTabel);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function formatTanggal(?string $tanggal): string
    {
        if (!$tanggal) {
            return '-';
        }
        try {
            $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $c = Carbon::parse($tanggal);
            return $c->format('d') . ' ' . $bulan[(int) $c->format('n')] . ' ' . $c->format('Y');
        } catch (\Throwable $e) {
            return $tanggal;
        }
    }

    private function apakahTerlambat(?string $deadline, string $status): bool
    {
        if (!$deadline || in_array($status, ['Selesai', 'Batal', 'Menunggu Tinjauan Klien'], true)) {
            return false;
        }
        try {
            return Carbon::parse($deadline)->endOfDay()->lt(now()->startOfDay());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Ambil profil ringkas desainer login untuk topbar Panel Desainer.
     */
    public function ambilProfilDesainer(int $idDesainer): array
    {
        if (!$this->tabelTersedia('users')) {
            return ['nama' => 'Desainer', 'status' => 'Tersedia'];
        }

        $user = DB::table('users')
            ->select('name', 'status_ketersediaan')
            ->where('id', $idDesainer)
            ->first();

        return [
            'nama'   => $user->name ?? 'Desainer',
            'status' => $user->status_ketersediaan ?? 'Tersedia',
        ];
    }

    /**
     * S3-4-a: Ambil daftar pesanan revisi khusus milik desainer login
     * (berstatus 'Revisi' atau baru saja dikirim revisinya 'Menunggu Tinjauan Klien' dengan revisi_terpakai > 0).
     */
    public function ambilDaftarRevisi(int $idDesainer, ?string $cari = null, ?string $status = null): array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return [];
        }

        try {
            $adaRevisiTerpakai = Schema::hasColumn('pesanan', 'revisi_terpakai');

            $query = DB::table('pesanan')
                ->leftJoin('users as klien', 'pesanan.id_klien', '=', 'klien.id')
                ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
                ->select(
                    'pesanan.*',
                    'klien.name as nama_klien',
                    'katalog_layanan.nama_layanan',
                    'katalog_layanan.kategori as kategori_layanan'
                )
                ->where('pesanan.id_desainer', $idDesainer)
                ->where(function ($sub) use ($adaRevisiTerpakai) {
                    $sub->where('pesanan.status_pengerjaan', 'Revisi');
                    if ($adaRevisiTerpakai) {
                        $sub->orWhere(function ($s2) {
                            $s2->where('pesanan.status_pengerjaan', 'Menunggu Tinjauan Klien')
                                ->where('pesanan.revisi_terpakai', '>', 0);
                        });
                    }
                })
                ->orderByRaw("CASE WHEN pesanan.status_pengerjaan = 'Revisi' THEN 0 ELSE 1 END")
                ->orderBy('pesanan.deadline', 'asc')
                ->orderBy('pesanan.updated_at', 'desc');

            if ($cari !== null && trim($cari) !== '') {
                $q = '%' . trim($cari) . '%';
                $query->where(function ($sub) use ($q) {
                    $sub->where('pesanan.no_pesanan', 'like', $q)
                        ->orWhere('pesanan.nama_proyek', 'like', $q)
                        ->orWhere('klien.name', 'like', $q)
                        ->orWhere('katalog_layanan.nama_layanan', 'like', $q);
                });
            }

            $rows = $query->get();

            return $rows->map(function ($row) {
                $statusDb = (string) ($row->status_pengerjaan ?? 'Revisi');
                $statusUi = $statusDb === 'Revisi' ? 'Menunggu Revisi' : 'Revisi Terkirim';
                $terlambat = $this->apakahTerlambat($row->deadline, $statusDb);

                $kuotaTotal = (int) ($row->kuota_revisi ?? 0);
                $revisiKe = max(1, (int) ($row->revisi_terpakai ?? 1));
                $sisaKuota = max(0, $kuotaTotal - (int) ($row->revisi_terpakai ?? 0));

                $namaLayanan = $row->nama_layanan ?: $row->paket_layanan;
                $katSingkat = $row->kategori_layanan === '3D Modelling' ? '(3D)' : '(Grafis)';

                $lampiranPath = trim((string) ($row->file_lampiran_revisi ?? ''));
                $hasilAwalPath = trim((string) ($row->file_hasil_awal ?? ''));

                return [
                    'id'              => (int) $row->id,
                    'no_pesanan'      => $row->no_pesanan,
                    'layanan'         => trim("{$namaLayanan} {$katSingkat}"),
                    'nama_proyek'     => $row->nama_proyek,
                    'klien'           => $row->nama_klien ?: 'Klien #' . $row->id_klien,
                    'deadline'        => $this->formatTanggal($row->deadline),
                    'terlambat'       => $terlambat,
                    'status_db'       => $statusDb,
                    'status'          => $statusUi,
                    'bisa_unggah'     => ($statusDb === 'Revisi'),
                    'revisi_ke'       => $revisiKe,
                    'kuota_total'     => $kuotaTotal,
                    'sisa_kuota'      => $sisaKuota,
                    'catatan_klien'   => trim((string) ($row->catatan_revisi ?? '')) ?: 'Belum ada catatan revisi tertulis dari klien.',
                    'lampiran_klien'  => $lampiranPath !== '' ? basename($lampiranPath) : '',
                    'lampiran_path'   => $lampiranPath,
                    'hasil_awal_path' => $hasilAwalPath,
                    'hasil_awal_img'  => $hasilAwalPath !== '' ? asset($hasilAwalPath) : '',
                    'hasil_awal_ket'  => $hasilAwalPath !== '' ? basename($hasilAwalPath) : 'Belum ada file hasil awal diunggah',
                ];
            })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil baris mentah pesanan milik desainer untuk verifikasi kepemilikan & status revisi.
     */
    public function cariMilikDesainer(int $idDesainer, int $idPesanan): ?object
    {
        if (!$this->tabelTersedia('pesanan')) {
            return null;
        }

        return DB::table('pesanan')
            ->where('id', $idPesanan)
            ->where('id_desainer', $idDesainer)
            ->first();
    }

    /**
     * S3-4-b: Simpan file hasil revisi & catatan desainer, ubah status ke 'Menunggu Tinjauan Klien', + log riwayat.
     */
    public function simpanHasilRevisi(int $idDesainer, int $idPesanan, string $pathFile, ?string $catatanDesainer = null): ?string
    {
        $pesanan = $this->cariMilikDesainer($idDesainer, $idPesanan);
        if (!$pesanan || $pesanan->status_pengerjaan !== 'Revisi') {
            return null;
        }

        $revisiKe = max(1, (int) ($pesanan->revisi_terpakai ?? 1));
        $namaFile = basename($pathFile);
        $catatanBersih = trim((string) $catatanDesainer);
        $ket = "Desainer mengunggah hasil Revisi #{$revisiKe} (\"{$namaFile}\") untuk ditinjau kembali oleh klien."
            . ($catatanBersih !== '' ? " Catatan desainer: {$catatanBersih}" : '');

        DB::transaction(function () use ($idDesainer, $idPesanan, $pathFile, $catatanBersih, $ket) {
            $update = [
                'status_pengerjaan' => 'Menunggu Tinjauan Klien',
                'updated_at'        => now(),
            ];
            if (Schema::hasColumn('pesanan', 'file_hasil_revisi')) {
                $update['file_hasil_revisi'] = $pathFile;
            }
            if (Schema::hasColumn('pesanan', 'catatan_hasil_revisi')) {
                $update['catatan_hasil_revisi'] = $catatanBersih !== '' ? $catatanBersih : null;
            }

            DB::table('pesanan')
                ->where('id', $idPesanan)
                ->where('id_desainer', $idDesainer)
                ->update($update);

            DB::table('riwayat_status_pesanan')->insert([
                'id_pesanan' => $idPesanan,
                'status'     => 'Menunggu Tinjauan Klien',
                'keterangan' => $ket,
                'created_at' => now(),
            ]);
        });

        return $pesanan->no_pesanan;
    }
}
