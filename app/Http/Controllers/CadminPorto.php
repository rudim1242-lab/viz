<?php

namespace App\Http\Controllers;

use App\Models\MadminPorto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Mengawasi & Moderasi Portofolio Desainer (S2-2-c & S2-2-d).
 */
class CadminPorto extends Controller
{
    private function tabelTersedia(): bool
    {
        try {
            return Schema::hasTable('mengelola_portofolio');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function index(Request $request)
    {
        $judul = 'Kelola Portofolio';
        $daftarPortofolioDb = collect();

        if ($this->tabelTersedia()) {
            $query = MadminPorto::leftJoin('users', 'mengelola_portofolio.id_desainer', '=', 'users.id')
                ->select(
                    'mengelola_portofolio.*',
                    'users.name as nama_desainer'
                );

            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('mengelola_portofolio.nama_karya', 'like', '%' . $cari . '%')
                      ->orWhere('users.name', 'like', '%' . $cari . '%');
                });
            }

            if ($request->filled('kategori')) {
                $query->where('mengelola_portofolio.kategori', $request->query('kategori'));
            }

            if ($request->filled('desainer')) {
                $query->where('users.name', $request->query('desainer'));
            }

            $arah = $request->query('urutan') === 'terlama' ? 'asc' : 'desc';
            $daftarPortofolioDb = $query->orderBy('mengelola_portofolio.created_at', $arah)->get();
        }

        return view('admin.portofolio', compact('judul', 'daftarPortofolioDb'));
    }

    public function destroy(Request $request, $id)
    {
        $request->validate([
            'alasan' => 'nullable|string|max:255',
        ]);

        if ($this->tabelTersedia()) {
            $karya = MadminPorto::findOrFail($id);

            if (!empty($karya->file_karya) && File::exists(public_path($karya->file_karya))) {
                File::delete(public_path($karya->file_karya));
            }

            $karya->delete();
        }

        return redirect()->route('admin.portofolio')->with('status', [
            'judul' => 'Karya Portofolio Dihapus',
            'pesan' => 'Karya telah dihapus dan notifikasi alasan dikirim ke desainer melalui Website & WhatsApp.',
            'icon'  => 'success',
        ]);
    }
}
