@extends('layout.publik')

@section('body_class', 'ap-page')

@php
    $judul = 'Viz3D Assistant — Konsultasi & Rekomendasi Paket Layanan';

    // Basis Pengetahuan Dummy ChatBot (FAQ & Rekomendasi Paket — S5-2-a & S4-4-a)
    $faqChatbot = [
        [
            'id'         => 'paket',
            'kategori'   => 'Semua Layanan',
            'kata_kunci' => ['paket', 'rekomendasi', 'harga', 'biaya', 'tarif', 'basic', 'standard', 'premium', 'murah'],
            'pertanyaan' => 'Apa saja rekomendasi paket dan kisaran harga layanan di Viz3D?',
            'jawaban'    => "Viz3D menyediakan 3 tingkatan paket untuk **Desain Grafis** maupun **3D Modelling**:\n\n• **Paket Basic** (Desain Grafis Rp75.000 | 3D Modelling Rp150.000) — Cocok untuk kebutuhan tunggal cepat, 1x kuota revisi, resolusi standar.\n• **Paket Standard ⭐ Paling Populer** (Desain Grafis Rp175.000 | 3D Modelling Rp350.000) — Termasuk 3x kuota revisi, file master beresolusi tinggi, dan tekstur lengkap.\n• **Paket Premium** (Desain Grafis Rp350.000 | 3D Modelling Rp750.000) — Prioritas pengerjaan, 5x kuota revisi, seluruh file sumber (.PSD/.AI/.BLEND/.GLB) tanpa kompresi.",
            'paket'      => [
                'nama'     => 'Paket Standard (Desain Grafis / 3D Modelling)',
                'harga'    => 'Rp175.000 – Rp350.000',
                'estimasi' => '2 – 4 Hari Kerja • 3x Kuota Revisi',
            ],
        ],
        [
            'id'         => 'kategori',
            'kategori'   => 'Semua Layanan',
            'kata_kunci' => ['kategori', 'layanan', 'jasa', 'apa saja', 'jenis'],
            'pertanyaan' => 'Kategori layanan apa saja yang tersedia di Viz3D?',
            'jawaban'    => "Kami melayani dua kategori utama:\n\n1. **Jasa Desain Grafis:** Poster event/festival, banner kampanye & promosi sosmed, logo & identitas brand, serta artwork ilustrasi.\n2. **Jasa 3D Modelling:** Visualisasi 3D interior & arsitektur bangunan, 3D produk/kemasan komersial, karakter maskot 3D, serta ekspor model 3D interaktif (**.GLB**) untuk web.",
            'paket'      => [
                'nama'     => 'Katalog Layanan Desain Grafis & 3D Modelling',
                'harga'    => 'Mulai Rp75.000',
                'estimasi' => 'Pilih desainer otomatis atau pilih sendiri',
            ],
        ],
        [
            'id'         => 'cara_order',
            'kategori'   => 'Semua Layanan',
            'kata_kunci' => ['cara order', 'pesan', 'pemesanan', 'langkah', 'bayar', 'pembayaran', 'qris', 'transfer'],
            'pertanyaan' => 'Bagaimana cara melakukan pemesanan dan pembayaran di Viz3D?',
            'jawaban'    => "Alur pemesanan di Viz3D sangat mudah melalui **5 Langkah Wizard**:\n\n1. **Pilih Layanan:** Tentukan kategori (Desain Grafis / 3D Modelling), jenis pekerjaan, dan paket (Basic/Standard/Premium).\n2. **Brief Projek:** Isi nama proyek, deskripsi, tenggat waktu, format hasil, serta pilih desainer (**Otomatis** atau **Pilih Sendiri**).\n3. **Referensi:** Unggah file contoh atau lampirkan link referensi.\n4. **Periksa Pesanan:** Tinjau ringkasan pesanan sebelum membayar.\n5. **Pembayaran:** Bayar via **Transfer Bank**, **E-Wallet**, atau **QRIS**, lalu dapatkan **No. Pesanan** untuk melacak progres secara real-time.",
            'paket'      => null,
        ],
        [
            'id'         => '3d_glb',
            'kategori'   => '3D Modelling',
            'kata_kunci' => ['3d', 'modelling', 'interior', 'dapur', 'bangunan', 'produk', 'karakter', 'glb', 'blender', 'render'],
            'pertanyaan' => 'Saya butuh pembuatan model 3D produk atau render interior ruangan, paket mana yang cocok?',
            'jawaban'    => "Untuk kebutuhan **3D Modelling** (produk, karakter, maupun interior arsitektur), kami merekomendasikan:\n\n• Jika hanya butuh **1 objek 3D sederhana / kemasan produk** → pilih **3D Basic (Rp150.000)**.\n• Jika butuh **model 3D bertekstur lengkap (.GLB) atau render interior ruangan** → pilih **3D Standard (Rp350.000)**.\n• Jika butuh **adegan 3D kompleks, fasad bangunan, atau aset siap animasi + file .BLEND asli** → pilih **3D Premium (Rp750.000)**.",
            'paket'      => [
                'nama'     => '3D Modelling — Paket Standard (.GLB & Render HD)',
                'harga'    => 'Rp350.000',
                'estimasi' => 'Estimasi 3 – 4 Hari • 3x Kuota Revisi',
            ],
        ],
        [
            'id'         => 'grafis_poster',
            'kategori'   => 'Desain Grafis',
            'kata_kunci' => ['poster', 'banner', 'logo', 'grafis', 'promosi', 'event', 'festival', 'instagram'],
            'pertanyaan' => 'Saya ingin pesan desain poster acara dan banner promosi, berapa harganya?',
            'jawaban'    => "Untuk pembuatan **Poster Acara / Banner Promosi** di kategori **Desain Grafis**:\n\n• **Grafis Basic (Rp75.000):** 1 ukuran desain siap unggah (PNG/JPG HD), 1x revisi, selesai 1-2 hari.\n• **Grafis Standard (Rp175.000):** Desain utama + adaptasi ukuran feed/story, 3x revisi, termasuk file cetak PDF/PNG tanpa kompresi.\n• **Grafis Premium (Rp350.000):** Paket kampanye lengkap + file master editable (PSD/AI) dan 5x kuota revisi.",
            'paket'      => [
                'nama'     => 'Desain Grafis — Paket Standard (Poster & Banner)',
                'harga'    => 'Rp175.000',
                'estimasi' => 'Estimasi 2 Hari • 3x Kuota Revisi',
            ],
        ],
        [
            'id'         => 'revisi',
            'kategori'   => 'Semua Layanan',
            'kata_kunci' => ['revisi', 'kuota', 'komplain', 'refund', 'garansi'],
            'pertanyaan' => 'Bagaimana ketentuan revisi dan isi ulang kuota revisi jika belum puas?',
            'jawaban'    => "Setiap pesanan mendapatkan kuota revisi sesuai paket (Basic 1x, Standard 3x, Premium 5x). Saat desainer mengunggah **Hasil Awal**, Anda dapat meninjau pratinjaunya:\n\n• Klik **Ajukan Revisi** dan tuliskan catatan perbaikan jika ada bagian yang perlu disesuaikan.\n• Jika kuota revisi habis, Anda dapat membeli **Isi Ulang Kuota** (Kuota Biasa / Kuota Extra) langsung dari halaman tinjau hasil.\n• Jika terjadi kendala serius, tersedia fitur **Ajukan Komplain** untuk evaluasi *Re-assign Desainer* atau *Refund* oleh Admin.",
            'paket'      => null,
        ],
    ];

    $riwayatAwal = [
        ['id' => 'paket',         'judul' => 'Rekomendasi Paket & Harga Viz3D', 'inisial' => 'RP', 'warna' => 'or'],
        ['id' => '3d_glb',        'judul' => 'Konsultasi 3D Interior & File .GLB', 'inisial' => '3D', 'warna' => 'cy'],
        ['id' => 'grafis_poster', 'judul' => 'Desain Poster Festival & Banner', 'inisial' => 'DG', 'warna' => 'hi'],
        ['id' => 'revisi',        'judul' => 'Ketentuan Kuota Revisi & Garansi', 'inisial' => 'KR', 'warna' => 'cy'],
    ];
@endphp

@section('konten')
<div class="ap-wrap" id="halamanAssistant"
     data-faq='@json($faqChatbot)'
     data-tanya-awal="{{ request()->query('tanya', '') }}">

    <div class="ap-app">
        {{-- ===== Rel Ikon Samping Kiri (.ap-rail) ===== --}}
        <aside class="ap-rail" aria-label="Pintasan Ikon Assistant">
            <span class="ap-orb" title="Viz3D Assistant AI"></span>

            <a href="{{ route('publik.assistant') }}" aria-current="page" title="Ruang Chat Assistant">
                <i class="fa-solid fa-comments"></i>
            </a>
            <a href="{{ route('publik.beranda') }}#layanan" title="Informasi Layanan">
                <i class="fa-solid fa-layer-group"></i>
            </a>
            <a href="{{ route('publik.beranda') }}#portofolio" title="Galeri Portofolio">
                <i class="fa-solid fa-images"></i>
            </a>
            <a href="{{ route('publik.beranda') }}" class="bawah" title="Kembali ke Beranda">
                <i class="fa-solid fa-house"></i>
            </a>
            <span class="ap-ikon-user" title="Pengguna Viz3D">U</span>
        </aside>

        {{-- ===== Sidebar Assistant (.ap-side) sesuai Wireframe 3 & Deskripsi Proses ===== --}}
        <aside class="ap-side" id="sidebarAssistant" aria-label="Menu & Riwayat Viz3D Assistant">
            <div class="ap-side-kepala">
                <h2><i class="fa-solid fa-robot oranye me-1"></i> Viz3D Assistant</h2>
                <button type="button" class="ap-ikon d-lg-none" id="btnTutupSidebarAp" aria-label="Tutup Sidebar">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            {{-- Tombol + Chat Baru --}}
            <button type="button" class="ap-chat-baru" id="btnChatBaru">
                <i class="fa-solid fa-plus"></i>
                <span>Chat Baru</span>
            </button>

            {{-- Pencarian Riwayat Chat (sesuai Wireframe 3) --}}
            <div class="rv-cari mb-3">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="inputCariRiwayat" placeholder="Cari topik atau riwayat chat..." autocomplete="off">
            </div>

            {{-- Pintasan Cepat (Rekomendasi Paket, Kategori Layanan, Cara Order) --}}
            <div class="ap-judul-kecil">
                <i class="fa-solid fa-bolt oranye"></i>
                <span>Pintasan Konsultasi</span>
            </div>
            <ul class="ap-daftar" id="daftarPintasan">
                <li>
                    <button type="button" data-topik="paket">
                        <span class="ap-inisial or"><i class="fa-solid fa-box"></i></span>
                        <span class="teks">Rekomendasi Paket</span>
                    </button>
                </li>
                <li>
                    <button type="button" data-topik="kategori">
                        <span class="ap-inisial cy"><i class="fa-solid fa-palette"></i></span>
                        <span class="teks">Kategori Layanan</span>
                    </button>
                </li>
                <li>
                    <button type="button" data-topik="cara_order">
                        <span class="ap-inisial hi"><i class="fa-solid fa-cart-shopping"></i></span>
                        <span class="teks">Cara Order</span>
                    </button>
                </li>
            </ul>

            <hr>

            {{-- Riwayat Chat --}}
            <details class="ap-grup" open>
                <summary>Riwayat Chat</summary>
                <ul class="ap-daftar" id="daftarRiwayatChat">
                    @foreach ($riwayatAwal as $rw)
                        <li data-judul="{{ strtolower($rw['judul']) }}">
                            <button type="button" data-topik="{{ $rw['id'] }}">
                                <span class="ap-inisial {{ $rw['warna'] }}">{{ $rw['inisial'] }}</span>
                                <span class="teks">{{ $rw['judul'] }}</span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </details>

            {{-- Tombol Mode Gelap & Kembali --}}
            <div class="ap-side-bawah d-grid gap-2">
                <button type="button" class="ap-garis-btn w-100" id="btnToggleModeGelap">
                    <i class="fa-solid fa-moon"></i>
                    <span>Mode Gelap</span>
                </button>
            </div>
        </aside>

        <div class="ap-backdrop" id="backdropAssistant"></div>

        {{-- ===== Area Utama Percakapan (.ap-main) ===== --}}
        <main class="ap-main">
            <div class="ap-head">
                <button type="button" class="ap-ikon ap-toggle" id="btnBukaSidebarAp" aria-label="Buka Sidebar">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h1>
                    <span id="judulSesiChat">Konsultasi Layanan Viz3D</span>
                    <span class="ap-badge">AI Aktif</span>
                </h1>
                <div class="ap-aksi-kepala">
                    <a href="{{ route('publik.beranda') }}#portofolio" class="ap-pil">
                        <i class="fa-regular fa-images"></i>
                        <span class="teks-btn">Lihat Portofolio</span>
                    </a>
                    <a href="#buat-pesanan" class="ap-pil gelap tautan-modul-lain" data-fitur="Buat Pesanan (Wizard 5 Langkah)">
                        <i class="fa-solid fa-wand-magic-sparkles"></i>
                        <span class="teks-btn">Buat Pesanan</span>
                    </a>
                </div>
            </div>

            {{-- Panel Isi Chat --}}
            <div class="ap-panel" id="panelPercakapan">

                {{-- Sapaan Awal & Kartu Pertanyaan Cepat (.ap-kosong) --}}
                <div class="ap-kosong" id="tampilanSapaanAwal">
                    <span class="ap-orb besar mx-auto"></span>
                    <h2>Halo, selamat datang di Viz3D Assistant!</h2>
                    <p>
                        Tanyakan apa saja seputar layanan <strong>Desain Grafis</strong>, <strong>3D Modelling</strong>,
                        estimasi harga paket, maupun rekomendasi desainer terbaik untuk proyek Anda.
                    </p>

                    <div class="ap-kartu-grid">
                        {{-- Kartu 1: Paket Unggulan --}}
                        <button type="button" class="ap-kartu gelap" data-topik="paket">
                            <div>
                                <div class="atas">
                                    <span class="nama"><span class="ap-orb"></span> Viz3D AI</span>
                                    <span class="tag">Populer</span>
                                </div>
                                <p>Bandingkan paket <strong>Basic, Standard, &amp; Premium</strong> beserta kuota revisinya.</p>
                            </div>
                            <div class="kaki">
                                <span>Mulai Rp75.000</span>
                                <span>Lihat Paket &rarr;</span>
                            </div>
                        </button>

                        {{-- Kartu 2: Konsultasi 3D --}}
                        <button type="button" class="ap-kartu" data-topik="3d_glb">
                            <div>
                                <strong class="d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-cube oranye"></i>
                                    <span>3D Modelling &amp; .GLB</span>
                                </strong>
                                <p>Rekomendasi paket untuk render interior ruangan, bangunan, atau produk 3D interaktif.</p>
                            </div>
                            <div class="kaki">
                                <span>3D Modelling</span>
                                <span>Tanya AI &rarr;</span>
                            </div>
                        </button>

                        {{-- Kartu 3: Desain Grafis --}}
                        <button type="button" class="ap-kartu" data-topik="grafis_poster">
                            <div>
                                <strong class="d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-palette cyan"></i>
                                    <span>Poster, Banner &amp; Logo</span>
                                </strong>
                                <p>Estimasi waktu pengerjaan dan format file master untuk desain promosi &amp; branding.</p>
                            </div>
                            <div class="kaki">
                                <span>Desain Grafis</span>
                                <span>Tanya AI &rarr;</span>
                            </div>
                        </button>
                    </div>

                    {{-- Chip Pertanyaan Cepat --}}
                    <div class="ap-chips">
                        <button type="button" class="ap-chip" data-topik="cara_order">
                            <i class="fa-solid fa-cart-Flatbed a"></i>
                            <span>Bagaimana cara order &amp; pembayaran?</span>
                        </button>
                        <button type="button" class="ap-chip" data-topik="revisi">
                            <i class="fa-solid fa-rotate b"></i>
                            <span>Berapa kali kuota revisi yang didapat?</span>
                        </button>
                        <button type="button" class="ap-chip" data-topik="kategori">
                            <i class="fa-solid fa-layer-group c"></i>
                            <span>Apa perbedaan Desain Grafis &amp; 3D Modelling?</span>
                        </button>
                    </div>
                </div>

                {{-- Log Pesan Chat (.ap-log) --}}
                <div class="ap-log" id="logPesanChat" aria-live="polite"></div>
            </div>

            {{-- Bilah Input Pesan Bawah (.ap-composer) sesuai Wireframe 3 & Deskripsi Proses --}}
            <form class="ap-composer" id="formChatAssistant" action="#" method="POST" novalidate>
                <div class="ap-baris">
                    <i class="fa-solid fa-wand-magic-sparkles oranye"></i>
                    <textarea id="inputPesanAssistant" rows="1"
                              placeholder="Apa yang ingin kamu ketahui tentang layanan Viz3D? (Tekan Enter untuk kirim)"></textarea>
                </div>

                <div class="ap-lampiran" id="kotakLampiranChat" hidden>
                    <i class="fa-regular fa-image oranye"></i>
                    <span class="nama" id="namaLampiranChat">-</span>
                    <small id="ukuranLampiranChat"></small>
                    <button type="button" class="ap-ikon" id="btnHapusLampiranChat" title="Hapus lampiran">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <p class="ap-galat" id="galatChatAssistant"></p>

                <div class="ap-aksi">
                    {{-- Dropdown Filter Cakupan Layanan (Semua Layanan / Desain Grafis / 3D Modelling) --}}
                    <div class="ap-pilih">
                        <select id="selectCakupanLayanan" aria-label="Filter Cakupan Layanan">
                            <option value="Semua Layanan">Semua Layanan</option>
                            <option value="Desain Grafis">Desain Grafis</option>
                            <option value="3D Modelling">3D Modelling</option>
                        </select>
                    </div>

                    {{-- Lampiran Referensi --}}
                    <label class="ap-ikon" title="Lampirkan gambar referensi">
                        <i class="fa-regular fa-image"></i>
                        <input type="file" id="inputFileChat" accept="image/*" class="ap-sr">
                    </label>

                    {{-- Simulasi Contoh Prompt Cepat --}}
                    <button type="button" class="ap-ikon" id="btnPromptAcak" title="Isi contoh pertanyaan otomatis">
                        <i class="fa-solid fa-lightbulb"></i>
                    </button>

                    <span class="ap-spasi"></span>

                    {{-- Tombol Kirim --}}
                    <button type="submit" class="ap-pil gelap" id="btnKirimPesan">
                        <span>Kirim</span>
                        <i class="fa-solid fa-arrow-up"></i>
                    </button>
                </div>
            </form>

            <p class="ap-catatan">
                Viz3D Assistant memberikan rekomendasi paket berdasarkan katalog layanan resmi studio.
            </p>
        </main>
    </div>
</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/publik-assistant.js') }}"></script>
@endpush
