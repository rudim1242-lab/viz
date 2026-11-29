<?php

namespace App\Http\Controllers;

use App\Models\MdesainerHasilFinal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Modul #12: Mengunggah Hasil Final (Desainer)
 * - Menampilkan daftar pesanan yang disetujui klien & siap serah terima aset master
 * - Mengunggah & memperbarui file master hasil final (tanpa kompresi, maks 2 GB)
 * - Mencatat riwayat penyerahan hasil final ke tabel riwayat_status
 */
class CdesainerHasilFinal extends Controller
{
    /**
     * Ambil ID desainer aktif (fallback 1 saat pratinjau tanpa login).
     */
    private function idDesainerAktif()
    {
        return Auth::id() ?? 1;
    }

    /**
     * Catat log perubahan ke tabel riwayat_status jika tabel tersedia.
     */
    private function catatRiwayatStatus(int $idPesanan, string $statusBaru, string $keterangan): void
    {
        if (Schema::hasTable('riwayat_status')) {
            DB::table('riwayat_status')->insert([
                'id_pesanan' => $idPesanan,
                'aktor'      => 'Desainer',
                'status'     => $statusBaru,
                'keterangan' => $keterangan,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Halaman utama daftar pesanan untuk unggah & kelola file hasil final.
     */
    public function index(Request $request)
    {
        $judul = 'Unggah Hasil Final';
        $idDesainer = $this->idDesainerAktif();

        $daftarPesanan = collect();
        $ringkasan = [
            'semua'         => 0,
            'belum_unggah'  => 0,
            'sudah_unggah'  => 0,
        ];

        if (Schema::hasTable('pesanan')) {
            $semuaSelesai = MdesainerHasilFinal::where('id_desainer', $idDesainer)
                ->whereIn('status_pesanan', ['Menunggu Review', 'Selesai'])
                ->get();

            $ringkasan['semua']        = $semuaSelesai->count();
            $ringkasan['belum_unggah'] = $semuaSelesai->whereNull('file_hasil_final')->count();
            $ringkasan['sudah_unggah'] = $semuaSelesai->whereNotNull('file_hasil_final')->count();

            $query = DB::table('pesanan')
                ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
                ->leftJoin('users as klien', 'pesanan.id_klien', '=', 'klien.id')
                ->select(
                    'pesanan.*',
                    'layanan.nama_layanan',
                    'layanan.kategori as kategori_layanan',
                    'klien.name as nama_klien'
                )
                ->where('pesanan.id_desainer', $idDesainer)
                ->whereIn('pesanan.status_pesanan', ['Menunggu Review', 'Selesai']);

            // Filter berdasarkan status kelengkapan file final
            if ($request->filled('filter_final')) {
                if ($request->query('filter_final') === 'belum') {
                    $query->whereNull('pesanan.file_hasil_final');
                } elseif ($request->query('filter_final') === 'sudah') {
                    $query->whereNotNull('pesanan.file_hasil_final');
                }
            }

            // Pencarian berdasarkan No. Pesanan atau Judul Pesanan
            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('pesanan.no_pesanan', 'like', '%' . $cari . '%')
                        ->orWhere('pesanan.judul_pesanan', 'like', '%' . $cari . '%');
                });
            }

            $daftarPesanan = $query->orderBy('pesanan.updated_at', 'desc')->get();
        }

        return view('desainer.hasil_final.index', compact('judul', 'daftarPesanan', 'ringkasan'));
    }

    /**
     * Halaman detail pesanan & form unggah paket file master hasil final.
     */
    public function show($id)
    {
        $judul = 'Detail Penyerahan Hasil Final';
        $idDesainer = $this->idDesainerAktif();

        $pesanan = DB::table('pesanan')
            ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
            ->leftJoin('users as klien', 'pesanan.id_klien', '=', 'klien.id')
            ->select(
                'pesanan.*',
                'layanan.nama_layanan',
                'layanan.kategori as kategori_layanan',
                'klien.name as nama_klien',
                'klien.email as email_klien'
            )
            ->where('pesanan.id', $id)
            ->where('pesanan.id_desainer', $idDesainer)
            ->first();

        if (!$pesanan) {
            return redirect()->route('desainer.hasil_final')->with('status', [
                'judul' => 'Tidak Ditemukan',
                'pesan' => 'Data pesanan tidak ditemukan atau bukan tanggung jawab Anda.',
                'icon'  => 'error',
            ]);
        }

        $riwayatStatus = collect();
        if (Schema::hasTable('riwayat_status')) {
            $riwayatStatus = DB::table('riwayat_status')
                ->where('id_pesanan', $id)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('desainer.hasil_final.detail', compact('judul', 'pesanan', 'riwayatStatus'));
    }

    /**
     * Simpan / perbarui unggahan file master hasil final (tanpa kompresi, maks 2 GB).
     */
    public function uploadFinal(Request $request, $id)
    {
        $pesanan = MdesainerHasilFinal::where('id', $id)
            ->where('id_desainer', $this->idDesainerAktif())
            ->firstOrFail();

        $request->validate([
            'file_hasil_final' => 'required|file|max:2097152', // Maksimal 2 GB sesuai desain Viz3D
            'catatan_final'    => 'nullable|string|max:1000',
        ], [
            'file_hasil_final.required' => 'File master hasil final wajib diunggah.',
            'file_hasil_final.max'      => 'Ukuran file hasil final maksimal 2 GB.',
            'catatan_final.max'         => 'Catatan penyerahan file maksimal 1000 karakter.',
        ]);

        $file = $request->file('file_hasil_final');
        $ekstensi = strtolower($file->getClientOriginalExtension());
        $ekstensiDiizinkan = [
            'zip',
            'rar',
            '7z',
            'glb',
            'gltf',
            'blend',
            'obj',
            'fbx',
            'stl',
            'psd',
            'ai',
            'eps',
            'svg',
            'pdf',
            'png',
            'jpg',
            'jpeg',
            'webp',
        ];

        if (!in_array($ekstensi, $ekstensiDiizinkan, true)) {
            return back()
                ->withErrors(['file_hasil_final' => 'Format file master tidak didukung. Gunakan format aset desain/3D atau arsip ZIP/RAR.'])
                ->withInput();
        }

        $namaFile = 'FINAL_' . $pesanan->no_pesanan . '_' . date('YmdHis') . '.' . $ekstensi;
        $folderTujuan = public_path('uploads/hasil_final');

        if (!File::isDirectory($folderTujuan)) {
            File::makeDirectory($folderTujuan, 0755, true);
        }

        $file->move($folderTujuan, $namaFile);

        // Hapus file hasil final lama jika desainer mengganti arsip final
        $isPembaruan = !empty($pesanan->file_hasil_final);
        if ($isPembaruan && File::exists(public_path($pesanan->file_hasil_final))) {
            File::delete(public_path($pesanan->file_hasil_final));
        }

        $dataUpdate = [
            'file_hasil_final' => 'uploads/hasil_final/' . $namaFile,
            'catatan_final'    => $request->catatan_final,
            'progres'          => 100,
            'status_pesanan'   => 'Selesai',
            'waktu_selesai'    => now(),
        ];

        $pesanan->update($dataUpdate);

        $keteranganLog = $isPembaruan
            ? 'Desainer memperbarui unggahan file master hasil final.'
            : 'Desainer mengunggah file master hasil final (100%) tanpa kompresi untuk diunduh klien.';

        $this->catatRiwayatStatus($pesanan->id, 'Selesai', $keteranganLog);

        return redirect()->route('desainer.hasil_final.detail', $pesanan->id)->with('status', [
            'judul' => 'Hasil Final Terkirim',
            'pesan' => 'File master hasil final berhasil diunggah dan siap diunduh oleh klien.',
            'icon'  => 'success',
        ]);
    }

    /**
     * Mengunduh kembali file hasil final yang sudah diunggah.
     */
    public function downloadFinal($id)
    {
        $pesanan = MdesainerHasilFinal::where('id', $id)
            ->where('id_desainer', $this->idDesainerAktif())
            ->firstOrFail();

        if (empty($pesanan->file_hasil_final) || !File::exists(public_path($pesanan->file_hasil_final))) {
            return back()->with('status', [
                'judul' => 'File Tidak Tersedia',
                'pesan' => 'File hasil final belum diunggah atau tidak ditemukan di server.',
                'icon'  => 'warning',
            ]);
        }

        return response()->download(public_path($pesanan->file_hasil_final));
    }
}
