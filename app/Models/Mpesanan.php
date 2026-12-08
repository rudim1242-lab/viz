<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model Modul #4 — Pemesanan & Penugasan Desainer (S4-2-b, S4-8-a, S2-1-c, S4-2-d).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class Mpesanan
{
    private const MAKS_BEBAN_DESAINER = 4;

    private function tabelTersedia(string $namaTabel): bool
    {
        try {
            return Schema::hasTable($namaTabel);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Ambil seluruh layanan berstatus Aktif dari tabel katalog_layanan untuk Langkah 1.
     */
    public function ambilLayananAktif(): Collection
    {
        if (!$this->tabelTersedia('katalog_layanan')) {
            return collect();
        }

        try {
            return DB::table('katalog_layanan')
                ->select('id', 'id_layanan', 'kategori', 'nama_layanan', 'deskripsi', 'harga', 'estimasi_hari')
                ->where('status_aktif', 1)
                ->orderBy('kategori', 'asc')
                ->orderBy('harga', 'asc')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Ambil detail 1 layanan aktif berdasarkan ID.
     */
    public function cariLayananById(int $id): ?object
    {
        if (!$this->tabelTersedia('katalog_layanan')) {
            return null;
        }

        try {
            return DB::table('katalog_layanan')
                ->where('id', $id)
                ->where('status_aktif', 1)
                ->first();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Hitung jumlah pesanan aktif per desainer dari tabel pesanan.
     */
    private function hitungBebanPesananAktif(): array
    {
        if (!$this->tabelTersedia('pesanan')) {
            return [];
        }

        try {
            return DB::table('pesanan')
                ->select('id_desainer', DB::raw('COUNT(*) as jumlah'))
                ->whereNotNull('id_desainer')
                ->whereIn('status_pengerjaan', ['Antrean', 'Dikerjakan', 'Revisi'])
                ->groupBy('id_desainer')
                ->pluck('jumlah', 'id_desainer')
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * S4-8-a: Ambil daftar desainer aktif & tersedia beserta beban pesanan aktifnya.
     */
    public function ambilDesainerTersedia(): array
    {
        if (!$this->tabelTersedia('users')) {
            return [];
        }

        try {
            $bebanMap = $this->hitungBebanPesananAktif();

            $rows = DB::table('users')
                ->select('id', 'name', 'spesialisasi', 'status_ketersediaan', 'status_akun')
                ->where('level', 'desainer')
                ->where('status_akun', 'Aktif')
                ->where('status_ketersediaan', 'Tersedia')
                ->orderBy('name', 'asc')
                ->get();

            return $rows->map(function ($row) use ($bebanMap) {
                $jumlahAktif = (int) ($bebanMap[$row->id] ?? 0);
                $penuh = $jumlahAktif >= self::MAKS_BEBAN_DESAINER;
                $spesList = array_values(array_filter(array_map(
                    'trim',
                    explode(',', (string) ($row->spesialisasi ?: 'Desain Grafis, 3D Modelling'))
                )));

                return [
                    'id'            => (int) $row->id,
                    'nama'          => $row->name,
                    'spesialisasi'  => $spesList,
                    'status'        => $penuh ? 'Penuh' : 'Tersedia',
                    'pesanan_aktif' => $jumlahAktif,
                    'beban'         => $jumlahAktif . '/' . self::MAKS_BEBAN_DESAINER,
                ];
            })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * S2-1-c: Penugasan desainer otomatis / validasi pilihan desainer klien.
     * Mengembalikan ['id_desainer' => ?int, 'nama_desainer' => ?string, 'status_pengerjaan' => string].
     */
    public function tetapkanDesainer(string $kategori, string $modeDesainer, ?int $idDesainerPilihan = null): array
    {
        $daftar = $this->ambilDesainerTersedia();

        // Filter desainer yang sesuai keahlian dan bebannya belum penuh
        $kandidatCocok = array_values(array_filter($daftar, function ($d) use ($kategori) {
            return $d['pesanan_aktif'] < self::MAKS_BEBAN_DESAINER
                && in_array($kategori, $d['spesialisasi'], true);
        }));

        // 1. Jika Klien memilih sendiri dan desainer tersebut tersedia + belum penuh
        if ($modeDesainer === 'Pilih Sendiri' && $idDesainerPilihan !== null) {
            foreach ($kandidatCocok as $d) {
                if ($d['id'] === $idDesainerPilihan) {
                    return [
                        'id_desainer'       => $d['id'],
                        'nama_desainer'     => $d['nama'],
                        'status_pengerjaan' => 'Dikerjakan',
                    ];
                }
            }
        }

        // 2. Penugasan Otomatis (atau fallback jika pilihan penuh): pilih beban kerja paling sedikit
        if (!empty($kandidatCocok)) {
            usort($kandidatCocok, fn ($a, $b) => $a['pesanan_aktif'] <=> $b['pesanan_aktif']);
            $terpilih = $kandidatCocok[0];

            return [
                'id_desainer'       => $terpilih['id'],
                'nama_desainer'     => $terpilih['nama'],
                'status_pengerjaan' => 'Dikerjakan',
            ];
        }

        // 3. Tidak ada desainer tersedia -> masuk antrean penugasan Admin
        return [
            'id_desainer'       => null,
            'nama_desainer'     => null,
            'status_pengerjaan' => 'Antrean',
        ];
    }

    /**
     * Hasilkan nomor pesanan otomatis berurutan: ORD-YYMM0001.
     */
    public function buatNoPesanan(): string
    {
        $prefix = 'ORD-' . date('ym');

        if (!$this->tabelTersedia('pesanan')) {
            return $prefix . '0001';
        }

        $terakhir = DB::table('pesanan')
            ->where('no_pesanan', 'like', $prefix . '%')
            ->orderBy('no_pesanan', 'desc')
            ->first();

        if (!$terakhir || empty($terakhir->no_pesanan)) {
            return $prefix . '0001';
        }

        $urutan = (int) substr($terakhir->no_pesanan, strlen($prefix));
        return $prefix . str_pad((string) ($urutan + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Validasi apakah ID user klien benar-benar ada pada tabel users.
     */
    public function cariKlienValidById(int $idKlien): ?int
    {
        if ($idKlien <= 0 || !$this->tabelTersedia('users')) {
            return null;
        }

        $row = DB::table('users')
            ->select('id')
            ->where('id', $idKlien)
            ->first();

        return $row ? (int) $row->id : null;
    }

    /**
     * Ambil ID klien fallback (user level 'klien' pertama) saat pengujian tanpa sesi login.
     */
    public function ambilIdKlienFallback(): ?int
    {
        if (!$this->tabelTersedia('users')) {
            return null;
        }

        $klien = DB::table('users')
            ->where('level', 'klien')
            ->orderBy('id', 'asc')
            ->first();

        if ($klien) {
            return (int) $klien->id;
        }

        $userPertama = DB::table('users')->orderBy('id', 'asc')->first();
        return $userPertama ? (int) $userPertama->id : null;
    }

    /**
     * Simpan pesanan baru, pembayaran terverifikasi, dan log awal riwayat_status_pesanan dalam satu transaksi DB.
     */
    public function simpanPesananLengkap(array $dataPesanan, array $dataPembayaran, string $keteranganRiwayat): int
    {
        return (int) DB::transaction(function () use ($dataPesanan, $dataPembayaran, $keteranganRiwayat) {
            $idPesanan = (int) DB::table('pesanan')->insertGetId(array_merge($dataPesanan, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));

            $mpembayaran = new Mpembayaran();
            $mpembayaran->simpanTransaksi(array_merge($dataPembayaran, [
                'id_pesanan' => $idPesanan,
            ]));

            DB::table('riwayat_status_pesanan')->insert([
                'id_pesanan' => $idPesanan,
                'status'     => $dataPesanan['status_pengerjaan'],
                'keterangan' => $keteranganRiwayat,
                'created_at' => now(),
            ]);

            return $idPesanan;
        });
    }

    /**
     * Ambil data klien (nama & email) untuk payload customer_details Midtrans.
     */
    public function ambilDataKlienById(int $idKlien): ?object
    {
        if (!$this->tabelTersedia('users')) {
            return null;
        }

        return DB::table('users')
            ->select('id', 'name', 'email')
            ->where('id', $idKlien)
            ->first();
    }

    /**
     * Cari data pesanan berdasarkan no_pesanan beserta nama desainer (jika sudah ditugaskan).
     */
    public function cariPesananByNo(string $noPesanan): ?object
    {
        if (!$this->tabelTersedia('pesanan')) {
            return null;
        }

        return DB::table('pesanan')
            ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
            ->select(
                'pesanan.*',
                'desainer.name as nama_desainer'
            )
            ->where('pesanan.no_pesanan', $noPesanan)
            ->first();
    }

    /**
     * Perbarui status pesanan menjadi Lunas & pembayaran menjadi Terverifikasi secara idempoten.
     */
    public function tandaiPembayaranLunas(int $idPesanan, ?string $metodeMidtrans = null): void
    {
        DB::transaction(function () use ($idPesanan, $metodeMidtrans) {
            $pesanan = DB::table('pesanan')->where('id', $idPesanan)->first();
            if (!$pesanan) {
                return;
            }

            $sudahLunas = ($pesanan->status_bayar === 'Lunas');

            DB::table('pesanan')
                ->where('id', $idPesanan)
                ->update([
                    'status_bayar' => 'Lunas',
                    'updated_at'   => now(),
                ]);

            $mpembayaran = new Mpembayaran();
            $mpembayaran->perbaruiStatusVerifikasi($idPesanan, 'Terverifikasi', $metodeMidtrans);

            if (!$sudahLunas) {
                $infoChannel = $metodeMidtrans ? " ({$metodeMidtrans})" : '';
                DB::table('riwayat_status_pesanan')->insert([
                    'id_pesanan' => $idPesanan,
                    'status'     => $pesanan->status_pengerjaan,
                    'keterangan' => 'Pembayaran terverifikasi lunas melalui Midtrans' . $infoChannel . '.',
                    'created_at' => now(),
                ]);
            }
        });
    }
}
