<?php

namespace App\Http\Middleware;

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
        $levelUser = strtolower((string) ($user->level ?? 'klien'));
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

        // Pastikan akun desainer berstatus Aktif sebelum masuk Panel Desainer
        if ($levelUser === 'desainer' && strtolower((string) ($user->status_akun ?? 'Aktif')) !== 'aktif') {
            return redirect()->route('publik.beranda')->with('status', [
                'judul' => 'Akun Belum Aktif',
                'pesan' => 'Status akun desainer Anda saat ini: ' . ($user->status_akun ?? 'Menunggu Verifikasi Admin') . '.',
                'icon'  => 'warning',
            ]);
        }

        return $next($request);
    }
}
