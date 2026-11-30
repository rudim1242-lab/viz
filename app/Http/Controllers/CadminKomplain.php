<?php

namespace App\Http\Controllers;

use App\Models\MadminKomplain;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Modul #11: Menangani Komplain (Admin)
 * - S2-5-a : Melihat Daftar & Detail Tiket Komplain Beserta Bukti
 * - S2-5-b : Memproses & Menyelesaikan Mediasi Komplain Klien-Desainer
 */
class CadminKomplain extends Controller
{
    /**
     * Catat log perubahan ke tabel riwayat_status jika tabel tersedia.
     */
    private function catatRiwayatStatus(int $idPesanan, string $statusBaru, string $keterangan): void
    {
        if (Schema::hasTable('riwayat_status')) {
            DB::table('riwayat_status')->insert([
                'id_pesanan' => $idPesanan,
                'aktor'      => 'Admin',
                'status'     => $statusBaru,
                'keterangan' => $keterangan,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * S2-5-a: Halaman utama daftar komplain masuk & kartu ringkasan status.
     */
    public function index(Request $request)
    {
        $judul = 'Manajemen Komplain Pesanan';

        $daftarKomplain = collect();
        $ringkasan = [
            'semua'    => 0,
            'menunggu' => 0,
            'diproses' => 0,
            'selesai'  => 0,
        ];

        if (Schema::hasTable('komplain')) {
            $semuaKomplain = MadminKomplain::all();

            $ringkasan['semua']    = $semuaKomplain->count();
            $ringkasan['menunggu'] = $semuaKomplain->where('status_komplain', 'Menunggu Tinjauan')->count();
            $ringkasan['diproses'] = $semuaKomplain->where('status_komplain', 'Diproses Admin')->count();
            $ringkasan['selesai']  = $semuaKomplain->where('status_komplain', 'Selesai Dimediasi')->count();

            $query = DB::table('komplain')
                ->leftJoin('pesanan', 'komplain.id_pesanan', '=', 'pesanan.id')
                ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
                ->leftJoin('users as klien', 'komplain.id_klien', '=', 'klien.id')
                ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
                ->select(
                    'komplain.*',
                    'pesanan.no_pesanan',
                    'pesanan.judul_pesanan',
                    'pesanan.status_pesanan',
                    'layanan.nama_layanan',
                    'klien.name as nama_klien',
                    'desainer.name as nama_desainer'
                );

            // Filter berdasarkan kartu status
            if ($request->filled('status') && $request->query('status') !== 'semua') {
                $query->where('komplain.status_komplain', $request->query('status'));
            }

            // Pencarian berdasarkan kode komplain, nomor pesanan, atau nama klien
            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('komplain.kode_komplain', 'like', '%' . $cari . '%')
                        ->orWhere('pesanan.no_pesanan', 'like', '%' . $cari . '%')
                        ->orWhere('klien.name', 'like', '%' . $cari . '%');
                });
            }

            $daftarKomplain = $query->orderBy('komplain.created_at', 'desc')->get();
        }

        return view('admin.komplain.index', compact('judul', 'daftarKomplain', 'ringkasan'));
    }

    /**
     * S2-5-a: Menampilkan detail komplain, perbandingan brief vs hasil kerja, & bukti klien.
     */
    public function show($id)
    {
        $judul = 'Detail Penanganan Komplain';

        $komplain = DB::table('komplain')
            ->leftJoin('pesanan', 'komplain.id_pesanan', '=', 'pesanan.id')
            ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
            ->leftJoin('users as klien', 'komplain.id_klien', '=', 'klien.id')
            ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
            ->select(
                'komplain.*',
                'pesanan.no_pesanan',
                'pesanan.judul_pesanan',
                'pesanan.paket',
                'pesanan.brief_pesanan',
                'pesanan.file_hasil_awal',
                'pesanan.file_hasil_revisi',
                'pesanan.sisa_kuota_revisi',
                'pesanan.status_pesanan',
                'pesanan.deadline',
                'layanan.nama_layanan',
                'klien.name as nama_klien',
                'klien.email as email_klien',
                'desainer.name as nama_desainer',
                'desainer.email as email_desainer'
            )
            ->where('komplain.id', $id)
            ->first();

        if (!$komplain) {
            return redirect()->route('admin.komplain')->with('status', [
                'judul' => 'Tidak Ditemukan',
                'pesan' => 'Data tiket komplain tidak ditemukan.',
                'icon'  => 'error',
            ]);
        }

        $riwayatStatus = collect();
        if (Schema::hasTable('riwayat_status')) {
            $riwayatStatus = DB::table('riwayat_status')
                ->where('id_pesanan', $komplain->id_pesanan)
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('admin.komplain.detail', compact('judul', 'komplain', 'riwayatStatus'));
    }

    /**
     * Mengunduh lampiran file bukti komplain dari klien.
     */
    public function downloadBukti($id)
    {
        $komplain = MadminKomplain::findOrFail($id);

        if (empty($komplain->bukti_komplain) || !File::exists(public_path($komplain->bukti_komplain))) {
            return back()->with('status', [
                'judul' => 'File Tidak Tersedia',
                'pesan' => 'File bukti komplain tidak ditemukan di server.',
                'icon'  => 'warning',
            ]);
        }

        return response()->download(public_path($komplain->bukti_komplain));
    }

    /**
     * S2-5-b (Tahap 1): Tandai komplain sedang dalam investigasi/mediasi Admin.
     */
    public function prosesMediasi($id)
    {
        $komplain = MadminKomplain::findOrFail($id);

        if ($komplain->status_komplain === 'Selesai Dimediasi') {
            return back()->with('status', [
                'judul' => 'Sudah Selesai',
                'pesan' => 'Tiket komplain ini sudah selesai dimediasi.',
                'icon'  => 'info',
            ]);
        }

        $komplain->update([
            'status_komplain' => 'Diproses Admin',
        ]);

        $this->catatRiwayatStatus(
            $komplain->id_pesanan,
            'Komplain',
            'Admin mulai meninjau dan memediasi tiket komplain (' . $komplain->kode_komplain . ').'
        );

        return redirect()->route('admin.komplain.detail', $komplain->id)->with('status', [
            'judul' => 'Sedang Diproses',
            'pesan' => 'Status tiket komplain diperbarui menjadi Diproses Admin.',
            'icon'  => 'success',
        ]);
    }

    /**
     * S2-5-b (Tahap 2): Tetapkan keputusan akhir mediasi & sinkronkan status pesanan.
     */
    public function selesaikanMediasi(Request $request, $id)
    {
        $komplain = MadminKomplain::findOrFail($id);

        $request->validate([
            'keputusan_mediasi' => 'required|in:Revisi Wajib Desainer,Hasil Dinyatakan Sesuai,Batalkan Pesanan',
            'tanggapan_admin'   => 'required|string|max:1000',
            'perpanjang_hari'   => 'nullable|integer|min:0|max:30',
        ], [
            'keputusan_mediasi.required' => 'Pilih keputusan hasil mediasi terlebih dahulu.',
            'keputusan_mediasi.in'       => 'Pilihan keputusan mediasi tidak valid.',
            'tanggapan_admin.required'   => 'Catatan keputusan / tanggapan resmi Admin wajib diisi.',
            'tanggapan_admin.max'        => 'Tanggapan Admin maksimal 1000 karakter.',
            'perpanjang_hari.integer'    => 'Tambahan hari deadline harus berupa angka.',
        ]);

        $keputusan = $request->keputusan_mediasi;
        $statusPesananBaru = 'Selesai';
        $keteranganLog = '';

        if (Schema::hasTable('pesanan')) {
            $pesanan = DB::table('pesanan')->where('id', $komplain->id_pesanan)->first();

            if ($pesanan) {
                $updatePesanan = ['updated_at' => now()];

                if ($keputusan === 'Revisi Wajib Desainer') {
                    $statusPesananBaru = 'Revisi';
                    $updatePesanan['status_pesanan'] = 'Revisi';
                    $updatePesanan['progres'] = 75;
                    $updatePesanan['catatan_revisi'] = '[Instruksi Mediasi Admin] ' . $request->tanggapan_admin;

                    // Tambah perpanjangan deadline jika admin mengisinya
                    if ($request->filled('perpanjang_hari') && (int) $request->perpanjang_hari > 0 && !empty($pesanan->deadline)) {
                        $updatePesanan['deadline'] = Carbon::parse($pesanan->deadline)
                            ->addDays((int) $request->perpanjang_hari);
                    }

                    $keteranganLog = 'Mediasi Admin (' . $komplain->kode_komplain . '): Desainer diwajibkan melakukan revisi tanpa memotong kuota klien.';
                } elseif ($keputusan === 'Hasil Dinyatakan Sesuai') {
                    $statusPesananBaru = 'Selesai';
                    $updatePesanan['status_pesanan'] = 'Selesai';
                    $updatePesanan['progres'] = 100;

                    $keteranganLog = 'Mediasi Admin (' . $komplain->kode_komplain . '): Hasil pengerjaan dinyatakan sesuai brief dan pesanan diselesaikan.';
                } else {
                    // Batalkan Pesanan (Refund Klien)
                    $statusPesananBaru = 'Dibatalkan';
                    $updatePesanan['status_pesanan'] = 'Dibatalkan';

                    $keteranganLog = 'Mediasi Admin (' . $komplain->kode_komplain . '): Pesanan dibatalkan dan diproses pengembalian dana (refund) ke klien.';
                }

                DB::table('pesanan')->where('id', $pesanan->id)->update($updatePesanan);
            }
        }

        $komplain->update([
            'keputusan_mediasi' => $keputusan,
            'tanggapan_admin'   => $request->tanggapan_admin,
            'status_komplain'   => 'Selesai Dimediasi',
        ]);

        $this->catatRiwayatStatus($komplain->id_pesanan, $statusPesananBaru, $keteranganLog);

        return redirect()->route('admin.komplain.detail', $komplain->id)->with('status', [
            'judul' => 'Mediasi Selesai',
            'pesan' => 'Keputusan mediasi telah disimpan dan status pesanan diperbarui.',
            'icon'  => 'success',
        ]);
    }
}
