<?php

namespace App\Http\Controllers;

use App\Models\MklienKomplain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Modul #10: Mengajukan Komplain (Klien)
 * - S4-10-a : Mengajukan & Menyimpan Tiket Komplain Pesanan
 * - S4-10-b : Memantau Daftar, Detail, & Keputusan Mediasi Komplain
 */
class CklienKomplain extends Controller
{
    /**
     * Ambil ID klien aktif (fallback 2 saat pratinjau tanpa login).
     */
    private function idKlienAktif()
    {
        return Auth::id() ?? 2;
    }

    /**
     * Hasilkan kode tiket komplain otomatis (KMP-0001, KMP-0002, dst.).
     */
    private function kodeKomplain(): string
    {
        $terakhir = MklienKomplain::orderBy('id', 'desc')->first();

        if (!$terakhir || empty($terakhir->kode_komplain)) {
            return 'KMP-0001';
        }

        $nomorTerakhir = (int) substr($terakhir->kode_komplain, 4);
        $nomorBaru = $nomorTerakhir + 1;

        return 'KMP-' . str_pad($nomorBaru, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Catat log perubahan ke tabel riwayat_status jika tabel tersedia.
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
     * S4-10-b: Halaman utama daftar komplain klien & daftar pesanan yang bisa dikomplain.
     */
    public function index(Request $request)
    {
        $judul = 'Pusat Komplain Pesanan';
        $idKlien = $this->idKlienAktif();

        $daftarKomplain = collect();
        $pesananTersedia = collect();
        $ringkasan = [
            'semua'    => 0,
            'menunggu' => 0,
            'diproses' => 0,
            'selesai'  => 0,
        ];

        // Ambil daftar tiket komplain milik klien
        if (Schema::hasTable('komplain')) {
            $semuaKomplain = MklienKomplain::where('id_klien', $idKlien)->get();

            $ringkasan['semua']    = $semuaKomplain->count();
            $ringkasan['menunggu'] = $semuaKomplain->where('status_komplain', 'Menunggu Tinjauan')->count();
            $ringkasan['diproses'] = $semuaKomplain->where('status_komplain', 'Diproses Admin')->count();
            $ringkasan['selesai']  = $semuaKomplain->where('status_komplain', 'Selesai Dimediasi')->count();

            $query = DB::table('komplain')
                ->leftJoin('pesanan', 'komplain.id_pesanan', '=', 'pesanan.id')
                ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
                ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
                ->select(
                    'komplain.*',
                    'pesanan.no_pesanan',
                    'pesanan.judul_pesanan',
                    'layanan.nama_layanan',
                    'desainer.name as nama_desainer'
                )
                ->where('komplain.id_klien', $idKlien);

            if ($request->filled('status') && $request->query('status') !== 'semua') {
                $query->where('komplain.status_komplain', $request->query('status'));
            }

            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('komplain.kode_komplain', 'like', '%' . $cari . '%')
                        ->orWhere('pesanan.no_pesanan', 'like', '%' . $cari . '%')
                        ->orWhere('pesanan.judul_pesanan', 'like', '%' . $cari . '%');
                });
            }

            $daftarKomplain = $query->orderBy('komplain.created_at', 'desc')->get();
        }

        // Ambil daftar pesanan aktif milik klien untuk pilihan dropdown pada modal Ajukan Komplain
        if (Schema::hasTable('pesanan')) {
            $pesananTersedia = DB::table('pesanan')
                ->where('id_klien', $idKlien)
                ->whereIn('status_pesanan', ['Dikerjakan', 'Menunggu Review', 'Revisi', 'Terlambat'])
                ->orderBy('created_at', 'desc')
                ->get();
        }

        return view('klien.komplain.index', compact(
            'judul',
            'daftarKomplain',
            'pesananTersedia',
            'ringkasan'
        ));
    }

    /**
     * S4-10-a: Simpan pengajuan tiket komplain baru dari klien.
     */
    public function store(Request $request)
    {
        $request->validate([
            'id_pesanan'        => 'required|integer',
            'kategori_komplain' => 'required|in:Hasil Tidak Sesuai Brief,Keterlambatan Pengerjaan,Kualitas File/Render Rendah,Komunikasi Desainer,Lainnya',
            'alasan_komplain'   => 'required|string|max:1000',
            'bukti_komplain'    => 'required|file|max:25600',
        ], [
            'id_pesanan.required'        => 'Pilih nomor pesanan yang ingin dikomplain.',
            'kategori_komplain.required' => 'Kategori kendala wajib dipilih.',
            'kategori_komplain.in'       => 'Kategori kendala tidak valid.',
            'alasan_komplain.required'   => 'Uraian kronologi komplain wajib diisi.',
            'alasan_komplain.max'        => 'Uraian komplain maksimal 1000 karakter.',
            'bukti_komplain.required'    => 'Lampiran bukti komplain wajib diunggah.',
            'bukti_komplain.max'         => 'Ukuran file bukti maksimal 25 MB.',
        ]);

        $idKlien = $this->idKlienAktif();

        // Pastikan pesanan valid milik klien bersangkutan
        $pesanan = DB::table('pesanan')
            ->where('id', $request->id_pesanan)
            ->where('id_klien', $idKlien)
            ->first();

        if (!$pesanan) {
            return back()
                ->withErrors(['id_pesanan' => 'Pesanan tidak ditemukan atau bukan milik Anda.'])
                ->withInput();
        }

        // Cegah pengajuan komplain ganda pada pesanan yang sudah berstatus Komplain
        if ($pesanan->status_pesanan === 'Komplain') {
            return back()->with('status', [
                'judul' => 'Komplain Sudah Ada',
                'pesan' => 'Pesanan ini sedang dalam proses penanganan komplain oleh Admin.',
                'icon'  => 'warning',
            ]);
        }

        $file = $request->file('bukti_komplain');
        $ekstensi = strtolower($file->getClientOriginalExtension());
        $ekstensiDiizinkan = ['png', 'jpg', 'jpeg', 'webp', 'pdf', 'zip'];

        if (!in_array($ekstensi, $ekstensiDiizinkan, true)) {
            return back()
                ->withErrors(['bukti_komplain' => 'Format bukti harus PNG, JPG, WEBP, PDF, atau ZIP.'])
                ->withInput();
        }

        $kodeTiket = $this->kodeKomplain();
        $namaFile = $kodeTiket . '_' . date('YmdHis') . '.' . $ekstensi;
        $folderTujuan = public_path('uploads/komplain');

        if (!File::isDirectory($folderTujuan)) {
            File::makeDirectory($folderTujuan, 0755, true);
        }

        $file->move($folderTujuan, $namaFile);
        $pathRelatif = 'uploads/komplain/' . $namaFile;

        MklienKomplain::create([
            'kode_komplain'     => $kodeTiket,
            'id_pesanan'        => $pesanan->id,
            'id_klien'          => $idKlien,
            'kategori_komplain' => $request->kategori_komplain,
            'alasan_komplain'   => $request->alasan_komplain,
            'bukti_komplain'    => $pathRelatif,
            'status_komplain'   => 'Menunggu Tinjauan',
        ]);

        // Sinkronkan status pada tabel pesanan menjadi Komplain
        DB::table('pesanan')
            ->where('id', $pesanan->id)
            ->update([
                'status_pesanan'  => 'Komplain',
                'alasan_komplain' => $request->alasan_komplain,
                'bukti_komplain'  => $pathRelatif,
                'updated_at'      => now(),
            ]);

        $this->catatRiwayatStatus(
            $pesanan->id,
            'Komplain',
            'Klien mengajukan komplain (' . $kodeTiket . ' - ' . $request->kategori_komplain . ').'
        );

        return redirect()->route('klien.komplain')->with('status', [
            'judul' => 'Komplain Terkirim',
            'pesan' => 'Tiket komplain ' . $kodeTiket . ' berhasil dibuat dan diteruskan ke Admin.',
            'icon'  => 'success',
        ]);
    }

    /**
     * S4-10-b: Menampilkan detail tiket komplain beserta tanggapan mediasi dari Admin.
     */
    public function show($id)
    {
        $judul = 'Detail Tiket Komplain';
        $idKlien = $this->idKlienAktif();

        $komplain = DB::table('komplain')
            ->leftJoin('pesanan', 'komplain.id_pesanan', '=', 'pesanan.id')
            ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
            ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
            ->select(
                'komplain.*',
                'pesanan.no_pesanan',
                'pesanan.judul_pesanan',
                'pesanan.paket',
                'pesanan.status_pesanan',
                'layanan.nama_layanan',
                'desainer.name as nama_desainer'
            )
            ->where('komplain.id', $id)
            ->where('komplain.id_klien', $idKlien)
            ->first();

        if (!$komplain) {
            return redirect()->route('klien.komplain')->with('status', [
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

        return view('klien.komplain.detail', compact('judul', 'komplain', 'riwayatStatus'));
    }

    /**
     * Membatalkan tiket komplain selama statusnya masih 'Menunggu Tinjauan'.
     */
    public function destroy($id)
    {
        $komplain = MklienKomplain::where('id', $id)
            ->where('id_klien', $this->idKlienAktif())
            ->firstOrFail();

        if ($komplain->status_komplain !== 'Menunggu Tinjauan') {
            return back()->with('status', [
                'judul' => 'Tidak Dapat Dibatalkan',
                'pesan' => 'Komplain yang sedang diproses atau sudah dimediasi Admin tidak dapat dihapus.',
                'icon'  => 'warning',
            ]);
        }

        if (!empty($komplain->bukti_komplain) && File::exists(public_path($komplain->bukti_komplain))) {
            File::delete(public_path($komplain->bukti_komplain));
        }

        // Kembalikan status pesanan ke Menunggu Review
        if (Schema::hasTable('pesanan')) {
            DB::table('pesanan')
                ->where('id', $komplain->id_pesanan)
                ->update([
                    'status_pesanan' => 'Menunggu Review',
                    'updated_at'     => now(),
                ]);
        }

        $this->catatRiwayatStatus(
            $komplain->id_pesanan,
            'Menunggu Review',
            'Klien membatalkan pengajuan komplain (' . $komplain->kode_komplain . ').'
        );

        $komplain->delete();

        return redirect()->route('klien.komplain')->with('status', [
            'judul' => 'Komplain Dibatalkan',
            'pesan' => 'Tiket komplain telah dibatalkan dan dihapus.',
            'icon'  => 'success',
            'bg'    => '#E00000',
            'teks'  => '#FFFFFF',
        ]);
    }
}
