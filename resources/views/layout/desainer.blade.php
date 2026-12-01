@php
    $userDesainer = \Illuminate\Support\Facades\Auth::user();
    $profilNav = $profilNav ?? [
        'nama'   => $userDesainer->name ?? 'Desainer',
        'status' => $userDesainer->status_ketersediaan ?? 'Tersedia',
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('judul', 'Panel Desainer') — Viz3D</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
    <script type="module" src="https://ajax.googleapis.com/ajax/libs/model-viewer/3.5.0/model-viewer.min.js"></script>
</head>
<body class="bg-gradasi">
<div class="ad-page">

    {{-- Top bar Panel Desainer --}}
    <header class="ad-top">
        <a href="{{ url('/') }}" class="ad-logo" title="Halaman Utama Viz3D">
            <img src="{{ asset('assets/images/Logo.png') }}" alt="Viz3D">
        </a>
        <span class="ad-top-judul">Panel Desainer</span>

        <div class="ad-top-kanan">
            <a href="#notifikasi" class="ad-lonceng" id="tombolNotifikasi" aria-label="Notifikasi">
                <i class="fa-regular fa-bell"></i>
                <span class="n">2</span>
            </a>

            <div class="ad-user">
                <span class="ad-av">{{ strtoupper(substr($profilNav['nama'], 0, 1)) }}</span>
                <span class="teks">{{ $profilNav['nama'] }}</span>
                <span id="statusNav" class="ad-titik {{ strtolower($profilNav['status']) === 'tersedia' ? 'aktif' : 'mati' }}">{{ $profilNav['status'] }}</span>
            </div>

            <form id="formLogoutDesainer" action="{{ route('logout') }}" method="POST" style="display:none;">
                @csrf
            </form>
            <button type="button" class="ad-btn garis kecil" id="tombolKeluar">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Keluar</span>
            </button>
        </div>
    </header>

    <div class="ad-layout">
        {{-- Sidebar MENU Desainer --}}
        <aside class="ad-nav" aria-label="Menu Desainer">
            <div class="ad-nav-judul">MENU Desainer</div>
            <ul>
                <li>
                    <a href="{{ route('desainer.portofolio') }}"
                       @if(Request::routeIs('desainer.portofolio')) aria-current="page" @endif>
                        <i class="fa-solid fa-images"></i>
                        <span>Portofolio Saya</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('desainer.tugas') }}"
                       @if(Request::routeIs('desainer.tugas', 'desainer.tugas.detail')) aria-current="page" @endif>
                        <i class="fa-solid fa-list-check"></i>
                        <span>Tugas</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('desainer.revisi') }}"
                       @if(Request::routeIs('desainer.revisi')) aria-current="page" @endif>
                        <i class="fa-solid fa-rotate"></i>
                        <span>Revisi</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('desainer.hasil-final') }}"
                       @if(Request::routeIs('desainer.hasil-final')) aria-current="page" @endif>
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span>Hasil Final</span>
                    </a>
                </li>
            </ul>
        </aside>

        {{-- Area konten utama --}}
        <main class="ad-main">
            @yield('konten')
        </main>
    </div>

    <div class="ad-toast-wrap" id="wadahToast" aria-live="polite"></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.menu-segera').forEach(function (menu) {
            menu.addEventListener('click', function (e) {
                e.preventDefault();
                Swal.fire({
                    icon: 'info',
                    title: menu.textContent.trim(),
                    text: 'Halaman ini akan tersedia pada modul berikutnya.',
                    confirmButtonText: 'Oke',
                    buttonsStyling: false,
                    customClass: { confirmButton: 'ad-btn gelap' }
                });
            });
        });

        var tombolNotif = document.getElementById('tombolNotifikasi');
        if (tombolNotif) {
            tombolNotif.addEventListener('click', function (e) {
                e.preventDefault();
                Swal.fire({
                    toast: true, position: 'top-end', timer: 2600, showConfirmButton: false,
                    icon: 'info', title: '2 pemberitahuan tugas & portofolio terbaru.',
                    background: '#9FED72', color: '#143601', iconColor: '#143601'
                });
            });
        }

        var tombolKeluar = document.getElementById('tombolKeluar');
        if (tombolKeluar) {
            tombolKeluar.addEventListener('click', function () {
                Swal.fire({
                    icon: 'warning',
                    title: 'Keluar dari Panel Desainer?',
                    text: 'Sesi Anda akan diakhiri.',
                    background: '#FFCB56', color: '#3D2800', iconColor: '#3D2800',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Keluar', cancelButtonText: 'Batal',
                    reverseButtons: true, buttonsStyling: false,
                    customClass: { confirmButton: 'ad-btn gelap', cancelButton: 'ad-btn garis' }
                }).then(function (hasil) {
                    if (hasil.isConfirmed) {
                        var formLogout = document.getElementById('formLogoutDesainer');
                        if (formLogout) formLogout.submit();
                        else window.location.href = '{{ url('/') }}';
                    }
                });
            });
        }

        @if (session('status'))
            Swal.fire({
                icon: @json(session('status')['icon'] ?? 'success'),
                title: @json(session('status')['judul'] ?? 'Berhasil'),
                text: @json(session('status')['pesan'] ?? ''),
                background: @json((session('status')['icon'] ?? 'success') === 'success' ? '#9FED72' : '#FFCB56'),
                color: @json((session('status')['icon'] ?? 'success') === 'success' ? '#143601' : '#3D2800'),
                iconColor: @json((session('status')['icon'] ?? 'success') === 'success' ? '#143601' : '#3D2800'),
                confirmButtonText: 'Oke',
                buttonsStyling: false,
                customClass: { confirmButton: 'ad-btn gelap' }
            });
        @endif

        @if ($errors->any())
            Swal.fire({
                icon: 'warning',
                title: 'Validasi Gagal',
                html: @json('<ul style="text-align:left;margin:0;padding-left:1.2rem;">' . collect($errors->all())->map(fn ($e) => '<li>' . e($e) . '</li>')->implode('') . '</ul>'),
                background: '#FFCB56',
                color: '#3D2800',
                iconColor: '#3D2800',
                confirmButtonText: 'Perbaiki',
                buttonsStyling: false,
                customClass: { confirmButton: 'ad-btn gelap' }
            });
        @endif
    });
</script>
@stack('skrip')
</body>
</html>
