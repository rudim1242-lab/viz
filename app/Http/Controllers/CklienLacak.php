<?php

namespace App\Http\Controllers;

use App\Models\MklienLacak;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Modul #9: Melacak Progres Pesanan (Klien)
 * - S4-3-a : Melihat Daftar & Ringkasan Status Pesanan Klien
 * - S4-3-b : Melihat Detail Progres (0-100%), Desainer, & Timeline Riwayat Status
 * - S4-3-c : Pencarian Cepat Progres Berdasarkan Nomor Pesanan
 */
class CklienLacak extends Controller
{
    /**
     * Ambil ID klien aktif (fallback 2 saat pratinjau tanpa login).
     */
    private function idKlienAktif()
    {
        return Auth::id() ?? 2;
    }

    /**
     * Pemetaan tahapan stepper visual (1 s/d 5) berdasarkan status_pesanan.
     */
    private function tahapStepper(string $status): int
    {
        return match ($status) {
            'Menunggu Pembayaran' => 1,
            'Antrean'             => 2,
            'Dikerjakan', 'Revisi', 'Terlambat' => 3,
            'Menunggu Review', 'Komplain'       => 4,
            'Selesai'             => 5,
            default               => 1,
        };
    }

    /**
     * S4-3-a: Halaman utama daftar & ringkasan pelacakan pesanan klien.
     */
    public function index(Request $request)
    {
        $judul = 'Lacak Progres Pesanan';
        $idKlien = $this->idKlienAktif();

        $daftarPesanan = collect();
        $ringkasan = [
            'semua'      => 0,
            'antrean'    => 0,
            'dikerjakan' => 0,
            'revisi'     => 0,
            'review'     => 0,
            'selesai'    => 0,
        ];

        if (Schema::hasTable('pesanan')) {
            $semuaPesanan = MklienLacak::where('id_klien', $idKlien)->get();

            $ringkasan['semua']      = $semuaPesanan->count();
            $ringkasan['antrean']    = $semuaPesanan->whereIn('status_pesanan', ['Menunggu Pembayaran', 'Antrean'])->count();
            $ringkasan['dikerjakan'] = $semuaPesanan->whereIn('status_pesanan', ['Dikerjakan', 'Terlambat'])->count();
            $ringkasan['revisi']     = $semuaPesanan->where('status_pesanan', 'Revisi')->count();
            $ringkasan['review']     = $semuaPesanan->where('status_pesanan', 'Menunggu Review')->count();
            $ringkasan['selesai']    = $semuaPesanan->where('status_pesanan', 'Selesai')->count();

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

            // Filter berdasarkan kartu status
            if ($request->filled('status') && $request->query('status') !== 'semua') {
                $statusFilter = $request->query('status');
                if ($statusFilter === 'antrean') {
                    $query->whereIn('pesanan.status_pesanan', ['Menunggu Pembayaran', 'Antrean']);
                } elseif ($statusFilter === 'dikerjakan') {
                    $query->whereIn('pesanan.status_pesanan', ['Dikerjakan', 'Terlambat']);
                } else {
                    $query->where('pesanan.status_pesanan', $statusFilter);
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

            $daftarPesanan = $query->orderBy('pesanan.created_at', 'desc')->get();
        }

        return view('klien.lacak.index', compact('judul', 'daftarPesanan', 'ringkasan'));
    }

    /**
     * S4-3-b: Halaman detail pelacakan progres, stepper tahapan, & log riwayat_status.
     */
    public function show($id)
    {
        $judul = 'Detail Pelacakan Pesanan';
        $idKlien = $this->idKlienAktif();

        $pesanan = DB::table('pesanan')
            ->leftJoin('layanan', 'pesanan.id_layanan', '=', 'layanan.id')
            ->leftJoin('users as desainer', 'pesanan.id_desainer', '=', 'desainer.id')
            ->leftJoin('pembayaran', 'pesanan.id', '=', 'pembayaran.id_pesanan')
            ->select(
                'pesanan.*',
                'layanan.nama_layanan',
                'layanan.kategori as kategori_layanan',
                'desainer.name as nama_desainer',
                'desainer.email as email_desainer',
                'pembayaran.metode_pembayaran',
                'pembayaran.jumlah_bayar',
                'pembayaran.status_pembayaran'
            )
            ->where('pesanan.id', $id)
            ->where('pesanan.id_klien', $idKlien)
            ->first();

        if (!$pesanan) {
            return redirect()->route('klien.lacak')->with('status', [
                'judul' => 'Tidak Ditemukan',
                'pesan' => 'Data pesanan tidak ditemukan.',
                'icon'  => 'error',
            ]);
        }

        $tahapAktif = $this->tahapStepper($pesanan->status_pesanan ?? 'Antrean');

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

        return view('klien.lacak.detail', compact(
            'judul',
            'pesanan',
            'riwayatStatus',
            'tahapAktif',
            'isTerlambat'
        ));
    }

    /**
     * S4-3-c: Pelacakan cepat menggunakan input Nomor Pesanan (misal: ORD-202611-0001).
     */
    public function cariNomor(Request $request)
    {
        $request->validate([
            'no_pesanan' => 'required|string|max:50',
        ], [
            'no_pesanan.required' => 'Masukkan nomor pesanan terlebih dahulu.',
        ]);

        if (!Schema::hasTable('pesanan')) {
            return back()->with('status', [
                'judul' => 'Tabel Belum Siap',
                'pesan' => 'Data pesanan belum tersedia di database.',
                'icon'  => 'warning',
            ]);
        }

        $pesanan = MklienLacak::where('id_klien', $this->idKlienAktif())
            ->where('no_pesanan', trim($request->no_pesanan))
            ->first();

        if (!$pesanan) {
            return back()
                ->withInput()
                ->with('status', [
                    'judul' => 'Nomor Tidak Ditemukan',
                    'pesan' => 'Nomor pesanan "' . $request->no_pesanan . '" tidak terdaftar pada akun Anda.',
                    'icon'  => 'error',
                ]);
        }

        return redirect()->route('klien.lacak.detail', $pesanan->id);
    }
}
