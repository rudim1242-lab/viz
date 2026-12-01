<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model Modul #9 — Melacak Progres Pesanan (Role Klien: S4-3-b).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class MklienLacak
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
     * Pemetaan status_pengerjaan (Proses #4-#8) ke indeks Stepper 4 tahap (0..3).
     * 0 = Menunggu, 1 = Dikerjakan, 2 = REVISI, 3 = Selesai
     */
    private function hitungTahapIdx(string $status): int
    {
        return match (trim($status)) {
            'Antrean', 'Antrean/Baru', 'Menunggu', 'Batal' => 0,
            'Dikerjakan', 'Menunggu Tinjauan Klien'        => 1,
            'Revisi'                                       => 2,
            'Selesai'                                      => 3,
            default                                        => 0,
        };
    }

    private function labelStatusTampil(string $status): string
    {
        return match (trim($status)) {
            'Antrean', 'Antrean/Baru' => 'Menunggu',
            default                   => $status !== '' ? $status : 'Menunggu',
        };
    }

    private function buatInisial(?string $nama): string
    {
        $teks = trim((string) $nama);
        if ($teks === '') {
            return '?';
        }
        $bagian = preg_split('/\s+/', $teks) ?: [];
        if (count($bagian) >= 2) {
            return strtoupper(substr($bagian[0], 0, 1) . substr($bagian[1], 0, 1));
        }
        return strtoupper(substr($teks, 0, 2));
    }

    /**
     * Ambil kronologi log aktivitas dari tabel riwayat_status_pesanan secara berurutan (terbaru dulu).
     */
    public function ambilKronologiRiwayat(int $idPesanan): array
    {
        if (!$this->tabelTersedia('riwayat_status_pesanan')) {
            return [];
        }

        return DB::table('riwayat_status_pesanan')
            ->where('id_pesanan', $idPesanan)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(fn ($r) => [
                'waktu'  => $this->formatWaktu($r->created_at),
                'status' => (string) ($r->status ?? ''),
                'ket'    => (string) ($r->keterangan ?? '-'),
            ])->all();
    }

    /**
     * Format satu baris hasil join pesanan menjadi struktur siap pakai untuk UI & JSON.
     */
    private function formatBarisPesanan(object $row, ?object $bayar, array $riwayat): array
    {
        $statusDb = (string) ($row->status_pengerjaan ?? 'Antrean');
        $statusUi = $this->labelStatusTampil($statusDb);
        $tahapIdx = $this->hitungTahapIdx($statusDb);

        $namaLayanan = $row->nama_layanan ?: $row->paket_layanan;
        $katSingkat = ($row->kategori_layanan ?? '') === '3D Modelling' ? '(3D)' : '(Grafis)';
        $labelLayanan = trim($namaLayanan . ($row->jenis_pekerjaan ? ' — ' . $row->jenis_pekerjaan : '') . ' ' . $katSingkat);

        $namaDesainer = $row->nama_desainer
            ? $row->nama_desainer . (!empty($row->spesialisasi_desainer) ? ' (' . $row->spesialisasi_desainer . ')' : '')
            : 'Menunggu Penugasan Admin';

        $hargaFmt = 'Rp ' . number_format((int) ($row->total_harga ?? 0), 0, ',', '.');
        $metodeInfo = ($bayar && !empty($bayar->metode_pembayaran)) ? ' • ' . $bayar->metode_pembayaran : '';
        $bayarTeks = ($row->status_bayar ?: 'Menunggu Pembayaran') . " ({$hargaFmt}{$metodeInfo})";

        $kuotaTotal = (int) ($row->kuota_revisi ?? 0);
        $revisiTerpakai = (int) ($row->revisi_terpakai ?? 0);
        $sisaKuota = max(0, $kuotaTotal - $revisiTerpakai);

        $adaHasil = !empty($row->file_hasil_awal ?? '')
            || !empty($row->file_hasil_revisi ?? '')
            || !empty($row->file_hasil_final ?? '');

        $waktuUpdate = $row->updated_at ?? $row->created_at ?? null;
        $urutanTs = $waktuUpdate ? (int) Carbon::parse($waktuUpdate)->timestamp : 0;

        return [
            'id'           => (int) $row->id,
            'no_pesanan'   => $row->no_pesanan,
            'layanan'      => $labelLayanan,
            'nama_proyek'  => $row->nama_proyek,
            'desainer'     => $namaDesainer,
            'desainer_in'  => $row->nama_desainer ? $this->buatInisial($row->nama_desainer) : '?',
            'deadline'     => $this->formatTanggal($row->deadline),
            'bayar'        => $bayarTeks,
            'status_bayar' => $row->status_bayar,
            'status_db'    => $statusDb,
            'status'       => $statusUi,
            'tahap_idx'    => $tahapIdx,
            'sisa_kuota'   => $sisaKuota,
            'ada_hasil'    => $adaHasil,
            'timestamp'    => $this->formatWaktu($waktuUpdate),
            'urutan_ts'    => $urutanTs,
            'riwayat'      => $riwayat,
        ];
    }

    /**
     * Ambil daftar seluruh pesanan milik klien login beserta pembayaran & riwayat status.
     */
    public function ambilDaftarPesananKlien(int $idKlien, ?string $cari = null, ?string $status = null): array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return [];
        }

        try {
            $query = DB::table('pesanan')
                ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
                ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
                ->select(
                    'pesanan.*',
                    'desainer.name as nama_desainer',
                    'desainer.spesialisasi as spesialisasi_desainer',
                    'katalog_layanan.nama_layanan',
                    'katalog_layanan.kategori as kategori_layanan'
                )
                ->where('pesanan.id_klien', $idKlien)
                ->orderBy('pesanan.updated_at', 'desc')
                ->orderBy('pesanan.id', 'desc');

            if ($status !== null && trim($status) !== '' && trim($status) !== 'Semua') {
                $st = trim($status);
                if ($st === 'Menunggu') {
                    $query->whereIn('pesanan.status_pengerjaan', ['Antrean', 'Antrean/Baru', 'Menunggu']);
                } else {
                    $query->where('pesanan.status_pengerjaan', $st);
                }
            }

            if ($cari !== null && trim($cari) !== '') {
                $q = '%' . trim($cari) . '%';
                $query->where(function ($sub) use ($q) {
                    $sub->where('pesanan.no_pesanan', 'like', $q)
                        ->orWhere('pesanan.nama_proyek', 'like', $q)
                        ->orWhere('katalog_layanan.nama_layanan', 'like', $q);
                });
            }

            $rows = $query->get();
            if ($rows->isEmpty()) {
                return [];
            }

            $ids = $rows->pluck('id')->all();

            // Batch-load pembayaran terbaru per pesanan
            $pembayaranMap = [];
            if ($this->tabelTersedia('pembayaran')) {
                $bayarRows = DB::table('pembayaran')
                    ->whereIn('id_pesanan', $ids)
                    ->orderBy('id', 'desc')
                    ->get();
                foreach ($bayarRows as $b) {
                    if (!isset($pembayaranMap[$b->id_pesanan])) {
                        $pembayaranMap[$b->id_pesanan] = $b;
                    }
                }
            }

            // Batch-load riwayat status per pesanan
            $riwayatMap = [];
            if ($this->tabelTersedia('riwayat_status_pesanan')) {
                $rwRows = DB::table('riwayat_status_pesanan')
                    ->whereIn('id_pesanan', $ids)
                    ->orderBy('created_at', 'desc')
                    ->orderBy('id', 'desc')
                    ->get();
                foreach ($rwRows as $r) {
                    $riwayatMap[$r->id_pesanan][] = [
                        'waktu'  => $this->formatWaktu($r->created_at),
                        'status' => (string) ($r->status ?? ''),
                        'ket'    => (string) ($r->keterangan ?? '-'),
                    ];
                }
            }

            return $rows->map(function ($row) use ($pembayaranMap, $riwayatMap) {
                return $this->formatBarisPesanan(
                    $row,
                    $pembayaranMap[$row->id] ?? null,
                    $riwayatMap[$row->id] ?? []
                );
            })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil detail pelacakan 1 pesanan milik klien berdasarkan ID (verifikasi kepemilikan).
     */
    public function ambilDetailById(int $idKlien, int $idPesanan): ?array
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

        return $this->formatBarisPesanan($row, $bayar, $this->ambilKronologiRiwayat((int) $row->id));
    }

    /**
     * Ambil detail pelacakan 1 pesanan milik klien berdasarkan no_pesanan (verifikasi kepemilikan).
     */
    public function ambilDetailByNo(int $idKlien, string $noPesanan): ?array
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
                'desainer.spesialisasi as spesialisasi_desainer',
                'katalog_layanan.nama_layanan',
                'katalog_layanan.kategori as kategori_layanan'
            )
            ->where('pesanan.no_pesanan', trim($noPesanan))
            ->where('pesanan.id_klien', $idKlien)
            ->first();

        if (!$row) {
            return null;
        }

        $bayar = $this->tabelTersedia('pembayaran')
            ? DB::table('pembayaran')->where('id_pesanan', $row->id)->orderBy('id', 'desc')->first()
            : null;

        return $this->formatBarisPesanan($row, $bayar, $this->ambilKronologiRiwayat((int) $row->id));
    }
}
