<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Model Modul #10 — Mengajukan & Memantau Komplain (Role Klien: S4-7-a & S4-7-c).
 * 100% Query Builder (DB::table) — tanpa Eloquent ORM.
 */
class MklienKomplain
{
    public const STATUS_DITERIMA = 'Diterima';
    public const STATUS_DIPROSES = 'Diproses';
    public const STATUS_SELESAI  = 'Selesai';
    public const STATUS_DITOLAK  = 'Ditolak';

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

    private function deteksiTipeBukti(?string $path): string
    {
        if (!$path) {
            return 'none';
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return 'image';
        }
        if ($ext === 'pdf') {
            return 'pdf';
        }
        return 'file';
    }

    /**
     * Hasilkan nomor tiket komplain otomatis berurutan: KMP-YYMM0001.
     */
    public function buatNoTiket(): string
    {
        $prefix = 'KMP-' . date('ym');

        if (!$this->tabelTersedia('komplain')) {
            return $prefix . '0001';
        }

        $terakhir = DB::table('komplain')
            ->where('no_tiket', 'like', $prefix . '%')
            ->orderBy('no_tiket', 'desc')
            ->first();

        if (!$terakhir || empty($terakhir->no_tiket)) {
            return $prefix . '0001';
        }

        $urutan = (int) substr($terakhir->no_tiket, strlen($prefix));
        return $prefix . str_pad((string) ($urutan + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Ambil daftar pesanan milik klien yang memenuhi syarat untuk diajukan komplain.
     */
    public function ambilPesananLayakKomplain(int $idKlien): array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return [];
        }

        try {
            $komplainAktifMap = [];
            if ($this->tabelTersedia('komplain')) {
                $aktifRows = DB::table('komplain')
                    ->select('id_pesanan', 'no_tiket', 'status_komplain')
                    ->where('id_klien', $idKlien)
                    ->whereIn('status_komplain', [self::STATUS_DITERIMA, self::STATUS_DIPROSES])
                    ->get();

                foreach ($aktifRows as $ar) {
                    $komplainAktifMap[(int) $ar->id_pesanan] = $ar->no_tiket;
                }
            }

            $rows = DB::table('pesanan')
                ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
                ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
                ->select(
                    'pesanan.id',
                    'pesanan.no_pesanan',
                    'pesanan.nama_proyek',
                    'pesanan.paket_layanan',
                    'pesanan.status_bayar',
                    'pesanan.status_pengerjaan',
                    'katalog_layanan.nama_layanan',
                    'desainer.name as nama_desainer'
                )
                ->where('pesanan.id_klien', $idKlien)
                ->where('pesanan.status_bayar', 'Lunas')
                ->whereIn('pesanan.status_pengerjaan', ['Antrean', 'Dikerjakan', 'Revisi', 'Selesai'])
                ->orderBy('pesanan.created_at', 'desc')
                ->orderBy('pesanan.id', 'desc')
                ->get();

            return $rows->map(function ($row) use ($komplainAktifMap) {
                $id = (int) $row->id;
                $tiketAktif = $komplainAktifMap[$id] ?? null;

                return [
                    'id'                => $id,
                    'no_pesanan'        => $row->no_pesanan,
                    'nama_proyek'       => $row->nama_proyek,
                    'layanan'           => $row->nama_layanan ?: $row->paket_layanan,
                    'desainer'          => $row->nama_desainer ?: 'Belum Ditugaskan',
                    'status_pengerjaan' => $row->status_pengerjaan,
                    'tiket_aktif'       => $tiketAktif,
                ];
            })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil seluruh daftar komplain milik klien login dengan dukungan pencarian & filter status.
     */
    public function ambilDaftarKomplainKlien(int $idKlien, ?string $cari = null, ?string $status = null): array
    {
        if (!$this->tabelTersedia('komplain')) {
            return [];
        }

        try {
            $query = DB::table('komplain')
                ->leftJoin('pesanan', 'komplain.id_pesanan', '=', 'pesanan.id')
                ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
                ->leftJoin('users as desainer', 'komplain.id_desainer', '=', 'desainer.id')
                ->select(
                    'komplain.id',
                    'komplain.no_tiket',
                    'komplain.id_pesanan',
                    'komplain.kategori_komplain',
                    'komplain.deskripsi',
                    'komplain.bukti_lampiran',
                    'komplain.status_komplain',
                    'komplain.tanggapan_admin',
                    'komplain.tindakan_admin',
                    'komplain.created_at',
                    'komplain.updated_at',
                    'pesanan.no_pesanan',
                    'pesanan.nama_proyek',
                    'pesanan.paket_layanan',
                    'katalog_layanan.nama_layanan',
                    'desainer.name as nama_desainer'
                )
                ->where('komplain.id_klien', $idKlien);

            if ($status !== null && trim($status) !== '' && strtolower(trim($status)) !== 'semua') {
                $query->where('komplain.status_komplain', trim($status));
            }

            if ($cari !== null && trim($cari) !== '') {
                $kata = trim($cari);
                $query->where(function ($q) use ($kata) {
                    $q->where('komplain.no_tiket', 'like', '%' . $kata . '%')
                      ->orWhere('pesanan.no_pesanan', 'like', '%' . $kata . '%')
                      ->orWhere('pesanan.nama_proyek', 'like', '%' . $kata . '%')
                      ->orWhere('komplain.deskripsi', 'like', '%' . $kata . '%')
                      ->orWhere('komplain.kategori_komplain', 'like', '%' . $kata . '%');
                });
            }

            return $query->orderBy('komplain.created_at', 'desc')
                ->orderBy('komplain.id', 'desc')
                ->get()
                ->map(function ($row) {
                    $adaBukti = !empty($row->bukti_lampiran) && File::exists(public_path($row->bukti_lampiran));
                    return [
                        'id'                => (int) $row->id,
                        'no_tiket'          => $row->no_tiket,
                        'id_pesanan'        => (int) $row->id_pesanan,
                        'no_pesanan'        => $row->no_pesanan ?: '-',
                        'nama_proyek'       => $row->nama_proyek ?: '-',
                        'layanan'           => $row->nama_layanan ?: ($row->paket_layanan ?: '-'),
                        'desainer'          => $row->nama_desainer ?: 'Tim Viz3D',
                        'kategori_komplain' => $row->kategori_komplain ?: 'Ketidaksesuaian Hasil',
                        'deskripsi'         => $row->deskripsi,
                        'status_komplain'   => $row->status_komplain ?: self::STATUS_DITERIMA,
                        'tanggapan_admin'   => $row->tanggapan_admin,
                        'tindakan_admin'    => $row->tindakan_admin,
                        'ada_bukti'         => $adaBukti,
                        'bukti_nama'        => $adaBukti ? basename($row->bukti_lampiran) : null,
                        'tanggal'           => $this->formatWaktu($row->created_at),
                    ];
                })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ambil detail lengkap 1 komplain milik klien login berdasarkan ID komplain.
     */
    public function ambilDetailKomplain(int $idKlien, int $idKomplain): ?array
    {
        if (!$this->tabelTersedia('komplain')) {
            return null;
        }

        $row = DB::table('komplain')
            ->leftJoin('pesanan', 'komplain.id_pesanan', '=', 'pesanan.id')
            ->leftJoin('katalog_layanan', 'pesanan.id_layanan', '=', 'katalog_layanan.id')
            ->leftJoin('users as desainer', 'komplain.id_desainer', '=', 'desainer.id')
            ->select(
                'komplain.*',
                'pesanan.no_pesanan',
                'pesanan.nama_proyek',
                'pesanan.paket_layanan',
                'pesanan.status_pengerjaan',
                'katalog_layanan.nama_layanan',
                'desainer.name as nama_desainer'
            )
            ->where('komplain.id', $idKomplain)
            ->where('komplain.id_klien', $idKlien)
            ->first();

        if (!$row) {
            return null;
        }

        $adaBukti = !empty($row->bukti_lampiran) && File::exists(public_path($row->bukti_lampiran));

        return [
            'id'                => (int) $row->id,
            'no_tiket'          => $row->no_tiket,
            'no_pesanan'        => $row->no_pesanan ?: '-',
            'nama_proyek'       => $row->nama_proyek ?: '-',
            'layanan'           => $row->nama_layanan ?: ($row->paket_layanan ?: '-'),
            'desainer'          => $row->nama_desainer ?: 'Tim Viz3D',
            'kategori_komplain' => $row->kategori_komplain ?: 'Ketidaksesuaian Hasil',
            'deskripsi'         => $row->deskripsi,
            'status_komplain'   => $row->status_komplain ?: self::STATUS_DITERIMA,
            'tanggapan_admin'   => $row->tanggapan_admin ?: null,
            'tindakan_admin'    => $row->tindakan_admin ?: null,
            'nominal_refund'    => $row->nominal_refund ? 'Rp ' . number_format((int) $row->nominal_refund, 0, ',', '.') : null,
            'metode_refund'     => $row->metode_refund ?: null,
            'ada_bukti'         => $adaBukti,
            'bukti_nama'        => $adaBukti ? basename($row->bukti_lampiran) : null,
            'bukti_url'         => $adaBukti ? asset($row->bukti_lampiran) : null,
            'bukti_tipe'        => $adaBukti ? $this->deteksiTipeBukti($row->bukti_lampiran) : 'none',
            'bukti_unduh_url'   => $adaBukti ? route('klien.komplain.bukti', (int) $row->id) : null,
            'tanggal'           => $this->formatWaktu($row->created_at),
            'diperbarui'        => $this->formatWaktu($row->updated_at),
        ];
    }

    /**
     * Cari baris mentah komplain milik klien (untuk verifikasi kepemilikan saat unduh bukti).
     */
    public function cariMilikKlien(int $idKlien, int $idKomplain): ?object
    {
        if (!$this->tabelTersedia('komplain')) {
            return null;
        }

        return DB::table('komplain')
            ->where('id', $idKomplain)
            ->where('id_klien', $idKlien)
            ->first();
    }

    /**
     * Cari pesanan milik klien login untuk verifikasi kepemilikan sebelum mengajukan komplain.
     */
    public function cariPesananMilikKlien(int $idKlien, int $idPesanan): ?object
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
     * Cek apakah pesanan sudah memiliki tiket komplain aktif (Diterima / Diproses).
     */
    public function cekKomplainAktifPesanan(int $idPesanan): ?object
    {
        if (!$this->tabelTersedia('komplain')) {
            return null;
        }

        return DB::table('komplain')
            ->where('id_pesanan', $idPesanan)
            ->whereIn('status_komplain', [self::STATUS_DITERIMA, self::STATUS_DIPROSES])
            ->first();
    }

    /**
     * Simpan pengajuan komplain baru ke tabel komplain & catat log ke riwayat_status_pesanan.
     */
    public function simpanKomplain(array $data): array
    {
        $noTiket = $this->buatNoTiket();
        $sekarang = now();

        $idKomplain = (int) DB::transaction(function () use ($data, $noTiket, $sekarang) {
            $idBaru = (int) DB::table('komplain')->insertGetId([
                'no_tiket'          => $noTiket,
                'id_pesanan'        => (int) $data['id_pesanan'],
                'id_klien'          => (int) $data['id_klien'],
                'id_desainer'       => !empty($data['id_desainer']) ? (int) $data['id_desainer'] : null,
                'kategori_komplain' => $data['kategori_komplain'] ?? 'Ketidaksesuaian Hasil',
                'deskripsi'         => $data['deskripsi'],
                'bukti_lampiran'    => $data['bukti_lampiran'] ?? null,
                'status_komplain'   => self::STATUS_DITERIMA,
                'created_at'        => $sekarang,
                'updated_at'        => $sekarang,
            ]);

            if ($this->tabelTersedia('riwayat_status_pesanan')) {
                DB::table('riwayat_status_pesanan')->insert([
                    'id_pesanan' => (int) $data['id_pesanan'],
                    'status'     => $data['status_pengerjaan'] ?? 'Dikerjakan',
                    'keterangan' => "Klien mengajukan komplain ({$noTiket} — {$data['kategori_komplain']}). Menunggu tinjauan Admin.",
                    'created_at' => $sekarang,
                ]);
            }

            return $idBaru;
        });

        return [
            'id'       => $idKomplain,
            'no_tiket' => $noTiket,
        ];
    }
}
