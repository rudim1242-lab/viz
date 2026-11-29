@extends('layout.publik')

@php
    $judul = 'Portofolio Kami — Viz3D Studio';
    $kategoriAwal = request()->query('kategori', 'Semua');

    // Data Dummy Galeri Bento Portofolio (S5-1-b & S4-1-b)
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
@endphp

@section('konten')
    <main class="gallery-wrap container" id="halamanPortofolioPublik" data-kategori-awal="{{ $kategoriAwal }}">
        {{-- Header Portofolio Kami & Tab Filter Kategori sesuai Wireframe 3 --}}
        <div class="gallery-head">
            <div>
                <h1 class="gallery-title">Portofolio Kami</h1>
                <p class="gallery-sub text-secondary">
                    Kumpulan karya pilihan Desain Grafis dan 3D Modelling dari tim desainer Viz3D.
                </p>
            </div>

            <div class="filter-tabs" id="tabFilterBento" role="tablist" aria-label="Filter Kategori Portofolio">
                @foreach (['Semua', 'Desain Grafis', 'Poster', 'Banner', '3D'] as $tab)
                    <button type="button"
                            class="filter-tab {{ $kategoriAwal === $tab ? 'active' : '' }}"
                            data-filter="{{ $tab }}">{{ $tab }}</button>
                @endforeach
            </div>
        </div>

        {{-- Grid Bento Karya Portofolio --}}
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

        <div class="gallery-more">
            <a href="{{ route('publik.beranda') }}" class="btn-batal">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali ke Beranda</span>
            </a>
        </div>
    </main>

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
                        <a href="{{ route('publik.portofolio') }}" title="Galeri Portofolio"><i class="fa-solid fa-images"></i></a>
                        <a href="{{ route('publik.beranda') }}#layanan" title="Informasi Layanan"><i class="fa-solid fa-layer-group"></i></a>
                        <a href="{{ route('desainer.portofolio') }}" title="Panel Desainer"><i class="fa-solid fa-user-astronaut"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </footer>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/publik-beranda.js') }}"></script>
@endpush
