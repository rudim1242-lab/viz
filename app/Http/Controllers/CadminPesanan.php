<?php

namespace App\Http\Controllers;

use App\Models\MadminPesanan;
use Illuminate\Http\Request;

/**
 * Controller Modul #5 — Mengelola Pesanan (Role Admin)
 * - S2-1-a : Melihat Pesanan Baru & Detail Pesanan
 * - S2-1-d : Menugaskan / Mengubah Penugasan Desainer
 * - S2-4-a : Memperbarui Status Pesanan (+ Riwayat Status)
 * - S2-4-c : Memantau Status Pesanan & Verifikasi / Pembatalan
 */
class CadminPesanan extends Controller
{
    public function index(Request $request)
    {
        $judul = 'Kelola Pesanan';
        $mpesanan = new MadminPesanan();

        $daftarPesananAdmin = $mpesanan->ambilSemua(
            $request->query('cari'),
            $request->query('kategori'),
            $request->query('status')
        );
        $daftarDesainerTersedia = $mpesanan->ambilDesainerTersedia();

        return view('admin.pesanan', compact('judul', 'daftarPesananAdmin', 'daftarDesainerTersedia'));
    }

    public function detail($id)
    {
        $mpesanan = new MadminPesanan();
        $detail = $mpesanan->ambilDetail((int) $id);

        if (!$detail) {
            return response()->json([
                'sukses' => false,
                'pesan'  => 'Data pesanan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'sukses' => true,
            'data'   => $detail,
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status_baru' => 'required|in:Antrean/Baru,Antrean,Dikerjakan,Revisi,Selesai,Batal',
            'catatan'     => 'nullable|string|max:500',
        ], [
            'status_baru.required' => 'Status pengerjaan baru wajib dipilih.',
            'status_baru.in'       => 'Status pengerjaan tidak valid.',
        ]);

        $mpesanan = new MadminPesanan();
        $noPesanan = $mpesanan->ubahStatusPengerjaan(
            (int) $id,
            $validated['status_baru'],
            $validated['catatan'] ?? null
        );

        if (!$noPesanan) {
            return redirect()->route('admin.pesanan')->with('status', [
                'judul' => 'Pesanan Tidak Ditemukan',
                'pesan' => 'Data pesanan yang ingin diperbarui tidak ditemukan di database.',
                'icon'  => 'warning',
            ]);
        }

        return redirect()->route('admin.pesanan')->with('status', [
            'judul' => 'Status Pesanan Diperbarui',
            'pesan' => "Status pesanan {$noPesanan} berhasil diubah menjadi \"{$validated['status_baru']}\" dan dicatat ke riwayat.",
            'icon'  => 'success',
        ]);
    }

    public function tugaskanDesainer(Request $request, $id)
    {
        $validated = $request->validate([
            'id_desainer' => 'required|integer',
        ], [
            'id_desainer.required' => 'Silakan pilih salah satu desainer yang tersedia.',
            'id_desainer.integer'  => 'Pilihan desainer tidak valid.',
        ]);

        $mpesanan = new MadminPesanan();
        $hasil = $mpesanan->tugaskanDesainer((int) $id, (int) $validated['id_desainer']);

        if (!$hasil) {
            return redirect()->route('admin.pesanan')->with('status', [
                'judul' => 'Penugasan Gagal',
                'pesan' => 'Pesanan atau akun desainer aktif tidak ditemukan.',
                'icon'  => 'warning',
            ]);
        }

        return redirect()->route('admin.pesanan')->with('status', [
            'judul' => 'Penugasan Desainer Disimpan',
            'pesan' => "Pesanan {$hasil['no_pesanan']} berhasil ditugaskan kepada {$hasil['nama_desainer']} ({$hasil['status']}).",
            'icon'  => 'success',
        ]);
    }

    public function verifikasiPembayaran(Request $request, $id)
    {
        $validated = $request->validate([
            'aksi_bayar' => 'required|in:lunas,tolak',
            'catatan'    => 'nullable|string|max:500',
        ], [
            'aksi_bayar.required' => 'Tindakan verifikasi pembayaran wajib dipilih.',
        ]);

        $mpesanan = new MadminPesanan();
        $hasil = $mpesanan->verifikasiPembayaran(
            (int) $id,
            $validated['aksi_bayar'],
            $validated['catatan'] ?? null
        );

        if (!$hasil) {
            return redirect()->route('admin.pesanan')->with('status', [
                'judul' => 'Pesanan Tidak Ditemukan',
                'pesan' => 'Data pesanan untuk verifikasi pembayaran tidak ditemukan.',
                'icon'  => 'warning',
            ]);
        }

        $judulStatus = $validated['aksi_bayar'] === 'lunas'
            ? 'Pembayaran Dikonfirmasi Lunas'
            : 'Pembayaran Ditolak';

        return redirect()->route('admin.pesanan')->with('status', [
            'judul' => $judulStatus,
            'pesan' => "Status pembayaran pesanan {$hasil['no_pesanan']} diperbarui menjadi {$hasil['status_bayar']}.",
            'icon'  => $validated['aksi_bayar'] === 'lunas' ? 'success' : 'warning',
        ]);
    }

    public function batalkan(Request $request, $id)
    {
        $validated = $request->validate([
            'alasan_batal' => 'required|string|max:500',
            'refund'       => 'nullable|boolean',
        ], [
            'alasan_batal.required' => 'Alasan pembatalan atau refund wajib diisi.',
        ]);

        $mpesanan = new MadminPesanan();
        $hasil = $mpesanan->batalkanPesanan(
            (int) $id,
            $validated['alasan_batal'],
            (bool) ($validated['refund'] ?? false)
        );

        if (!$hasil) {
            return redirect()->route('admin.pesanan')->with('status', [
                'judul' => 'Pesanan Tidak Ditemukan',
                'pesan' => 'Data pesanan yang ingin dibatalkan tidak ditemukan.',
                'icon'  => 'warning',
            ]);
        }

        return redirect()->route('admin.pesanan')->with('status', [
            'judul' => 'Pesanan Dibatalkan',
            'pesan' => "Pesanan {$hasil['no_pesanan']} dibatalkan dengan status bayar {$hasil['status_bayar']}.",
            'icon'  => 'success',
        ]);
    }
}
