<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $judul ?? 'Pendaftaran Desainer Freelance — Viz3D' }}</title>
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

                <h2>Bergabung sebagai Desainer Grafis atau 3D Artist Freelance &amp; dapatkan proyek kreatif.</h2>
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
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.45rem;margin-bottom:1rem;padding:.25rem;background:#f2f2f5;border-radius:12px;">
                    <a href="{{ route('register.klien') }}"
                       style="text-align:center;padding:.5rem;border-radius:9px;color:#444;font-size:.86rem;font-weight:600;text-decoration:none;">
                        Daftar Klien
                    </a>
                    <a href="{{ route('register.desainer') }}"
                       style="text-align:center;padding:.5rem;border-radius:9px;background:#000;color:#fff;font-size:.86rem;font-weight:600;text-decoration:none;">
                        Daftar Desainer
                    </a>
                </div>

                <h1>Daftar Desainer Freelance</h1>
                <p class="sub">Lampirkan spesialisasi &amp; sampel portofolio untuk diverifikasi oleh Admin Viz3D.</p>

                <form action="{{ route('register.desainer.simpan') }}" method="POST" enctype="multipart/form-data" id="formRegDesainer" novalidate>
                    @csrf

                    <div class="field">
                        <label for="name">Nama Lengkap Desainer</label>
                        <div class="input-wrap">
                            <input type="text" id="name" name="name" value="{{ old('name') }}"
                                   placeholder="Contoh: Nadia Putri" required>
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
                                       placeholder="nadia_3d" required>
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
                                   placeholder="desainer@email.com" required>
                        </div>
                        @error('email')
                            <p class="bantuan" style="color:#E00000;font-weight:600;">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Pilihan Bidang Spesialisasi --}}
                    <div class="field">
                        <label>Bidang Spesialisasi (Boleh pilih keduanya)</label>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.55rem;">
                            @php $oldSpes = old('spesialisasi', ['Desain Grafis']); @endphp
                            <label style="display:flex;align-items:center;gap:.5rem;padding:.6rem .8rem;border:1.5px solid #e4e4e4;border-radius:12px;background:#fafafa;cursor:pointer;font-size:.88rem;font-weight:600;">
                                <input type="checkbox" name="spesialisasi[]" value="Desain Grafis"
                                       style="width:17px;height:17px;accent-color:#FF9100;"
                                       {{ in_array('Desain Grafis', $oldSpes) ? 'checked' : '' }}>
                                <span>Desain Grafis</span>
                            </label>
                            <label style="display:flex;align-items:center;gap:.5rem;padding:.6rem .8rem;border:1.5px solid #e4e4e4;border-radius:12px;background:#fafafa;cursor:pointer;font-size:.88rem;font-weight:600;">
                                <input type="checkbox" name="spesialisasi[]" value="3D Modelling"
                                       style="width:17px;height:17px;accent-color:#FF9100;"
                                       {{ in_array('3D Modelling', $oldSpes) ? 'checked' : '' }}>
                                <span>3D Modelling</span>
                            </label>
                        </div>
                        @error('spesialisasi')
                            <p class="bantuan" style="color:#E00000;font-weight:600;">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Unggah Pas Foto Desainer --}}
                    <div class="field">
                        <label for="pas_foto">Unggah Pas Foto</label>
                        <div style="display:flex;align-items:center;gap:.75rem;">
                            <div id="previewPasFotoWrap"
                                 style="width:52px;height:52px;border-radius:12px;border:1.5px solid #e4e4e4;background:#fafafa;display:grid;place-items:center;overflow:hidden;flex-shrink:0;color:#9ca3af;">
                                <i class="fa-regular fa-user" style="font-size:1.15rem;"></i>
                            </div>
                            <input type="file" id="pas_foto" name="pas_foto"
                                   accept="image/jpeg,image/png,image/webp"
                                   style="flex:1;min-width:0;padding:.55rem;border:1.5px dashed #cfcfcf;border-radius:12px;background:#fafafa;font-size:.85rem;">
                        </div>
                        <p class="bantuan" id="infoPasFoto">Format: JPG, PNG, atau WEBP (Maks. 2 MB). Digunakan sebagai foto profil desainer.</p>
                        @error('pas_foto')
                            <p class="bantuan" style="color:#E00000;font-weight:600;">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Unggah 1-3 Sampel Portofolio / CV --}}
                    <div class="field">
                        <label for="sampel_portofolio">Unggah Sampel Portofolio / CV (1 – 3 File)</label>
                        <input type="file" id="sampel_portofolio" name="sampel_portofolio[]" multiple
                               accept="image/*,.glb,.pdf"
                               style="width:100%;padding:.55rem;border:1.5px dashed #cfcfcf;border-radius:12px;background:#fafafa;font-size:.85rem;">
                        <p class="bantuan" id="infoFileSampel">Format: JPG, PNG, WEBP, Model 3D (.GLB), atau PDF. Status awal: <strong>Menunggu Verifikasi Admin</strong>.</p>
                        @error('sampel_portofolio')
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
                        <span>Saya bersedia mengikuti proses verifikasi portofolio &amp; penetapan komisi oleh Admin Viz3D.</span>
                    </label>
                    @error('setuju')
                        <p class="bantuan" style="color:#E00000;font-weight:600;margin-top:-.6rem;margin-bottom:.8rem;">{{ $message }}</p>
                    @enderror

                    <button type="submit" class="tombol-masuk">Ajukan Pendaftaran Desainer</button>
                </form>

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

        var inputPasFoto = document.getElementById('pas_foto');
        var previewPasFotoWrap = document.getElementById('previewPasFotoWrap');
        var infoPasFoto = document.getElementById('infoPasFoto');
        if (inputPasFoto && previewPasFotoWrap) {
            inputPasFoto.addEventListener('change', function () {
                var file = inputPasFoto.files && inputPasFoto.files[0];
                if (!file) return;
                var url = URL.createObjectURL(file);
                previewPasFotoWrap.innerHTML = '<img src="' + url + '" alt="Pratinjau Pas Foto" style="width:100%;height:100%;object-fit:cover;">';
                if (infoPasFoto) {
                    infoPasFoto.innerHTML = '<strong>Pas foto dipilih:</strong> ' + file.name;
                }
            });
        }

        var inputSampel = document.getElementById('sampel_portofolio');
        var infoSampel = document.getElementById('infoFileSampel');
        if (inputSampel && infoSampel) {
            inputSampel.addEventListener('change', function () {
                var files = Array.from(inputSampel.files || []);
                if (!files.length) return;
                infoSampel.innerHTML = '<strong>' + files.length + ' file dipilih:</strong> ' +
                    files.map(function (f) { return f.name; }).join(', ');
            });
        }

        @if ($errors->any())
            Swal.fire({
                icon: 'warning',
                title: 'Periksa Kembali Form Pendaftaran',
                html: @json('<ul style="text-align:left;margin:0;padding-left:1.2rem;">' . collect($errors->all())->map(fn ($e) => '<li>' . e($e) . '</li>')->implode('') . '</ul>'),
                background: '#FFCB56',
                color: '#3D2800',
                iconColor: '#3D2800',
                confirmButtonText: 'Perbaiki'
            });
        @endif

        @if (session('status'))
            Swal.fire({
                icon: @json(session('status')['icon'] ?? 'success'),
                title: @json(session('status')['judul'] ?? 'Berhasil'),
                text: @json(session('status')['pesan'] ?? ''),
                background: @json((session('status')['icon'] ?? 'success') === 'success' ? '#9FED72' : '#FFCB56'),
                color: @json((session('status')['icon'] ?? 'success') === 'success' ? '#143601' : '#3D2800'),
                iconColor: @json((session('status')['icon'] ?? 'success') === 'success' ? '#143601' : '#3D2800'),
                confirmButtonText: 'Oke'
            });
        @endif
    </script>
</body>
</html>
