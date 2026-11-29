@extends('layout.admin')

@section('judul', 'Kelola Portofolio')

@php
    // Data Dummy Portofolio Seluruh Desainer untuk Pengawasan Admin (S2-2-c & S2-2-d)
    $daftarPortofolioAdmin = [
        [
            'id'        => 1,
            'kategori'  => 'Desain Grafis',
            'nama'      => 'Poster Time Management — Don\'t Waste Your Time',
            'desainer'  => 'Raka Pratama',
            'file'      => 'images/Dontwsteyourtime.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-28 14:20',
        ],
        [
            'id'        => 2,
            'kategori'  => '3D Modelling',
            'nama'      => 'Visualisasi 3D Interior Ruang Dapur Modern',
            'desainer'  => 'Bagas Prakoso',
            'file'      => 'images/ruang_dapur.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-27 10:15',
        ],
        [
            'id'        => 3,
            'kategori'  => '3D Modelling',
            'nama'      => 'Model 3D Interaktif Karakter Udin Man (.GLB)',
            'desainer'  => 'Raka Pratama',
            'file'      => '3D/udin_man.glb',
            'poster'    => 'images/udin_man.png',
            'tipe'      => '3d',
            'waktu'     => '2026-11-25 16:40',
        ],
        [
            'id'        => 4,
            'kategori'  => 'Desain Grafis',
            'nama'      => 'Poster Retro Circle Artwork — KODAK',
            'desainer'  => 'Nadia Putri',
            'file'      => 'images/ripa_ahay.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-23 11:05',
        ],
        [
            'id'        => 5,
            'kategori'  => 'Desain Grafis',
            'nama'      => 'Poster Kampanye Sosial & Edukasi MBG',
            'desainer'  => 'Sinta Maharani',
            'file'      => 'images/MBG.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-20 09:30',
        ],
        [
            'id'        => 6,
            'kategori'  => '3D Modelling',
            'nama'      => '3D Render Eksterior Bangunan Komersial',
            'desainer'  => 'Bagas Prakoso',
            'file'      => 'images/bangunan.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-18 19:50',
        ],
        [
            'id'        => 7,
            'kategori'  => 'Desain Grafis',
            'nama'      => 'Poster Promosi Udin Sirup On Sale',
            'desainer'  => 'Nadia Putri',
            'file'      => 'images/UDIN.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-14 13:25',
        ],
        [
            'id'        => 8,
            'kategori'  => '3D Modelling',
            'nama'      => 'Model 3D Kemasan Produk Botol (.GLB)',
            'desainer'  => 'Citra Lestari',
            'file'      => '3D/botol.glb',
            'poster'    => 'images/donut.png',
            'tipe'      => '3d',
            'waktu'     => '2026-11-10 08:45',
        ],
    ];

    $daftarNamaDesainer = collect($daftarPortofolioAdmin)->pluck('desainer')->unique()->values()->all();
    $formatWaktu = fn ($w) => \Carbon\Carbon::parse($w)->locale('id')->translatedFormat('d M Y, H:i');
@endphp

@section('konten')
<div id="halamanAdminPortofolio">

    {{-- Header Halaman sesuai Wireframe 1 Kanan Atas --}}
    <div class="ad-judul-halaman">
        <div>
            <h1>KELOLA Portofolio</h1>
            <p>Awasi seluruh karya portofolio yang diunggah para desainer dan hapus konten yang tidak pantas.</p>
            <div class="mt-2">
                <a href="{{ route('publik.beranda') }}" class="ad-btn garis kecil">
                    <i class="fa-solid fa-house"></i>
                    <span>Halaman Utama</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Galeri Pengawasan Portofolio --}}
    <section class="ad-kartu" aria-label="Galeri Portofolio Desainer">
        <div class="ad-toolbar">
            <div class="ad-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="cariPortoAdmin" placeholder="Cari judul karya atau nama desainer..." autocomplete="off">
            </div>

            <select class="ad-saring" id="filterDesainerPortoAdmin" aria-label="Filter Desainer">
                <option value="">Desainer (Semua)</option>
                @foreach ($daftarNamaDesainer as $nm)
                    <option value="{{ $nm }}">{{ $nm }}</option>
                @endforeach
            </select>

            <select class="ad-saring" id="filterKategoriPortoAdmin" aria-label="Filter Kategori">
                <option value="">Kategori (Semua)</option>
                <option value="Desain Grafis">Desain Grafis</option>
                <option value="3D Modelling">3D Modelling</option>
            </select>

            <select class="ad-saring" id="urutPortoAdmin" aria-label="Urutan Waktu">
                <option value="terbaru">Terbaru</option>
                <option value="terlama">Terlama</option>
            </select>

            <span class="ad-hitung">Total Karya: <strong id="totalPortoAdmin">{{ count($daftarPortofolioAdmin) }}</strong></span>
        </div>

        <div class="ad-galeri" id="galeriPortoAdmin">
            @foreach ($daftarPortofolioAdmin as $karya)
                @php
                    $is3d = $karya['tipe'] === '3d';
                    $urlAset = asset('assets/' . $karya['file']);
                    $kelasKat = $karya['kategori'] === '3D Modelling' ? 'd3' : 'grafis';
                    $ikonKat = $karya['kategori'] === '3D Modelling' ? 'fa-cube' : 'fa-palette';
                @endphp
                <article class="ad-karya"
                         data-id="{{ $karya['id'] }}"
                         data-nama="{{ $karya['nama'] }}"
                         data-desainer="{{ $karya['desainer'] }}"
                         data-kategori="{{ $karya['kategori'] }}"
                         data-waktu="{{ $karya['waktu'] }}">
                    <div class="ad-kotak-gambar">
                        @if ($is3d)
                            <model-viewer src="{{ $urlAset }}"
                                          @if(!empty($karya['poster'])) poster="{{ asset('assets/' . $karya['poster']) }}" @endif
                                          alt="{{ $karya['nama'] }}"
                                          camera-controls
                                          auto-rotate></model-viewer>
                        @else
                            <img src="{{ $urlAset }}" alt="{{ $karya['nama'] }}" loading="lazy">
                        @endif

                        <span class="ad-lencana {{ $kelasKat }}">
                            <i class="fa-solid {{ $ikonKat }}"></i>
                            {{ $karya['kategori'] }}
                        </span>

                        {{-- Tombol Ikon Hapus di Pojok Kanan Atas sesuai Wireframe 1 --}}
                        <button type="button" class="ad-karya-hapus" style="opacity:1;"
                                data-hapus-porto
                                title="Hapus karya tidak pantas">
                            <i class="fa-regular fa-trash-can"></i>
                        </button>
                    </div>

                    <div class="ad-karya-isi">
                        <strong title="{{ $karya['nama'] }}">{{ $karya['nama'] }}</strong>
                        <small>Diupload Oleh : <strong>{{ $karya['desainer'] }}</strong></small>
                        <small>{{ $formatWaktu($karya['waktu']) }}</small>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="ad-kosong" id="kosongPortoAdmin" hidden>
            <i class="fa-regular fa-folder-open"></i>
            <strong>Tidak ada karya portofolio yang cocok</strong>
            <p>Ubah filter desainer, kategori, atau kata kunci pencarian.</p>
        </div>
    </section>

    {{-- ===== Modal Konfirmasi Hapus Karya Tidak Pantas (Wireframe 1 Kanan Atas) ===== --}}
    <dialog class="ad-dlg kecil" id="modalHapusPortoAdmin" aria-labelledby="judulHapusPortoAdmin">
        <form id="formHapusPortoAdmin" action="#" method="POST" novalidate>
            <div class="ad-dlg-kepala" style="border-bottom:0;padding-bottom:0;">
                <span></span>
                <button type="button" class="ad-ikon" data-tutup-dlg aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="ad-dlg-isi tengah" style="padding-top:.25rem;">
                <div class="ad-dlg-ikon tanya" style="background:rgba(224,0,0,.12);color:#E00000;">
                    <i class="fa-regular fa-trash-can"></i>
                </div>
                <h2 id="judulHapusPortoAdmin">Hapus Karya Ini ?</h2>
                <p id="subHapusPortoAdmin" style="font-size:.88rem;color:#707079;margin-bottom:.9rem;">-</p>

                <div class="ad-field" style="text-align:left;margin-bottom:.5rem;">
                    <label for="alasanHapusPorto">Alasan Hapus</label>
                    <input type="text" id="alasanHapusPorto" name="alasan"
                           placeholder="Contoh: Melanggar hak cipta / konten tidak sesuai standar" required>
                    <small class="ad-bantuan-kecil d-block">
                        Desainer Akan Diberitahu lewat website dan Whatsapp
                    </small>
                </div>
            </div>

            <div class="ad-dlg-kaki" style="justify-content:center;">
                <button type="button" class="ad-btn garis" data-tutup-dlg>Tidak</button>
                <button type="submit" class="ad-btn bahaya">ya Hapus</button>
            </div>
        </form>
    </dialog>

</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/admin-panel.js') }}"></script>
@endpush
