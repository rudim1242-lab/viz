<?php

namespace App\Http\Controllers;

use App\Models\MadminKomplain;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

/**
 * Controller Modul #11: Mengelola / Menindaklanjuti Komplain (Role Admin)
 * - S2-5-a : Melihat Daftar Komplain, Kartu Status, Pencarian, & Filter Kategori
 * - S2-5-b : Menanggapi & Memperbarui Status Komplain (Diproses / Ditolak / Selesai)
 * - S2-5-c : Melakukan Proses Refund
 * - S2-5-d : Melakukan Re-assign Proyek ke Desainer Pengganti
 */
class CadminKomplain extends Controller
{
    /**
     * S2-5-a: Halaman utama KELOLA Komplain sesuai Wireframe #11.
     */
    public function index(Request $request)
    {
        $judul = 'Kelola Komplain';
        $mkomp = new MadminKomplain();

        $cari     = $request->filled('cari') ? (string) $request->query('cari') : null;
        $status   = $request->filled('status') ? (string) $request->query('status') : null;
        $kategori = $request->filled('kategori') ? (string) $request->query('kategori') : null;

        $ringkasanStatus   = $mkomp->ambilRingkasanStatus();
        $daftarKomplain    = $mkomp->ambilDaftarKomplain($cari, $status, $kategori);
        $daftarDesainer    = $mkomp->ambilDesainerAktif();

        return view('admin.komplain', compact(
            'judul',
            'ringkasanStatus',
            'daftarKomplain',
            'daftarDesainer'
        ));
    }

    /**
     * Endpoint JSON detail 1 tiket komplain untuk modal TINJAU KOMPLAIN (No. Tiket).
     */
    public function detail($id)
    {
        $mkomp  = new MadminKomplain();
        $detail = $mkomp->ambilDetailKomplain((int) $id);

        if (!$detail) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Data tiket komplain tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $detail,
        ]);
    }

    /**
     * Mengunduh file bukti lampiran komplain yang diunggah klien.
     */
    public function downloadBukti($id)
    {
        $mkomp    = new MadminKomplain();
        $komplain = $mkomp->cariById((int) $id);

        if (!$komplain || empty($komplain->bukti_lampiran) || !File::exists(public_path($komplain->bukti_lampiran))) {
            return redirect()->route('admin.komplain')->with('status', [
                'judul' => 'File Tidak Tersedia',
                'pesan' => 'File bukti komplain tidak ditemukan di server.',
                'icon'  => 'warning',
            ]);
        }

        return response()->download(public_path($komplain->bukti_lampiran), basename($komplain->bukti_lampiran));
    }

    /**
     * S2-5-b: Simpan tanggapan & ubah status komplain (Diterima / Diproses / Selesai / Ditolak).
     */
    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status_komplain' => 'required|in:Diterima,Diproses,Selesai,Ditolak',
            'tanggapan_admin' => 'required_if:status_komplain,Ditolak|nullable|string|max:1000',
        ], [
            'status_komplain.required'    => 'Status komplain wajib dipilih.',
            'status_komplain.in'          => 'Pilihan status komplain tidak valid.',
            'tanggapan_admin.required_if' => 'Alasan penolakan wajib diisi apabila komplain ditolak.',
            'tanggapan_admin.max'         => 'Tanggapan Admin maksimal 1000 karakter.',
        ]);

        $mkomp = new MadminKomplain();
        $hasil = $mkomp->simpanTanggapanStatus(
            (int) $id,
            (int) Auth::id(),
            $validated['status_komplain'],
            $validated['tanggapan_admin'] ?? null
        );

        if (!$hasil) {
            return redirect()->route('admin.komplain')->with('status', [
                'judul' => 'Tidak Ditemukan',
                'pesan' => 'Tiket komplain tidak ditemukan.',
                'icon'  => 'error',
            ]);
        }

        return redirect()->route('admin.komplain')->with('status', [
            'judul' => 'Status Komplain Diperbarui',
            'pesan' => "Status komplain {$hasil->no_tiket} berhasil diperbarui menjadi {$hasil->status_komplain} dan notifikasi dikirim ke klien.",
            'icon'  => 'success',
        ]);
    }

    /**
     * S2-5-c: Simpan keputusan Proses Refund pada komplain.
     */
    public function prosesRefund(Request $request, $id)
    {
        $validated = $request->validate([
            'nominal_refund' => 'required|integer|min:1000',
            'metode_refund'  => 'required|string|max:80',
            'catatan_refund' => 'nullable|string|max:1000',
        ], [
            'nominal_refund.required' => 'Nominal refund wajib diisi.',
            'nominal_refund.integer'  => 'Nominal refund harus berupa angka.',
            'nominal_refund.min'      => 'Nominal refund minimal Rp 1.000.',
            'metode_refund.required'  => 'Metode pengembalian dana wajib dipilih.',
            'catatan_refund.max'      => 'Catatan refund maksimal 1000 karakter.',
        ]);

        $mkomp = new MadminKomplain();
        $hasil = $mkomp->prosesRefund(
            (int) $id,
            (int) Auth::id(),
            (int) $validated['nominal_refund'],
            $validated['metode_refund'],
            $validated['catatan_refund'] ?? null
        );

        if (!$hasil) {
            return redirect()->route('admin.komplain')->with('status', [
                'judul' => 'Tidak Ditemukan',
                'pesan' => 'Tiket komplain tidak ditemukan.',
                'icon'  => 'error',
            ]);
        }

        return redirect()->route('admin.komplain')->with('status', [
            'judul' => 'Refund Berhasil Diproses',
            'pesan' => "Pengembalian dana untuk komplain {$hasil->no_tiket} telah disimpan dan notifikasi dikirim ke klien.",
            'icon'  => 'success',
        ]);
    }

    /**
     * S2-5-d: Alihkan proyek (Re-assign Desainer) ke desainer pengganti aktif.
     */
    public function reassignDesainer(Request $request, $id)
    {
        $validated = $request->validate([
            'id_desainer_pengganti' => 'required|integer',
            'alasan_pengalihan'     => 'required|string|min:5|max:1000',
        ], [
            'id_desainer_pengganti.required' => 'Pilih desainer pengganti terlebih dahulu.',
            'alasan_pengalihan.required'     => 'Alasan pengalihan proyek wajib diisi.',
            'alasan_pengalihan.min'          => 'Alasan pengalihan minimal 5 karakter.',
            'alasan_pengalihan.max'          => 'Alasan pengalihan maksimal 1000 karakter.',
        ]);

        $mkomp = new MadminKomplain();
        $hasil = $mkomp->prosesReassign(
            (int) $id,
            (int) Auth::id(),
            (int) $validated['id_desainer_pengganti'],
            $validated['alasan_pengalihan']
        );

        if (!$hasil) {
            return redirect()->route('admin.komplain')->with('status', [
                'judul' => 'Gagal Re-assign',
                'pesan' => 'Tiket komplain atau desainer pengganti aktif tidak ditemukan.',
                'icon'  => 'error',
            ]);
        }

        return redirect()->route('admin.komplain')->with('status', [
            'judul' => 'Proyek Berhasil Dialihkan',
            'pesan' => "Komplain {$hasil->no_tiket} telah diselesaikan dengan pengalihan desainer baru.",
            'icon'  => 'success',
        ]);
    }
}
