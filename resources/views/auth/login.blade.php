<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $judul ?? 'Masuk ke Akun — Viz3D' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/klien&pengguna.css') }}">
</head>
<body>

    <div class="login-card">
        {{-- Panel Branding Kiri --}}
        <div class="panel">
            <a href="{{ route('publik.beranda') }}" class="panel-logo" title="Kembali ke Beranda">
                <img src="{{ asset('assets/images/Logo.png') }}" alt="Viz3D">
            </a>

            <div class="panel-teks">
                <small>Autentikasi Multi-Role Viz3D</small>
                <h2>Masuk sebagai Klien, Desainer, Admin, atau Pemilik untuk mengelola proyek kreatif.</h2>
            </div>
        </div>

        {{-- Sisi Formulir Kanan --}}
        <div class="sisi-form">
            <div class="form-isi">
                <a href="{{ route('publik.beranda') }}" class="kembali">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Beranda</span>
                </a>

                <h1>Selamat Datang Kembali</h1>
                <p class="sub">Masukkan email atau username beserta kata sandi akun Viz3D Anda.</p>

                <form action="{{ route('login.proses') }}" method="POST" novalidate>
                    @csrf

                    <div class="field">
                        <label for="identitas">Email atau Username</label>
                        <div class="input-wrap">
                            <input type="text" id="identitas" name="identitas" value="{{ old('identitas') }}"
                                   placeholder="klien1 / desainer / admin@viz3d.id" required>
                        </div>
                        @error('identitas')
                            <p class="bantuan" style="color:#E00000;font-weight:600;">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="field">
                        <label for="password">Kata Sandi</label>
                        <div class="input-wrap punya-ikon">
                            <input type="password" id="password" name="password"
                                   placeholder="Masukkan kata sandi" required>
                            <button type="button" class="mata" id="btnToggleSandiLogin" aria-label="Tampilkan sandi">
                                <i class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="bantuan" style="color:#E00000;font-weight:600;">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="baris-opsi">
                        <label class="ingat">
                            <input type="checkbox" name="ingat" value="1">
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    <button type="submit" class="tombol-masuk">Masuk</button>
                </form>

                {{-- Pintasan Akun Seeder untuk Pengujian Cepat --}}
                <div class="pemisah">Akun Demo Seeder (Sandi: password)</div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.45rem;">
                    <button type="button" class="btn-isi-demo" data-user="klien1"
                            style="padding:.45rem;border:1px solid #e4e4e4;border-radius:10px;background:#fafafa;font:inherit;font-size:.8rem;font-weight:600;cursor:pointer;">
                        Klien (klien1)
                    </button>
                    <button type="button" class="btn-isi-demo" data-user="desainer"
                            style="padding:.45rem;border:1px solid #e4e4e4;border-radius:10px;background:#fafafa;font:inherit;font-size:.8rem;font-weight:600;cursor:pointer;">
                        Desainer (desainer)
                    </button>
                    <button type="button" class="btn-isi-demo" data-user="admin"
                            style="padding:.45rem;border:1px solid #e4e4e4;border-radius:10px;background:#fafafa;font:inherit;font-size:.8rem;font-weight:600;cursor:pointer;">
                        Admin (admin)
                    </button>
                    <button type="button" class="btn-isi-demo" data-user="pemilik"
                            style="padding:.45rem;border:1px solid #e4e4e4;border-radius:10px;background:#fafafa;font:inherit;font-size:.8rem;font-weight:600;cursor:pointer;">
                        Pemilik (pemilik)
                    </button>
                </div>

                <p class="daftar">
                    Belum punya akun?
                    <a href="{{ route('register.klien') }}">Daftar Klien</a> &bull;
                    <a href="{{ route('register.desainer') }}">Daftar Desainer</a>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        var btnMata = document.getElementById('btnToggleSandiLogin');
        if (btnMata) {
            btnMata.addEventListener('click', function () {
                var inp = document.getElementById('password');
                var isPass = inp.type === 'password';
                inp.type = isPass ? 'text' : 'password';
                btnMata.innerHTML = isPass ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
            });
        }

        document.querySelectorAll('.btn-isi-demo').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.getElementById('identitas').value = btn.getAttribute('data-user');
                document.getElementById('password').value = 'password';
            });
        });
    </script>
    @if(session('status'))
        <script>
            Swal.fire({
                icon: "{{ session('status')['icon'] ?? 'info' }}",
                title: "{{ session('status')['judul'] ?? 'Informasi' }}",
                text: "{{ session('status')['pesan'] ?? '' }}",
                background: "{{ (session('status')['icon'] ?? '') === 'success' ? '#9FED72' : '#FFCB56' }}",
                color: "{{ (session('status')['icon'] ?? '') === 'success' ? '#143601' : '#3D2800' }}",
                confirmButtonText: 'Oke'
            });
        </script>
    @endif
</body>
</html>
