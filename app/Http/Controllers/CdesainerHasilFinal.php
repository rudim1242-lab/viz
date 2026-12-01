<?php

namespace App\Http\Controllers;

use App\Models\MdesainerHasilFinal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

/**
 * Controller Modul #12 — Mengunggah Hasil Final (Role Desainer: S3-3-b)
 * - Menampilkan daftar pesanan milik desainer yang siap/sudah diunggah hasil finalnya
 * - Validasi & unggah file master tanpa kompresi ke public/uploads/hasil_final/
 * - Endpoint detail JSON & unduh file hasil final terverifikasi kepemilikan
 */
class CdesainerHasilFinal extends Controller
{
    private function idDesainerLogin(): int
    {
        return (int) Auth::id();
    }

    /**
     * Halaman utama daftar pesanan Hasil Final milik desainer login.
     */
    public function index(Request $request)
    {
        $judul = 'Hasil Final';
        $idDesainer = $this->idDesainerLogin();
        $mfinal = new MdesainerHasilFinal();

        $profilNav = $mfinal->ambilProfilDesainer($idDesainer);
        $daftarHasilFinal = $mfinal->ambilDaftarHasilFinal(
            $idDesainer,
            $request->query('cari'),
            $request->query('status')
        );

        return view('desainer.hasil-final', compact('judul', 'profilNav', 'daftarHasilFinal'));
    }

    /**
     * Endpoint JSON detail 1 pesanan milik desainer (untuk pemuatan dinamis modal).
     */
    public function detail($id)
    {
        $idDesainer = $this->idDesainerLogin();
        $mfinal = new MdesainerHasilFinal();
        $detail = $mfinal->ambilDetailPesanan($idDesainer, (int) $id);

        if (!$detail) {
            return response()->json([
                'sukses' => false,
                'pesan'  => 'Pesanan tidak ditemukan atau bukan tanggung jawab Anda.',
            ], 404);
        }

        return response()->json([
            'sukses' => true,
            'data'   => $detail,
        ]);
    }

    /**
     * S3-3-b: Simpan / perbarui unggahan file master hasil final ke public/uploads/hasil_final/.
     */
    public function unggah(Request $request, $id)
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
        $mfinal = new MdesainerHasilFinal();
        $pesanan = $mfinal->cariMilikDesainer($idDesainer, (int) $id);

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

        $ekstensiValid = [
            'obj', 'fbx', 'blend', 'glb', 'gltf', 'stl',
            'psd', 'ai', 'eps', 'svg', 'pdf',
            'zip', 'rar', '7z',
            'png', 'jpg', 'jpeg', 'webp',
        ];
        $files = $request->file('file_final', []);

        foreach ($files as $f) {
            $ext = strtolower($f->getClientOriginalExtension());
            if (!in_array($ext, $ekstensiValid, true)) {
                return back()
                    ->withErrors(['file_final' => 'Format file "' . $f->getClientOriginalName() . '" tidak didukung. Gunakan .OBJ, .FBX, .BLEND, .GLB, .PSD, .AI, .ZIP, .RAR, .PNG, atau .PDF.'])
                    ->withInput();
            }
        }

        $folderTujuan = public_path('uploads/hasil_final');
        if (!File::isDirectory($folderTujuan)) {
            File::makeDirectory($folderTujuan, 0755, true);
        }

        // Hapus file hasil final lama bila desainer melakukan upload ulang
        foreach ($mfinal->uraiDaftarFile($pesanan->file_hasil_final ?? null) as $fileLama) {
            if ($fileLama !== '' && File::exists(public_path($fileLama))) {
                File::delete(public_path($fileLama));
            }
        }

        $daftarPath = [];
        foreach ($files as $f) {
            $ext = strtolower($f->getClientOriginalExtension());
            $namaFile = 'FINAL_' . $pesanan->no_pesanan . '_' . date('YmdHis') . '_' . uniqid() . '.' . $ext;
            $f->move($folderTujuan, $namaFile);
            $daftarPath[] = 'uploads/hasil_final/' . $namaFile;
        }

        $noPesanan = $mfinal->simpanHasilFinal($idDesainer, (int) $id, $daftarPath, $validated['catatan_final'] ?? null);

        return redirect()->route('desainer.hasil-final')
            ->with('banner_final_terkirim', $noPesanan)
            ->with('status', [
                'judul' => 'File Final Terkirim',
                'pesan' => "File master hasil final pesanan {$noPesanan} berhasil diunggah ke server. Status pesanan kini SELESAI.",
                'icon'  => 'success',
            ]);
    }

    /**
     * Unduh file hasil final yang sudah terunggah (verifikasi kepemilikan desainer).
     */
    public function download($id, int $index = 0)
    {
        $idDesainer = $this->idDesainerLogin();
        $mfinal = new MdesainerHasilFinal();
        $pathRelatif = $mfinal->ambilPathFileFinal($idDesainer, (int) $id, $index);

        if (!$pathRelatif || !File::exists(public_path($pathRelatif))) {
            return back()->with('status', [
                'judul' => 'File Tidak Tersedia',
                'pesan' => 'File hasil final belum diunggah atau tidak ditemukan di server.',
                'icon'  => 'warning',
            ]);
        }

        return response()->download(public_path($pathRelatif));
    }
}
