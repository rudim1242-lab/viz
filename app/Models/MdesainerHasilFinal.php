<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model Modul #12 — Mengunggah Hasil Final (Role Desainer: S3-3-b).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class MdesainerHasilFinal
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

    private function formatWaktu(?string $waktu): string
    {
        if (!$waktu) {
            return '-';
        }
        try {
            $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            $c = Carbon::parse($waktu);
            return $c->format('d') . ' ' . $bulan[(int) $c->format('n')] . ' ' . $c->format('Y') . ', ' . $c->format('H:i');
        } catch (\Throwable $e) {
            return $waktu;
        }
    }

    private function apakahTerlambat(?string $deadline, bool $sudahFinal): bool
    {
        if (!$deadline || $sudahFinal) {
            return false;
        }
        try {
            return Carbon::parse($deadline)->endOfDay()->lt(now()->startOfDay());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Urai isi kolom file_hasil_final (bisa berupa 1 path string atau JSON array path).
     */
    public function uraiDaftarFile(?string $nilai): array
    {
        if (!$nilai || trim($nilai) === '') {
            return [];
        }

        $trimmed = trim($nilai);
        if (str_starts_with($trimmed, '[')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                return array_values(array_filter(array_map('strval', $decoded)));
            }
        }

        return [$trimmed];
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
     * S3-3-b: Ambil daftar pesanan milik desainer login yang siap / sudah diunggah hasil finalnya.
     */
    public function ambilDaftarHasilFinal(int $idDesainer, ?string $cari = null, ?string $status = null): array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return [];
        }

        try {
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
                ->where('pesanan.status_pengerjaan', '!=', 'Batal')
                ->orderBy('pesanan.updated_at', 'desc')
                ->orderBy('pesanan.id', 'desc');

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
                $daftarFileFinal = $this->uraiDaftarFile($row->file_hasil_final ?? null);
                $sudahFinal = !empty($daftarFileFinal) || $row->status_pengerjaan === 'Selesai';
                $lunas = ($row->status_bayar === 'Lunas');
                $disetujui = $lunas && (
                    !empty($row->persetujuan_klien ?? false)
                    || in_array($row->status_pengerjaan, ['Selesai', 'Menunggu Tinjauan Klien', 'Dikerjakan', 'Revisi'], true)
                );

                if ($sudahFinal) {
                    $statusFinal = 'SELESAI';
                    $ketSyarat = 'File final telah diunggah & diserahkan ke klien';
                } elseif ($disetujui && $lunas) {
                    $statusFinal = 'Siap Upload Final';
                    $ketSyarat = 'Pembayaran lunas & pesanan siap serah terima file final';
                } else {
                    $statusFinal = 'Menunggu Persetujuan';
                    $ketSyarat = 'Menunggu pelunasan pembayaran / persetujuan klien';
                }

                $terlambat = $this->apakahTerlambat($row->deadline, $sudahFinal);
                $namaLayanan = $row->nama_layanan ?: $row->paket_layanan;
                $katSingkat = ($row->kategori_layanan ?? '') === '3D Modelling' ? '(3D)' : '(Grafis)';

                return [
                    'id'                => (int) $row->id,
                    'no_pesanan'        => $row->no_pesanan,
                    'layanan'           => trim("{$namaLayanan} {$katSingkat}"),
                    'nama_proyek'       => $row->nama_proyek,
                    'klien'             => $row->nama_klien ?: 'Klien #' . $row->id_klien,
                    'deadline'          => $this->formatTanggal($row->deadline),
                    'terlambat'         => $terlambat,
                    'status'            => $statusFinal,
                    'disetujui'         => $disetujui,
                    'bayar_lunas'       => $lunas,
                    'ket_syarat'        => $ketSyarat,
                    'ada_file_final'    => !empty($daftarFileFinal),
                    'daftar_file_final' => array_map('basename', $daftarFileFinal),
                    'catatan_final'     => (string) ($row->catatan_hasil_final ?? ''),
                    'waktu_selesai'     => $this->formatWaktu($row->waktu_selesai ?? null),
                ];
            })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil baris mentah pesanan milik desainer untuk verifikasi kepemilikan.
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
     * Ambil detail lengkap 1 pesanan milik desainer beserta berkas final & riwayat status.
     */
    public function ambilDetailPesanan(int $idDesainer, int $idPesanan): ?array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return null;
        }

        $row = DB::table('pesanan')
            ->leftJoin('users as klien', 'pesanan.id_klien', '=', 'klien.id')
            ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
            ->select(
                'pesanan.*',
                'klien.name as nama_klien',
                'katalog_layanan.nama_layanan',
                'katalog_layanan.kategori as kategori_layanan'
            )
            ->where('pesanan.id', $idPesanan)
            ->where('pesanan.id_desainer', $idDesainer)
            ->first();

        if (!$row) {
            return null;
        }

        $riwayat = [];
        if ($this->tabelTersedia('riwayat_status_pesanan')) {
            $riwayat = DB::table('riwayat_status_pesanan')
                ->where('id_pesanan', $idPesanan)
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->get()
                ->map(fn ($r) => [
                    'waktu'  => $this->formatWaktu($r->created_at),
                    'status' => (string) $r->status,
                    'ket'    => (string) ($r->keterangan ?? '-'),
                ])->all();
        }

        $daftarPath = $this->uraiDaftarFile($row->file_hasil_final ?? null);

        return [
            'id'                => (int) $row->id,
            'no_pesanan'        => $row->no_pesanan,
            'layanan'           => $row->nama_layanan ?: $row->paket_layanan,
            'kategori'          => $row->kategori_layanan ?: 'Desain Grafis',
            'nama_proyek'       => $row->nama_proyek,
            'klien'             => $row->nama_klien ?: 'Klien #' . $row->id_klien,
            'deadline'          => $this->formatTanggal($row->deadline),
            'status_bayar'      => $row->status_bayar,
            'status_pengerjaan' => $row->status_pengerjaan,
            'catatan_final'     => (string) ($row->catatan_hasil_final ?? ''),
            'daftar_file_final' => array_map(fn ($p) => [
                'nama' => basename($p),
                'url'  => asset($p),
            ], $daftarPath),
            'riwayat'           => $riwayat,
        ];
    }

    /**
     * Ambil path file hasil final milik desainer pada indeks tertentu untuk unduh aman.
     */
    public function ambilPathFileFinal(int $idDesainer, int $idPesanan, int $index = 0): ?string
    {
        $pesanan = $this->cariMilikDesainer($idDesainer, $idPesanan);
        if (!$pesanan) {
            return null;
        }

        $daftar = $this->uraiDaftarFile($pesanan->file_hasil_final ?? null);
        return $daftar[$index] ?? ($daftar[0] ?? null);
    }

    /**
     * Sinkronkan beban pesanan aktif pada tabel kelola_desainer jika tersedia.
     */
    private function sinkronBebanDesainer(int $idDesainer): void
    {
        if (!$this->tabelTersedia('kelola_desainer') || !$this->tabelTersedia('pesanan')) {
            return;
        }

        $jumlah = (int) DB::table('pesanan')
            ->where('id_desainer', $idDesainer)
            ->whereIn('status_pengerjaan', ['Antrean', 'Dikerjakan', 'Revisi'])
            ->count();

        DB::table('kelola_desainer')
            ->where('id_user', $idDesainer)
            ->update([
                'pesanan_aktif' => $jumlah,
                'updated_at'    => now(),
            ]);
    }

    /**
     * S3-3-b: Simpan berkas master hasil final, catatan penyerahan, waktu_selesai, status Selesai, + log riwayat.
     */
    public function simpanHasilFinal(int $idDesainer, int $idPesanan, array $daftarPathFile, ?string $catatan = null): ?string
    {
        $pesanan = $this->cariMilikDesainer($idDesainer, $idPesanan);
        if (!$pesanan) {
            return null;
        }

        $nilaiFile = count($daftarPathFile) === 1
            ? $daftarPathFile[0]
            : json_encode(array_values($daftarPathFile));

        $namaBerkas = implode(', ', array_map('basename', $daftarPathFile));
        $catatanBersih = trim((string) $catatan);
        $ket = 'Desainer mengunggah file master hasil final (' . $namaBerkas . '). Status pesanan SELESAI dan siap diunduh klien.'
            . ($catatanBersih !== '' ? ' Catatan: ' . $catatanBersih : '');

        DB::transaction(function () use ($idDesainer, $idPesanan, $nilaiFile, $catatanBersih, $ket) {
            $update = [
                'status_pengerjaan' => 'Selesai',
                'updated_at'        => now(),
            ];
            if (Schema::hasColumn('pesanan', 'file_hasil_final')) {
                $update['file_hasil_final'] = $nilaiFile;
            }
            if (Schema::hasColumn('pesanan', 'catatan_hasil_final')) {
                $update['catatan_hasil_final'] = $catatanBersih !== '' ? $catatanBersih : null;
            }
            if (Schema::hasColumn('pesanan', 'waktu_selesai')) {
                $update['waktu_selesai'] = now();
            }

            DB::table('pesanan')
                ->where('id', $idPesanan)
                ->where('id_desainer', $idDesainer)
                ->update($update);

            DB::table('riwayat_status_pesanan')->insert([
                'id_pesanan' => $idPesanan,
                'status'     => 'Selesai',
                'keterangan' => $ket,
                'created_at' => now(),
            ]);

            $this->sinkronBebanDesainer($idDesainer);
        });

        return $pesanan->no_pesanan;
    }
}
