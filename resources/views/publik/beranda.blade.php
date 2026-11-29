@extends('layout.publik')

@php
    $judul = 'Viz3D — Informasi Layanan, Portofolio & Virtual Assistant';

    // Data Dummy Statistik Studio
    $statistik = [
        ['angka' => 120, 'akhiran' => '+', 'label' => 'Projek Selesai'],
        ['angka' => 80,  'akhiran' => '+', 'label' => 'Klien Puas'],
        ['angka' => 3,   'akhiran' => ' Tahun', 'label' => 'Tahun Perjalanan'],
        ['angka' => 15,  'akhiran' => '+', 'label' => 'Desainer & 3D Artist'],
    ];

    // Data Dummy Bento Galeri Portofolio (S5-1-b & S4-1-b)
    $bentoPortofolio = [
        [
            'id'        => 1,
            'judul'     => 'VISION — Random Simple Design',
            'kategori'  => 'Desain Grafis',
            'sub'       => 'Poster',
            'desainer'  => 'Raka Pratama',
            'deskripsi' => 'Poster tipografi eksperimental bertema Vision dengan komposisi minimalis modern.',
            'file'      => 'images/Dontwsteyourtime.png',
            'tipe'      => 'image',
            'ukuran'    => '',
        ],
        [
            'id'        => 2,
            'judul'     => 'KODAK — Retro Circle Artwork',
            'kategori'  => 'Desain Grafis',
            'sub'       => 'Poster',
            'desainer'  => 'Nadia Putri',
            'deskripsi' => 'Desain poster warna kontras cyan & kuning bergaya retro modern.',
            'file'      => 'images/ripa_ahay.png',
            'tipe'      => 'image',
            'ukuran'    => '',
        ],
        [
            'id'        => 3,
            'judul'     => 'PDI Festival — 10-20 Mei',
            'kategori'  => 'Desain Grafis',
            'sub'       => 'Poster',
            'desainer'  => 'Raka Pratama',
            'deskripsi' => 'Poster acara festival seni dan musik tahunan dengan ilustrasi geometris.',
            'file'      => 'images/ver ripa ahay.png',
            'tipe'      => 'image',
            'ukuran'    => '',
        ],
        [
            'id'        => 4,
            'judul'     => 'Hirap Kalbu — Movie Poster Concept',
            'kategori'  => 'Desain Grafis',
            'sub'       => 'Poster',
            'desainer'  => 'Dimas Arya',
            'deskripsi' => 'Desain key-art poster sinematik dengan grading warna dramatis.',
            'file'      => 'images/XIF RIPA DGP BRUSH EFFECT.png',
            'tipe'      => 'image',
            'ukuran'    => 'tall',
        ],
        [
            'id'        => 5,
            'judul'     => 'Chasing The Sun — Bloom Under The Sky',
            'kategori'  => 'Desain Grafis',
            'sub'       => 'Poster',
            'desainer'  => 'Sinta Maharani',
            'deskripsi' => 'Poster botanikal bunga matahari dengan palet biru langit cerah.',
            'file'      => 'images/SUN.png',
            'tipe'      => 'image',
            'ukuran'    => '',
        ],
        [
            'id'        => 6,
            'judul'     => 'Kampanye Sosial & Edukasi MBG',
            'kategori'  => 'Desain Grafis',
            'sub'       => 'Banner',
            'desainer'  => 'Raka Pratama',
            'deskripsi' => 'Banner kampanye publik dan infografis edukasi masyarakat.',
            'file'      => 'images/MBG.png',
            'tipe'      => 'image',
            'ukuran'    => '',
        ],
        [
            'id'        => 7,
            'judul'     => 'Udin Sirup On Sale — Commercial Poster',
            'kategori'  => 'Desain Grafis',
            'sub'       => 'Banner',
            'desainer'  => 'Nadia Putri',
            'deskripsi' => 'Materi promosi produk minuman segar dengan visual splash dinamis.',
            'file'      => 'images/UDIN.png',
            'tipe'      => 'image',
            'ukuran'    => '',
        ],
        [
            'id'        => 8,
            'judul'     => 'TAIF — Travel & Architecture Poster',
            'kategori'  => 'Desain Grafis',
            'sub'       => 'Poster',
            'desainer'  => 'Dimas Arya',
            'deskripsi' => 'Poster destinasi wisata kereta gantung dengan tipografi vertikal.',
            'file'      => 'images/zam_zam.png',
            'tipe'      => 'image',
            'ukuran'    => '',
        ],
        [
            'id'        => 9,
            'judul'     => 'Visualisasi 3D Interior Ruang Dapur',
            'kategori'  => '3D',
            'sub'       => '3D',
            'desainer'  => 'Bagas Prakoso',
            'deskripsi' => 'Render arsitektur interior ruang dapur modern dengan pencahayaan realistis.',
            'file'      => 'images/ruang_dapur.png',
            'tipe'      => 'image',
            'ukuran'    => 'wide',
        ],
        [
            'id'        => 10,
            'judul'     => 'Model 3D Interaktif Karakter Udin Man (.GLB)',
            'kategori'  => '3D',
            'sub'       => '3D',
            'desainer'  => 'Raka Pratama',
            'deskripsi' => 'Model karakter 3D low-poly yang dapat diputar langsung secara interaktif.',
            'file'      => '3D/udin_man.glb',
            'poster'    => 'images/udin_man.png',
            'tipe'      => '3d',
            'ukuran'    => '',
        ],
        [
            'id'        => 11,
            'judul'     => '3D Render Eksterior Bangunan Komersial',
            'kategori'  => '3D',
            'sub'       => '3D',
            'desainer'  => 'Bagas Prakoso',
            'deskripsi' => 'Visualisasi 3D fasad bangunan komersial beserta pencahayaan lingkungan.',
            'file'      => 'images/bangunan.png',
            'tipe'      => 'image',
            'ukuran'    => '',
        ],
        [
            'id'        => 12,
            'judul'     => 'Model 3D Kemasan Produk Botol (.GLB)',
            'kategori'  => '3D',
            'sub'       => '3D',
            'desainer'  => 'Citra Lestari',
            'deskripsi' => 'Objek 3D kemasan botol produk siap pakai untuk presentasi interaktif.',
            'file'      => '3D/botol.glb',
            'poster'    => 'images/donut.png',
            'tipe'      => '3d',
            'ukuran'    => '',
        ],
    ];

    // Data Dummy Review Para Desainer & 3D Artist
    $daftarReview = [
        [
            'bintang'  => 5,
            'judul'    => 'Hasil Render 3D Sangat Detail & Tepat Waktu',
            'isi'      => 'Visualisasi interior dapur kami terlihat sangat nyata. Revisi cepat dan komunikasi desainer sangat responsif.',
            'klien'    => 'Andi Wijaya',
            'tanggal'  => '24 Nov 2026',
            'desainer' => 'Raka Pratama',
        ],
        [
            'bintang'  => 5,
            'judul'    => 'Desain Poster Festival Langsung Sold Out!',
            'isi'      => 'Komposisi warna dan tipografi poster sangat eye-catching di Instagram. Sangat merekomendasikan Viz3D.',
            'klien'    => 'kania.event',
            'tanggal'  => '20 Nov 2026',
            'desainer' => 'Nadia Putri',
        ],
        [
            'bintang'  => 4,
            'judul'    => 'Model 3D Produk .GLB Ringan untuk Website',
            'isi'      => 'File GLB hasil modelling bisa langsung dipasang di katalog web kami dengan rotasi 360 derajat yang mulus.',
            'klien'    => 'Budi Santoso',
            'tanggal'  => '15 Nov 2026',
            'desainer' => 'Bagas Prakoso',
        ],
        [
            'bintang'  => 5,
            'judul'    => 'Branding & Banner Kampanye Sangat Profesional',
            'isi'      => 'Brief kami diterjemahkan dengan sangat rapi. Paket Standard sudah dapat file master resolusi tinggi.',
            'klien'    => 'Mira Lestari',
            'tanggal'  => '10 Nov 2026',
            'desainer' => 'Dimas Arya',
        ],
        [
            'bintang'  => 3,
            'judul'    => 'Kualitas Bagus, Sempat Revisi Warna 1 Kali',
            'isi'      => 'Secara keseluruhan hasil akhir memuaskan setelah penyesuaian tone warna pada tahap revisi.',
            'klien'    => 'Hendra Kusuma',
            'tanggal'  => '04 Nov 2026',
            'desainer' => 'Sinta Maharani',
        ],
        [
            'bintang'  => 4,
            'judul'    => 'Karakter Maskot 3D Sesuai Ekspektasi Tim',
            'isi'      => 'Detail proporsi karakter maskot sangat rapi dan siap dibawa ke tahap rigging berikutnya.',
            'klien'    => 'Studio Karsa',
            'tanggal'  => '29 Okt 2026',
            'desainer' => 'Citra Lestari',
        ],
    ];

    // Data Dummy Tim Desainer & 3D Artist Kami
    $daftarDesainer = [
        ['nama' => 'Raka Pratama',   'spesialisasi' => 'Desain Grafis & 3D Modelling', 'rating' => '4.9 (42 ulasan)', 'foto' => 'images/pekerja1.jpg', 'status' => 'Tersedia'],
        ['nama' => 'Nadia Putri',    'spesialisasi' => 'Desain Grafis & Branding',     'rating' => '4.9 (38 ulasan)', 'foto' => 'images/cewe1.jpg',    'status' => 'Tersedia'],
        ['nama' => 'Bagas Prakoso',  'spesialisasi' => '3D Architecture & Interior',   'rating' => '4.8 (31 ulasan)', 'foto' => 'images/pekerja2.jpg', 'status' => 'Tersedia'],
        ['nama' => 'Sinta Maharani', 'spesialisasi' => 'Ilustrasi & Poster Kampanye',  'rating' => '4.8 (27 ulasan)', 'foto' => 'images/cewe2.jpg',    'status' => 'Tersedia'],
        ['nama' => 'Dimas Arya',     'spesialisasi' => 'Key-Art & Banner Komersial',   'rating' => '4.9 (29 ulasan)', 'foto' => 'images/pekerja3.jpg', 'status' => 'Tersedia'],
        ['nama' => 'Citra Lestari',  'spesialisasi' => '3D Product & Character (.GLB)','rating' => '4.9 (24 ulasan)', 'foto' => 'images/cewe3.jpg',    'status' => 'Tersedia'],
        ['nama' => 'Fajar Nugroho',  'spesialisasi' => '3D Environment & Booth',       'rating' => '4.7 (19 ulasan)', 'foto' => 'images/pekerja4.jpg', 'status' => 'Tersedia'],
        ['nama' => 'Reza Mahendra',  'spesialisasi' => 'Motion & Visual Identity',     'rating' => '4.8 (21 ulasan)', 'foto' => 'images/pekerja5.png', 'status' => 'Tersedia'],
    ];
@endphp

@section('konten')

    {{-- ==================== 1. HERO & CAROUSEL (Welcome, User) ==================== --}}
    <section class="hero" id="beranda" aria-label="Hero Viz3D">
        <div class="hero-wrap">
            <div id="heroCarouselViz3D" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="4800">
                <div class="carousel-inner">
                    <div class="carousel-item active">
                        <img src="{{ asset('assets/images/ruang_dapur.png') }}" alt="Visualisasi 3D Interior Viz3D">
                    </div>
                    <div class="carousel-item">
                        <img src="{{ asset('assets/images/bangunan.png') }}" alt="3D Render Arsitektur Viz3D">
                    </div>
                    <div class="carousel-item">
                        <img src="{{ asset('assets/images/Dontwsteyourtime.png') }}" alt="Karya Desain Grafis Viz3D">
                    </div>
                </div>
            </div>

            <div class="hero-teks">
                <h1 class="judul-selamat">Welcome, <span class="oranye">User</span></h1>
                <p class="teks-selamat">
                    Studio kreatif jasa Desain Grafis dan 3D Modelling profesional. Konsultasikan kebutuhan visualmu bersama
                    Viz3D Assistant dan pantau progres pengerjaan secara transparan.
                </p>
                <a href="#buat-pesanan" class="tombol-order tautan-modul-lain" data-fitur="Buat Pesanan (Wizard 5 Langkah)">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span>Make an Order</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ==================== 2. STATISTIK STUDIO (4 Kotak Wireframe 3) ==================== --}}
    <section class="statbar" aria-label="Statistik Studio Viz3D">
        <div class="statbar__wrap">
            @foreach ($statistik as $idx => $st)
                <div class="statbar__cell tampil" style="--i: {{ $idx }}">
                    <div class="statbar__num" data-target="{{ $st['angka'] }}" data-suffix="{{ $st['akhiran'] }}">
                        {{ $st['angka'] }}{{ $st['akhiran'] }}
                    </div>
                    <div class="statbar__lbl">{{ $st['label'] }}</div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ==================== 3. INFORMASI LAYANAN (S5-1-a & S4-1-a) ==================== --}}
    <section class="info-jasa container" id="layanan" aria-labelledby="judulInfoLayanan">
        <h2 class="judul-seksi" id="judulInfoLayanan">Informasi Layanan</h2>
        <p class="intro-seksi mx-auto">
            Pilih layanan kreatif sesuai kebutuhan brand, promosi acara, maupun visualisasi produk dan arsitektur 3D Anda.
        </p>

        <div class="row g-4 justify-content-center">
            {{-- Kartu 1: Desain Grafis --}}
            <div class="col-md-6 col-lg-5">
                <article class="kartu-info">
                    <img src="{{ asset('assets/images/Dontwsteyourtime.png') }}" alt="Layanan Desain Grafis">
                    <div class="isi text-start">
                        <h3>Desain Grafis</h3>
                        <p class="text-secondary">
                            Layanan pembuatan visual kreatif siap cetak maupun publikasi digital, mulai dari poster acara,
                            banner promosi kampanye, identitas logo, hingga konten media sosial.
                        </p>
                        <div class="d-flex justify-content-end mt-2">
                            <button type="button" class="tombol-info d-inline-flex align-items-center gap-2"
                                    data-buka-modal="modalJasaGrafis">
                                <span>Lihat Detail</span>
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            {{-- Kartu 2: 3D Modelling --}}
            <div class="col-md-6 col-lg-5">
                <article class="kartu-info">
                    <img src="{{ asset('assets/images/ruang_dapur.png') }}" alt="Layanan 3D Modelling">
                    <div class="isi text-start">
                        <h3>3D Modelling</h3>
                        <p class="text-secondary">
                            Pemodelan dan rendering 3D beresolusi tinggi untuk visualisasi interior/eksterior bangunan,
                            kemasan produk komersial, karakter maskot, hingga aset 3D interaktif (.GLB).
                        </p>
                        <div class="d-flex justify-content-end mt-2">
                            <button type="button" class="tombol-info d-inline-flex align-items-center gap-2"
                                    data-buka-modal="modalJasa3d">
                                <span>Lihat Detail</span>
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- ==================== 4. PORTOFOLIO KAMI (S5-1-b & S4-1-b) ==================== --}}
    <section class="container py-4" id="portofolio" aria-labelledby="judulPortofolioKami">
        <h2 class="judul-seksi mb-4" id="judulPortofolioKami">Portofolio Kami</h2>

        <div class="row g-4">
            {{-- Sorotan Desain Grafis (Kiri - lebih lebar sesuai Wireframe 3) --}}
            <div class="col-lg-7 kol-kartu">
                <article class="kartu-studio d-flex flex-column">
                    <h3 class="h4 fw-bold text-center mb-3">Desain Grafis</h3>
                    <div class="preview grid-porto flex-grow-1" id="previewKolaseGrafis">
                        <img src="{{ asset('assets/images/Dontwsteyourtime.png') }}" alt="Karya Poster Vision">
                        <img src="{{ asset('assets/images/ripa_ahay.png') }}" alt="Karya Poster Kodak">
                        <img src="{{ asset('assets/images/ver ripa ahay.png') }}" alt="Karya Poster Festival">
                        <img src="{{ asset('assets/images/MBG.png') }}" alt="Karya Banner MBG">
                        <img src="{{ asset('assets/images/UDIN.png') }}" alt="Karya Poster Udin Sirup">
                        <img src="{{ asset('assets/images/SUN.png') }}" alt="Karya Poster Chasing The Sun">
                        <button type="button" class="btn-perbesar" data-layar-penuh="previewKolaseGrafis" title="Layar Penuh">
                            <i class="fa-solid fa-expand"></i>
                        </button>
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="button" class="tombol-info d-inline-flex align-items-center gap-2"
                                data-buka-galeri="Desain Grafis">
                            <span>Lihat Lebih Banyak</span>
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                    </div>
                </article>
            </div>

            {{-- Sorotan 3D Modelling (Kanan - penampil WebGL 3D interaktif sesuai Wireframe 3) --}}
            <div class="col-lg-5 kol-kartu">
                <article class="kartu-studio d-flex flex-column">
                    <h3 class="h4 fw-bold text-center mb-3">3D Modelling</h3>
                    <div class="preview flex-grow-1" id="preview3dUtama">
                        <model-viewer src="{{ asset('assets/3D/udin_man.glb') }}"
                                      poster="{{ asset('assets/images/udin_man.png') }}"
                                      alt="Model 3D Interaktif Viz3D"
                                      camera-controls
                                      auto-rotate
                                      shadow-intensity="1"></model-viewer>
                        <button type="button" class="btn-perbesar" data-layar-penuh="preview3dUtama" title="Layar Penuh 3D">
                            <i class="fa-solid fa-expand"></i>
                        </button>
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="button" class="tombol-info d-inline-flex align-items-center gap-2"
                                data-buka-galeri="3D">
                            <span>Lihat Lebih Banyak</span>
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- ==================== 5. VIRTUAL ASSISTANT BAR (S5-2-a & S4-4-a) ==================== --}}
    <section class="va-slot container" id="slotVirtualAssistant" aria-label="Bilah Cepat Virtual Assistant">
        <div class="va-bar" id="barVirtualAssistant">
            <div class="va-isi">
                <h2 class="va-label fw-bold">Virtual Assistant</h2>
                <form class="kotak-chat shadow-sm" action="{{ route('publik.assistant') }}" method="GET">
                    <i class="fa-solid fa-wand-magic-sparkles oranye"></i>
                    <input type="text" name="tanya"
                           placeholder="Tanya Viz3D Assistant: rekomendasi paket, estimasi harga, atau cara order..."
                           aria-label="Tanya Virtual Assistant">
                    <button type="submit" class="oranye" title="Tanya Sekarang">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </form>
            </div>
        </div>
    </section>

    {{-- ==================== 6. REVIEW PARA DESAINER & 3D ARTIST (Wireframe 3) ==================== --}}
    <section class="review" id="review" aria-labelledby="judulReviewDesainer">
        <h2 class="judul-seksi mb-3" id="judulReviewDesainer">Review Para Desainer &amp; 3D Artist</h2>

        {{-- Toolbar Pencarian & Filter Bintang 1-5 sesuai Wireframe 3 --}}
        <div class="rv-toolbar">
            <div class="rv-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="inputCariReview" placeholder="Cari ulasan, nama klien, atau nama desainer..." autocomplete="off">
            </div>
            <div class="rv-bintang-filter" role="group" aria-label="Filter Rating Bintang">
                <button type="button" class="rv-filter-btn active" data-bintang="0">Semua</button>
                @for ($b = 1; $b <= 5; $b++)
                    <button type="button" class="rv-filter-btn" data-bintang="{{ $b }}">
                        <i class="fa-regular fa-star"></i>
                        <span>{{ $b }}</span>
                    </button>
                @endfor
            </div>
        </div>

        <div class="rv-slider">
            <button type="button" class="sm-btn" id="btnReviewPrev" aria-label="Review Sebelumnya">
                <i class="fa-solid fa-chevron-left"></i>
            </button>

            <div class="rv-track" id="trackReview">
                @foreach ($daftarReview as $rv)
                    <article class="rv-kartu"
                             data-bintang="{{ $rv['bintang'] }}"
                             data-pencarian="{{ strtolower($rv['judul'] . ' ' . $rv['isi'] . ' ' . $rv['klien'] . ' ' . $rv['desainer']) }}">
                        <i class="fa-solid fa-quote-right rv-kutip" aria-hidden="true"></i>
                        <div class="rv-bintang" aria-label="Rating {{ $rv['bintang'] }} dari 5">
                            @for ($i = 1; $i <= 5; $i++)
                                <i class="{{ $i <= $rv['bintang'] ? 'fa-solid' : 'fa-regular' }} fa-star"></i>
                            @endfor
                        </div>
                        <h3 class="rv-judul">{{ $rv['judul'] }}</h3>
                        <p class="rv-teks">{{ $rv['isi'] }}</p>
                        <div class="rv-klien">
                            <span class="rv-avatar">{{ strtoupper(substr($rv['klien'], 0, 1)) }}</span>
                            <div>
                                <strong>{{ $rv['klien'] }}</strong>
                                <small>{{ $rv['tanggal'] }}</small>
                            </div>
                        </div>
                        <div class="rv-desainer">
                            <i class="fa-solid fa-paintbrush"></i>
                            Desainer: <strong>{{ $rv['desainer'] }}</strong>
                        </div>
                    </article>
                @endforeach
            </div>

            <button type="button" class="sm-btn" id="btnReviewNext" aria-label="Review Berikutnya">
                <i class="fa-solid fa-chevron-right"></i>
            </button>
        </div>
        <p id="reviewKosongMsg" class="text-center text-secondary mt-3" hidden>
            Belum ada ulasan yang cocok dengan filter bintang atau kata kunci tersebut.
        </p>
    </section>

    {{-- ==================== 7. DESAINER & 3D ARTIST KAMI (Wireframe 3) ==================== --}}
    <section class="team-wrap container" id="team" aria-labelledby="judulTimDesainer">
        <h2 class="judul-seksi mb-4" id="judulTimDesainer">Desainer &amp; 3D Artist Kami</h2>

        <div class="team-box">
            <div class="team-grid-5" id="gridDesainerPublik">
                @foreach ($daftarDesainer as $idx => $ds)
                    <article class="desainer-card {{ $idx >= 5 ? 'desainer-ekstra' : '' }}" @if($idx >= 5) hidden @endif>
                        <div class="desainer-card__img">
                            <img src="{{ asset('assets/' . $ds['foto']) }}" alt="{{ $ds['nama'] }}" loading="lazy">
                            <span class="desainer-card__status">{{ $ds['status'] }}</span>
                        </div>
                        <div class="desainer-card__body">
                            <h3 class="desainer-card__name">{{ $ds['nama'] }}</h3>
                            <div class="desainer-card__spec">{{ $ds['spesialisasi'] }}</div>
                            <div class="desainer-card__rating">
                                <i class="fa-solid fa-star"></i>
                                <span>{{ $ds['rating'] }}</span>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="text-center mt-4">
                <button type="button" class="tombol-info d-inline-flex align-items-center gap-2" id="btnToggleDesainer">
                    <span>Selengkapnya</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </button>
            </div>
        </div>
    </section>

    {{-- ==================== 8. FOOTER ==================== --}}
    <footer class="footer-viz">
        <div class="container">
            <div class="row align-items-center gy-4">
                <div class="col-md-7">
                    <h2 class="judul-footer mb-2">Viz<span class="oranye">3D</span> Studio</h2>
                    <address class="mb-0 text-white-50">
                        Platform Layanan Desain Grafis &amp; 3D Modelling Imersif.<br>
                        Jl. Kreatif Digital No. 3, Banjarbaru &bull; support@viz3d.id
                    </address>
                </div>
                <div class="col-md-5">
                    <div class="ikon-footer">
                        <a href="{{ route('publik.assistant') }}" title="Viz3D Assistant"><i class="fa-solid fa-robot"></i></a>
                        <a href="#portofolio" title="Galeri Portofolio"><i class="fa-solid fa-images"></i></a>
                        <a href="#layanan" title="Informasi Layanan"><i class="fa-solid fa-layer-group"></i></a>
                        <a href="{{ route('desainer.portofolio') }}" title="Panel Desainer"><i class="fa-solid fa-user-astronaut"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    {{-- ==================== MODAL 1: JASA 3D MODELLING (Wireframe 3 Kanan Atas) ==================== --}}
    <dialog class="dlg-publik" id="modalJasa3d" aria-labelledby="judulModal3d">
        <div class="dlg-publik__head">
            <h3 id="judulModal3d">Jasa 3D Modelling</h3>
            <button type="button" class="nav-ikon-btn" data-tutup-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="dlg-publik__body">
            <div class="dlg-publik__preview">
                <img src="{{ asset('assets/images/ruang_dapur.png') }}" alt="Pratinjau Jasa 3D Modelling">
            </div>
            <div class="dlg-publik__caption">
                Pemodelan 3D presisi tinggi beserta teksturing, pencahayaan realistis, dan ekspor aset 3D interaktif (.GLB / .OBJ / .BLEND).
            </div>

            <h4 class="h6 fw-bold mb-2">Informasi Layanan Jasa 3D Modelling</h4>
            <p class="text-secondary small mb-2">
                Layanan Jasa 3D Modelling Viz3D membantu bisnis, arsitek, dan kreator memvisualisasikan produk maupun ruang
                secara tiga dimensi sebelum diproduksi. Setiap proyek dikerjakan oleh 3D Artist tersertifikasi dengan kuota
                revisi transparan dan pratinjau 360&deg; langsung di browser.
            </p>
            <strong class="small d-block">Yang bisa kamu pesan:</strong>
            <ul class="dlg-publik__list text-secondary">
                <li><strong>3D Produk &amp; Kemasan:</strong> Botol, elektronik, kuliner, dan mockup katalog interaktif (.GLB).</li>
                <li><strong>3D Interior &amp; Arsitektur:</strong> Ruang rumah, dapur, booth pameran, hingga fasad bangunan komersial.</li>
                <li><strong>3D Karakter &amp; Maskot:</strong> Karakter stylized/low-poly untuk maskot brand, game, atau animasi.</li>
                <li><strong>Paket Tersedia:</strong> Basic (mulai Rp150.000), Standard (Rp350.000), &amp; Premium (Rp750.000).</li>
            </ul>
        </div>
        <div class="dlg-publik__foot">
            <button type="button" class="btn-batal" data-tutup-modal>Kembali</button>
            <a href="#buat-pesanan" class="btn-utama tautan-modul-lain" data-fitur="Buat Pesanan — Jasa 3D Modelling">Buat Pesanan</a>
        </div>
    </dialog>

    {{-- ==================== MODAL 2: JASA DESAIN GRAFIS (Wireframe 3 Kanan Tengah) ==================== --}}
    <dialog class="dlg-publik" id="modalJasaGrafis" aria-labelledby="judulModalGrafis">
        <div class="dlg-publik__head">
            <h3 id="judulModalGrafis">Jasa Desain Grafis</h3>
            <button type="button" class="nav-ikon-btn" data-tutup-modal aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="dlg-publik__body">
            <div class="dlg-publik__preview">
                <img src="{{ asset('assets/images/Dontwsteyourtime.png') }}" alt="Pratinjau Jasa Desain Grafis">
            </div>
            <div class="dlg-publik__caption">
                Solusi desain visual kreatif beresolusi tinggi untuk materi promosi acara, kampanye digital, dan identitas brand.
            </div>

            <h4 class="h6 fw-bold mb-2">Informasi Layanan Jasa Desain Grafis</h4>
            <p class="text-secondary small mb-2">
                Tim Graphic Designer Viz3D merancang komunikasi visual yang kuat, modern, dan tepat sasaran. Seluruh hasil akhir
                diserahkan tanpa kompresi lengkap dengan file sumber (PSD/AI/PDF/PNG) sesuai paket layanan yang Anda pilih.
            </p>
            <strong class="small d-block">Yang bisa kamu pesan:</strong>
            <ul class="dlg-publik__list text-secondary">
                <li><strong>Poster Kreatif &amp; Event:</strong> Poster konser, festival, film, dan pengumuman kegiatan.</li>
                <li><strong>Banner &amp; Media Sosial:</strong> Banner promosi komersial, kampanye edukasi, dan feed iklan.</li>
                <li><strong>Logo &amp; Identitas Brand:</strong> Desain logo orisinal beserta panduan palet warna &amp; tipografi.</li>
                <li><strong>Paket Tersedia:</strong> Basic (mulai Rp75.000), Standard (Rp175.000), &amp; Premium (Rp350.000).</li>
            </ul>
        </div>
        <div class="dlg-publik__foot">
            <button type="button" class="btn-batal" data-tutup-modal>Kembali</button>
            <a href="#buat-pesanan" class="btn-utama tautan-modul-lain" data-fitur="Buat Pesanan — Jasa Desain Grafis">Buat Pesanan</a>
        </div>
    </dialog>

    {{-- ==================== MODAL 3: GALERI BENTO PORTOFOLIO KAMI (Wireframe 3 Kanan) ==================== --}}
    <dialog class="dlg-publik lebar" id="modalGaleriBento" aria-labelledby="judulModalGaleriBento">
        <div class="dlg-publik__head">
            <h3 id="judulModalGaleriBento">Portofolio Kami</h3>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <div class="filter-tabs" id="tabFilterBento" role="tablist" aria-label="Filter Kategori Portofolio">
                    <button type="button" class="filter-tab active" data-filter="Semua">Semua</button>
                    <button type="button" class="filter-tab" data-filter="Desain Grafis">Desain Grafis</button>
                    <button type="button" class="filter-tab" data-filter="Poster">Poster</button>
                    <button type="button" class="filter-tab" data-filter="Banner">Banner</button>
                    <button type="button" class="filter-tab" data-filter="3D">3D</button>
                </div>
                <button type="button" class="nav-ikon-btn" data-tutup-modal aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
        <div class="dlg-publik__body">
            <div class="bento" id="gridBentoPortofolio">
                @foreach ($bentoPortofolio as $karya)
                    @php
                        $is3d = $karya['tipe'] === '3d';
                        $urlFile = asset('assets/' . $karya['file']);
                    @endphp
                    <div class="gallery-item {{ $karya['ukuran'] }}"
                         data-kategori="{{ $karya['kategori'] }}"
                         data-sub="{{ $karya['sub'] }}"
                         data-judul="{{ $karya['judul'] }}"
                         data-desainer="{{ $karya['desainer'] }}"
                         data-deskripsi="{{ $karya['deskripsi'] }}"
                         data-url="{{ $urlFile }}"
                         data-tipe="{{ $karya['tipe'] }}">
                        @if ($is3d)
                            <span class="badge-3d"><i class="fa-solid fa-cube"></i> 3D Interaktif</span>
                            <model-viewer src="{{ $urlFile }}"
                                          @if(!empty($karya['poster'])) poster="{{ asset('assets/' . $karya['poster']) }}" @endif
                                          alt="{{ $karya['judul'] }}"
                                          camera-controls
                                          auto-rotate></model-viewer>
                        @else
                            <img src="{{ $urlFile }}" alt="{{ $karya['judul'] }}" loading="lazy">
                        @endif
                        <div class="item-info">
                            <span class="item-tag">{{ $karya['sub'] }}</span>
                            <h3 class="mt-1">{{ $karya['judul'] }}</h3>
                            <p>{{ $karya['deskripsi'] }}</p>
                            <small class="text-white-50">Oleh {{ $karya['desainer'] }}</small>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="dlg-publik__foot justify-content-between">
            <span class="small text-secondary">Klik kartu karya untuk melihat detail penuh atau putar model 3D.</span>
            <button type="button" class="btn-batal" data-tutup-modal>Tutup</button>
        </div>
    </dialog>

@endsection

@push('skrip')
    <script src="{{ asset('assets/js/publik-beranda.js') }}"></script>
@endpush
