<?php

namespace App\Http\Controllers;

use App\Models\MdesainerRevisi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Modul #8: Mengerjakan Revisi (Desainer)
 * - S3-4-a : Melihat Daftar & Detail Permintaan Revisi Klien
 * - S3-4-b : Memperbarui Progres Pengerjaan Revisi
 * - S3-5-a : Mengunggah & Mengirim File Hasil Revisi
 * - S3-6-b : Deteksi Keterlambatan Pengerjaan Revisi
 */
class CdesainerRevisi extends Controller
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
     * S3-4-a: Menampilkan daftar pesanan yang meminta revisi dari klien.
     */
    public function index(Request $request)
    {
        $judul = 'Daftar Revisi Pesanan';
        $idDesainer = $this->idDesainerAktif();

        $daftarRevisi = collect();
        $ringkasan = [
            'total_revisi'     => 0,
            'sedang_revisi'    => 0,
            'revisi_terlambat' => 0,
        ];

        if (Schema::hasTable('pesanan')) {
            $pesananRevisi = MdesainerRevisi::where('id_desainer', $idDesainer)
                ->whereNotNull('catatan_revisi')
                ->whereIn('status_pesanan', ['Revisi', 'Terlambat'])
                ->get();

            // S3-6-b: Deteksi otomatis jika revisi melewati deadline
            foreach ($pesananRevisi as $item) {
                if ($item->isRevisiTerlambat() && $item->status_pesanan !== 'Terlambat') {
                    $item->update(['status_pesanan' => 'Terlambat']);
                    $this->catatRiwayatStatus(
                        $item->id,
                        'Terlambat',
                        'Pengerjaan revisi melewati batas waktu (deadline).'
                    );
                }
            }

            $ringkasan['total_revisi']     = $pesananRevisi->count();
            $ringkasan['sedang_revisi']    = $pesananRevisi->where('status_pesanan', 'Revisi')->count();
            $ringkasan['revisi_terlambat'] = $pesananRevisi->where('status_pesanan', 'Terlambat')->count();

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
                ->whereNotNull('pesanan.catatan_revisi')
                ->whereIn('pesanan.status_pesanan', ['Revisi', 'Terlambat']);

            if ($request->filled('status') && $request->query('status') !== 'semua') {
                $query->where('pesanan.status_pesanan', ucfirst($request->query('status')));
            }

            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('pesanan.no_pesanan', 'like', '%' . $cari . '%')
                        ->orWhere('pesanan.judul_pesanan', 'like', '%' . $cari . '%');
                });
            }

            $daftarRevisi = $query->orderBy('pesanan.deadline', 'asc')->get();
        }

        return view('desainer.revisi.index', compact('judul', 'daftarRevisi', 'ringkasan'));
    }

    /**
     * S3-4-a: Menampilkan detail permintaan revisi klien, file hasil awal, & riwayat revisi.
     */
    public function show($id)
    {
        $judul = 'Detail Pengerjaan Revisi';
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
            return redirect()->route('desainer.revisi')->with('status', [
                'judul' => 'Tidak Ditemukan',
                'pesan' => 'Data permintaan revisi tidak ditemukan.',
                'icon'  => 'error',
            ]);
        }

        $isTerlambat = false;
        if (!empty($pesanan->deadline) && !in_array($pesanan->status_pesanan, ['Selesai', 'Dibatalkan', 'Menunggu Review'], true)) {
            $isTerlambat = Carbon::now()->greaterThan(Carbon::parse($pesanan->deadline));
        }

        $riwayatStatus = collect();
        if (Schema::hasTable('riwayat_status')) {
            $riwayatStatus = DB::table('riwayat_status')
                ->where('id_pesanan', $id)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('desainer.revisi.detail', compact('judul', 'pesanan', 'riwayatStatus', 'isTerlambat'));
    }

    /**
     * Mengunduh file hasil awal sebagai pembanding saat mengerjakan revisi.
     */
    public function downloadHasilAwal($id)
    {
        $pesanan = MdesainerRevisi::where('id', $id)
            ->where('id_desainer', $this->idDesainerAktif())
            ->firstOrFail();

        if (empty($pesanan->file_hasil_awal) || !File::exists(public_path($pesanan->file_hasil_awal))) {
            return back()->with('status', [
                'judul' => 'File Tidak Tersedia',
                'pesan' => 'File hasil awal tidak ditemukan di server.',
                'icon'  => 'warning',
            ]);
        }

        return response()->download(public_path($pesanan->file_hasil_awal));
    }

    /**
     * S3-4-b & S3-5-a: Perbarui progres revisi & unggah/kirim file hasil revisi ke klien.
     */
    public function kirimRevisi(Request $request, $id)
    {
        $pesanan = MdesainerRevisi::where('id', $id)
            ->where('id_desainer', $this->idDesainerAktif())
            ->firstOrFail();

        $request->validate([
            'progres'           => 'required|integer|min:0|max:100',
            'catatan_desainer'  => 'required|string|max:500',
            'file_hasil_revisi' => 'nullable|file|max:2097152', // Maksimal 2 GB tanpa kompresi
        ], [
            'progres.required'          => 'Persentase progres revisi wajib diisi.',
            'progres.min'               => 'Progres minimal 0%.',
            'progres.max'               => 'Progres maksimal 100%.',
            'catatan_desainer.required' => 'Catatan perbaikan revisi wajib diisi untuk informasi klien.',
            'catatan_desainer.max'      => 'Catatan perbaikan maksimal 500 karakter.',
            'file_hasil_revisi.max'     => 'Ukuran file hasil revisi maksimal 2 GB.',
        ]);

        // Wajib ada file hasil revisi saat progres diset ke 100% (siap kirim ke klien)
        if ((int) $request->progres === 100 && !$request->hasFile('file_hasil_revisi') && empty($pesanan->file_hasil_revisi)) {
            return back()
                ->withErrors(['file_hasil_revisi' => 'Unggah file hasil revisi terlebih dahulu sebelum mengirim revisi (100%).'])
                ->withInput();
        }

        $dataUpdate = [
            'progres'          => (int) $request->progres,
            'catatan_desainer' => $request->catatan_desainer,
        ];

        if ($request->hasFile('file_hasil_revisi')) {
            $file = $request->file('file_hasil_revisi');
            $ekstensi = strtolower($file->getClientOriginalExtension());
            $ekstensiDiizinkan = ['png', 'jpg', 'jpeg', 'webp', 'svg', 'pdf', 'zip', 'rar', 'glb', 'gltf', 'blend', 'obj', 'fbx', 'psd', 'ai'];

            if (!in_array($ekstensi, $ekstensiDiizinkan, true)) {
                return back()
                    ->withErrors(['file_hasil_revisi' => 'Format file hasil revisi tidak didukung.'])
                    ->withInput();
            }

            $namaFile = 'REV_' . $pesanan->no_pesanan . '_' . date('YmdHis') . '.' . $ekstensi;
            $folderTujuan = public_path('uploads/hasil_revisi');

            if (!File::isDirectory($folderTujuan)) {
                File::makeDirectory($folderTujuan, 0755, true);
            }

            $file->move($folderTujuan, $namaFile);

            // Hapus file revisi lama jika desainer mengganti unggahan
            if (!empty($pesanan->file_hasil_revisi) && File::exists(public_path($pesanan->file_hasil_revisi))) {
                File::delete(public_path($pesanan->file_hasil_revisi));
            }

            $dataUpdate['file_hasil_revisi'] = 'uploads/hasil_revisi/' . $namaFile;
        }

        if ((int) $request->progres === 100) {
            $dataUpdate['status_pesanan'] = 'Menunggu Review';
            $keteranganLog = 'Desainer menyelesaikan dan mengirim hasil revisi (100%) untuk ditinjau klien.';
            $pesanNotif = 'Hasil revisi berhasil dikirim ke klien untuk ditinjau ulang.';
        } else {
            $keteranganLog = 'Desainer memperbarui progres pengerjaan revisi menjadi ' . $request->progres . '%.';
            $pesanNotif = 'Progres pengerjaan revisi berhasil disimpan.';
        }

        $pesanan->update($dataUpdate);
        $this->catatRiwayatStatus(
            $pesanan->id,
            $dataUpdate['status_pesanan'] ?? $pesanan->status_pesanan,
            $keteranganLog
        );

        return redirect()->route('desainer.revisi.detail', $pesanan->id)->with('status', [
            'judul' => 'Berhasil',
            'pesan' => $pesanNotif,
            'icon'  => 'success',
        ]);
    }
}
