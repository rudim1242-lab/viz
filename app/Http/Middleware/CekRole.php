<?php

namespace App\Http\Middleware;

use App\Models\MadminKelolaDesainer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware Pembatasan Hak Akses Multi-Role Viz3D (admin, desainer, klien, pemilik).
 */
class CekRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login')->with('status', [
                'judul' => 'Login Diperlukan',
                'pesan' => 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.',
                'icon'  => 'warning',
            ]);
        }

        $user = Auth::user();
        $levelUser = strtolower(trim((string) ($user->level ?? 'klien')));

        // Cek status live akun desainer (S2-7-d): jika dinonaktifkan Admin, paksa logout segera
        if ($levelUser === 'desainer') {
            $idUser = (int) ($user->id ?? 0);
            $email  = isset($user->email) ? (string) $user->email : null;

            if ($idUser > 0 && MadminKelolaDesainer::apakahDesainerNonaktif($idUser, $email)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('status', [
                    'judul' => 'Akun Desainer Dinonaktifkan',
                    'pesan' => 'Akun desainer Anda telah dinonaktifkan oleh Admin. Anda tidak dapat masuk ke sistem.',
                    'icon'  => 'error',
                ]);
            }

            $statusLive = $idUser > 0
                ? (MadminKelolaDesainer::ambilStatusAkunLive($idUser, $email) ?? (string) ($user->status_akun ?? 'Aktif'))
                : (string) ($user->status_akun ?? 'Aktif');

            if (strtolower(trim($statusLive)) !== 'aktif') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('status', [
                    'judul' => 'Akun Belum Aktif',
                    'pesan' => 'Status akun desainer Anda saat ini: ' . $statusLive . '.',
                    'icon'  => 'warning',
                ]);
            }
        }

        $rolesDiizinkan = array_map('strtolower', $roles);

        if (!empty($rolesDiizinkan) && !in_array($levelUser, $rolesDiizinkan, true)) {
            $tujuan = match ($levelUser) {
                'admin'    => route('admin.layanan'),
                'desainer' => route('desainer.portofolio'),
                default    => route('publik.beranda'),
            };

            return redirect($tujuan)->with('status', [
                'judul' => 'Akses Ditolak',
                'pesan' => 'Akun Anda (' . ucfirst($levelUser) . ') tidak memiliki izin untuk mengakses halaman tersebut.',
                'icon'  => 'warning',
            ]);
        }

        return $next($request);
    }
}
