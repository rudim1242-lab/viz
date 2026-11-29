@extends('layout.publik')

@section('body_class', 'ap-simple-page')

@php
    $judul = 'Viz3D Assistant — ChatBot Layanan';

    // Basis Pengetahuan Dummy ChatBot (FAQ & Rekomendasi Paket — S5-2-a & S4-4-a)
    $faqChatbot = [
        [
            'id'         => 'paket',
            'kategori'   => 'Semua Layanan',
            'kata_kunci' => ['paket', 'rekomendasi', 'harga', 'biaya', 'tarif', 'basic', 'standard', 'premium', 'murah'],
            'pertanyaan' => 'Apa saja rekomendasi paket dan harga layanan di Viz3D?',
            'jawaban'    => "Viz3D menyediakan 3 tingkatan paket untuk **Desain Grafis** maupun **3D Modelling**:\n\n• **Basic** (Desain Grafis Rp75.000 | 3D Modelling Rp150.000) — 1x kuota revisi, resolusi standar.\n• **Standard** (Desain Grafis Rp175.000 | 3D Modelling Rp350.000) — 3x kuota revisi, file master HD & tekstur lengkap.\n• **Premium** (Desain Grafis Rp350.000 | 3D Modelling Rp750.000) — 5x kuota revisi, file sumber (.PSD/.AI/.BLEND/.GLB) tanpa kompresi.",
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
            'jawaban'    => "Kami melayani dua kategori utama:\n\n1. **Desain Grafis:** Poster event/festival, banner promosi, logo & identitas brand, serta artwork ilustrasi.\n2. **3D Modelling:** Visualisasi 3D interior & arsitektur, 3D produk/kemasan, karakter maskot, serta ekspor model 3D interaktif (.GLB).",
            'paket'      => null,
        ],
        [
            'id'         => 'cara_order',
            'kategori'   => 'Semua Layanan',
            'kata_kunci' => ['cara order', 'pesan', 'pemesanan', 'langkah', 'bayar', 'pembayaran', 'qris', 'transfer'],
            'pertanyaan' => 'Bagaimana cara melakukan pemesanan dan pembayaran?',
            'jawaban'    => "Alur pemesanan melalui **5 Langkah Wizard**:\n\n1. Pilih kategori & paket layanan (Basic / Standard / Premium).\n2. Isi brief proyek dan pilih desainer (Otomatis atau Pilih Sendiri).\n3. Unggah file atau tautan referensi.\n4. Periksa ringkasan pesanan.\n5. Bayar melalui Transfer Bank, E-Wallet, atau QRIS untuk mendapatkan No. Pesanan.",
            'paket'      => null,
        ],
        [
            'id'         => '3d_glb',
            'kategori'   => '3D Modelling',
            'kata_kunci' => ['3d', 'modelling', 'interior', 'dapur', 'bangunan', 'produk', 'karakter', 'glb', 'blender', 'render'],
            'pertanyaan' => 'Rekomendasi paket untuk model 3D produk atau render interior?',
            'jawaban'    => "Untuk kebutuhan **3D Modelling**:\n\n• 1 objek 3D sederhana → **3D Basic (Rp150.000)**.\n• Model 3D bertekstur (.GLB) atau render interior → **3D Standard (Rp350.000)**.\n• Adegan 3D kompleks / fasad bangunan + file .BLEND asli → **3D Premium (Rp750.000)**.",
            'paket'      => [
                'nama'     => '3D Modelling — Paket Standard (.GLB & Render HD)',
                'harga'    => 'Rp350.000',
                'estimasi' => '3 – 4 Hari • 3x Kuota Revisi',
            ],
        ],
        [
            'id'         => 'grafis_poster',
            'kategori'   => 'Desain Grafis',
            'kata_kunci' => ['poster', 'banner', 'logo', 'grafis', 'promosi', 'event', 'festival', 'instagram'],
            'pertanyaan' => 'Harga paket desain poster acara dan banner promosi?',
            'jawaban'    => "Untuk **Desain Grafis** (Poster & Banner):\n\n• **Grafis Basic (Rp75.000):** 1 ukuran desain HD, 1x revisi.\n• **Grafis Standard (Rp175.000):** Desain utama + adaptasi ukuran, 3x revisi, file cetak PDF/PNG.\n• **Grafis Premium (Rp350.000):** Paket lengkap + file master editable (PSD/AI), 5x revisi.",
            'paket'      => [
                'nama'     => 'Desain Grafis — Paket Standard (Poster & Banner)',
                'harga'    => 'Rp175.000',
                'estimasi' => '2 Hari • 3x Kuota Revisi',
            ],
        ],
        [
            'id'         => 'revisi',
            'kategori'   => 'Semua Layanan',
            'kata_kunci' => ['revisi', 'kuota', 'komplain', 'refund', 'garansi'],
            'pertanyaan' => 'Bagaimana ketentuan kuota revisi?',
            'jawaban'    => "Kuota revisi mengikuti paket (Basic 1x, Standard 3x, Premium 5x). Jika kuota habis, Anda bisa melakukan **Isi Ulang Kuota** langsung pada halaman tinjau hasil.",
            'paket'      => null,
        ],
    ];

    $riwayatAwal = [
        ['id' => 'paket',         'judul' => 'Rekomendasi Paket & Harga'],
        ['id' => '3d_glb',        'judul' => 'Konsultasi 3D Interior & .GLB'],
        ['id' => 'grafis_poster', 'judul' => 'Desain Poster & Banner'],
        ['id' => 'revisi',        'judul' => 'Ketentuan Kuota Revisi'],
    ];
@endphp

@section('konten')
<div class="ap-simple-shell" id="halamanAssistant"
     data-faq='@json($faqChatbot)'
     data-tanya-awal="{{ request()->query('tanya', '') }}">

    {{-- Sidebar Kiri Sederhana --}}
    <aside class="ap-simple-side" id="sidebarAssistant" aria-label="Riwayat Chat">
        <div class="ap-simple-side__head">
            <h2>Viz3D Assistant</h2>
            <button type="button" class="btn btn-sm btn-light d-lg-none" id="btnTutupSidebarAp" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <button type="button" class="ap-simple-new" id="btnChatBaru">
            <i class="fa-solid fa-plus"></i>
            <span>Chat Baru</span>
        </button>

        <div class="ap-simple-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" id="inputCariRiwayat" placeholder="Cari chat..." autocomplete="off">
        </div>

        <div class="ap-simple-label">Pintasan</div>
        <ul class="ap-simple-list">
            <li><button type="button" data-topik="paket">Rekomendasi Paket</button></li>
            <li><button type="button" data-topik="kategori">Kategori Layanan</button></li>
            <li><button type="button" data-topik="cara_order">Cara Order</button></li>
        </ul>

        <div class="ap-simple-label">Riwayat Chat</div>
        <ul class="ap-simple-list" id="daftarRiwayatChat">
            @foreach ($riwayatAwal as $rw)
                <li data-judul="{{ strtolower($rw['judul']) }}">
                    <button type="button" data-topik="{{ $rw['id'] }}">{{ $rw['judul'] }}</button>
                </li>
            @endforeach
        </ul>
    </aside>

    <div class="ap-backdrop" id="backdropAssistant"></div>

    {{-- Area Utama Chat Sederhana --}}
    <main class="ap-simple-main">
        <div class="ap-simple-top">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-light d-lg-none" id="btnBukaSidebarAp" aria-label="Buka Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h1 id="judulSesiChat">Chat Baru</h1>
            </div>
            <span class="badge text-bg-light border">ChatBot Aktif</span>
        </div>

        <div class="ap-simple-panel" id="panelPercakapan">
            {{-- Tampilan Awal Sederhana --}}
            <div class="ap-simple-empty" id="tampilanSapaanAwal">
                <h2>Halo, ada yang bisa dibantu?</h2>
                <p>Tanyakan seputar layanan Desain Grafis, 3D Modelling, harga paket, atau cara pemesanan di Viz3D.</p>

                <div class="ap-simple-prompts">
                    <button type="button" data-topik="paket">
                        <strong>Rekomendasi Paket</strong><br>
                        <small class="text-secondary">Bandingkan paket Basic, Standard, &amp; Premium</small>
                    </button>
                    <button type="button" data-topik="3d_glb">
                        <strong>Layanan 3D Modelling</strong><br>
                        <small class="text-secondary">Info render interior, produk &amp; file .GLB</small>
                    </button>
                    <button type="button" data-topik="cara_order">
                        <strong>Cara Order &amp; Bayar</strong><br>
                        <small class="text-secondary">Langkah pemesanan &amp; metode pembayaran</small>
                    </button>
                </div>
            </div>

            {{-- Log Pesan --}}
            <div class="ap-simple-log" id="logPesanChat" aria-live="polite"></div>
        </div>

        {{-- Kotak Input Pesan Sederhana --}}
        <form class="ap-simple-composer" id="formChatAssistant" action="#" method="POST" novalidate>
            <div class="ap-simple-box">
                <textarea id="inputPesanAssistant" rows="1" placeholder="Ketik pertanyaan Anda di sini..."></textarea>

                <div class="ap-lampiran" id="kotakLampiranChat" hidden>
                    <i class="fa-regular fa-image"></i>
                    <span class="nama" id="namaLampiranChat">-</span>
                    <small id="ukuranLampiranChat"></small>
                    <button type="button" class="btn btn-sm p-0 px-1" id="btnHapusLampiranChat" title="Hapus lampiran">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <p class="ap-galat" id="galatChatAssistant"></p>

                <div class="ap-simple-bar">
                    <select id="selectCakupanLayanan" aria-label="Filter Cakupan Layanan">
                        <option value="Semua Layanan">Semua Layanan</option>
                        <option value="Desain Grafis">Desain Grafis</option>
                        <option value="3D Modelling">3D Modelling</option>
                    </select>

                    <label class="btn btn-sm btn-light border mb-0" title="Lampirkan gambar referensi">
                        <i class="fa-regular fa-image"></i>
                        <input type="file" id="inputFileChat" accept="image/*" class="ap-sr">
                    </label>

                    <button type="submit" class="ap-simple-send" id="btnKirimPesan">
                        <span>Kirim</span>
                        <i class="fa-solid fa-arrow-up"></i>
                    </button>
                </div>
            </div>
        </form>
    </main>
</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/publik-assistant.js') }}"></script>
@endpush
