@extends('layout.publik')

@section('body_class', 'ap-simple-page')

@section('konten')
<div class="ap-simple-shell" id="halamanAssistant"
     data-url-tanya="{{ route('publik.assistant.tanya') }}"
     data-url-order="{{ route('klien.pesanan.buat') }}"
     data-aktif="{{ $chatbotAktif ? '1' : '0' }}"
     data-tanya-awal="{{ $tanyaAwal }}">

    {{-- Sidebar Kiri Sederhana (FAQ Dinamis dari DB chatbot_faq) --}}
    <aside class="ap-simple-side" id="sidebarAssistant" aria-label="Daftar FAQ & Riwayat Chat">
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
            <input type="search" id="inputCariRiwayat" placeholder="Cari topik FAQ / chat..." autocomplete="off">
        </div>

        <div class="ap-simple-label">Topik FAQ (Database)</div>
        <ul class="ap-simple-list" id="daftarFaqSidebar">
            @forelse ($daftarFaq as $faq)
                <li data-judul="{{ strtolower($faq->pertanyaan ?? '') }}">
                    <button type="button" data-tanya-faq="{{ $faq->pertanyaan }}" @disabled(!$chatbotAktif)>
                        {{ \Illuminate\Support\Str::limit($faq->pertanyaan ?: 'Pertanyaan Umum', 44) }}
                    </button>
                </li>
            @empty
                <li class="px-2 py-1 small text-secondary">Belum ada data FAQ dari Admin.</li>
            @endforelse
        </ul>

        <div class="ap-simple-label">Riwayat Sesi Ini</div>
        <ul class="ap-simple-list" id="daftarRiwayatChat"></ul>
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
            @if ($chatbotAktif)
                <span class="badge text-bg-light border" style="color:#047857;">ChatBot Aktif</span>
            @else
                <span class="badge text-bg-warning">ChatBot Nonaktif</span>
            @endif
        </div>

        <div class="ap-simple-panel" id="panelPercakapan">
            @if (!$chatbotAktif)
                <div class="alert alert-warning border mb-3" role="alert">
                    <strong><i class="fa-solid fa-circle-pause me-1"></i> Layanan Asisten Virtual Dinonaktifkan Sementara</strong>
                    <div class="small mt-1">
                        Admin saat ini sedang menonaktifkan Viz3D Assistant. Anda tetap dapat melihat informasi layanan dan portofolio di halaman utama.
                    </div>
                </div>
            @endif

            {{-- Tampilan Awal Sederhana --}}
            <div class="ap-simple-empty" id="tampilanSapaanAwal">
                <h2>Halo, ada yang bisa dibantu?</h2>
                <p>Tanyakan seputar layanan Desain Grafis, 3D Modelling, rekomendasi paket sesuai budget, atau informasi lainnya di Viz3D.</p>

                @if ($chatbotAktif && $daftarFaq->isNotEmpty())
                    <div class="ap-simple-prompts">
                        @foreach ($daftarFaq->take(3) as $faqItem)
                            <button type="button" data-tanya-faq="{{ $faqItem->pertanyaan }}">
                                <strong>{{ \Illuminate\Support\Str::limit($faqItem->pertanyaan, 46) }}</strong><br>
                                <small class="text-secondary">Klik untuk menanyakan ke Viz3D Assistant</small>
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Log Pesan --}}
            <div class="ap-simple-log" id="logPesanChat" aria-live="polite"></div>
        </div>

        {{-- Kotak Input Pesan Sederhana --}}
        <form class="ap-simple-composer" id="formChatAssistant" action="{{ route('publik.assistant.tanya') }}" method="POST" novalidate>
            @csrf
            <div class="ap-simple-box">
                <textarea id="inputPesanAssistant" rows="1"
                          placeholder="{{ $chatbotAktif ? 'Ketik pertanyaan Anda (misal: rekomendasi paket 3D budget 400rb)...' : 'Layanan ChatBot sedang dinonaktifkan sementara oleh Admin.' }}"
                          @disabled(!$chatbotAktif)></textarea>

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
                    <select id="selectCakupanLayanan" aria-label="Filter Cakupan Layanan" @disabled(!$chatbotAktif)>
                        <option value="Semua Layanan">Semua Layanan</option>
                        <option value="Desain Grafis">Desain Grafis</option>
                        <option value="3D Modelling">3D Modelling</option>
                    </select>

                    <label class="btn btn-sm btn-light border mb-0" title="Lampirkan gambar referensi">
                        <i class="fa-regular fa-image"></i>
                        <input type="file" id="inputFileChat" accept="image/*" class="ap-sr" @disabled(!$chatbotAktif)>
                    </label>

                    <button type="submit" class="ap-simple-send" id="btnKirimPesan" @disabled(!$chatbotAktif)>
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
