@extends('layout.publik')

@section('konten')
    <main class="gallery-wrap container" id="halamanPortofolioPublik" data-kategori-awal="{{ $kategoriAwal }}">
        {{-- Header Portofolio Kami & Tab Filter Kategori sesuai Wireframe 3 --}}
        <div class="gallery-head">
            <div>
                <h1 class="gallery-title">Portofolio Kami</h1>
                <p class="gallery-sub text-secondary">
                    Kumpulan karya pilihan Desain Grafis dan 3D Modelling dari tim desainer aktif Viz3D.
                </p>
            </div>

            <div class="filter-tabs" id="tabFilterBento" role="tablist" aria-label="Filter Kategori Portofolio">
                @foreach (['Semua', 'Desain Grafis', '3D Modelling'] as $tab)
                    <button type="button"
                            class="filter-tab {{ $kategoriAwal === $tab ? 'active' : '' }}"
                            data-filter="{{ $tab }}">{{ $tab }}</button>
                @endforeach
            </div>
        </div>

        {{-- Grid Bento Karya Portofolio (100% dari DB mengelola_portofolio + users aktif) --}}
        @if ($daftarPortofolio->isNotEmpty())
            <div class="bento" id="gridBentoPortofolio">
                @foreach ($daftarPortofolio as $karya)
                    @php
                        $is3d = ($karya->tipe_file ?? '') === '3d';
                        $urlFile = asset($karya->file_karya);
                        $namaDesainer = $karya->nama_desainer ?? 'Desainer Viz3D';
                    @endphp
                    <div class="gallery-item"
                         data-kategori="{{ $karya->kategori }}"
                         data-sub="{{ $karya->kategori }}"
                         data-judul="{{ $karya->nama_karya }}"
                         data-desainer="{{ $namaDesainer }}"
                         data-deskripsi="{{ $karya->deskripsi }}"
                         data-url="{{ $urlFile }}"
                         data-tipe="{{ $is3d ? '3d' : 'image' }}">
                        @if ($is3d)
                            <span class="badge-3d"><i class="fa-solid fa-cube"></i> 3D Interaktif</span>
                            <model-viewer src="{{ $urlFile }}"
                                          alt="{{ $karya->nama_karya }}"
                                          camera-controls
                                          auto-rotate></model-viewer>
                        @else
                            <img src="{{ $urlFile }}" alt="{{ $karya->nama_karya }}" loading="lazy">
                        @endif

                        <div class="item-info">
                            <span class="item-tag">{{ $karya->kategori }}</span>
                            <h3 class="mt-1">{{ $karya->nama_karya }}</h3>
                            <p>{{ $karya->deskripsi }}</p>
                            <small class="text-white-50">Oleh {{ $namaDesainer }}</small>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-center py-5 text-secondary bg-white rounded-4 border">
                <i class="fa-regular fa-images fs-1 mb-2 d-block"></i>
                <p class="mb-0">Belum ada karya portofolio dari desainer aktif saat ini.</p>
            </div>
        @endif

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
