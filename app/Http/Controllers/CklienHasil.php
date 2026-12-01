<?php

namespace App\Http\Controllers;

use App\Models\MklienHasil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

/**
 * Controller Modul #7 — Meninjau Hasil & Mengajukan Revisi (Role Klien)
 * - S4-3-d : Meninjau Hasil Desain, Menyetujui Hasil Akhir, & Mengunduh File Hasil
 * - S4-7-a : Mengajukan Revisi (Cek Kuota + Upload Lampiran ke public/uploads/revisi/)
 * - S4-9-a : Isi Ulang Kuota Revisi Tambahan
 */
class CklienHasil extends Controller
{
    private function idKlienLogin(): int
    {
        return (int) Auth::id();
    }

    /**
     * Daftar paket isi ulang kuota revisi (S4-9-a).
     */
    private function paketKuotaRevisi(): array
    {
        return [
            'Kuota Biasa' => [
                'kode'   => 'Kuota Biasa',
                'tambah' => 2,
                'harga'  => 35000,
                'ket'    => 'Tambah +2 kali kuota revisi untuk pesanan ini',
            ],
            'Kuota Extra' => [
                'kode'   => 'Kuota Extra',
                'tambah' => 5,
                'harga'  => 75000,
                'ket'    => 'Tambah +5 kali kuota revisi (lebih hemat untuk revisi detail)',
            ],
        ];
    }

    /**
     * S4-3-d: Halaman daftar & peninjauan hasil desain milik klien yang sedang login.
     */
    public function index(Request $request, ?int $id = null)
    {
        $judul = 'Tinjau Hasil Awal — Viz3D Studio';
        $idKlien = $this->idKlienLogin();
        $mklien = new MklienHasil();

        $daftarPesananKlien = $mklien->ambilDaftarPesananKlien($idKlien);
        $paketKuota = array_values($this->paketKuotaRevisi());
        $pesananTinjau = null;

        $idDipilih = $id ?? ($request->filled('pesanan') ? (int) $request->query('pesanan') : null);

        if ($idDipilih !== null) {
            $pesananTinjau = $mklien->ambilDetailPesananKlien($idKlien, $idDipilih);
            if (!$pesananTinjau && !empty($daftarPesananKlien)) {
                return redirect()->route('klien.pesanan.tinjau')->with('status', [
                    'judul' => 'Akses Ditolak / Tidak Ditemukan',
                    'pesan' => 'Pesanan tidak ditemukan atau bukan milik akun Anda.',
                    'icon'  => 'warning',
                ]);
            }
        } elseif (!empty($daftarPesananKlien)) {
            // Prioritaskan pesanan terbaru yang sudah memiliki unggahan hasil desainer
            $prioritas = collect($daftarPesananKlien)->first(fn ($p) => $p['ada_hasil_awal'] || $p['ada_hasil_final'])
                ?? $daftarPesananKlien[0];
            $pesananTinjau = $mklien->ambilDetailPesananKlien($idKlien, (int) $prioritas['id']);
        }

        return view('klien.tinjau-hasil', compact('judul', 'daftarPesananKlien', 'pesananTinjau', 'paketKuota'));
    }

    /**
     * S4-3-d: Klien menyetujui hasil pekerjaan -> status berubah Selesai + waktu_selesai.
     */
    public function setujui($id)
    {
        $idKlien = $this->idKlienLogin();
        $mklien = new MklienHasil();
        $noPesanan = $mklien->setujuiHasil($idKlien, (int) $id);

        if (!$noPesanan) {
            return redirect()->route('klien.pesanan.tinjau')->with('status', [
                'judul' => 'Akses Ditolak',
                'pesan' => 'Pesanan tidak ditemukan atau bukan milik Anda.',
                'icon'  => 'warning',
            ]);
        }

        return redirect()->route('klien.pesanan.tinjau', (int) $id)
            ->with('banner_aksi', 'setujui')
            ->with('status', [
                'judul' => 'Hasil Disetujui',
                'pesan' => "Pesanan {$noPesanan} telah disetujui dan berstatus Selesai. Anda kini dapat mengunduh file hasil desain.",
                'icon'  => 'success',
            ]);
    }

    /**
     * S4-7-a: Klien mengajukan revisi (validasi di Controller, cek kuota, upload ke public/uploads/revisi/).
     */
    public function ajukanRevisi(Request $request, $id)
    {
        $validated = $request->validate([
            'catatan_perbaikan' => 'required|string|max:1000',
            'lampiran_revisi'   => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ], [
            'catatan_perbaikan.required' => 'Catatan perbaikan wajib diisi agar desainer memahami revisi yang diminta.',
            'catatan_perbaikan.max'      => 'Catatan perbaikan maksimal 1000 karakter.',
            'lampiran_revisi.mimes'      => 'Lampiran revisi hanya boleh berformat JPG, PNG, atau PDF.',
            'lampiran_revisi.max'        => 'Ukuran lampiran revisi maksimal 10 MB.',
        ]);

        $idKlien = $this->idKlienLogin();
        $mklien = new MklienHasil();
        $pesanan = $mklien->cariMilikKlien($idKlien, (int) $id);

        if (!$pesanan) {
            return redirect()->route('klien.pesanan.tinjau')->with('status', [
                'judul' => 'Akses Ditolak',
                'pesan' => 'Pesanan tidak ditemukan atau bukan milik Anda.',
                'icon'  => 'warning',
            ]);
        }

        if ($pesanan->status_pengerjaan === 'Selesai') {
            return redirect()->route('klien.pesanan.tinjau', (int) $id)->with('status', [
                'judul' => 'Pesanan Sudah Selesai',
                'pesan' => 'Pesanan yang telah disetujui/selesai tidak dapat diajukan revisi kembali.',
                'icon'  => 'warning',
            ]);
        }

        $kuotaTotal = (int) ($pesanan->kuota_revisi ?? 0);
        $terpakai = (int) ($pesanan->revisi_terpakai ?? 0);
        if (($kuotaTotal - $terpakai) <= 0) {
            return redirect()->route('klien.pesanan.tinjau', (int) $id)
                ->with('buka_modal_kuota', true)
                ->with('status', [
                    'judul' => 'Kuota Revisi Habis',
                    'pesan' => 'Sisa kuota revisi Anda 0. Silakan isi ulang kuota revisi terlebih dahulu.',
                    'icon'  => 'warning',
                ]);
        }

        $pathLampiran = null;
        if ($request->hasFile('lampiran_revisi')) {
            $file = $request->file('lampiran_revisi');
            $ext = strtolower($file->getClientOriginalExtension());
            $namaFile = 'rev_' . $pesanan->no_pesanan . '_' . date('YmdHis') . '_' . uniqid() . '.' . $ext;
            $folderTujuan = public_path('uploads/revisi');

            if (!File::isDirectory($folderTujuan)) {
                File::makeDirectory($folderTujuan, 0755, true);
            }

            $file->move($folderTujuan, $namaFile);
            $pathLampiran = 'uploads/revisi/' . $namaFile;
        }

        $hasil = $mklien->ajukanRevisi($idKlien, (int) $id, $validated['catatan_perbaikan'], $pathLampiran);

        if (!$hasil || !empty($hasil['kuota_habis'])) {
            return redirect()->route('klien.pesanan.tinjau', (int) $id)
                ->with('buka_modal_kuota', true)
                ->with('status', [
                    'judul' => 'Kuota Revisi Habis',
                    'pesan' => 'Sisa kuota revisi Anda tidak mencukupi. Silakan isi ulang kuota terlebih dahulu.',
                    'icon'  => 'warning',
                ]);
        }

        return redirect()->route('klien.pesanan.tinjau', (int) $id)
            ->with('banner_aksi', 'revisi')
            ->with('status', [
                'judul' => 'Revisi Dikirim',
                'pesan' => "Permintaan revisi untuk {$hasil['no_pesanan']} telah dikirim ke Desainer. Sisa kuota revisi: {$hasil['sisa_kuota']}.",
                'icon'  => 'success',
            ]);
    }

    /**
     * S4-9-a: Isi ulang kuota revisi tambahan.
     */
    public function isiUlangKuota(Request $request, $id)
    {
        $validated = $request->validate([
            'paket_kuota'  => 'required|in:Kuota Biasa,Kuota Extra',
            'metode_bayar' => 'required|string|max:80',
        ], [
            'paket_kuota.required'  => 'Silakan pilih paket isi ulang kuota revisi.',
            'paket_kuota.in'        => 'Pilihan paket kuota tidak valid.',
            'metode_bayar.required' => 'Metode pembayaran wajib dipilih.',
        ]);

        $paket = $this->paketKuotaRevisi()[$validated['paket_kuota']];
        $idKlien = $this->idKlienLogin();
        $mklien = new MklienHasil();

        $hasil = $mklien->tambahKuotaRevisi(
            $idKlien,
            (int) $id,
            $paket['kode'],
            $paket['tambah'],
            $paket['harga'],
            $validated['metode_bayar']
        );

        if (!$hasil) {
            return redirect()->route('klien.pesanan.tinjau')->with('status', [
                'judul' => 'Akses Ditolak',
                'pesan' => 'Pesanan tidak ditemukan atau bukan milik Anda.',
                'icon'  => 'warning',
            ]);
        }

        return redirect()->route('klien.pesanan.tinjau', (int) $id)
            ->with('banner_aksi', 'kuota')
            ->with('banner_tambah_kuota', $hasil['tambah'])
            ->with('status', [
                'judul' => 'Pembayaran Berhasil',
                'pesan' => "Kuota revisi {$hasil['no_pesanan']} bertambah +{$hasil['tambah']}. Sisa kuota saat ini: {$hasil['sisa_kuota']}.",
                'icon'  => 'success',
            ]);
    }

    /**
     * S4-3-d: Unduh file hasil desain final / awal secara aman (verifikasi kepemilikan klien).
     */
    public function downloadHasil($id)
    {
        $idKlien = $this->idKlienLogin();
        $mklien = new MklienHasil();
        $pathRelatif = $mklien->ambilPathFileUnduh($idKlien, (int) $id);

        if (!$pathRelatif || !File::exists(public_path($pathRelatif))) {
            return back()->with('status', [
                'judul' => 'File Belum Tersedia',
                'pesan' => 'File hasil desain belum diunggah oleh desainer atau tidak ditemukan di server.',
                'icon'  => 'warning',
            ]);
        }

        return response()->download(public_path($pathRelatif));
    }
}
