<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Model Modul #13 — Mengunduh Hasil Final (Role Klien: S4-6-a & S4-5).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class MklienHasilFinal
{
    private function tabelTersedia(string $namaTabel): bool
    {
        try {
            return Schema::hasTable($namaTabel);
        } catch (\Throwable $e) {
            return false;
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

    private function formatUkuranBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 KB';
        }
        $unit = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $val = (float) $bytes;
        while ($val >= 1024 && $i < count($unit) - 1) {
            $val /= 1024;
            $i++;
        }
        return round($val, 2) . ' ' . $unit[$i];
    }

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
     * Ambil daftar pesanan milik klien login yang sudah memiliki file hasil final / berstatus Selesai.
     */
    public function ambilDaftarPesananFinal(int $idKlien): array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return [];
        }

        try {
            $adaFileFinal = Schema::hasColumn('pesanan', 'file_hasil_final');
            $adaRating = Schema::hasColumn('pesanan', 'rating_desainer');

            $kolomSelect = [
                'pesanan.id',
                'pesanan.no_pesanan',
                'pesanan.paket_layanan',
                'pesanan.nama_proyek',
                'pesanan.status_bayar',
                'pesanan.status_pengerjaan',
                'pesanan.updated_at',
                'desainer.name as nama_desainer',
                'katalog_layanan.nama_layanan',
            ];
            if ($adaRating) {
                $kolomSelect[] = 'pesanan.rating_desainer';
            }

            $query = DB::table('pesanan')
                ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
                ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
                ->select($kolomSelect)
                ->where('pesanan.id_klien', $idKlien)
                ->where(function ($sub) use ($adaFileFinal) {
                    $sub->where('pesanan.status_pengerjaan', 'Selesai');
                    if ($adaFileFinal) {
                        $sub->orWhereNotNull('pesanan.file_hasil_final');
                    }
                })
                ->orderBy('pesanan.updated_at', 'desc')
                ->orderBy('pesanan.id', 'desc');

            return $query->get()->map(fn ($row) => [
                'id'              => (int) $row->id,
                'no_pesanan'      => $row->no_pesanan,
                'layanan'         => $row->nama_layanan ?: $row->paket_layanan,
                'nama_proyek'     => $row->nama_proyek,
                'desainer'        => $row->nama_desainer ?: 'Tim Viz3D',
                'status'          => $row->status_pengerjaan,
                'status_bayar'    => $row->status_bayar,
                'rating_desainer' => isset($row->rating_desainer) ? (int) $row->rating_desainer : null,
                'waktu'           => $this->formatWaktu($row->updated_at),
            ])->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Cari baris mentah pesanan milik klien untuk verifikasi kepemilikan ketat.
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
     * Ambil detail lengkap 1 pesanan final milik klien beserta metadata file fisik & riwayat.
     */
    public function ambilDetailHasilFinal(int $idKlien, int $idPesanan): ?array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return null;
        }

        $row = DB::table('pesanan')
            ->leftJoin('users as klien', 'pesanan.id_klien', '=', 'klien.id')
            ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
            ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
            ->select(
                'pesanan.*',
                'klien.name as nama_klien',
                'desainer.name as nama_desainer',
                'desainer.spesialisasi as spesialisasi_desainer',
                'katalog_layanan.nama_layanan',
                'katalog_layanan.kategori as kategori_layanan'
            )
            ->where('pesanan.id', $idPesanan)
            ->where('pesanan.id_klien', $idKlien)
            ->first();

        if (!$row) {
            return null;
        }

        $bayar = $this->tabelTersedia('pembayaran')
            ? DB::table('pembayaran')->where('id_pesanan', $row->id)->orderBy('id', 'desc')->first()
            : null;

        $daftarPathFinal = $this->uraiDaftarFile($row->file_hasil_final ?? null);
        $totalBytes = 0;
        $daftarFile = [];
        $media = [];

        foreach ($daftarPathFinal as $idx => $pathRelatif) {
            $absPath = public_path($pathRelatif);
            $adaDiDisk = File::exists($absPath);
            $bytes = $adaDiDisk ? (int) File::size($absPath) : 0;
            $totalBytes += $bytes;
            $ext = strtoupper(pathinfo($pathRelatif, PATHINFO_EXTENSION) ?: 'FILE');
            $namaFile = basename($pathRelatif);

            $daftarFile[] = [
                'index'    => $idx,
                'nama'     => $namaFile,
                'path'     => $pathRelatif,
                'format'   => '.' . $ext,
                'ukuran'   => $adaDiDisk ? $this->formatUkuranBytes($bytes) : 'Tidak ditemukan',
                'tersedia' => $adaDiDisk,
                'ket'      => 'File master final tanpa kompresi (' . $ext . ')',
            ];

            $tipe = $this->deteksiTipeMedia($pathRelatif);
            if ($adaDiDisk && ($tipe === 'image' || $tipe === '3d')) {
                $media[] = [
                    'judul' => $namaFile,
                    'url'   => asset($pathRelatif),
                    'tipe'  => $tipe,
                ];
            }
        }

        // Fallback pratinjau dari hasil revisi / hasil awal jika file final berupa arsip (.zip/.blend/.obj)
        foreach ([$row->file_hasil_revisi ?? '', $row->file_hasil_awal ?? ''] as $cand) {
            $c = trim((string) $cand);
            if ($c !== '' && File::exists(public_path($c))) {
                $tipe = $this->deteksiTipeMedia($c);
                if ($tipe === 'image' || $tipe === '3d') {
                    $media[] = [
                        'judul' => 'Pratinjau — ' . basename($c),
                        'url'   => asset($c),
                        'tipe'  => $tipe,
                    ];
                }
            }
        }

        $lunas = ($row->status_bayar === 'Lunas');
        $selesai = ($row->status_pengerjaan === 'Selesai');
        $adaFileFisik = collect($daftarFile)->contains('tersedia', true);
        $bisaUnduh = $lunas && $selesai && $adaFileFisik;

        $namaLayanan = $row->nama_layanan ?: $row->paket_layanan;
        $labelLayanan = trim($namaLayanan . ($row->jenis_pekerjaan ? ' — ' . $row->jenis_pekerjaan : ''));
        $metodeInfo = ($bayar && !empty($bayar->metode_pembayaran)) ? ' (' . $bayar->metode_pembayaran . ')' : '';

        return [
            'id'                  => (int) $row->id,
            'no_pesanan'          => $row->no_pesanan,
            'layanan'             => $labelLayanan,
            'nama_klien'          => $row->nama_klien ?: 'Klien',
            'nama_proyek'         => $row->nama_proyek,
            'total_pembayaran'    => 'Rp ' . number_format((int) ($row->total_harga ?? 0), 0, ',', '.'),
            'status_bayar'        => ($row->status_bayar ?: 'Menunggu Pembayaran') . $metodeInfo,
            'lunas'               => $lunas,
            'status_pesanan'      => strtoupper((string) ($row->status_pengerjaan ?: 'PROSES')),
            'selesai'             => $selesai,
            'bisa_unduh'          => $bisaUnduh,
            'desainer'            => $row->nama_desainer ?: 'Tim Viz3D',
            'spesialisasi'        => $row->spesialisasi_desainer ?: 'Desainer Viz3D Studio',
            'catatan'             => trim((string) ($row->catatan_hasil_final ?? '')) ?: 'File master hasil final telah disiapkan oleh desainer dan siap diunduh.',
            'waktu_unggah'        => $this->formatWaktu($row->waktu_selesai ?? $row->updated_at),
            'jumlah_unduh'        => (int) ($row->jumlah_unduh_final ?? 0),
            'terakhir_diunduh'    => !empty($row->terakhir_diunduh_at ?? null) ? $this->formatWaktu($row->terakhir_diunduh_at) : null,
            'rating_desainer'     => isset($row->rating_desainer) ? (int) $row->rating_desainer : null,
            'ulasan_desainer'     => (string) ($row->ulasan_desainer ?? ''),
            'total_ukuran_teks'   => $this->formatUkuranBytes($totalBytes),
            'media'               => $media,
            'file_final'          => $daftarFile,
        ];
    }

    /**
     * Ambil path file hasil final pada indeks tertentu untuk proses download.
     */
    public function ambilPathFileFinal(int $idKlien, int $idPesanan, int $index = 0): ?string
    {
        $pesanan = $this->cariMilikKlien($idKlien, $idPesanan);
        if (!$pesanan) {
            return null;
        }

        $daftar = $this->uraiDaftarFile($pesanan->file_hasil_final ?? null);
        return $daftar[$index] ?? ($daftar[0] ?? null);
    }

    /**
     * Catat aktivitas pengunduhan file hasil final oleh klien ke pesanan & riwayat_status_pesanan.
     */
    public function catatPengunduhan(int $idKlien, int $idPesanan, string $namaFile): void
    {
        DB::transaction(function () use ($idKlien, $idPesanan, $namaFile) {
            $update = ['updated_at' => now()];
            if (Schema::hasColumn('pesanan', 'jumlah_unduh_final')) {
                $update['jumlah_unduh_final'] = DB::raw('COALESCE(jumlah_unduh_final, 0) + 1');
            }
            if (Schema::hasColumn('pesanan', 'terakhir_diunduh_at')) {
                $update['terakhir_diunduh_at'] = now();
            }

            DB::table('pesanan')
                ->where('id', $idPesanan)
                ->where('id_klien', $idKlien)
                ->update($update);

            if ($this->tabelTersedia('riwayat_status_pesanan')) {
                DB::table('riwayat_status_pesanan')->insert([
                    'id_pesanan' => $idPesanan,
                    'status'     => 'Selesai',
                    'keterangan' => 'Klien mengunduh file hasil final ("' . $namaFile . '").',
                    'created_at' => now(),
                ]);
            }
        });
    }

    /**
     * Cek kelayakan pemberian rating untuk pesanan (harus Selesai / ada file final, dan belum pernah diberi rating).
     */
    public function cekKelayakanRating(object $pesanan): array
    {
        $adaFileFinal = !empty($this->uraiDaftarFile($pesanan->file_hasil_final ?? null));
        $sudahSelesai = (($pesanan->status_pengerjaan ?? '') === 'Selesai');

        if (!$sudahSelesai && !$adaFileFinal) {
            return [
                'boleh' => false,
                'pesan' => 'Rating hanya dapat diberikan setelah file hasil final tersedia atau pesanan berstatus SELESAI.',
            ];
        }

        if (!empty($pesanan->rating_desainer)) {
            return [
                'boleh' => false,
                'pesan' => 'Anda sudah memberikan rating untuk pesanan ini.',
            ];
        }

        return ['boleh' => true, 'pesan' => null];
    }

    /**
     * S4-5: Simpan rating & ulasan klien untuk desainer ke tabel pesanan + log riwayat.
     */
    public function simpanRating(int $idKlien, int $idPesanan, int $rating, ?string $ulasan = null): ?string
    {
        $pesanan = $this->cariMilikKlien($idKlien, $idPesanan);
        if (!$pesanan) {
            return null;
        }

        $ulasanBersih = trim((string) $ulasan);

        DB::transaction(function () use ($idKlien, $idPesanan, $pesanan, $rating, $ulasanBersih) {
            $update = ['updated_at' => now()];
            if (Schema::hasColumn('pesanan', 'rating_desainer')) {
                $update['rating_desainer'] = $rating;
            }
            if (Schema::hasColumn('pesanan', 'ulasan_desainer')) {
                $update['ulasan_desainer'] = $ulasanBersih !== '' ? $ulasanBersih : null;
            }

            DB::table('pesanan')
                ->where('id', $idPesanan)
                ->where('id_klien', $idKlien)
                ->update($update);

            if ($this->tabelTersedia('riwayat_status_pesanan')) {
                DB::table('riwayat_status_pesanan')->insert([
                    'id_pesanan' => $idPesanan,
                    'status'     => $pesanan->status_pengerjaan,
                    'keterangan' => "Klien memberikan rating {$rating}/5 bintang untuk desainer.",
                    'created_at' => now(),
                ]);
            }
        });

        return $pesanan->no_pesanan;
    }
}
