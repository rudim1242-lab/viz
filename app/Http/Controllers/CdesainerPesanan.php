<?php

namespace App\Http\Controllers;

use App\Models\MdesainerPesanan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Modul Mengerjakan Pesanan (Desainer)
 * - S3-1-a : Melihat Daftar Pesanan Ditugaskan & Filter Status
 * - S3-1-b : Melihat Detail Pesanan & Brief Klien
 * - S3-2-a : Mengunduh File Referensi Pesanan
 * - S3-3-a : Memperbarui Progres & Mengunggah Draf Hasil Awal
 * - S3-4-a : Mengunggah Hasil Revisi Pesanan
 * - S3-6-b : Deteksi & Peringatan Deadline Terlewat
 */
class CdesainerPesanan extends Controller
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
                'id_pesanan'  => $idPesanan,
                'aktor'       => 'Desainer',
                'status'      => $statusBaru,
                'keterangan'  => $keterangan,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }
    }

    /**
     * S3-1-a & S3-6-b: Halaman utama daftar pesanan yang ditugaskan ke desainer.
     */
    public function index(Request $request)
    {
        $judul = 'Pesanan Saya';
        $idDesainer = $this->idDesainerAktif();

        $daftarPesanan = collect();
        $ringkasan = [
            'semua'      => 0,
            'antrean'    => 0,
            'dikerjakan' => 0,
            'revisi'     => 0,
            'terlambat'  => 0,
        ];

        if (Schema::hasTable('pesanan')) {
            $semuaPesanan = MdesainerPesanan::where('id_desainer', $idDesainer)->get();

            // S3-6-b: Sinkronisasi otomatis status Terlambat jika Waktu_Sekarang > Deadline
            foreach ($semuaPesanan as $item) {
                if ($item->isTerlambat() && $item->status_pesanan !== 'Terlambat') {
                    $item->update(['status_pesanan' => 'Terlambat']);
                    $this->catatRiwayatStatus(
                        $item->id,
                        'Terlambat',
                        'Sistem mendeteksi pesanan melewati batas waktu (deadline).'
                    );
                }
            }

            // Hitung kartu ringkasan status
            $ringkasan['semua']      = $semuaPesanan->count();
            $ringkasan['antrean']    = $semuaPesanan->where('status_pesanan', 'Antrean')->count();
            $ringkasan['dikerjakan'] = $semuaPesanan->where('status_pesanan', 'Dikerjakan')->count();
            $ringkasan['revisi']     = $semuaPesanan->where('status_pesanan', 'Revisi')->count();
            $ringkasan['terlambat']  = $semuaPesanan->where('status_pesanan', 'Terlambat')->count();

            // Query daftar pesanan dengan join layanan & klien (Query Builder Praktek 13)
            $query = DB::table('pesanan')
                ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
                ->leftJoin('users', 'pesanan.id_klien', '=', 'users.id')
                ->select(
                    'pesanan.*',
                    'layanan.nama_layanan',
                    'layanan.kategori as kategori_layanan',
                    'users.name as nama_klien'
                )
                ->where('pesanan.id_desainer', $idDesainer);

            // Filter berdasarkan kartu status yang diklik
            if ($request->filled('status') && $request->query('status') !== 'semua') {
                $query->where('pesanan.status_pesanan', ucfirst($request->query('status')));
            }

            // Pencarian berdasarkan No. Pesanan atau Judul
            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('pesanan.no_pesanan', 'like', '%' . $cari . '%')
                        ->orWhere('pesanan.judul_pesanan', 'like', '%' . $cari . '%');
                });
            }

            $daftarPesanan = $query->orderBy('pesanan.deadline', 'asc')->get();
        }

        return view('desainer.pesanan.index', compact('judul', 'daftarPesanan', 'ringkasan'));
    }

    /**
     * S3-1-b: Tampilkan detail pesanan, brief, dan riwayat status.
     */
    public function show($id)
    {
        $judul = 'Detail Pengerjaan Pesanan';
        $idDesainer = $this->idDesainerAktif();

        $pesanan = DB::table('pesanan')
            ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
            ->leftJoin('users', 'pesanan.id_klien', '=', 'users.id')
            ->select(
                'pesanan.*',
                'layanan.nama_layanan',
                'layanan.kategori as kategori_layanan',
                'users.name as nama_klien',
                'users.email as email_klien'
            )
            ->where('pesanan.id', $id)
            ->where('pesanan.id_desainer', $idDesainer)
            ->first();

        if (!$pesanan) {
            return redirect()->route('desainer.pesanan')->with('status', [
                'judul' => 'Tidak Ditemukan',
                'pesan' => 'Data pesanan tidak ditemukan atau bukan tanggung jawab Anda.',
                'icon'  => 'error',
            ]);
        }

        // Cek peringatan deadline (S3-6-b)
        $isTerlambat = false;
        if (!empty($pesanan->deadline) && !in_array($pesanan->status_pesanan, ['Selesai', 'Dibatalkan'], true)) {
            $isTerlambat = Carbon::now()->greaterThan(Carbon::parse($pesanan->deadline));
        }

        $riwayatStatus = collect();
        if (Schema::hasTable('riwayat_status')) {
            $riwayatStatus = DB::table('riwayat_status')
                ->where('id_pesanan', $id)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('desainer.pesanan.detail', compact('judul', 'pesanan', 'riwayatStatus', 'isTerlambat'));
    }

    /**
     * S3-2-a: Mengunduh file referensi dari klien.
     */
    public function downloadReferensi($id)
    {
        $pesanan = MdesainerPesanan::where('id', $id)
            ->where('id_desainer', $this->idDesainerAktif())
            ->firstOrFail();

        if (empty($pesanan->file_referensi) || !File::exists(public_path($pesanan->file_referensi))) {
            return back()->with('status', [
                'judul' => 'File Kosong',
                'pesan' => 'File referensi tidak tersedia atau telah dihapus.',
                'icon'  => 'warning',
            ]);
        }

        // Jika status masih Antrean, otomatis ubah ke Dikerjakan saat desainer mulai mengunduh referensi
        if ($pesanan->status_pesanan === 'Antrean') {
            $pesanan->update([
                'status_pesanan' => 'Dikerjakan',
                'progres'        => max($pesanan->progres, 10),
            ]);
            $this->catatRiwayatStatus(
                $pesanan->id,
                'Dikerjakan',
                'Desainer mengunduh file referensi dan mulai mengerjakan pesanan.'
            );
        }

        return response()->download(public_path($pesanan->file_referensi));
    }

    /**
     * S3-3-a & S3-4-a: Update progres pengerjaan dan unggah draf hasil awal / revisi.
     */
    public function updateProgres(Request $request, $id)
    {
        $pesanan = MdesainerPesanan::where('id', $id)
            ->where('id_desainer', $this->idDesainerAktif())
            ->firstOrFail();

        $request->validate([
            'progres'          => 'required|integer|min:0|max:100',
            'catatan_desainer' => 'nullable|string|max:500',
            'file_hasil'       => 'nullable|file|max:2097152', // Maksimal 2 GB sesuai desain Viz3D
        ], [
            'progres.required'     => 'Persentase progres wajib diisi.',
            'progres.min'          => 'Progres minimal 0%.',
            'progres.max'          => 'Progres maksimal 100%.',
            'catatan_desainer.max' => 'Catatan desainer maksimal 500 karakter.',
            'file_hasil.max'       => 'Ukuran file hasil maksimal 2 GB.',
        ]);

        // Wajib unggah file hasil jika progres mencapai 100% dan file sebelumnya belum ada
        if ((int) $request->progres === 100 && !$request->hasFile('file_hasil') && empty($pesanan->file_hasil_awal)) {
            return back()
                ->withErrors(['file_hasil' => 'Unggah file draf hasil terlebih dahulu sebelum menyelesaikan progres 100%.'])
                ->withInput();
        }

        $dataUpdate = [
            'progres'          => (int) $request->progres,
            'catatan_desainer' => $request->catatan_desainer,
        ];

        $isRevisi = ($pesanan->status_pesanan === 'Revisi');

        // Proses upload file hasil jika desainer melampirkan file
        if ($request->hasFile('file_hasil')) {
            $file = $request->file('file_hasil');
            $ekstensi = strtolower($file->getClientOriginalExtension());
            $ekstensiDiizinkan = ['png', 'jpg', 'jpeg', 'webp', 'svg', 'pdf', 'zip', 'rar', 'glb', 'gltf', 'blend', 'obj', 'fbx', 'psd', 'ai'];

            if (!in_array($ekstensi, $ekstensiDiizinkan, true)) {
                return back()
                    ->withErrors(['file_hasil' => 'Format file hasil tidak didukung.'])
                    ->withInput();
            }

            $namaFile = $pesanan->no_pesanan . '_' . date('YmdHis') . '.' . $ekstensi;
            $folderTujuan = public_path('uploads/hasil_pesanan');

            if (!File::isDirectory($folderTujuan)) {
                File::makeDirectory($folderTujuan, 0755, true);
            }

            $file->move($folderTujuan, $namaFile);
            $pathRelatif = 'uploads/hasil_pesanan/' . $namaFile;

            if ($isRevisi) {
                if (!empty($pesanan->file_hasil_revisi) && File::exists(public_path($pesanan->file_hasil_revisi))) {
                    File::delete(public_path($pesanan->file_hasil_revisi));
                }
                $dataUpdate['file_hasil_revisi'] = $pathRelatif;
            } else {
                if (!empty($pesanan->file_hasil_awal) && File::exists(public_path($pesanan->file_hasil_awal))) {
                    File::delete(public_path($pesanan->file_hasil_awal));
                }
                $dataUpdate['file_hasil_awal'] = $pathRelatif;
            }
        }

        // Penentuan perubahan status pesanan berdasarkan progres
        if ((int) $request->progres === 100) {
            $dataUpdate['status_pesanan'] = 'Menunggu Review';
            $keteranganLog = $isRevisi
                ? 'Desainer mengunggah hasil revisi (100%) dan menunggu tinjauan klien.'
                : 'Desainer mengunggah draf hasil awal (100%) dan menunggu tinjauan klien.';
        } else {
            if ($pesanan->status_pesanan === 'Antrean') {
                $dataUpdate['status_pesanan'] = 'Dikerjakan';
            }
            $keteranganLog = 'Desainer memperbarui progres pengerjaan menjadi ' . $request->progres . '%.';
        }

        $pesanan->update($dataUpdate);
        $this->catatRiwayatStatus(
            $pesanan->id,
            $dataUpdate['status_pesanan'] ?? $pesanan->status_pesanan,
            $keteranganLog
        );

        return redirect()->route('desainer.pesanan.detail', $pesanan->id)->with('status', [
            'judul' => 'Berhasil',
            'pesan' => 'Progres pengerjaan dan file hasil berhasil diperbarui.',
            'icon'  => 'success',
        ]);
    }
}
