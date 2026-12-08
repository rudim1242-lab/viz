<?php

namespace App\Http\Controllers;

use App\Models\MadminKelolaDesainer;
use Illuminate\Http\Request;

/**
 * Controller Kelola Akun Desainer Aktif / Nonaktif (S2-7-d).
 */
class CadminKelolaDesainer extends Controller
{
    public function index(Request $request)
    {
        $judul  = 'Kelola Akun Desainer';
        $mAkun  = new MadminKelolaDesainer();
        $cari   = $request->filled('cari') ? (string) $request->query('cari') : null;
        $daftarAkunDb = $mAkun->ambilSemua($cari);

        return view('admin.akun-desainer', compact('judul', 'daftarAkunDb'));
    }

    public function toggleStatus(Request $request, $id)
    {
        $request->validate([
            'alasan' => 'nullable|string|max:255',
        ], [
            'alasan.max' => 'Alasan penonaktifan maksimal 255 karakter.',
        ]);

        $mAkun = new MadminKelolaDesainer();

        if (!$mAkun->tabelTersedia('kelola_desainer')) {
            return redirect()->route('admin.akun-desainer');
        }

        $desainer = $mAkun->cariById((int) $id);
        if (!$desainer) {
            return redirect()->route('admin.akun-desainer')->with('status', [
                'judul' => 'Data Tidak Ditemukan',
                'pesan' => 'Akun desainer yang dipilih tidak ditemukan.',
                'icon'  => 'error',
            ]);
        }

        $akanNonaktif = strtolower(trim((string) ($desainer->status_akun ?? 'Aktif'))) === 'aktif';

        // Aturan S2-7.7d: Tolak penonaktifan bila masih memiliki pesanan aktif
        $pesananAktif = $mAkun->hitungPesananAktif($desainer);
        if ($akanNonaktif && $pesananAktif > 0) {
            return redirect()->route('admin.akun-desainer')->with('status', [
                'judul' => 'Tidak Dapat Dinonaktifkan',
                'pesan' => 'Desainer ' . $desainer->nama . ' masih memiliki ' . $pesananAktif . ' pesanan aktif.',
                'icon'  => 'warning',
            ]);
        }

        $mAkun->ubahStatusAkun(
            (int) $desainer->id,
            $akanNonaktif,
            $request->input('alasan')
        );

        return redirect()->route('admin.akun-desainer')->with('status', [
            'judul' => $akanNonaktif ? 'Akun Dinonaktifkan' : 'Akun Diaktifkan',
            'pesan' => 'Status akun desainer ' . $desainer->nama . ' berhasil diperbarui.',
            'icon'  => 'success',
        ]);
    }
}
