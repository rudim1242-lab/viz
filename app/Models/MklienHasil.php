<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model Modul #7 — Meninjau Hasil & Mengajukan Revisi (Role Klien: S4-3-d, S4-7-a, S4-9-a).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class MklienHasil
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
            return $c->format('d') . ' ' . $bulan[(int) $c->format('n')] . ' ' . $c->format('Y') . ', ' . $c->format('H:i') . ' WIB';
        } catch (\Throwable $e) {
            return $waktu;
        }
    }

    /**
     * Ekstrak daftar path file dari nilai kolom file_hasil_final (bisa 1 path string atau JSON array).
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
     * Deteksi tipe media untuk pratinjau UI (image / 3d / file).
     */
    private function deteksiTipeMedia(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            return 'image';
        }
        if (in_array($ext, ['glb', 'gltf'], true)) {
            return '3d';
        }
        return 'file';
    }

    /**
     * Ambil daftar seluruh pesanan milik klien login untuk navigasi/pilihan tinjau hasil.
     */
    public function ambilDaftarPesananKlien(int $idKlien): array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return [];
        }

        try {
            $rows = DB::table('pesanan')
                ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
                ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
                ->select(
                    'pesanan.id',
                    'pesanan.no_pesanan',
                    'pesanan.paket_layanan',
                    'pesanan.nama_proyek',
                    'pesanan.status_pengerjaan',
                    'pesanan.kuota_revisi',
                    'pesanan.deadline',
                    'pesanan.updated_at',
                    'desainer.name as nama_desainer',
                    'katalog_layanan.nama_layanan',
                    'katalog_layanan.kategori as kategori_layanan'
                )
                ->where('pesanan.id_klien', $idKlien)
                ->orderBy('pesanan.updated_at', 'desc')
                ->orderBy('pesanan.id', 'desc')
                ->get();

            $adaRevisiTerpakai = Schema::hasColumn('pesanan', 'revisi_terpakai');
            $adaHasilAwal = Schema::hasColumn('pesanan', 'file_hasil_awal');
            $adaHasilFinal = Schema::hasColumn('pesanan', 'file_hasil_final');

            $extraMap = [];
            if ($adaRevisiTerpakai || $adaHasilAwal || $adaHasilFinal) {
                $kolomExtra = ['id'];
                if ($adaRevisiTerpakai) $kolomExtra[] = 'revisi_terpakai';
                if ($adaHasilAwal) $kolomExtra[] = 'file_hasil_awal';
                if ($adaHasilFinal) $kolomExtra[] = 'file_hasil_final';

                $extraRows = DB::table('pesanan')
                    ->select($kolomExtra)
                    ->where('id_klien', $idKlien)
                    ->get();
                foreach ($extraRows as $ex) {
                    $extraMap[$ex->id] = $ex;
                }
            }

            return $rows->map(function ($row) use ($extraMap) {
                $ex = $extraMap[$row->id] ?? null;
                $kuotaTotal = (int) ($row->kuota_revisi ?? 0);
                $terpakai = (int) ($ex->revisi_terpakai ?? 0);
                $sisa = max(0, $kuotaTotal - $terpakai);

                return [
                    'id'              => (int) $row->id,
                    'no_pesanan'      => $row->no_pesanan,
                    'layanan'         => $row->nama_layanan ?: $row->paket_layanan,
                    'kategori'        => $row->kategori_layanan ?: 'Desain Grafis',
                    'nama_proyek'     => $row->nama_proyek,
                    'desainer'        => $row->nama_desainer ?: 'Belum Ditugaskan',
                    'status'          => $row->status_pengerjaan ?: 'Antrean',
                    'deadline'        => $this->formatTanggal($row->deadline),
                    'kuota_revisi'    => $kuotaTotal,
                    'revisi_terpakai' => $terpakai,
                    'sisa_kuota'      => $sisa,
                    'ada_hasil_awal'  => !empty($ex->file_hasil_awal ?? ''),
                    'ada_hasil_final' => !empty($ex->file_hasil_final ?? ''),
                ];
            })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil baris mentah pesanan milik klien untuk verifikasi kepemilikan.
     */
    public function cariMilikKlien(int $idKlien, int $idPesanan): ?object
    {
        if (!$this->tabelTersedia('pesanan')) {
            return null;
        }

        return DB::table('pesanan')
            ->where('id', $idPesanan)
            ->where('id_klien', $idKlien)
            ->first();
    }

    /**
     * Ambil detail lengkap 1 pesanan milik klien beserta file hasil dari Proses #6 & riwayat status.
     */
    public function ambilDetailPesananKlien(int $idKlien, int $idPesanan): ?array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return null;
        }

        $row = DB::table('pesanan')
            ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
            ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
            ->select(
                'pesanan.*',
                'desainer.name as nama_desainer',
                'katalog_layanan.nama_layanan',
                'katalog_layanan.kategori as kategori_layanan'
            )
            ->where('pesanan.id', $idPesanan)
            ->where('pesanan.id_klien', $idKlien)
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

        // Susun daftar media pratinjau nyata dari file_hasil_revisi (Proses #8), file_hasil_awal & file_hasil_final (Proses #6)
        $media = [];
        $fileRevisi = trim((string) ($row->file_hasil_revisi ?? ''));
        if ($fileRevisi !== '') {
            $media[] = [
                'judul' => 'Hasil Revisi Terbaru — ' . basename($fileRevisi),
                'path'  => $fileRevisi,
                'url'   => asset($fileRevisi),
                'tipe'  => $this->deteksiTipeMedia($fileRevisi),
            ];
        }

        $fileAwal = trim((string) ($row->file_hasil_awal ?? ''));
        if ($fileAwal !== '') {
            $media[] = [
                'judul' => 'Hasil Awal — ' . basename($fileAwal),
                'path'  => $fileAwal,
                'url'   => asset($fileAwal),
                'tipe'  => $this->deteksiTipeMedia($fileAwal),
            ];
        }

        foreach ($this->uraiDaftarFile($row->file_hasil_final ?? null) as $idx => $pathFinal) {
            $media[] = [
                'judul' => 'Hasil Final #' . ($idx + 1) . ' — ' . basename($pathFinal),
                'path'  => $pathFinal,
                'url'   => asset($pathFinal),
                'tipe'  => $this->deteksiTipeMedia($pathFinal),
            ];
        }

        $kuotaTotal = (int) ($row->kuota_revisi ?? 0);
        $revisiTerpakai = (int) ($row->revisi_terpakai ?? 0);
        $sisaKuota = max(0, $kuotaTotal - $revisiTerpakai);

        $namaLayanan = $row->nama_layanan ?: $row->paket_layanan;
        $labelLayanan = trim($namaLayanan . ($row->jenis_pekerjaan ? ' — ' . $row->jenis_pekerjaan : ''));

        $catatanDesainer = trim((string) ($row->catatan_hasil_final ?? '')) !== ''
            ? (string) $row->catatan_hasil_final
            : (trim((string) ($row->catatan_hasil_revisi ?? '')) !== ''
                ? (string) $row->catatan_hasil_revisi
                : (trim((string) ($row->catatan_hasil_awal ?? '')) !== ''
                    ? (string) $row->catatan_hasil_awal
                    : 'Belum ada catatan pengerjaan dari desainer.'));

        $sudahDisetujui = !empty($row->persetujuan_klien ?? false) || $row->status_pengerjaan === 'Selesai';
        $adaFileUnduh = !empty($media);

        return [
            'id'                   => (int) $row->id,
            'no_pesanan'           => $row->no_pesanan,
            'nama_proyek'          => $row->nama_proyek,
            'layanan'              => $labelLayanan,
            'kategori'             => $row->kategori_layanan ?: 'Desain Grafis',
            'desainer'             => $row->nama_desainer ?: 'Belum Ditugaskan',
            'status'               => $row->status_pengerjaan ?: 'Antrean',
            'status_bayar'         => $row->status_bayar,
            'diunggah'             => $this->formatWaktu($row->updated_at),
            'deadline'             => $this->formatTanggal($row->deadline),
            'kuota_total'          => $kuotaTotal,
            'revisi_terpakai'      => $revisiTerpakai,
            'kuota'                => $sisaKuota,
            'sudah_disetujui'      => $sudahDisetujui,
            'catatan'              => $catatanDesainer,
            'catatan_revisi_akhir' => $row->catatan_revisi ?? '',
            'media'                => $media,
            'ada_file_unduh'       => $adaFileUnduh,
            'riwayat'              => $riwayat,
        ];
    }

    /**
     * Ambil path file terbaik untuk diunduh klien (prioritas file_hasil_final, lalu file_hasil_awal).
     */
    public function ambilPathFileUnduh(int $idKlien, int $idPesanan): ?string
    {
        $pesanan = $this->cariMilikKlien($idKlien, $idPesanan);
        if (!$pesanan) {
            return null;
        }

        $daftarFinal = $this->uraiDaftarFile($pesanan->file_hasil_final ?? null);
        if (!empty($daftarFinal)) {
            return $daftarFinal[0];
        }

        $fileRevisi = trim((string) ($pesanan->file_hasil_revisi ?? ''));
        if ($fileRevisi !== '') {
            return $fileRevisi;
        }

        $fileAwal = trim((string) ($pesanan->file_hasil_awal ?? ''));
        return $fileAwal !== '' ? $fileAwal : null;
    }

    /**
     * Sinkronkan beban pesanan aktif desainer di tabel kelola_desainer bila tersedia.
     */
    private function sinkronBebanDesainer(?int $idDesainer): void
    {
        if (!$idDesainer || !$this->tabelTersedia('kelola_desainer') || !$this->tabelTersedia('pesanan')) {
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
     * S4-3-d: Klien menyetujui hasil pekerjaan -> status Selesai, waktu_selesai tercatat, + log riwayat.
     */
    public function setujuiHasil(int $idKlien, int $idPesanan): ?string
    {
        $pesanan = $this->cariMilikKlien($idKlien, $idPesanan);
        if (!$pesanan) {
            return null;
        }

        DB::transaction(function () use ($idKlien, $idPesanan, $pesanan) {
            $update = [
                'status_pengerjaan' => 'Selesai',
                'updated_at'        => now(),
            ];
            if (Schema::hasColumn('pesanan', 'persetujuan_klien')) {
                $update['persetujuan_klien'] = true;
            }
            if (Schema::hasColumn('pesanan', 'waktu_selesai')) {
                $update['waktu_selesai'] = now();
            }

            DB::table('pesanan')
                ->where('id', $idPesanan)
                ->where('id_klien', $idKlien)
                ->update($update);

            DB::table('riwayat_status_pesanan')->insert([
                'id_pesanan' => $idPesanan,
                'status'     => 'Selesai',
                'keterangan' => 'Klien menyetujui hasil desain dan menyelesaikan pesanan.',
                'created_at' => now(),
            ]);

            $this->sinkronBebanDesainer($pesanan->id_desainer ? (int) $pesanan->id_desainer : null);
        });

        return $pesanan->no_pesanan;
    }

    /**
     * S4-7-a: Klien mengajukan revisi -> simpan catatan & lampiran, revisi_terpakai +1, status -> Revisi.
     */
    public function ajukanRevisi(int $idKlien, int $idPesanan, string $catatanPerbaikan, ?string $pathLampiran = null): ?array
    {
        $pesanan = $this->cariMilikKlien($idKlien, $idPesanan);
        if (!$pesanan) {
            return null;
        }

        $kuotaTotal = (int) ($pesanan->kuota_revisi ?? 0);
        $terpakaiSekarang = (int) ($pesanan->revisi_terpakai ?? 0);
        $sisaSekarang = max(0, $kuotaTotal - $terpakaiSekarang);

        if ($sisaSekarang <= 0) {
            return [
                'kuota_habis' => true,
                'no_pesanan'  => $pesanan->no_pesanan,
                'sisa_kuota'  => 0,
            ];
        }

        $terpakaiBaru = $terpakaiSekarang + 1;
        $sisaBaru = max(0, $kuotaTotal - $terpakaiBaru);
        $catatanBersih = trim($catatanPerbaikan);

        DB::transaction(function () use ($idKlien, $idPesanan, $pesanan, $terpakaiBaru, $sisaBaru, $catatanBersih, $pathLampiran) {
            $update = [
                'status_pengerjaan' => 'Revisi',
                'updated_at'        => now(),
            ];
            if (Schema::hasColumn('pesanan', 'revisi_terpakai')) {
                $update['revisi_terpakai'] = $terpakaiBaru;
            }
            if (Schema::hasColumn('pesanan', 'catatan_revisi')) {
                $update['catatan_revisi'] = $catatanBersih;
            }
            if ($pathLampiran !== null && Schema::hasColumn('pesanan', 'file_lampiran_revisi')) {
                $update['file_lampiran_revisi'] = $pathLampiran;
            }

            DB::table('pesanan')
                ->where('id', $idPesanan)
                ->where('id_klien', $idKlien)
                ->update($update);

            DB::table('riwayat_status_pesanan')->insert([
                'id_pesanan' => $idPesanan,
                'status'     => 'Revisi',
                'keterangan' => "Klien mengajukan Revisi #{$terpakaiBaru} (Sisa kuota: {$sisaBaru}). Catatan: {$catatanBersih}",
                'created_at' => now(),
            ]);

            $this->sinkronBebanDesainer($pesanan->id_desainer ? (int) $pesanan->id_desainer : null);
        });

        return [
            'kuota_habis' => false,
            'no_pesanan'  => $pesanan->no_pesanan,
            'sisa_kuota'  => $sisaBaru,
            'revisi_ke'   => $terpakaiBaru,
        ];
    }

    /**
     * S4-9-a: Tambah kuota revisi pesanan + catat pembayaran top-up & log riwayat.
     */
    public function tambahKuotaRevisi(
        int $idKlien,
        int $idPesanan,
        string $paketKode,
        int $jumlahTambah,
        int $harga,
        string $metodeBayar
    ): ?array {
        $pesanan = $this->cariMilikKlien($idKlien, $idPesanan);
        if (!$pesanan) {
            return null;
        }

        $kuotaBaru = (int) ($pesanan->kuota_revisi ?? 0) + $jumlahTambah;
        $terpakai = (int) ($pesanan->revisi_terpakai ?? 0);
        $sisaBaru = max(0, $kuotaBaru - $terpakai);

        DB::transaction(function () use ($idKlien, $idPesanan, $pesanan, $kuotaBaru, $paketKode, $jumlahTambah, $harga, $metodeBayar) {
            DB::table('pesanan')
                ->where('id', $idPesanan)
                ->where('id_klien', $idKlien)
                ->update([
                    'kuota_revisi' => $kuotaBaru,
                    'updated_at'   => now(),
                ]);

            if ($this->tabelTersedia('pembayaran')) {
                DB::table('pembayaran')->insert([
                    'id_pesanan'          => $idPesanan,
                    'metode_pembayaran'   => $metodeBayar,
                    'penyedia_pembayaran' => 'Top-Up ' . $paketKode,
                    'jumlah_bayar'        => $harga,
                    'status_verifikasi'   => 'Terverifikasi',
                    'waktu_bayar'         => now(),
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }

            DB::table('riwayat_status_pesanan')->insert([
                'id_pesanan' => $idPesanan,
                'status'     => $pesanan->status_pengerjaan,
                'keterangan' => "Klien membeli {$paketKode} (+{$jumlahTambah} kuota revisi via {$metodeBayar}).",
                'created_at' => now(),
            ]);
        });

        return [
            'no_pesanan' => $pesanan->no_pesanan,
            'tambah'     => $jumlahTambah,
            'sisa_kuota' => $sisaBaru,
        ];
    }
}
