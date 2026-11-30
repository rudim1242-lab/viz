<?php

namespace App\Http\Controllers;

use App\Models\MklienHasilFinal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Modul #13: Mengunduh Hasil Final (Klien)
 * - Menampilkan daftar pesanan selesai & arsip file master hasil final
 * - Menampilkan detail rincian aset master (ekstensi, ukuran file, catatan desainer)
 * - Memvalidasi kepemilikan & status Selesai sebelum mengunduh file tanpa kompresi
 */
class CklienHasilFinal extends Controller
{
    /**
     * Ambil ID klien aktif (fallback 2 saat pratinjau tanpa login).
     */
    private function idKlienAktif()
    {
        return Auth::id() ?? 2;
    }

    /**
     * Catat log aktivitas pengunduhan ke tabel riwayat_status jika tabel tersedia.
     */
    private function catatRiwayatStatus(int $idPesanan, string $statusBaru, string $keterangan): void
    {
        if (Schema::hasTable('riwayat_status')) {
            DB::table('riwayat_status')->insert([
                'id_pesanan' => $idPesanan,
                'aktor'      => 'Klien',
                'status'     => $statusBaru,
                'keterangan' => $keterangan,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Helper format ukuran file dalam satuan yang mudah dibaca.
     */
    private function formatUkuranFile(?string $pathRelatif): string
    {
        if (empty($pathRelatif) || !File::exists(public_path($pathRelatif))) {
            return '-';
        }

        $bytes = File::size(public_path($pathRelatif));
        $unit = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($unit) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $unit[$i];
    }

    /**
     * Halaman utama daftar arsip hasil final milik klien.
     */
    public function index(Request $request)
    {
        $judul = 'Unduh Hasil Final';
        $idKlien = $this->idKlienAktif();

        $daftarFinal = collect();
        $ringkasan = [
            'semua_selesai' => 0,
            'siap_unduh'    => 0,
            'menunggu_file' => 0,
        ];

        if (Schema::hasTable('pesanan')) {
            $semuaPesanan = MklienHasilFinal::where('id_klien', $idKlien)
                ->where('status_pesanan', 'Selesai')
                ->get();

            $ringkasan['semua_selesai'] = $semuaPesanan->count();
            $ringkasan['siap_unduh']    = $semuaPesanan->whereNotNull('file_hasil_final')->count();
            $ringkasan['menunggu_file'] = $semuaPesanan->whereNull('file_hasil_final')->count();

            $query = DB::table('pesanan')
                ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
                ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
                ->select(
                    'pesanan.*',
                    'layanan.nama_layanan',
                    'layanan.kategori as kategori_layanan',
                    'desainer.name as nama_desainer'
                )
                ->where('pesanan.id_klien', $idKlien)
                ->where('pesanan.status_pesanan', 'Selesai');

            if ($request->filled('filter_file')) {
                if ($request->query('filter_file') === 'siap') {
                    $query->whereNotNull('pesanan.file_hasil_final');
                } elseif ($request->query('filter_file') === 'menunggu') {
                    $query->whereNull('pesanan.file_hasil_final');
                }
            }

            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('pesanan.no_pesanan', 'like', '%' . $cari . '%')
                        ->orWhere('pesanan.judul_pesanan', 'like', '%' . $cari . '%');
                });
            }

            $daftarFinal = $query->orderBy('pesanan.waktu_selesai', 'desc')->get();
        }

        return view('klien.hasil_final.index', compact('judul', 'daftarFinal', 'ringkasan'));
    }

    /**
     * Halaman detail arsip hasil final (info ekstensi, ukuran file, & catatan desainer).
     */
    public function show($id)
    {
        $judul = 'Detail Aset Hasil Final';
        $idKlien = $this->idKlienAktif();

        $pesanan = DB::table('pesanan')
            ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
            ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
            ->select(
                'pesanan.*',
                'layanan.nama_layanan',
                'layanan.kategori as kategori_layanan',
                'desainer.name as nama_desainer',
                'desainer.email as email_desainer'
            )
            ->where('pesanan.id', $id)
            ->where('pesanan.id_klien', $idKlien)
            ->first();

        if (!$pesanan) {
            return redirect()->route('klien.hasil_final')->with('status', [
                'judul' => 'Tidak Ditemukan',
                'pesan' => 'Data pesanan tidak ditemukan pada akun Anda.',
                'icon'  => 'error',
            ]);
        }

        $infoFile = [
            'ekstensi' => !empty($pesanan->file_hasil_final)
                ? strtoupper(pathinfo($pesanan->file_hasil_final, PATHINFO_EXTENSION))
                : '-',
            'ukuran'   => $this->formatUkuranFile($pesanan->file_hasil_final ?? null),
            'tersedia' => !empty($pesanan->file_hasil_final) && File::exists(public_path($pesanan->file_hasil_final)),
        ];

        $riwayatStatus = collect();
        if (Schema::hasTable('riwayat_status')) {
            $riwayatStatus = DB::table('riwayat_status')
                ->where('id_pesanan', $id)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('klien.hasil_final.detail', compact('judul', 'pesanan', 'infoFile', 'riwayatStatus'));
    }

    /**
     * Mengunduh file master hasil final (validasi kepemilikan & status Selesai).
     */
    public function downloadFinal($id)
    {
        $pesanan = MklienHasilFinal::where('id', $id)
            ->where('id_klien', $this->idKlienAktif())
            ->firstOrFail();

        if ($pesanan->status_pesanan !== 'Selesai') {
            return back()->with('status', [
                'judul' => 'Belum Dapat Diunduh',
                'pesan' => 'File master hasil final hanya dapat diunduh setelah pesanan berstatus Selesai.',
                'icon'  => 'warning',
            ]);
        }

        if (empty($pesanan->file_hasil_final) || !File::exists(public_path($pesanan->file_hasil_final))) {
            return back()->with('status', [
                'judul' => 'File Belum Tersedia',
                'pesan' => 'Desainer belum mengunggah paket file master hasil final untuk pesanan ini.',
                'icon'  => 'warning',
            ]);
        }

        $this->catatRiwayatStatus(
            $pesanan->id,
            'Selesai',
            'Klien mengunduh paket file master hasil final.'
        );

        $ekstensi = pathinfo($pesanan->file_hasil_final, PATHINFO_EXTENSION);
        $namaUnduhan = 'Viz3D_Final_' . $pesanan->no_pesanan . '.' . $ekstensi;

        return response()->download(public_path($pesanan->file_hasil_final), $namaUnduhan);
    }

    /**
     * Mengunduh arsip draf sebelumnya (hasil awal / hasil revisi) jika dibutuhkan klien.
     */
    public function downloadArsipDraf($id, string $jenis)
    {
        $pesanan = MklienHasilFinal::where('id', $id)
            ->where('id_klien', $this->idKlienAktif())
            ->firstOrFail();

        $pathFile = $jenis === 'revisi' ? $pesanan->file_hasil_revisi : $pesanan->file_hasil_awal;

        if (empty($pathFile) || !File::exists(public_path($pathFile))) {
            return back()->with('status', [
                'judul' => 'Arsip Tidak Tersedia',
                'pesan' => 'File draf yang diminta tidak ditemukan di server.',
                'icon'  => 'warning',
            ]);
        }

        return response()->download(public_path($pathFile));
    }
}
