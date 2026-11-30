<?php

namespace App\Http\Controllers;

use App\Models\MadminKelolaDesainer;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Kelola Akun Desainer Aktif / Nonaktif (S2-7-d).
 */
class CadminKelolaDesainer extends Controller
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
        $judul = 'Kelola Akun Desainer';
        $daftarAkunDb = collect();

        if ($this->tabelTersedia('kelola_desainer')) {
            $query = MadminKelolaDesainer::query();

            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('nama', 'like', '%' . $cari . '%')
                      ->orWhere('email', 'like', '%' . $cari . '%')
                      ->orWhere('tipe_desainer', 'like', '%' . $cari . '%');
                });
            }

            $daftarAkunDb = $query->orderBy('nama', 'asc')->get();
        }

        return view('admin.akun-desainer', compact('judul', 'daftarAkunDb'));
    }

    public function toggleStatus(Request $request, $id)
    {
        if ($this->tabelTersedia('kelola_desainer')) {
            $desainer = MadminKelolaDesainer::findOrFail($id);
            $akanNonaktif = $desainer->status_akun === 'Aktif';

            // Aturan S2-7.7d: Tolak penonaktifan bila masih memiliki pesanan aktif
            if ($akanNonaktif && $desainer->pesanan_aktif > 0) {
                return redirect()->route('admin.akun-desainer')->with('status', [
                    'judul' => 'Tidak Dapat Dinonaktifkan',
                    'pesan' => 'Desainer ' . $desainer->nama . ' masih memiliki ' . $desainer->pesanan_aktif . ' pesanan aktif.',
                    'icon'  => 'warning',
                ]);
            }

            $statusBaru = $akanNonaktif ? 'Nonaktif' : 'Aktif';
            $desainer->update([
                'status_akun'     => $statusBaru,
                'alasan_nonaktif' => $akanNonaktif ? $request->input('alasan') : null,
            ]);

            if ($desainer->id_user && $this->tabelTersedia('users')) {
                User::where('id', $desainer->id_user)->update([
                    'status_akun' => $statusBaru,
                ]);
            }

            return redirect()->route('admin.akun-desainer')->with('status', [
                'judul' => $akanNonaktif ? 'Akun Dinonaktifkan' : 'Akun Diaktifkan',
                'pesan' => 'Status akun desainer ' . $desainer->nama . ' berhasil diperbarui.',
                'icon'  => 'success',
            ]);
        }

        return redirect()->route('admin.akun-desainer');
    }
}
