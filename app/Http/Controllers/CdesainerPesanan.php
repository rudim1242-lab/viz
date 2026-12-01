<?php

namespace App\Http\Controllers;

use App\Models\MdesainerPesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

/**
 * Controller Modul #6 & #12 — Mengerjakan Pesanan & Mengunggah Hasil Final (Role Desainer)
 * - S3-1-a : Melihat Daftar Tugas Ditugaskan
 * - S3-1-b : Melihat Detail Tugas & Brief Klien + Unduh Referensi
 * - S3-2-a : Memperbarui Status Pengerjaan + Riwayat Status
 * - S3-3-a : Mengunggah Hasil Awal ke public/uploads/hasil_desain/
 * - S3-3-b : Mengunggah File Master Hasil Final ke public/uploads/hasil_desain/
 * - S3-6-b : Peringatan Deadline Otomatis
 */
class CdesainerPesanan extends Controller
{
    private function idDesainerLogin(): int
    {
        return (int) Auth::id();
    }

    /**
     * S3-1-a & S3-6-b: Halaman daftar tugas pesanan milik desainer login.
     */
    public function index(Request $request)
    {
        $judul = 'Tugas Saya';
        $idDesainer = $this->idDesainerLogin();
        $mdesainer = new MdesainerPesanan();

        $profilNav = $mdesainer->ambilProfilDesainer($idDesainer);
        $daftarTugasDesainer = $mdesainer->ambilDaftarTugas(
            $idDesainer,
            $request->query('cari'),
            $request->query('status')
        );

        return view('desainer.tugas', compact('judul', 'profilNav', 'daftarTugasDesainer'));
    }

    /**
     * S3-1-b: Halaman detail tugas pesanan & brief milik desainer login.
     */
    public function detail($id)
    {
        $judul = 'Detail Tugas Pesanan';
        $idDesainer = $this->idDesainerLogin();
        $mdesainer = new MdesainerPesanan();

        $profilNav = $mdesainer->ambilProfilDesainer($idDesainer);
        $tugas = $mdesainer->ambilDetailTugas($idDesainer, (int) $id);

        if (!$tugas) {
            return redirect()->route('desainer.tugas')->with('status', [
                'judul' => 'Akses Ditolak / Tidak Ditemukan',
                'pesan' => 'Pesanan tidak ditemukan atau bukan merupakan tugas yang ditugaskan kepada Anda.',
                'icon'  => 'warning',
            ]);
        }

        return view('desainer.tugas-detail', compact('judul', 'profilNav', 'tugas'));
    }

    /**
     * S3-1-b: Unduh file referensi milik klien (verifikasi kepemilikan desainer).
     */
    public function downloadReferensi($id)
    {
        $idDesainer = $this->idDesainerLogin();
        $mdesainer = new MdesainerPesanan();
        $pesanan = $mdesainer->cariMilikDesainer($idDesainer, (int) $id);

        if (!$pesanan) {
            return redirect()->route('desainer.tugas')->with('status', [
                'judul' => 'Akses Ditolak',
                'pesan' => 'Anda tidak memiliki akses untuk mengunduh referensi pesanan ini.',
                'icon'  => 'warning',
            ]);
        }

        if (empty($pesanan->file_referensi) || !File::exists(public_path($pesanan->file_referensi))) {
            return back()->with('status', [
                'judul' => 'File Tidak Tersedia',
                'pesan' => 'File referensi tidak ditemukan di server.',
                'icon'  => 'warning',
            ]);
        }

        return response()->download(public_path($pesanan->file_referensi));
    }

    /**
     * S3-2-a: Perbarui status pengerjaan pesanan + catat ke riwayat_status_pesanan.
     */
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status_baru' => 'required|in:Dikerjakan,Menunggu Tinjauan Klien,Revisi,Selesai',
            'catatan'     => 'nullable|string|max:500',
        ], [
            'status_baru.required' => 'Status pengerjaan baru wajib dipilih.',
            'status_baru.in'       => 'Status pengerjaan yang dipilih tidak valid.',
            'catatan.max'          => 'Catatan status maksimal 500 karakter.',
        ]);

        $idDesainer = $this->idDesainerLogin();
        $mdesainer = new MdesainerPesanan();
        $noPesanan = $mdesainer->perbaruiStatus(
            $idDesainer,
            (int) $id,
            $validated['status_baru'],
            $validated['catatan'] ?? null
        );

        if (!$noPesanan) {
            return redirect()->route('desainer.tugas')->with('status', [
                'judul' => 'Akses Ditolak',
                'pesan' => 'Pesanan tidak ditemukan atau bukan milik Anda.',
                'icon'  => 'warning',
            ]);
        }

        return redirect()->route('desainer.tugas.detail', (int) $id)->with('status', [
            'judul' => 'Status Pengerjaan Diperbarui',
            'pesan' => "Status pesanan {$noPesanan} berhasil diperbarui menjadi \"{$validated['status_baru']}\".",
            'icon'  => 'success',
        ]);
    }

    /**
     * S3-3-a: Unggah file hasil awal/preview ke public/uploads/hasil_desain/ + simpan ke MySQL.
     */
    public function uploadHasilAwal(Request $request, $id)
    {
        $validated = $request->validate([
            'file_hasil_awal' => 'required|file|max:51200',
            'note'            => 'nullable|string|max:1000',
        ], [
            'file_hasil_awal.required' => 'File hasil awal wajib dipilih sebelum dikirim.',
            'file_hasil_awal.max'      => 'Ukuran file hasil awal maksimal 50 MB.',
            'note.max'                 => 'Catatan pengerjaan maksimal 1000 karakter.',
        ]);

        $idDesainer = $this->idDesainerLogin();
        $mdesainer = new MdesainerPesanan();
        $pesanan = $mdesainer->cariMilikDesainer($idDesainer, (int) $id);

        if (!$pesanan) {
            return redirect()->route('desainer.tugas')->with('status', [
                'judul' => 'Akses Ditolak',
                'pesan' => 'Pesanan tidak ditemukan atau bukan milik Anda.',
                'icon'  => 'warning',
            ]);
        }

        $file = $request->file('file_hasil_awal');
        $ekstensi = strtolower($file->getClientOriginalExtension());
        $ekstensiValid = ['png', 'jpg', 'jpeg', 'webp', 'pdf', 'glb', 'gltf', 'zip', 'rar'];

        if (!in_array($ekstensi, $ekstensiValid, true)) {
            return back()
                ->withErrors(['file_hasil_awal' => 'Format file hasil awal harus PNG, JPG, WEBP, PDF, GLB, GLTF, ZIP, atau RAR.'])
                ->withInput();
        }

        $folderTujuan = public_path('uploads/hasil_desain');
        if (!File::isDirectory($folderTujuan)) {
            File::makeDirectory($folderTujuan, 0755, true);
        }

        $namaFile = 'awal_' . $pesanan->no_pesanan . '_' . date('YmdHis') . '_' . uniqid() . '.' . $ekstensi;
        $file->move($folderTujuan, $namaFile);
        $pathRelatif = 'uploads/hasil_desain/' . $namaFile;

        // Hapus file hasil awal lama bila diganti
        if (!empty($pesanan->file_hasil_awal ?? null) && File::exists(public_path($pesanan->file_hasil_awal))) {
            File::delete(public_path($pesanan->file_hasil_awal));
        }

        $mdesainer->simpanHasilAwal($idDesainer, (int) $id, $pathRelatif, $validated['note'] ?? null);

        return redirect()->route('desainer.tugas.detail', (int) $id)->with('status', [
            'judul' => 'Hasil Awal Terkirim',
            'pesan' => "File hasil awal pesanan {$pesanan->no_pesanan} berhasil diunggah ke server untuk ditinjau klien.",
            'icon'  => 'success',
        ]);
    }

    /**
     * S3-3-b: Halaman daftar pesanan Hasil Final milik desainer login.
     */
    public function hasilFinal(Request $request)
    {
        $judul = 'Hasil Final';
        $idDesainer = $this->idDesainerLogin();
        $mdesainer = new MdesainerPesanan();

        $profilNav = $mdesainer->ambilProfilDesainer($idDesainer);
        $daftarHasilFinal = $mdesainer->ambilDaftarHasilFinal($idDesainer);

        return view('desainer.hasil-final', compact('judul', 'profilNav', 'daftarHasilFinal'));
    }

    /**
     * S3-3-b: Unggah file master hasil final ke public/uploads/hasil_desain/ + ubah status menjadi SELESAI.
     */
    public function uploadHasilFinal(Request $request, $id)
    {
        $validated = $request->validate([
            'file_final'    => 'required|array|min:1',
            'file_final.*'  => 'required|file|max:2097152',
            'catatan_final' => 'nullable|string|max:1000',
        ], [
            'file_final.required'   => 'Minimal satu file master hasil final wajib diunggah.',
            'file_final.*.required' => 'Berkas hasil final tidak valid.',
            'file_final.*.max'      => 'Ukuran per file hasil final maksimal 2 GB.',
            'catatan_final.max'     => 'Catatan penyerahan maksimal 1000 karakter.',
        ]);

        $idDesainer = $this->idDesainerLogin();
        $mdesainer = new MdesainerPesanan();
        $pesanan = $mdesainer->cariMilikDesainer($idDesainer, (int) $id);

        if (!$pesanan) {
            return redirect()->route('desainer.hasil-final')->with('status', [
                'judul' => 'Akses Ditolak',
                'pesan' => 'Pesanan tidak ditemukan atau bukan tanggung jawab Anda.',
                'icon'  => 'warning',
            ]);
        }

        if ($pesanan->status_bayar !== 'Lunas') {
            return redirect()->route('desainer.hasil-final')->with('status', [
                'judul' => 'Unggah Hasil Final Ditolak',
                'pesan' => "Pesanan {$pesanan->no_pesanan} belum terverifikasi Lunas.",
                'icon'  => 'warning',
            ]);
        }

        $ekstensiValid = ['obj', 'blend', 'psd', 'ai', 'zip', 'rar', 'glb', 'gltf', 'png', 'jpg', 'jpeg', 'webp', 'pdf'];
        $files = $request->file('file_final', []);

        foreach ($files as $f) {
            $ext = strtolower($f->getClientOriginalExtension());
            if (!in_array($ext, $ekstensiValid, true)) {
                return back()
                    ->withErrors(['file_final' => 'Format file "' . $f->getClientOriginalName() . '" tidak didukung. Gunakan .OBJ, .BLEND, .PSD, .AI, .ZIP, .RAR, .GLB, .PNG, atau .PDF.'])
                    ->withInput();
            }
        }

        $folderTujuan = public_path('uploads/hasil_desain');
        if (!File::isDirectory($folderTujuan)) {
            File::makeDirectory($folderTujuan, 0755, true);
        }

        $daftarPath = [];
        foreach ($files as $f) {
            $ext = strtolower($f->getClientOriginalExtension());
            $namaFile = 'final_' . $pesanan->no_pesanan . '_' . date('YmdHis') . '_' . uniqid() . '.' . $ext;
            $f->move($folderTujuan, $namaFile);
            $daftarPath[] = 'uploads/hasil_desain/' . $namaFile;
        }

        $mdesainer->simpanHasilFinal($idDesainer, (int) $id, $daftarPath, $validated['catatan_final'] ?? null);

        return redirect()->route('desainer.hasil-final')->with('status', [
            'judul' => 'File Final Terkirim',
            'pesan' => "File master hasil final untuk pesanan {$pesanan->no_pesanan} berhasil diunggah. Status pesanan kini SELESAI.",
            'icon'  => 'success',
        ]);
    }
}
