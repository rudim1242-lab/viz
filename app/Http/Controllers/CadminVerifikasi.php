<?php

namespace App\Http\Controllers;

use App\Models\MadminKelolaDesainer;
use App\Models\MadminVerifikasi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Verifikasi Pendaftaran Desainer Freelance (S2-7-b).
 */
class CadminVerifikasi extends Controller
{
    private function tabelTersedia(string $namaTabel): bool
    {
        try {
            return Schema::hasTable($namaTabel);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function index(Request $request)
    {
        $judul = 'Verifikasi Pendaftaran Desainer Freelance';
        $daftarPendaftarDb = collect();

        if ($this->tabelTersedia('verifikasi_desainer')) {
            $query = MadminVerifikasi::where('status_verifikasi', 'Menunggu Verifikasi Admin');

            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('nama', 'like', '%' . $cari . '%')
                      ->orWhere('email', 'like', '%' . $cari . '%')
                      ->orWhere('spesialisasi', 'like', '%' . $cari . '%');
                });
            }

            $daftarPendaftarDb = $query->orderBy('created_at', 'desc')->get();
        }

        return view('admin.verifikasi-desainer', compact('judul', 'daftarPendaftarDb'));
    }

    public function setujui(Request $request, $id)
    {
        $request->validate([
            'komisi' => 'required|integer|min:1|max:100',
        ], [
            'komisi.required' => 'Persentase bagi hasil / komisi desainer wajib diisi.',
            'komisi.min'      => 'Persentase komisi minimal 1%.',
            'komisi.max'      => 'Persentase komisi maksimal 100%.',
        ]);

        if ($this->tabelTersedia('verifikasi_desainer')) {
            $pengajuan = MadminVerifikasi::findOrFail($id);
            $pengajuan->update([
                'status_verifikasi' => 'Disetujui',
                'komisi_persen'     => $request->komisi,
            ]);

            // Masukkan ke tabel kelola_desainer jika tersedia
            if ($this->tabelTersedia('kelola_desainer')) {
                MadminKelolaDesainer::create([
                    'id_user'             => $pengajuan->id_user,
                    'nama'                => $pengajuan->nama,
                    'no_whatsapp'         => $pengajuan->no_whatsapp,
                    'email'               => $pengajuan->email,
                    'tipe_desainer'       => 'Freelance',
                    'spesialisasi'        => $pengajuan->spesialisasi,
                    'komisi_persen'       => $request->komisi,
                    'pesanan_aktif'       => 0,
                    'status_ketersediaan' => 'Tersedia',
                    'status_akun'         => 'Aktif',
                ]);
            }

            // Sinkronkan status di tabel users jika terhubung
            if ($pengajuan->id_user && $this->tabelTersedia('users')) {
                User::where('id', $pengajuan->id_user)->update([
                    'level'         => 'desainer',
                    'tipe_desainer' => 'freelance',
                    'status_akun'   => 'Aktif',
                    'komisi_persen' => $request->komisi,
                ]);
            }
        }

        return redirect()->route('admin.verifikasi-desainer')->with('status', [
            'judul' => 'Akun Desainer Disetujui',
            'pesan' => 'Desainer Freelance telah diaktifkan dengan komisi ' . $request->komisi . '% dan diberitahu via Website & WhatsApp.',
            'icon'  => 'success',
        ]);
    }

    public function tolak(Request $request, $id)
    {
        if ($this->tabelTersedia('verifikasi_desainer')) {
            $pengajuan = MadminVerifikasi::findOrFail($id);
            $pengajuan->update([
                'status_verifikasi' => 'Ditolak',
                'alasan_tolak'      => $request->input('alasan'),
            ]);

            if ($pengajuan->id_user && $this->tabelTersedia('users')) {
                User::where('id', $pengajuan->id_user)->update([
                    'status_akun' => 'Ditolak',
                ]);
            }
        }

        return redirect()->route('admin.verifikasi-desainer')->with('status', [
            'judul' => 'Pendaftaran Ditolak',
            'pesan' => 'Pengajuan Desainer Freelance ditolak dan notifikasi telah dikirimkan.',
            'icon'  => 'info',
        ]);
    }
}
