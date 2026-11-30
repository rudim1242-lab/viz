<?php

namespace App\Http\Controllers;

use App\Models\MklienHasil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Modul #7: Meninjau Hasil & Mengajukan Revisi (Klien)
 * - S4-3-d  : Meninjau & Menyetujui Hasil Pesanan / Mengunduh Hasil Final
 * - S4-7-a  : Mengajukan Revisi (dengan Pengecekan Sisa Kuota Revisi)
 * - S4-9-a  : Membeli Kuota Revisi Tambahan (Top-Up Kuota)
 * - S4-10-a : Mengajukan Komplain Pesanan
 */
class CklienHasil extends Controller
{
    /**
     * Ambil ID klien aktif (fallback 2 saat pratinjau tanpa login).
     */
    private function idKlienAktif()
    {
        return Auth::id() ?? 2;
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
     * Daftar paket kuota revisi tambahan sesuai desain Viz3D (S4-9-a).
     */
    private function daftarPaketKuota(): array
    {
        return [
            'Kuota Biasa' => [
                'nama'   => 'Kuota Biasa',
                'jumlah' => 1,
                'harga'  => 25000,
            ],
            'Kuota Extra' => [
                'nama'   => 'Kuota Extra',
                'jumlah' => 3,
                'harga'  => 60000,
            ],
        ];
    }

    /**
     * Halaman daftar pesanan klien yang siap ditinjau / sudah selesai.
     */
    public function index(Request $request)
    {
        $judul = 'Tinjau Hasil Pesanan';
        $idKlien = $this->idKlienAktif();
        $daftarPesanan = collect();

        if (Schema::hasTable('pesanan')) {
            $query = DB::table('pesanan')
                ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
                ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
                ->select(
                    'pesanan.*',
                    'layanan.nama_layanan',
                    'layanan.kategori as kategori_layanan',
                    'desainer.name as nama_desainer'
                )
                ->where('pesanan.id_klien', $idKlien);

            if ($request->filled('status') && $request->query('status') !== 'semua') {
                $query->where('pesanan.status_pesanan', $request->query('status'));
            }

            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('pesanan.no_pesanan', 'like', '%' . $cari . '%')
                        ->orWhere('pesanan.judul_pesanan', 'like', '%' . $cari . '%');
                });
            }

            $daftarPesanan = $query->orderBy('pesanan.updated_at', 'desc')->get();
        }

        $paketKuota = $this->daftarPaketKuota();

        return view('klien.hasil.index', compact('judul', 'daftarPesanan', 'paketKuota'));
    }

    /**
     * S4-3-d: Halaman detail pratinjau hasil pengerjaan & opsi keputusan klien.
     */
    public function show($id)
    {
        $judul = 'Detail Hasil Pesanan';
        $idKlien = $this->idKlienAktif();

        $pesanan = DB::table('pesanan')
            ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
            ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
            ->select(
                'pesanan.*',
                'layanan.nama_layanan',
                'layanan.kategori as kategori_layanan',
                'desainer.name as nama_desainer'
            )
            ->where('pesanan.id', $id)
            ->where('pesanan.id_klien', $idKlien)
            ->first();

        if (!$pesanan) {
            return redirect()->route('klien.hasil')->with('status', [
                'judul' => 'Tidak Ditemukan',
                'pesan' => 'Data pesanan tidak ditemukan.',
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

        $paketKuota = $this->daftarPaketKuota();

        return view('klien.hasil.detail', compact('judul', 'pesanan', 'riwayatStatus', 'paketKuota'));
    }

    /**
     * S4-3-d (Jalur 1): Klien menyetujui hasil pengerjaan -> status berubah Selesai.
     */
    public function setujuiHasil($id)
    {
        $pesanan = MklienHasil::where('id', $id)
            ->where('id_klien', $this->idKlienAktif())
            ->firstOrFail();

        if ($pesanan->status_pesanan !== 'Menunggu Review') {
            return back()->with('status', [
                'judul' => 'Aksi Tidak Valid',
                'pesan' => 'Pesanan ini belum berstatus Menunggu Review.',
                'icon'  => 'warning',
            ]);
        }

        $pesanan->update([
            'status_pesanan' => 'Selesai',
            'progres'        => 100,
        ]);

        $this->catatRiwayatStatus(
            $pesanan->id,
            'Selesai',
            'Klien menyetujui hasil pengerjaan dan menyelesaikan pesanan.'
        );

        return redirect()->route('klien.hasil.detail', $pesanan->id)->with('status', [
            'judul' => 'Pesanan Selesai',
            'pesan' => 'Hasil pekerjaan telah disetujui. File final kini dapat diunduh penuh.',
            'icon'  => 'success',
        ]);
    }

    /**
     * S4-3-d: Mengunduh file hasil pengerjaan (terproteksi milik klien bersangkutan).
     */
    public function downloadHasil($id)
    {
        $pesanan = MklienHasil::where('id', $id)
            ->where('id_klien', $this->idKlienAktif())
            ->firstOrFail();

        $pathFile = $pesanan->fileHasilTerbaru();

        if (empty($pathFile) || !File::exists(public_path($pathFile))) {
            return back()->with('status', [
                'judul' => 'File Tidak Tersedia',
                'pesan' => 'File hasil pekerjaan belum diunggah oleh desainer.',
                'icon'  => 'warning',
            ]);
        }

        return response()->download(public_path($pathFile));
    }

    /**
     * S4-7-a (Jalur 2): Klien mengajukan revisi dengan pengecekan sisa_kuota_revisi > 0.
     */
    public function ajukanRevisi(Request $request, $id)
    {
        $pesanan = MklienHasil::where('id', $id)
            ->where('id_klien', $this->idKlienAktif())
            ->firstOrFail();

        // Validasi kuota revisi (S4-7-a): jika 0, arahkan untuk membuka modal Top-Up Kuota
        if (!$pesanan->punyaKuotaRevisi()) {
            return back()
                ->with('buka_modal_kuota', true)
                ->with('status', [
                    'judul' => 'Kuota Revisi Habis',
                    'pesan' => 'Sisa kuota revisi Anda 0. Silakan beli paket kuota revisi tambahan terlebih dahulu.',
                    'icon'  => 'warning',
                ]);
        }

        $request->validate([
            'catatan_revisi' => 'required|string|max:1000',
        ], [
            'catatan_revisi.required' => 'Detail poin revisi wajib diisi agar desainer memahami perubahan yang diminta.',
            'catatan_revisi.max'      => 'Catatan revisi maksimal 1000 karakter.',
        ]);

        $sisaKuotaBaru = max(0, $pesanan->sisa_kuota_revisi - 1);

        $pesanan->update([
            'status_pesanan'    => 'Revisi',
            'catatan_revisi'    => $request->catatan_revisi,
            'sisa_kuota_revisi' => $sisaKuotaBaru,
            'progres'           => 75,
        ]);

        $this->catatRiwayatStatus(
            $pesanan->id,
            'Revisi',
            'Klien mengajukan revisi (Sisa kuota revisi: ' . $sisaKuotaBaru . ').'
        );

        return redirect()->route('klien.hasil.detail', $pesanan->id)->with('status', [
            'judul' => 'Revisi Terkirim',
            'pesan' => 'Permintaan revisi berhasil dikirim ke desainer. Sisa kuota revisi: ' . $sisaKuotaBaru . '.',
            'icon'  => 'success',
        ]);
    }

    /**
     * S4-9-a: Membeli paket kuota revisi tambahan (Kuota Biasa / Kuota Extra).
     */
    public function beliKuotaRevisi(Request $request, $id)
    {
        $pesanan = MklienHasil::where('id', $id)
            ->where('id_klien', $this->idKlienAktif())
            ->firstOrFail();

        $request->validate([
            'paket_kuota'       => 'required|in:Kuota Biasa,Kuota Extra',
            'metode_pembayaran' => 'required|in:Transfer Bank,E-Wallet,QRIS',
        ], [
            'paket_kuota.required'       => 'Pilih paket kuota revisi terlebih dahulu.',
            'paket_kuota.in'             => 'Pilihan paket kuota tidak valid.',
            'metode_pembayaran.required' => 'Pilih metode pembayaran.',
            'metode_pembayaran.in'       => 'Metode pembayaran harus Transfer Bank, E-Wallet, atau QRIS.',
        ]);

        $daftarPaket = $this->daftarPaketKuota();
        $paketDipilih = $daftarPaket[$request->paket_kuota];

        // Simpan riwayat transaksi pembayaran top-up jika tabel pembayaran tersedia
        if (Schema::hasTable('pembayaran')) {
            DB::table('pembayaran')->insert([
                'id_pesanan'        => $pesanan->id,
                'jenis_transaksi'   => 'Top-Up Kuota Revisi (' . $paketDipilih['nama'] . ')',
                'metode_pembayaran' => $request->metode_pembayaran,
                'jumlah_bayar'      => $paketDipilih['harga'],
                'status_pembayaran' => 'Terverifikasi',
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
        }

        $kuotaSetelahTopUp = $pesanan->sisa_kuota_revisi + $paketDipilih['jumlah'];

        $pesanan->update([
            'sisa_kuota_revisi' => $kuotaSetelahTopUp,
        ]);

        $this->catatRiwayatStatus(
            $pesanan->id,
            $pesanan->status_pesanan,
            'Klien membeli ' . $paketDipilih['nama'] . ' (+' . $paketDipilih['jumlah'] . ' kuota revisi).'
        );

        return redirect()->route('klien.hasil.detail', $pesanan->id)
            ->with('buka_modal_revisi', true)
            ->with('status', [
                'judul' => 'Kuota Berhasil Ditambahkan',
                'pesan' => $paketDipilih['nama'] . ' aktif! Total kuota revisi Anda sekarang: ' . $kuotaSetelahTopUp . '.',
                'icon'  => 'success',
            ]);
    }

    /**
     * S4-10-a (Jalur 3): Klien mengajukan komplain terhadap hasil pekerjaan.
     */
    public function ajukanKomplain(Request $request, $id)
    {
        $pesanan = MklienHasil::where('id', $id)
            ->where('id_klien', $this->idKlienAktif())
            ->firstOrFail();

        $request->validate([
            'alasan_komplain' => 'required|string|max:1000',
            'bukti_komplain'  => 'nullable|file|max:25600',
        ], [
            'alasan_komplain.required' => 'Alasan komplain wajib dijelaskan.',
            'alasan_komplain.max'      => 'Alasan komplain maksimal 1000 karakter.',
            'bukti_komplain.max'       => 'Ukuran file bukti maksimal 25 MB.',
        ]);

        $pathBukti = $pesanan->bukti_komplain;

        if ($request->hasFile('bukti_komplain')) {
            $file = $request->file('bukti_komplain');
            $ekstensi = strtolower($file->getClientOriginalExtension());
            $ekstensiDiizinkan = ['png', 'jpg', 'jpeg', 'webp', 'pdf', 'zip'];

            if (!in_array($ekstensi, $ekstensiDiizinkan, true)) {
                return back()
                    ->withErrors(['bukti_komplain' => 'Format file bukti harus PNG, JPG, WEBP, PDF, atau ZIP.'])
                    ->withInput();
            }

            $namaFile = 'KMP_' . $pesanan->no_pesanan . '_' . date('YmdHis') . '.' . $ekstensi;
            $folderTujuan = public_path('uploads/komplain');

            if (!File::isDirectory($folderTujuan)) {
                File::makeDirectory($folderTujuan, 0755, true);
            }

            $file->move($folderTujuan, $namaFile);
            $pathBukti = 'uploads/komplain/' . $namaFile;
        }

        $pesanan->update([
            'status_pesanan'  => 'Komplain',
            'alasan_komplain' => $request->alasan_komplain,
            'bukti_komplain'  => $pathBukti,
        ]);

        $this->catatRiwayatStatus(
            $pesanan->id,
            'Komplain',
            'Klien mengajukan komplain atas hasil pesanan untuk ditinjau Admin.'
        );

        return redirect()->route('klien.hasil.detail', $pesanan->id)->with('status', [
            'judul' => 'Komplain Terkirim',
            'pesan' => 'Laporan komplain Anda telah diteruskan ke Admin untuk dimediasi.',
            'icon'  => 'info',
        ]);
    }
}
