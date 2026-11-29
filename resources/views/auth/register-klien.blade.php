<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $judul ?? 'Registrasi Akun Klien — Viz3D' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/klien&pengguna.css') }}">
</head>
<body class="reg">

    <div class="login-card">
        {{-- Panel Branding Kiri --}}
        <div class="panel">
            <a href="{{ route('publik.beranda') }}" class="panel-logo" title="Kembali ke Beranda">
                <img src="{{ asset('assets/images/Logo.png') }}" alt="Viz3D">
            </a>

            <div class="panel-teks">
                <small>Registrasi Akun Klien (S5-3)</small>
                <h2>Wujudkan desain grafis &amp; visualisasi 3D impianmu bersama tim kreatif Viz3D.</h2>
            </div>
        </div>

        {{-- Sisi Formulir Kanan --}}
        <div class="sisi-form">
            <div class="form-isi">
                <a href="{{ route('publik.beranda') }}" class="kembali">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Kembali ke Beranda</span>
                </a>

                {{-- Tab Pilihan Jenis Pendaftaran --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.45rem;margin-bottom:1.1rem;padding:.25rem;background:#f2f2f5;border-radius:12px;">
                    <a href="{{ route('register.klien') }}"
                       style="text-align:center;padding:.5rem;border-radius:9px;background:#000;color:#fff;font-size:.86rem;font-weight:600;text-decoration:none;">
                        Daftar Klien
                    </a>
                    <a href="{{ route('register.desainer') }}"
                       style="text-align:center;padding:.5rem;border-radius:9px;color:#444;font-size:.86rem;font-weight:600;text-decoration:none;">
                        Daftar Desainer
                    </a>
                </div>

                <h1>Buat Akun Klien</h1>
                <p class="sub">Akun Klien langsung aktif otomatis untuk memesan jasa Desain Grafis &amp; 3D Modelling.</p>

                <form action="{{ route('register.klien.simpan') }}" method="POST" id="formRegKlien" novalidate>
                    @csrf

                    <div class="field">
                        <label for="name">Nama Lengkap</label>
                        <div class="input-wrap">
                            <input type="text" id="name" name="name" value="{{ old('name') }}"
                                   placeholder="Contoh: Andi Wijaya" required>
                        </div>
                        @error('name')
                            <p class="bantuan" style="color:#E00000;font-weight:600;">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="dua-kolom">
                        <div class="field">
                            <label for="username">Username</label>
                            <div class="input-wrap">
                                <input type="text" id="username" name="username" value="{{ old('username') }}"
                                       placeholder="andi_wijaya" required>
                            </div>
                            @error('username')
                                <p class="bantuan" style="color:#E00000;font-weight:600;">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="no_whatsapp">No. WhatsApp</label>
                            <div class="input-wrap">
                                <input type="text" id="no_whatsapp" name="no_whatsapp" value="{{ old('no_whatsapp') }}"
                                       placeholder="081234567890" required>
                            </div>
                            @error('no_whatsapp')
                                <p class="bantuan" style="color:#E00000;font-weight:600;">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="field">
                        <label for="email">Alamat Email</label>
                        <div class="input-wrap">
                            <input type="email" id="email" name="email" value="{{ old('email') }}"
                                   placeholder="nama@email.com" required>
                        </div>
                        @error('email')
                            <p class="bantuan" style="color:#E00000;font-weight:600;">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="dua-kolom">
                        <div class="field">
                            <label for="password">Kata Sandi</label>
                            <div class="input-wrap punya-ikon">
                                <input type="password" id="password" name="password"
                                       placeholder="Min. 6 karakter" required>
                                <button type="button" class="mata" data-toggle-sandi="password" aria-label="Tampilkan sandi">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                            @error('password')
                                <p class="bantuan" style="color:#E00000;font-weight:600;">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="password_confirmation">Konfirmasi Sandi</label>
                            <div class="input-wrap punya-ikon">
                                <input type="password" id="password_confirmation" name="password_confirmation"
                                       placeholder="Ulangi sandi" required>
                                <button type="button" class="mata" data-toggle-sandi="password_confirmation" aria-label="Tampilkan sandi">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <label class="setuju">
                        <input type="checkbox" name="setuju" value="1" {{ old('setuju') ? 'checked' : '' }} required>
                        <span>Saya menyetujui Syarat &amp; Ketentuan serta Kebijakan Privasi layanan Viz3D.</span>
                    </label>
                    @error('setuju')
                        <p class="bantuan" style="color:#E00000;font-weight:600;margin-top:-.6rem;margin-bottom:.8rem;">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="tombol-masuk">Daftar Akun Klien</button>
                </form>

                <div class="pemisah">atau daftar cepat dengan</div>

                <div style="display:grid;grid-template-columns:1fr;gap:.6rem;">
                    <button type="button" id="btnDaftarGoogleKlien"
                            style="height:44px;border:1.5px solid #e4e4e4;border-radius:15px;background:#fafafa;font:inherit;font-weight:600;font-size:.92rem;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.6rem;">
                        <i class="fa-brands fa-google" style="color:#FF9100;font-size:1.1rem;"></i>
                        <span>Daftar dengan Akun Google</span>
                    </button>
                </div>

                <p class="daftar">
                    Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.querySelectorAll('[data-toggle-sandi]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-toggle-sandi'));
                if (!input) return;
                var isPass = input.type === 'password';
                input.type = isPass ? 'text' : 'password';
                btn.innerHTML = isPass ? '<i class="fa-regular fa-eye-slash"></i>' : '<i class="fa-regular fa-eye"></i>';
            });
        });

        document.getElementById('btnDaftarGoogleKlien').addEventListener('click', function () {
            document.getElementById('name').value = 'Klien Google Viz3D';
            document.getElementById('username').value = 'klien_google_' + Math.floor(100 + Math.random() * 900);
            document.getElementById('no_whatsapp').value = '081298765432';
            document.getElementById('email').value = 'kliengoogle' + Math.floor(100 + Math.random() * 900) + '@gmail.com';
            document.getElementById('password').value = 'password';
            document.getElementById('password_confirmation').value = 'password';
            document.querySelector('input[name="setuju"]').checked = true;

            Swal.fire({
                icon: 'info',
                title: 'Data Akun Google Terisi',
                text: 'Profil Google berhasil dihubungkan. Klik "Daftar Akun Klien" untuk melanjutkan.',
                background: '#9FED72', color: '#143601', iconColor: '#143601',
                confirmButtonText: 'Siap'
            });
        });
    </script>
</body>
</html>
