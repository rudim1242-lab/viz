<?php

namespace App\Http\Controllers;

use App\Models\MadminKelolaDesainer;
use App\Models\MadminVerifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * Controller Modul #1: Registrasi & Autentikasi Multi-Role
 * - S5-3  : Registrasi Akun Klien (Manual & Simulasi Google) -> Aktif otomatis
 * - S5-4  : Pendaftaran Desainer Freelance + Unggah Sampel Portofolio -> Menunggu Verifikasi Admin
 * - S4-11 : Pengajuan Upgrade Klien menjadi Desainer Freelance
 * - Login Multi-Role (Klien, Desainer, Admin, Pemilik)
 */
class Cregistrasi extends Controller
{
    /**
     * Tampilkan form Registrasi Akun Klien (S5-3).
     */
    public function formKlien()
    {
        $judul = 'Registrasi Akun Klien — Viz3D';
        return view('auth.register-klien', compact('judul'));
    }

    /**
     * Simpan pendaftaran akun Klien baru (S5-3).
     */
    public function simpanKlien(Request $request)
    {
        $aturan = [
            'name'        => 'required|string|max:100',
            'username'    => 'required|string|max:50|alpha_dash',
            'no_whatsapp' => 'required|string|max:25',
            'email'       => 'required|email|max:120',
            'password'    => 'required|string|min:6|confirmed',
            'setuju'      => 'accepted',
        ];

        $tabelSiap = false;
        try {
            $tabelSiap = Schema::hasTable('users') && Schema::hasColumn('users', 'username');
        } catch (\Throwable $e) {
            $tabelSiap = false;
        }

        if ($tabelSiap) {
            $aturan['username'] .= '|unique:users,username';
            $aturan['email'] .= '|unique:users,email';
        }

        $request->validate($aturan, [
            'name.required'        => 'Nama lengkap wajib diisi.',
            'username.required'    => 'Username wajib diisi.',
            'username.alpha_dash'  => 'Username hanya boleh berisi huruf, angka, strip, atau garis bawah.',
            'username.unique'      => 'Username sudah digunakan, pilih username lain.',
            'no_whatsapp.required' => 'Nomor WhatsApp wajib diisi untuk notifikasi pesanan.',
            'email.required'       => 'Alamat email wajib diisi.',
            'email.email'          => 'Format alamat email tidak valid.',
            'email.unique'         => 'Email sudah terdaftar, silakan login.',
            'password.required'    => 'Kata sandi wajib diisi.',
            'password.min'         => 'Kata sandi minimal 6 karakter.',
            'password.confirmed'   => 'Konfirmasi kata sandi tidak cocok.',
            'setuju.accepted'      => 'Anda wajib menyetujui syarat & ketentuan layanan.',
        ]);

        if ($tabelSiap) {
            $sekarang = now();
            $idUserBaru = DB::table('users')->insertGetId([
                'name'                => $request->name,
                'username'            => strtolower($request->username),
                'email'               => strtolower($request->email),
                'no_whatsapp'         => $request->no_whatsapp,
                'level'               => 'klien',
                'status_ketersediaan' => 'Tersedia',
                'status_akun'         => 'Aktif',
                'password'            => Hash::make($request->password),
                'created_at'          => $sekarang,
                'updated_at'          => $sekarang,
            ]);

            Auth::loginUsingId((int) $idUserBaru);
        }

        return redirect()->route('publik.beranda', ['role' => 'klien'])->with('status', [
            'judul' => 'Registrasi Berhasil!',
            'pesan' => 'Selamat datang di Viz3D, ' . $request->name . '! Akun Klien Anda sudah aktif.',
            'icon'  => 'success',
        ]);
    }

    /**
     * Tampilkan form Pendaftaran Desainer Freelance (S5-4 & S4-11).
     */
    public function formDesainer()
    {
        $judul = 'Pendaftaran Desainer Freelance — Viz3D';
        return view('auth.register-desainer', compact('judul'));
    }

    /**
     * Simpan pengajuan pendaftaran Desainer Freelance beserta sampel portofolio (S5-4 & S4-11).
     */
    public function simpanDesainer(Request $request)
    {
        $aturan = [
            'name'                => 'required|string|max:100',
            'username'            => 'required|string|max:50|alpha_dash',
            'no_whatsapp'         => 'required|string|max:25',
            'email'               => 'required|email|max:120',
            'password'            => 'required|string|min:6|confirmed',
            'spesialisasi'        => 'required|array|min:1',
            'spesialisasi.*'      => 'in:Desain Grafis,3D Modelling',
            'pas_foto'            => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
            'sampel_portofolio'   => 'required|array|min:1|max:3',
            'sampel_portofolio.*' => 'file|max:25600',
            'setuju'              => 'accepted',
        ];

        $tabelSiap = false;
        try {
            $tabelSiap = Schema::hasTable('users') && Schema::hasColumn('users', 'username');
        } catch (\Throwable $e) {
            $tabelSiap = false;
        }

        if ($tabelSiap) {
            $aturan['username'] .= '|unique:users,username';
            $aturan['email'] .= '|unique:users,email';
        }

        $request->validate($aturan, [
            'name.required'              => 'Nama lengkap desainer wajib diisi.',
            'username.required'          => 'Username wajib diisi.',
            'username.unique'            => 'Username sudah digunakan.',
            'no_whatsapp.required'       => 'Nomor WhatsApp wajib diisi untuk pemberitahuan verifikasi.',
            'email.required'             => 'Alamat email wajib diisi.',
            'email.unique'               => 'Email sudah terdaftar.',
            'password.required'          => 'Kata sandi wajib diisi.',
            'password.min'               => 'Kata sandi minimal 6 karakter.',
            'password.confirmed'         => 'Konfirmasi kata sandi tidak cocok.',
            'spesialisasi.required'      => 'Pilih minimal satu bidang spesialisasi (Desain Grafis / 3D Modelling).',
            'pas_foto.mimes'             => 'Pas foto harus berformat JPG, PNG, atau WEBP.',
            'pas_foto.max'               => 'Ukuran pas foto maksimal 2 MB.',
            'sampel_portofolio.required' => 'Unggah minimal 1 sampel karya portofolio atau CV.',
            'sampel_portofolio.max'      => 'Maksimal 3 file sampel portofolio.',
            'setuju.accepted'            => 'Anda wajib menyetujui ketentuan mitra desainer Viz3D.',
        ]);

        // Simpan pas foto & berkas sampel portofolio ke public/uploads/berkas_desainer/
        $daftarFileSampel = [];
        $folderTujuan = public_path('uploads/berkas_desainer');
        if (!File::isDirectory($folderTujuan)) {
            File::makeDirectory($folderTujuan, 0755, true);
        }

        if ($request->hasFile('pas_foto')) {
            $foto = $request->file('pas_foto');
            $eksFoto = strtolower($foto->getClientOriginalExtension());
            $namaFoto = 'pasfoto_' . date('YmdHis') . '_' . uniqid() . '.' . $eksFoto;
            $foto->move($folderTujuan, $namaFoto);
            $daftarFileSampel[] = [
                'judul' => 'Pas Foto — ' . $request->name,
                'path'  => 'uploads/berkas_desainer/' . $namaFoto,
            ];
        }

        if ($request->hasFile('sampel_portofolio')) {
            foreach ($request->file('sampel_portofolio') as $idx => $file) {
                $ekstensi = strtolower($file->getClientOriginalExtension());
                $namaFile = 'porto_' . date('YmdHis') . '_' . ($idx + 1) . '_' . uniqid() . '.' . $ekstensi;
                $file->move($folderTujuan, $namaFile);
                $daftarFileSampel[] = [
                    'judul' => $file->getClientOriginalName(),
                    'path'  => 'uploads/berkas_desainer/' . $namaFile,
                ];
            }
        }

        $spesialisasiTeks = implode(', ', $request->spesialisasi);
        $jsonSampel = json_encode($daftarFileSampel);

        if ($tabelSiap) {
            $mverif = new MadminVerifikasi();
            $mverif->simpanPengajuanDesainer(
                [
                    'name'                => $request->name,
                    'username'            => strtolower($request->username),
                    'email'               => strtolower($request->email),
                    'no_whatsapp'         => $request->no_whatsapp,
                    'level'               => 'desainer',
                    'tipe_desainer'       => 'freelance',
                    'spesialisasi'        => $spesialisasiTeks,
                    'status_ketersediaan' => 'Tersedia',
                    'status_akun'         => MadminVerifikasi::STATUS_MENUNGGU,
                    'sampel_portofolio'   => $jsonSampel,
                    'password'            => Hash::make($request->password),
                ],
                [
                    'nama'              => $request->name,
                    'no_whatsapp'       => $request->no_whatsapp,
                    'email'             => strtolower($request->email),
                    'spesialisasi'      => $spesialisasiTeks,
                    'sampel_portofolio' => $jsonSampel,
                    'komisi_persen'     => 75,
                ]
            );
        }

        return redirect()->route('login')->with('status', [
            'judul' => 'Pengajuan Desainer Terkirim!',
            'pesan' => 'Pendaftaran Desainer Freelance Anda telah tersimpan dan berstatus "Menunggu Verifikasi Admin". Admin dapat langsung meninjaunya pada menu Verifikasi Desainer.',
            'icon'  => 'success',
        ]);
    }

    /**
     * Tampilkan halaman Login Multi-Role.
     */
    public function formLogin()
    {
        $judul = 'Masuk ke Akun — Viz3D';
        return view('auth.login', compact('judul'));
    }

    /**
     * Proses Login Multi-Role (Klien, Desainer, Admin, Pemilik).
     */
    public function prosesLogin(Request $request)
    {
        $request->validate([
            'identitas' => 'required|string',
            'password'  => 'required|string',
        ], [
            'identitas.required' => 'Email atau username wajib diisi.',
            'password.required'  => 'Kata sandi wajib diisi.',
        ]);

        $identitas = trim($request->identitas);
        $kolom = filter_var($identitas, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $tabelSiap = false;
        try {
            $tabelSiap = Schema::hasTable('users');
        } catch (\Throwable $e) {
            $tabelSiap = false;
        }

        if ($tabelSiap) {
            $user = DB::table('users')
                ->whereRaw('LOWER(' . $kolom . ') = ?', [strtolower($identitas)])
                ->first();

            if ($user && Hash::check($request->password, $user->password)) {
                $levelUser  = strtolower(trim((string) ($user->level ?? 'klien')));
                $statusAkun = trim((string) ($user->status_akun ?? 'Aktif'));

                // Blokir login desainer yang telah dinonaktifkan Admin (S2-7-d)
                if (
                    $levelUser === 'desainer'
                    && MadminKelolaDesainer::apakahDesainerNonaktif((int) $user->id, $user->email ?? null)
                ) {
                    return redirect()->route('login')
                        ->withInput($request->only('identitas'))
                        ->with('status', [
                            'judul' => 'Akun Desainer Dinonaktifkan',
                            'pesan' => 'Akun desainer Anda telah dinonaktifkan oleh Admin. Anda tidak dapat masuk ke sistem.',
                            'icon'  => 'error',
                        ]);
                }

                if ($statusAkun === 'Menunggu Verifikasi Admin') {
                    return redirect()->route('login')
                        ->withInput($request->only('identitas'))
                        ->with('status', [
                            'judul' => 'Menunggu Verifikasi Admin',
                            'pesan' => 'Akun Desainer Freelance Anda sedang ditinjau oleh Admin Viz3D.',
                            'icon'  => 'warning',
                        ]);
                }

                if (in_array(strtolower($statusAkun), ['nonaktif', 'ditolak'], true)) {
                    return redirect()->route('login')
                        ->withInput($request->only('identitas'))
                        ->with('status', [
                            'judul' => 'Akun Tidak Aktif',
                            'pesan' => 'Akun Anda berstatus ' . $statusAkun . '. Silakan hubungi Admin.',
                            'icon'  => 'error',
                        ]);
                }

                Auth::loginUsingId((int) $user->id, $request->boolean('ingat'));
                $request->session()->regenerate();

                if ($levelUser === 'admin') {
                    return redirect()->route('admin.layanan')->with('status', [
                        'judul' => 'Selamat Datang, ' . $user->name,
                        'pesan' => 'Anda masuk ke Panel Admin Viz3D.',
                        'icon'  => 'success',
                    ]);
                }

                if ($levelUser === 'desainer') {
                    return redirect()->route('desainer.portofolio')->with('status', [
                        'judul' => 'Selamat Datang, ' . $user->name,
                        'pesan' => 'Anda masuk ke Panel Desainer Viz3D.',
                        'icon'  => 'success',
                    ]);
                }

                return redirect()->route('publik.beranda', ['role' => 'klien'])->with('status', [
                    'judul' => 'Berhasil Masuk',
                    'pesan' => 'Selamat datang kembali, ' . $user->name . ' (' . ucfirst($levelUser) . ').',
                    'icon'  => 'success',
                ]);
            }

            return back()
                ->withErrors(['identitas' => 'Email/username atau kata sandi yang Anda masukkan tidak sesuai.'])
                ->withInput($request->only('identitas'));
        }

        // Fallback pratinjau jika database belum dimigrasi
        if (str_contains(strtolower($identitas), 'admin')) {
            return redirect()->route('admin.layanan');
        }
        if (strtolower($identitas) === 'desainer' || str_contains(strtolower($identitas), 'raka')) {
            return redirect()->route('desainer.portofolio');
        }

        return redirect()->route('publik.beranda', ['role' => 'klien'])->with('status', [
            'judul' => 'Mode Pratinjau Login',
            'pesan' => 'Masuk sebagai ' . $identitas,
            'icon'  => 'success',
        ]);
    }

    /**
     * Keluar dari sesi akun.
     */
    public function logout(Request $request)
    {
        try {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        } catch (\Throwable $e) {
            // Abaikan jika sesi belum menggunakan DB
        }

        return redirect()->route('publik.beranda')->with('status', [
            'judul' => 'Berhasil Keluar',
            'pesan' => 'Anda telah keluar dari sesi akun Viz3D.',
            'icon'  => 'info',
        ]);
    }
}
