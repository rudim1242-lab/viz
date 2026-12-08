@extends('layout.publik')

@php
    $formatRupiah = fn ($angka) => 'Rp ' . number_format((int) $angka, 0, ',', '.');
    $porto3dUtama = $porto3d->first(fn ($p) => ($p->tipe_file ?? '') === '3d') ?? $porto3d->first();
@endphp

@section('konten')

    {{-- ==================== 1. HERO & CAROUSEL ==================== --}}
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
                <h1 class="judul-selamat">Wujudkan Visual <span id="heroTeksKetik"><span style="color:#00B7CD;">Desain Grafis</span> &amp; <span class="oranye">3D</span> Impianmu</span><span class="kursor-ketik" aria-hidden="true"></span></h1>
                <p class="teks-selamat">
                    Studio kreatif jasa Desain Grafis dan 3D Modelling profesional. Konsultasikan kebutuhan visualmu bersama
                    Viz3D Assistant dan pantau progres pengerjaan secara transparan.
                </p>
                <a href="{{ route('klien.pesanan.buat') }}" class="tombol-order">
                    <i class="fa-solid fa-bag-shopping"></i>
                    <span>Buat Pesanan</span>
                </a>
            </div>
        </div>
    </section>

    {{-- ==================== 2. STATISTIK STUDIO (4 Kotak Wireframe 3 — Data DB) ==================== --}}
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

    {{-- ==================== 3. INFORMASI LAYANAN (S5-1-a & S4-1-a — Data DB katalog_layanan) ==================== --}}
    <section class="info-jasa container" id="layanan" aria-labelledby="judulInfoLayanan">
        <h2 class="judul-seksi" id="judulInfoLayanan">Informasi Layanan</h2>
        <p class="intro-seksi mx-auto">
            Pilih layanan kreatif aktif dari katalog Viz3D sesuai kebutuhan brand, promosi acara, maupun visualisasi produk dan arsitektur 3D Anda.
        </p>

        <div class="row g-4 justify-content-center">
            {{-- Kartu 1: Desain Grafis --}}
            <div class="col-md-6 col-lg-5">
                <article class="kartu-info">
                    <img src="{{ asset('assets/images/Dontwsteyourtime.png') }}" alt="Layanan Desain Grafis">
                    <div class="isi text-start">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <h3 class="mb-0">Desain Grafis</h3>
                            <span class="badge text-bg-light border">{{ $layananGrafis->count() }} Paket Aktif</span>
                        </div>
                        @if ($layananGrafis->isNotEmpty())
                            <p class="text-secondary mb-2">
                                {{ $layananGrafis->first()->deskripsi }}
                            </p>
                            <div class="small fw-semibold mb-2">
                                Mulai dari <span class="oranye">{{ $formatRupiah($layananGrafis->min('harga')) }}</span>
                                &bull; Estimasi {{ $layananGrafis->min('estimasi_hari') }} hari
                            </div>
                        @else
                            <p class="text-secondary">
                                Belum ada paket layanan Desain Grafis aktif pada katalog saat ini.
                            </p>
                        @endif
                        <div class="d-flex justify-content-end mt-2">
                            <button type="button" class="tombol-info d-inline-flex align-items-center gap-2"
                                    data-buka-modal="modalJasaGrafis">
                                <span>Lihat Detail Info</span>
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
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                            <h3 class="mb-0">3D Modelling</h3>
                            <span class="badge text-bg-light border">{{ $layanan3d->count() }} Paket Aktif</span>
                        </div>
                        @if ($layanan3d->isNotEmpty())
                            <p class="text-secondary mb-2">
                                {{ $layanan3d->first()->deskripsi }}
                            </p>
                            <div class="small fw-semibold mb-2">
                                Mulai dari <span class="oranye">{{ $formatRupiah($layanan3d->min('harga')) }}</span>
                                &bull; Estimasi {{ $layanan3d->min('estimasi_hari') }} hari
                            </div>
                        @else
                            <p class="text-secondary">
                                Belum ada paket layanan 3D Modelling aktif pada katalog saat ini.
                            </p>
                        @endif
                        <div class="d-flex justify-content-end mt-2">
                            <button type="button" class="tombol-info d-inline-flex align-items-center gap-2"
                                    data-buka-modal="modalJasa3d">
                                <span>Lihat Detail Info</span>
                                <i class="fa-solid fa-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- ==================== 4. PORTOFOLIO KAMI (S5-1-b & S4-1-b — Data DB mengelola_portofolio + users aktif) ==================== --}}
    <section class="container py-4" id="portofolio" aria-labelledby="judulPortofolioKami">
        <h2 class="judul-seksi mb-4" id="judulPortofolioKami">Portofolio Kami</h2>

        <div class="row g-4">
            {{-- Sorotan Desain Grafis --}}
            <div class="col-lg-7 kol-kartu">
                <article class="kartu-studio d-flex flex-column">
                    <h3 class="h4 fw-bold text-center mb-3">Desain Grafis</h3>
                    <div class="preview grid-porto flex-grow-1" id="previewKolaseGrafis">
                        @forelse ($portoGrafis as $pg)
                            <img src="{{ asset($pg->file_karya) }}"
                                 alt="{{ $pg->nama_karya }}"
                                 title="{{ $pg->nama_karya }} — oleh {{ $pg->nama_desainer ?? 'Desainer Viz3D' }}">
                        @empty
                            <div class="d-flex flex-column align-items-center justify-content-center text-secondary p-4 text-center" style="grid-column:1 / -1;min-height:220px;">
                                <i class="fa-regular fa-images fs-2 mb-2"></i>
                                <p class="mb-0 small">Belum ada karya Desain Grafis yang dipublikasikan.</p>
                            </div>
                        @endforelse
                        @if ($portoGrafis->isNotEmpty())
                            <button type="button" class="btn-perbesar" data-layar-penuh="previewKolaseGrafis" title="Layar Penuh">
                                <i class="fa-solid fa-expand"></i>
                            </button>
                        @endif
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        <a href="{{ route('publik.portofolio', ['kategori' => 'Desain Grafis']) }}"
                           class="tombol-info d-inline-flex align-items-center gap-2 text-decoration-none">
                            <span>Lihat Lebih Banyak</span>
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    </div>
                </article>
            </div>

            {{-- Sorotan 3D Modelling --}}
            <div class="col-lg-5 kol-kartu">
                <article class="kartu-studio d-flex flex-column">
                    <h3 class="h4 fw-bold text-center mb-3">3D Modelling</h3>
                    <div class="preview flex-grow-1" id="preview3dUtama">
                        @if ($porto3dUtama)
                            @if (($porto3dUtama->tipe_file ?? '') === '3d')
                                <model-viewer src="{{ asset($porto3dUtama->file_karya) }}"
                                              alt="{{ $porto3dUtama->nama_karya }}"
                                              camera-controls
                                              auto-rotate
                                              shadow-intensity="1"></model-viewer>
                            @else
                                <img src="{{ asset($porto3dUtama->file_karya) }}"
                                     alt="{{ $porto3dUtama->nama_karya }}"
                                     style="width:100%;height:100%;object-fit:cover;">
                            @endif
                            <button type="button" class="btn-perbesar" data-layar-penuh="preview3dUtama" title="Layar Penuh 3D">
                                <i class="fa-solid fa-expand"></i>
                            </button>
                        @else
                            <div class="d-flex flex-column align-items-center justify-content-center text-secondary p-4 text-center h-100" style="min-height:220px;">
                                <i class="fa-solid fa-cube fs-2 mb-2"></i>
                                <p class="mb-0 small">Belum ada karya 3D Modelling yang dipublikasikan.</p>
                            </div>
                        @endif
                    </div>
                    @if ($porto3dUtama)
                        <div class="small text-secondary mt-2">
                            <strong>{{ $porto3dUtama->nama_karya }}</strong> &bull; Oleh {{ $porto3dUtama->nama_desainer ?? 'Desainer Viz3D' }}
                        </div>
                    @endif
                    <div class="d-flex justify-content-end mt-3">
                        <a href="{{ route('publik.portofolio', ['kategori' => '3D Modelling']) }}"
                           class="tombol-info d-inline-flex align-items-center gap-2 text-decoration-none">
                            <span>Lihat Lebih Banyak</span>
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- ==================== 5. VIRTUAL ASSISTANT BAR (S5-2-a & S4-4-a — Status dari DB) ==================== --}}
    <section class="va-slot container" id="slotVirtualAssistant" aria-label="Bilah Cepat Virtual Assistant">
        <div class="va-bar" id="barVirtualAssistant">
            <div class="va-isi">
                <h2 class="va-label fw-bold">Virtual Assistant</h2>
                @if ($chatbotAktif)
                    <form class="kotak-chat shadow-sm" action="{{ route('publik.assistant') }}" method="GET">
                        <i class="fa-solid fa-wand-magic-sparkles oranye"></i>
                        <input type="text" name="tanya"
                               placeholder="Tanya Viz3D Assistant: rekomendasi paket, estimasi harga, atau cara order..."
                               aria-label="Tanya Virtual Assistant">
                        <button type="submit" class="oranye" title="Tanya Sekarang">
                            <i class="fa-solid fa-paper-plane"></i>
                        </button>
                    </form>
                @else
                    <div class="kotak-chat shadow-sm" style="opacity:.85;">
                        <i class="fa-solid fa-circle-pause text-secondary"></i>
                        <input type="text" disabled
                               placeholder="Layanan Virtual Assistant sedang dinonaktifkan sementara oleh Admin."
                               aria-label="Virtual Assistant Nonaktif">
                        <a href="{{ route('publik.assistant') }}" class="text-secondary text-decoration-none small fw-semibold px-2">Info</a>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- ==================== 6. REVIEW PARA DESAINER & 3D ARTIST (Wireframe 3 — Data DB pesanan) ==================== --}}
    @php
        $rataRatingStudio = (float) ($ringkasanRating['rata_rating'] ?? 0);
        $totalUlasanStudio = (int) ($ringkasanRating['total_ulasan'] ?? 0);
    @endphp
    <section class="review" id="review" aria-labelledby="judulReviewDesainer">
        <h2 class="judul-seksi mb-2" id="judulReviewDesainer">Review Para Desainer &amp; 3D Artist</h2>

        {{-- Ringkasan Skor Rata-rata & Jumlah Ulasan dari MySQL --}}
        <div class="d-flex align-items-center justify-content-center flex-wrap gap-2 mb-4">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-2 rounded-pill bg-white border shadow-sm">
                <span class="rv-bintang mb-0" style="font-size:1rem;">
                    @for ($s = 1; $s <= 5; $s++)
                        <i class="{{ $s <= round($rataRatingStudio) ? 'fa-solid' : 'fa-regular' }} fa-star"></i>
                    @endfor
                </span>
                @if ($totalUlasanStudio > 0)
                    <strong class="text-dark">{{ number_format($rataRatingStudio, 1) }} / 5.0</strong>
                    <span class="text-secondary small">({{ $totalUlasanStudio }} ulasan klien)</span>
                @else
                    <strong class="text-dark">0.0 / 5.0</strong>
                    <span class="text-secondary small">(Belum ada ulasan)</span>
                @endif
            </div>
        </div>

        @if (isset($daftarUlasan) && $daftarUlasan->isNotEmpty())
            {{-- Toolbar Pencarian & Filter Bintang sesuai Wireframe 3 --}}
            <div class="rv-toolbar">
                <div class="rv-cari">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="search" id="inputCariReview" placeholder="Cari ulasan berdasarkan nama desainer, layanan, atau kata kunci..." autocomplete="off">
                </div>
                <div class="rv-bintang-filter" role="group" aria-label="Filter rating bintang">
                    <button type="button" class="rv-filter-btn active" data-bintang="0">Semua</button>
                    @for ($b = 5; $b >= 1; $b--)
                        <button type="button" class="rv-filter-btn" data-bintang="{{ $b }}">
                            <i class="fa-solid fa-star"></i> {{ $b }}
                        </button>
                    @endfor
                </div>
            </div>

            {{-- Slider Kartu Ulasan --}}
            <div class="rv-slider">
                <button type="button" class="nav-ikon-btn" id="btnReviewPrev" aria-label="Ulasan Sebelumnya">
                    <i class="fa-solid fa-chevron-left"></i>
                </button>

                <div class="rv-track" id="trackReview">
                    @foreach ($daftarUlasan as $rv)
                        @php
                            $teksCari = strtolower(trim(
                                ($rv->nama_desainer ?? '') . ' ' .
                                ($rv->nama_klien ?? '') . ' ' .
                                ($rv->judul_layanan ?? '') . ' ' .
                                ($rv->nama_proyek ?? '') . ' ' .
                                ($rv->ulasan_desainer ?? '')
                            ));
                        @endphp
                        <article class="rv-kartu" data-bintang="{{ $rv->rating_desainer }}" data-pencarian="{{ $teksCari }}">
                            <i class="fa-solid fa-quote-right rv-kutip" aria-hidden="true"></i>

                            <div class="rv-bintang" aria-label="Rating {{ $rv->rating_desainer }} dari 5 bintang">
                                @for ($s = 1; $s <= 5; $s++)
                                    <i class="{{ $s <= $rv->rating_desainer ? 'fa-solid' : 'fa-regular' }} fa-star"></i>
                                @endfor
                            </div>

                            <h3 class="rv-judul">{{ $rv->judul_layanan }}</h3>
                            <p class="rv-teks">
                                {{ $rv->ulasan_desainer !== '' ? '“' . $rv->ulasan_desainer . '”' : 'Klien memberikan rating kepuasan ' . $rv->rating_desainer . '/5 bintang untuk hasil desain ini.' }}
                            </p>

                            <div class="rv-klien">
                                <span class="rv-avatar">{{ strtoupper(substr($rv->nama_klien, 0, 2)) }}</span>
                                <div>
                                    <strong>{{ $rv->nama_klien }}</strong>
                                    <small>{{ $rv->nama_proyek }}</small>
                                </div>
                            </div>

                            <div class="rv-desainer">
                                <i class="fa-solid fa-palette"></i>
                                Desainer: <strong>{{ $rv->nama_desainer }}</strong>
                            </div>
                        </article>
                    @endforeach
                </div>

                <button type="button" class="nav-ikon-btn" id="btnReviewNext" aria-label="Ulasan Berikutnya">
                    <i class="fa-solid fa-chevron-right"></i>
                </button>
            </div>

            <p class="text-center text-secondary mt-3 mb-0" id="reviewKosongMsg" hidden>
                Tidak ada ulasan yang cocok dengan filter atau pencarian Anda.
            </p>
        @else
            <p class="text-center text-secondary mb-0">
                Ulasan klien yang telah menyelesaikan pesanan akan tampil otomatis di bagian ini.
            </p>
        @endif
    </section>

    {{-- ==================== 7. DESAINER & 3D ARTIST KAMI (Wireframe 3 — Data DB users aktif + rating pesanan) ==================== --}}
    <section class="team-wrap container" id="team" aria-labelledby="judulTimDesainer">
        <h2 class="judul-seksi mb-4" id="judulTimDesainer">Desainer &amp; 3D Artist Kami</h2>

        <div class="team-box">
            @if ($daftarDesainer->isNotEmpty())
                <div class="team-grid-5" id="gridDesainerPublik">
                    @foreach ($daftarDesainer as $idx => $ds)
                        <article class="desainer-card {{ $idx >= 5 ? 'desainer-ekstra' : '' }}" @if($idx >= 5) hidden @endif>
                            <div class="desainer-card__img d-flex align-items-center justify-content-center" style="background:#f3f4f6;min-height:170px;">
                                <span style="width:68px;height:68px;border-radius:50%;background:#111827;color:#fff;display:grid;place-items:center;font-size:1.4rem;font-weight:700;">
                                    {{ strtoupper(substr($ds->name, 0, 2)) }}
                                </span>
                                <span class="desainer-card__status">{{ $ds->status_ketersediaan ?? 'Tersedia' }}</span>
                            </div>
                            <div class="desainer-card__body">
                                <h3 class="desainer-card__name">{{ $ds->name }}</h3>
                                <div class="desainer-card__spec">{{ $ds->spesialisasi ?: 'Desain Grafis & 3D' }}</div>
                                <div class="desainer-card__rating">
                                    @if ((int) ($ds->total_ulasan ?? 0) > 0)
                                        <i class="fa-solid fa-star"></i>
                                        <span>{{ number_format((float) $ds->rata_rating, 1) }}</span>
                                        <small class="text-secondary fw-normal">({{ (int) $ds->total_ulasan }} ulasan)</small>
                                    @else
                                        <i class="fa-regular fa-star"></i>
                                        <span class="text-secondary fw-normal">Belum ada ulasan</span>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($daftarDesainer->count() > 5)
                    <div class="text-center mt-4">
                        <button type="button" class="tombol-info d-inline-flex align-items-center gap-2" id="btnToggleDesainer">
                            <span>Selengkapnya</span>
                            <i class="fa-solid fa-chevron-down"></i>
                        </button>
                    </div>
                @endif
            @else
                <p class="text-center text-secondary mb-0 py-3">
                    Belum ada akun desainer aktif yang terdaftar di basis data.
                </p>
            @endif
        </div>
    </section>

    {{-- ==================== 8. FOOTER ==================== --}}
    <footer class="footer-viz">
        <div class="container">
            <div class="row align-items-center gy-4">
                <div class="col-md-7">
                    <h2 class="judul-footer mb-2"><span style="color:#00B7CD;">Viz</span><span class="oranye">3D</span> Studio</h2>
                    <address class="mb-0 text-white-50">
                        Platform Layanan Desain Grafis &amp; 3D Modelling Imersif.<br>
                        Jl. Kreatif Digital No. 3, Banjarbaru &bull; support@viz3d.id
                    </address>
                </div>
                <div class="col-md-5">
                    <div class="ikon-footer">
                        <a href="{{ route('publik.assistant') }}" title="Viz3D Assistant"><i class="fa-solid fa-robot"></i></a>
                        <a href="{{ route('publik.portofolio') }}" title="Galeri Portofolio"><i class="fa-solid fa-images"></i></a>
                        <a href="#layanan" title="Informasi Layanan"><i class="fa-solid fa-layer-group"></i></a>
                        <a href="{{ route('desainer.portofolio') }}" title="Panel Desainer"><i class="fa-solid fa-user-astronaut"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    {{-- ==================== MODAL 1: JASA 3D MODELLING (Dinamis dari katalog_layanan) ==================== --}}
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

            <h4 class="h6 fw-bold mb-2">Daftar Paket Layanan 3D Modelling Aktif</h4>
            @if ($layanan3d->isNotEmpty())
                <ul class="dlg-publik__list text-secondary" style="list-style:none;padding-left:0;">
                    @foreach ($layanan3d as $lay)
                        <li class="p-3 mb-2 rounded-3 border bg-light">
                            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                                <strong class="text-dark">{{ $lay->nama_layanan }}</strong>
                                <span class="fw-bold oranye">{{ $formatRupiah($lay->harga) }}</span>
                            </div>
                            <p class="small text-secondary mb-1 mt-1">{{ $lay->deskripsi }}</p>
                            <small class="text-muted">
                                <i class="fa-regular fa-clock me-1"></i>Estimasi pengerjaan: {{ $lay->estimasi_hari }} hari kerja
                            </small>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-secondary small">Belum ada layanan 3D Modelling aktif yang ditambahkan oleh Admin.</p>
            @endif
        </div>
        <div class="dlg-publik__foot">
            <button type="button" class="btn-batal" data-tutup-modal>Kembali</button>
            <a href="{{ route('klien.pesanan.buat', ['kategori' => '3D Modelling']) }}" class="btn-utama">Order Sekarang</a>
        </div>
    </dialog>

    {{-- ==================== MODAL 2: JASA DESAIN GRAFIS (Dinamis dari katalog_layanan) ==================== --}}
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

            <h4 class="h6 fw-bold mb-2">Daftar Paket Layanan Desain Grafis Aktif</h4>
            @if ($layananGrafis->isNotEmpty())
                <ul class="dlg-publik__list text-secondary" style="list-style:none;padding-left:0;">
                    @foreach ($layananGrafis as $lay)
                        <li class="p-3 mb-2 rounded-3 border bg-light">
                            <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                                <strong class="text-dark">{{ $lay->nama_layanan }}</strong>
                                <span class="fw-bold oranye">{{ $formatRupiah($lay->harga) }}</span>
                            </div>
                            <p class="small text-secondary mb-1 mt-1">{{ $lay->deskripsi }}</p>
                            <small class="text-muted">
                                <i class="fa-regular fa-clock me-1"></i>Estimasi pengerjaan: {{ $lay->estimasi_hari }} hari kerja
                            </small>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-secondary small">Belum ada layanan Desain Grafis aktif yang ditambahkan oleh Admin.</p>
            @endif
        </div>
        <div class="dlg-publik__foot">
            <button type="button" class="btn-batal" data-tutup-modal>Kembali</button>
            <a href="{{ route('klien.pesanan.buat', ['kategori' => 'Desain Grafis']) }}" class="btn-utama">Order Sekarang</a>
        </div>
    </dialog>

@endsection

@push('skrip')
    <script src="{{ asset('assets/js/publik-beranda.js') }}"></script>
@endpush
