<?php

namespace App\Http\Controllers;

use App\Models\MadminPorto;
use Illuminate\Http\Request;

/**
 * Controller Mengawasi & Moderasi Portofolio Desainer (S2-2-c & S2-2-d).
 * Menggunakan MadminPorto berbasis Query Builder (DB::table).
 */
class CadminPorto extends Controller
{
    public function index(Request $request)
    {
        $judul = 'Kelola Portofolio';
        $mporto = new MadminPorto();

        $daftarPortofolioDb = $mporto->ambilSemua(
            $request->query('cari'),
            $request->query('kategori'),
            $request->query('desainer'),
            (string) $request->query('urutan', 'terbaru')
        );

        return view('admin.portofolio', compact('judul', 'daftarPortofolioDb'));
    }

    public function destroy(Request $request, $id)
    {
        $request->validate([
            'alasan' => 'nullable|string|max:255',
        ]);

        $mporto = new MadminPorto();
        $mporto->hapus((int) $id);

        return redirect()->route('admin.portofolio')->with('status', [
            'judul' => 'Karya Portofolio Dihapus',
            'pesan' => 'Karya telah dihapus dari database dan notifikasi alasan dikirim ke desainer melalui Website & WhatsApp.',
            'icon'  => 'success',
        ]);
    }
}
