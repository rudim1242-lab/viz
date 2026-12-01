<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model Modul #6 & #12 — Mengerjakan Pesanan & Unggah Hasil Final (Role Desainer).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class MdesainerPesanan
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

    private function apakahTerlambat(?string $deadline, string $status): bool
    {
        if (!$deadline || in_array($status, ['Selesai', 'Batal'], true)) {
            return false;
        }
        try {
            return Carbon::parse($deadline)->endOfDay()->lt(now()->startOfDay());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Ambil profil ringkas desainer yang sedang login untuk topbar Panel Desainer.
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
     * S3-1-a & S3-6-b: Ambil daftar pesanan yang ditugaskan khusus ke desainer login.
     */
    public function ambilDaftarTugas(int $idDesainer, ?string $cari = null, ?string $status = null): array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return [];
        }

        try {
            $query = DB::table('pesanan')
                ->leftJoin('users as klien', 'pesanan.id_klien', '=', 'klien.id')
                ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
                ->select(
                    'pesanan.id',
                    'pesanan.no_pesanan',
                    'pesanan.paket_layanan',
                    'pesanan.jenis_pekerjaan',
                    'pesanan.nama_proyek',
                    'pesanan.deadline',
                    'pesanan.status_pengerjaan',
                    'pesanan.status_bayar',
                    'pesanan.created_at',
                    'klien.name as nama_klien',
                    'katalog_layanan.nama_layanan',
                    'katalog_layanan.kategori as kategori_layanan'
                )
                ->where('pesanan.id_desainer', $idDesainer)
                ->where('pesanan.status_pengerjaan', '!=', 'Batal')
                ->orderBy('pesanan.deadline', 'asc')
                ->orderBy('pesanan.id', 'desc');

            if ($status !== null && trim($status) !== '' && trim($status) !== 'Semua') {
                if (trim($status) === 'Terlambat') {
                    $query->whereDate('pesanan.deadline', '<', now()->toDateString())
                        ->whereNotIn('pesanan.status_pengerjaan', ['Selesai', 'Batal']);
                } else {
                    $query->where('pesanan.status_pengerjaan', trim($status));
                }
            }

            if ($cari !== null && trim($cari) !== '') {
                $q = '%' . trim($cari) . '%';
                $query->where(function ($sub) use ($q) {
                    $sub->where('pesanan.no_pesanan', 'like', $q)
                        ->orWhere('pesanan.nama_proyek', 'like', $q)
                        ->orWhere('klien.name', 'like', $q)
                        ->orWhere('katalog_layanan.nama_layanan', 'like', $q);
                });
            }

            return $query->get()->map(function ($row) {
                $status = $row->status_pengerjaan ?: 'Dikerjakan';
                $terlambat = $this->apakahTerlambat($row->deadline, $status);
                $namaLayanan = $row->nama_layanan ?: $row->paket_layanan;
                $labelLayanan = trim($namaLayanan . ($row->jenis_pekerjaan ? ' — ' . $row->jenis_pekerjaan : ''));

                return [
                    'id'          => (int) $row->id,
                    'no_pesanan'  => $row->no_pesanan,
                    'layanan'     => $labelLayanan,
                    'kategori'    => $row->kategori_layanan ?: 'Desain Grafis',
                    'nama_proyek' => $row->nama_proyek,
                    'klien'       => $row->nama_klien ?: 'Klien',
                    'deadline'    => $this->formatTanggal($row->deadline),
                    'terlambat'   => $terlambat,
                    'status'      => $status,
                    'status_bayar' => $row->status_bayar,
                ];
            })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * S3-1-b: Ambil detail lengkap 1 pesanan milik desainer login (verifikasi kepemilikan ketat).
     */
    public function ambilDetailTugas(int $idDesainer, int $idPesanan): ?array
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
                'klien.email as email_klien',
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

        $status = $row->status_pengerjaan ?: 'Dikerjakan';
        $terlambat = $this->apakahTerlambat($row->deadline, $status);
        $deadlineTeks = $this->formatTanggal($row->deadline) . ($terlambat ? ' (Melewati Deadline)' : '');
        $namaLayanan = $row->nama_layanan ?: $row->paket_layanan;
        $kat = $row->kategori_layanan ? " ({$row->kategori_layanan})" : '';

        return [
            'id'                  => (int) $row->id,
            'no_pesanan'          => $row->no_pesanan,
            'klien'               => $row->nama_klien ?: 'Klien #' . $row->id_klien,
            'layanan'             => trim($namaLayanan . ($row->jenis_pekerjaan ? ' — ' . $row->jenis_pekerjaan : '') . $kat),
            'nama_proyek'         => $row->nama_proyek,
            'format_hasil'        => $row->format_hasil ?: '-',
            'deadline'            => $deadlineTeks,
            'terlambat'           => $terlambat,
            'status'              => $status,
            'status_bayar'        => $row->status_bayar,
            'deskripsi'           => $row->deskripsi ?: '-',
            'file_referensi'      => $row->file_referensi ?: '',
            'nama_file_referensi' => $row->file_referensi ? basename($row->file_referensi) : '',
            'link_ref'            => $row->link_referensi ?: '',
            'file_hasil_awal'     => $row->file_hasil_awal ?? '',
            'catatan_hasil_awal'  => $row->catatan_hasil_awal ?? '',
            'file_hasil_final'    => $row->file_hasil_final ?? '',
            'catatan_hasil_final' => $row->catatan_hasil_final ?? '',
            'catatan_revisi'      => $row->catatan_revisi ?? '',
            'riwayat'             => $riwayat,
        ];
    }

    /**
     * Ambil baris mentah pesanan milik desainer (untuk validasi kepemilikan & hapus file lama).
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
     * S3-2-a: Perbarui status pengerjaan pesanan + catat baris baru ke riwayat_status_pesanan.
     */
    public function perbaruiStatus(int $idDesainer, int $idPesanan, string $statusBaru, ?string $catatan = null): ?string
    {
        $pesanan = $this->cariMilikDesainer($idDesainer, $idPesanan);
        if (!$pesanan) {
            return null;
        }

        $ket = trim((string) $catatan) !== ''
            ? trim((string) $catatan)
            : "Desainer memperbarui status pengerjaan menjadi {$statusBaru}.";

        DB::transaction(function () use ($idDesainer, $idPesanan, $statusBaru, $ket) {
            $update = [
                'status_pengerjaan' => $statusBaru,
                'updated_at'        => now(),
            ];
            if ($statusBaru === 'Selesai' && Schema::hasColumn('pesanan', 'waktu_selesai')) {
                $update['waktu_selesai'] = now();
            }

            DB::table('pesanan')
                ->where('id', $idPesanan)
                ->where('id_desainer', $idDesainer)
                ->update($update);

            DB::table('riwayat_status_pesanan')->insert([
                'id_pesanan' => $idPesanan,
                'status'     => $statusBaru,
                'keterangan' => $ket,
                'created_at' => now(),
            ]);

            $this->sinkronBebanDesainer($idDesainer);
        });

        return $pesanan->no_pesanan;
    }

    /**
     * S3-3-a: Simpan path file hasil awal & catatan desainer ke database + log riwayat.
     */
    public function simpanHasilAwal(int $idDesainer, int $idPesanan, string $pathFile, ?string $catatan = null): ?string
    {
        $pesanan = $this->cariMilikDesainer($idDesainer, $idPesanan);
        if (!$pesanan) {
            return null;
        }

        $namaFile = basename($pathFile);
        $catatanBersih = trim((string) $catatan);
        $ket = 'Desainer mengunggah hasil awal ("' . $namaFile . '") untuk ditinjau klien.'
            . ($catatanBersih !== '' ? ' Catatan: ' . $catatanBersih : '');

        DB::transaction(function () use ($idDesainer, $idPesanan, $pathFile, $catatanBersih, $ket) {
            $update = [
                'status_pengerjaan' => 'Menunggu Tinjauan Klien',
                'updated_at'        => now(),
            ];
            if (Schema::hasColumn('pesanan', 'file_hasil_awal')) {
                $update['file_hasil_awal'] = $pathFile;
            }
            if (Schema::hasColumn('pesanan', 'catatan_hasil_awal')) {
                $update['catatan_hasil_awal'] = $catatanBersih !== '' ? $catatanBersih : null;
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

    /**
     * S3-3-b: Ambil daftar pesanan milik desainer untuk halaman Hasil Final.
     */
    public function ambilDaftarHasilFinal(int $idDesainer): array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return [];
        }

        try {
            $rows = DB::table('pesanan')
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
                ->get();

            return $rows->map(function ($row) {
                $sudahFinal = !empty($row->file_hasil_final ?? null) || $row->status_pengerjaan === 'Selesai';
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

                $terlambat = !$sudahFinal && $this->apakahTerlambat($row->deadline, (string) $row->status_pengerjaan);
                $namaLayanan = $row->nama_layanan ?: $row->paket_layanan;
                $katSingkat = $row->kategori_layanan === '3D Modelling' ? '(3D)' : '(Grafis)';

                return [
                    'id'          => (int) $row->id,
                    'no_pesanan'  => $row->no_pesanan,
                    'layanan'     => trim("{$namaLayanan} {$katSingkat}"),
                    'nama_proyek' => $row->nama_proyek,
                    'klien'       => $row->nama_klien ?: 'Klien #' . $row->id_klien,
                    'deadline'    => $this->formatTanggal($row->deadline),
                    'terlambat'   => $terlambat,
                    'status'      => $statusFinal,
                    'disetujui'   => $disetujui,
                    'bayar_lunas' => $lunas,
                    'ket_syarat'  => $ketSyarat,
                    'file_final'  => $row->file_hasil_final ?? '',
                ];
            })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * S3-3-b: Simpan berkas hasil final & catatan penyerahan desainer ke MySQL + ubah status ke Selesai.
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
        $ket = 'Desainer mengunggah file master hasil final (' . $namaBerkas . '). Status pesanan SELESAI.'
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
