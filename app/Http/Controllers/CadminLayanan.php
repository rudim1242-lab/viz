<?php

namespace App\Http\Controllers;

use App\Models\MadminLayanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Kelola Katalog Layanan (S2-2-a & S2-2-b).
 */
class CadminLayanan extends Controller
{
    private function tabelTersedia(): bool
    {
        try {
            return Schema::hasTable('katalog_layanan');
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function kodeLayanan(): string
    {
        $terakhir = MadminLayanan::orderBy('id_layanan', 'desc')->first();

        if (!$terakhir || empty($terakhir->id_layanan)) {
            return 'LYN-0001';
        }

        $nomorTerakhir = (int) substr($terakhir->id_layanan, 4);
        return 'LYN-' . str_pad($nomorTerakhir + 1, 4, '0', STR_PAD_LEFT);
    }

    public function index(Request $request)
    {
        $judul = 'Kelola Katalog Layanan';
        $daftarLayananDb = collect();

        if ($this->tabelTersedia()) {
            $query = MadminLayanan::query();

            if ($request->filled('cari')) {
                $cari = $request->query('cari');
                $query->where(function ($q) use ($cari) {
                    $q->where('nama_layanan', 'like', '%' . $cari . '%')
                      ->orWhere('deskripsi', 'like', '%' . $cari . '%');
                });
            }

            if ($request->filled('kategori')) {
                $query->where('kategori', $request->query('kategori'));
            }

            $daftarLayananDb = $query->orderBy('created_at', 'desc')->get();
        }

        return view('admin.layanan', compact('judul', 'daftarLayananDb'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'kategori'  => 'required|in:Desain Grafis,3D Modelling',
            'nama'      => 'required|string|max:120',
            'deskripsi' => 'required|string|max:500',
            'harga'     => 'required|numeric|min:1000',
            'estimasi'  => 'required|integer|min:1|max:60',
        ], [
            'kategori.required'  => 'Kategori layanan wajib dipilih.',
            'nama.required'      => 'Nama layanan wajib diisi.',
            'deskripsi.required' => 'Deskripsi layanan wajib diisi.',
            'harga.required'     => 'Harga layanan wajib diisi.',
            'estimasi.required'  => 'Estimasi waktu pengerjaan wajib diisi.',
        ]);

        if ($this->tabelTersedia()) {
            MadminLayanan::create([
                'id_layanan'    => $this->kodeLayanan(),
                'kategori'      => $request->kategori,
                'nama_layanan'  => $request->nama,
                'deskripsi'     => $request->deskripsi,
                'harga'         => $request->harga,
                'estimasi_hari' => $request->estimasi,
                'status_aktif'  => true,
            ]);
        }

        return redirect()->route('admin.layanan')->with('status', [
            'judul' => 'Layanan Berhasil Disimpan',
            'pesan' => 'Data layanan "' . $request->nama . '" berhasil ditambahkan ke katalog.',
            'icon'  => 'success',
        ]);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'kategori'  => 'required|in:Desain Grafis,3D Modelling',
            'nama'      => 'required|string|max:120',
            'deskripsi' => 'required|string|max:500',
            'harga'     => 'required|numeric|min:1000',
            'estimasi'  => 'required|integer|min:1|max:60',
        ]);

        if ($this->tabelTersedia()) {
            $layanan = MadminLayanan::findOrFail($id);
            $layanan->update([
                'kategori'      => $request->kategori,
                'nama_layanan'  => $request->nama,
                'deskripsi'     => $request->deskripsi,
                'harga'         => $request->harga,
                'estimasi_hari' => $request->estimasi,
            ]);
        }

        return redirect()->route('admin.layanan')->with('status', [
            'judul' => 'Perubahan Disimpan',
            'pesan' => 'Data layanan "' . $request->nama . '" berhasil diperbarui.',
            'icon'  => 'success',
        ]);
    }

    public function destroy($id)
    {
        if ($this->tabelTersedia()) {
            MadminLayanan::where('id', $id)->delete();
        }

        return redirect()->route('admin.layanan')->with('status', [
            'judul' => 'Layanan Dihapus',
            'pesan' => 'Data layanan berhasil dihapus dari katalog.',
            'icon'  => 'success',
        ]);
    }
}
