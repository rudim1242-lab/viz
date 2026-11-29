@php
    // Simulasi Role Navbar: Pengunjung (S5) atau Klien (S4) — bisa diganti interaktif di browser
    $modeKlien = request()->query('role') === 'klien';
    $namaKlien = 'Klien1';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $judul ?? 'Viz3D — Jasa Desain Grafis & 3D Modelling Imersif' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/klien&pengguna.css') }}">
    <script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/3.5.0/model-viewer.min.js"></script>
</head>
<body class="bg-gradasi @yield('body_class')">

    {{-- ===== Navbar Pengunjung (S5) & Klien (S4) sesuai docs/navbar.md ===== --}}
    <nav class="navbar navbar-expand-lg viz-navbar" aria-label="Navigasi Utama Viz3D">
        <div class="container-fluid px-0">
            <a class="navbar-brand logo-box" href="{{ route('publik.beranda') }}">
                <img src="{{ asset('assets/images/Logo.png') }}" alt="Viz3D">
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtamaViz3D"
                    aria-controls="menuUtamaViz3D" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="menuUtamaViz3D">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-lg-3 align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('publik.beranda') }}#beranda">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('publik.beranda') }}#layanan">Layanan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('publik.beranda') }}#portofolio">Portofolio</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="ddPesananNav" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">
                            Pesanan
                        </a>
                        <ul class="dropdown-menu viz-nav-dd" aria-labelledby="ddPesananNav">
                            <li>
                                <a class="dropdown-item tautan-modul-lain" href="#buat-pesanan" data-fitur="Buat Pesanan (Wizard 5 Langkah)">
                                    <i class="fa-solid fa-cart-plus"></i>
                                    <span>Buat Pesanan</span>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item tautan-modul-lain" href="#lacak-pesanan" data-fitur="Lacak Progres Pesanan">
                                    <i class="fa-solid fa-magnifying-glass-location"></i>
                                    <span>Lacak Pesanan</span>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Request::routeIs('publik.assistant') ? 'oranye fw-bold' : '' }}"
                           href="{{ route('publik.assistant') }}">Assistant</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('publik.beranda') }}#team">About</a>
                    </li>
                </ul>

                {{-- Kanan Navbar: Ikon Keranjang, Lonceng Notifikasi, & Auth/Profil --}}
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="nav-ikon-btn tautan-modul-lain" data-fitur="Buat Pesanan Baru" title="Pesanan">
                        <i class="fa-solid fa-cart-shopping"></i>
                    </button>

                    <button type="button" class="nav-ikon-btn" id="btnNotifPublik" title="Notifikasi">
                        <i class="fa-regular fa-bell"></i>
                        <span class="titik-notif"></span>
                    </button>

                    {{-- Mode S5: Pengunjung (Login + Dropdown Daftar) --}}
                    <div id="navModePengunjung" class="d-flex align-items-center gap-2" @if($modeKlien) hidden @endif>
                        <button type="button" class="btn-nav-login" id="btnSimulasiLogin" title="Klik untuk simulasi tampilan Klien Login">
                            Login
                        </button>

                        <div class="dropdown">
                            <button class="btn-nav-daftar dropdown-toggle" type="button" id="ddDaftarNav"
                                    data-bs-toggle="dropdown" aria-expanded="false">
                                Daftar
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end viz-nav-dd" aria-labelledby="ddDaftarNav">
                                <li>
                                    <a class="dropdown-item tautan-modul-lain" href="#daftar-klien" data-fitur="Registrasi Akun Klien">
                                        <i class="fa-solid fa-user-plus"></i>
                                        <span>Daftar Klien</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item tautan-modul-lain" href="#daftar-desainer" data-fitur="Pendaftaran Desainer Freelance">
                                        <i class="fa-solid fa-pen-ruler"></i>
                                        <span>Daftar Desainer</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    {{-- Mode S4: Klien Sudah Login (Dropdown Klien1 sesuai navbar-klien.png) --}}
                    <div id="navModeKlien" class="dropdown" @if(!$modeKlien) hidden @endif>
                        <button class="btn-klien-pill dropdown-toggle" type="button" id="ddProfilKlien"
                                data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="av">K</span>
                            <span>{{ $namaKlien }}</span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end menu-akun" aria-labelledby="ddProfilKlien">
                            <li class="menu-akun-kepala">
                                <span class="menu-akun-avatar">K</span>
                                <div>
                                    <strong>{{ $namaKlien }}</strong>
                                    <small>Klien Viz3D</small>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item tautan-modul-lain" href="#profil" data-fitur="Profil Saya">
                                    <i class="fa-regular fa-user"></i>
                                    <span>Profil Saya</span>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item tautan-modul-lain" href="#jadi-desainer" data-fitur="Daftar Jadi Desainer Freelance">
                                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                                    <span>Jadi Desainer</span>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item tautan-modul-lain" href="#pesanan-saya" data-fitur="Pesanan Saya">
                                    <i class="fa-solid fa-box-open"></i>
                                    <span>Pesanan Saya</span>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item tautan-modul-lain" href="#komplain-saya" data-fitur="Komplain Saya">
                                    <i class="fa-solid fa-circle-exclamation"></i>
                                    <span>Komplain Saya</span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <button type="button" class="dropdown-item" id="btnSimulasiLogout">
                                    <i class="fa-solid fa-right-from-bracket"></i>
                                    <span>Keluar</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    @yield('konten')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Toggle simulasi navbar Pengunjung (S5) <-> Klien (S4)
            var navPengunjung = document.getElementById('navModePengunjung');
            var navKlien = document.getElementById('navModeKlien');
            var btnLogin = document.getElementById('btnSimulasiLogin');
            var btnLogout = document.getElementById('btnSimulasiLogout');

            if (btnLogin) {
                btnLogin.addEventListener('click', function () {
                    navPengunjung.hidden = true;
                    navKlien.hidden = false;
                    Swal.fire({
                        toast: true, position: 'top-end', timer: 2400, showConfirmButton: false,
                        icon: 'success', title: 'Mode Klien (Klien1) diaktifkan.',
                        background: '#9FED72', color: '#143601', iconColor: '#143601'
                    });
                });
            }

            if (btnLogout) {
                btnLogout.addEventListener('click', function () {
                    navKlien.hidden = true;
                    navPengunjung.hidden = false;
                    Swal.fire({
                        toast: true, position: 'top-end', timer: 2400, showConfirmButton: false,
                        icon: 'info', title: 'Kembali ke tampilan Pengunjung (Guest).',
                        background: '#FFCB56', color: '#3D2800', iconColor: '#3D2800'
                    });
                });
            }

            var btnNotif = document.getElementById('btnNotifPublik');
            if (btnNotif) {
                btnNotif.addEventListener('click', function () {
                    Swal.fire({
                        toast: true, position: 'top-end', timer: 2600, showConfirmButton: false,
                        icon: 'info', title: 'Viz3D Assistant siap membantu pilih paket layanan!',
                        background: '#9FED72', color: '#143601', iconColor: '#143601'
                    });
                });
            }

            document.querySelectorAll('.tautan-modul-lain').forEach(function (el) {
                el.addEventListener('click', function (e) {
                    e.preventDefault();
                    var namaFitur = el.getAttribute('data-fitur') || 'Fitur';
                    Swal.fire({
                        icon: 'info',
                        title: namaFitur,
                        text: 'Halaman ini merupakan bagian dari modul pemesanan/autentikasi berikutnya.',
                        background: '#FFCB56', color: '#3D2800', iconColor: '#3D2800',
                        confirmButtonText: 'Mengerti'
                    });
                });
            });
        });
    </script>
    @stack('skrip')
</body>
</html>
