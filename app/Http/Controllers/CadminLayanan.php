<?php

namespace App\Http\Controllers;

use App\Models\MadminLayanan;
use Illuminate\Http\Request;

/**
 * Controller Kelola Katalog Layanan (S2-2-a & S2-2-b).
 * Menggunakan MadminLayanan berbasis Query Builder (DB::table).
 */
class CadminLayanan extends Controller
{
    public function index(Request $request)
    {
        $judul = 'Kelola Katalog Layanan';
        $mlayanan = new MadminLayanan();

        $daftarLayananDb = $mlayanan->ambilSemua(
            $request->query('cari'),
            $request->query('kategori')
        );

        return view('admin.layanan', compact('judul', 'daftarLayananDb'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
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
            'harga.min'          => 'Harga layanan minimal Rp 1.000.',
            'estimasi.required'  => 'Estimasi waktu pengerjaan wajib diisi.',
        ]);

        $mlayanan = new MadminLayanan();
        $mlayanan->simpan($validated);

        return redirect()->route('admin.layanan')->with('status', [
            'judul' => 'Layanan Berhasil Disimpan',
            'pesan' => 'Data layanan "' . $validated['nama'] . '" berhasil disimpan ke database dan langsung tampil di halaman Buat Pesanan.',
            'icon'  => 'success',
        ]);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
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

        $mlayanan = new MadminLayanan();
        $mlayanan->ubah((int) $id, $validated);

        return redirect()->route('admin.layanan')->with('status', [
            'judul' => 'Perubahan Disimpan',
            'pesan' => 'Data layanan "' . $validated['nama'] . '" berhasil diperbarui di database.',
            'icon'  => 'success',
        ]);
    }

    public function destroy($id)
    {
        $mlayanan = new MadminLayanan();
        $mlayanan->hapus((int) $id);

        return redirect()->route('admin.layanan')->with('status', [
            'judul' => 'Layanan Dihapus',
            'pesan' => 'Data layanan berhasil dihapus dari katalog database.',
            'icon'  => 'success',
        ]);
    }
}
