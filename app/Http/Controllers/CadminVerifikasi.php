<?php

namespace App\Http\Controllers;

use App\Models\MadminVerifikasi;
use Illuminate\Http\Request;

/**
 * Controller Verifikasi Pendaftaran Desainer Freelance (S2-7-b).
 * Menggunakan MadminVerifikasi berbasis Query Builder (DB::table).
 */
class CadminVerifikasi extends Controller
{
    public function index(Request $request)
    {
        $judul = 'Verifikasi Pendaftaran Desainer Freelance';
        $mverif = new MadminVerifikasi();

        $daftarPendaftarDb = $mverif->ambilMenungguVerifikasi($request->query('cari'));

        return view('admin.verifikasi-desainer', compact('judul', 'daftarPendaftarDb'));
    }

    public function setujui(Request $request, $id)
    {
        $validated = $request->validate([
            'komisi' => 'required|integer|min:10|max:95',
        ], [
            'komisi.required' => 'Persentase bagi hasil / komisi desainer wajib diisi.',
            'komisi.min'      => 'Persentase komisi minimal 10%.',
            'komisi.max'      => 'Persentase komisi maksimal 95%.',
        ]);

        $mverif = new MadminVerifikasi();
        $pengajuan = $mverif->setujui((int) $id, (int) $validated['komisi']);

        $nama = $pengajuan->nama ?? 'Desainer';

        return redirect()->route('admin.verifikasi-desainer')->with('status', [
            'judul' => 'Akun Desainer Disetujui',
            'pesan' => $nama . ' kini berstatus Aktif sebagai Desainer Freelance (Komisi ' . $validated['komisi'] . '%) dan dapat langsung login.',
            'icon'  => 'success',
        ]);
    }

    public function tolak(Request $request, $id)
    {
        $mverif = new MadminVerifikasi();
        $pengajuan = $mverif->tolak((int) $id, $request->input('alasan'));

        $nama = $pengajuan->nama ?? 'Desainer';

        return redirect()->route('admin.verifikasi-desainer')->with('status', [
            'judul' => 'Pendaftaran Ditolak',
            'pesan' => 'Pengajuan Desainer Freelance "' . $nama . '" telah ditolak dan diperbarui di database.',
            'icon'  => 'info',
        ]);
    }
}
