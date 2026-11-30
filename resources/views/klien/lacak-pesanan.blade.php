@extends('layout.publik')

@section('konten')
@php
    $judul = 'Lacak Progres Pesanan — Viz3D';

    // ===== Data Dummy Pesanan Klien (S4-3-b: Menunggu, Dikerjakan, Revisi, Selesai) =====
    $daftarPesananLacak = [
        [
            'no_pesanan'  => 'VIZ-20261130-108',
            'layanan'     => 'Paket Basic — Poster Acara (Grafis)',
            'nama_proyek' => 'Poster Workshop UI/UX Mahasiswa 2026',
            'desainer'    => 'Menunggu Penugasan Admin',
            'desainer_in' => '?',
            'deadline'    => '07 Des 2026',
            'bayar'       => 'Lunas (Rp 150.000)',
            'status'      => 'Menunggu',
            'tahap_idx'   => 0,
            'timestamp'   => '30 Nov 2026, 11:20 WIB',
            'urutan_ts'   => 202611301120,
            'riwayat'     => [
                ['waktu' => '30 Nov 2026, 11:20 WIB', 'ket' => 'Pembayaran terverifikasi lunas. Pesanan masuk antrean penugasan desainer oleh Admin.'],
                ['waktu' => '30 Nov 2026, 11:05 WIB', 'ket' => 'Pesanan baru berhasil dibuat dan brief referensi telah diterima sistem.'],
            ],
        ],
        [
            'no_pesanan'  => 'VIZ-20261130-104',
            'layanan'     => 'Paket Standard — Poster & Banner (Grafis)',
            'nama_proyek' => 'Poster Festival Musik Senja 2026',
            'desainer'    => 'Raka Pratama (Desainer Grafis)',
            'desainer_in' => 'RP',
            'deadline'    => '04 Des 2026',
            'bayar'       => 'Lunas (Rp 350.000)',
            'status'      => 'Dikerjakan',
            'tahap_idx'   => 1,
            'timestamp'   => '30 Nov 2026, 09:45 WIB',
            'urutan_ts'   => 202611300945,
            'riwayat'     => [
                ['waktu' => '30 Nov 2026, 09:45 WIB', 'ket' => 'Desainer Raka Pratama sedang mengerjakan draf awal sesuai brief & referensi warna.'],
                ['waktu' => '29 Nov 2026, 16:10 WIB', 'ket' => 'Admin menugaskan pesanan kepada Raka Pratama.'],
                ['waktu' => '29 Nov 2026, 14:30 WIB', 'ket' => 'Pembayaran diverifikasi lunas (QRIS).'],
            ],
        ],
        [
            'no_pesanan'  => 'VIZ-20261125-091',
            'layanan'     => 'Paket Standard — Banner Promosi (Grafis)',
            'nama_proyek' => 'Banner Promo Akhir Tahun E-Commerce',
            'desainer'    => 'Nadia Putri (Desainer Grafis)',
            'desainer_in' => 'NP',
            'deadline'    => '02 Des 2026',
            'bayar'       => 'Lunas (Rp 320.000)',
            'status'      => 'Revisi',
            'tahap_idx'   => 2,
            'timestamp'   => '28 Nov 2026, 15:15 WIB',
            'urutan_ts'   => 202611281515,
            'riwayat'     => [
                ['waktu' => '28 Nov 2026, 15:15 WIB', 'ket' => 'Permintaan Revisi Ke-1 diterima. Desainer sedang memperbarui badge diskon & tata letak produk.'],
                ['waktu' => '27 Nov 2026, 19:00 WIB', 'ket' => 'Hasil awal telah diunggah oleh desainer dan siap ditinjau klien.'],
                ['waktu' => '26 Nov 2026, 10:00 WIB', 'ket' => 'Pesanan mulai dikerjakan oleh Nadia Putri.'],
                ['waktu' => '25 Nov 2026, 13:40 WIB', 'ket' => 'Pembayaran lunas dan pesanan dikonfirmasi.'],
            ],
        ],
        [
            'no_pesanan'  => 'VIZ-20261118-072',
            'layanan'     => 'Paket Premium — 3D Produk (.GLB)',
            'nama_proyek' => 'Model 3D Kemasan Botol Serum',
            'desainer'    => 'Raka Pratama (3D Artist)',
            'desainer_in' => 'RP',
            'deadline'    => '25 Nov 2026',
            'bayar'       => 'Lunas (Rp 750.000)',
            'status'      => 'Selesai',
            'tahap_idx'   => 3,
            'timestamp'   => '24 Nov 2026, 17:30 WIB',
            'urutan_ts'   => 202611241730,
            'riwayat'     => [
                ['waktu' => '24 Nov 2026, 17:30 WIB', 'ket' => 'File final beresolusi tinggi (.GLB & .PNG) telah diserahkan. Pesanan selesai.'],
                ['waktu' => '24 Nov 2026, 14:05 WIB', 'ket' => 'Klien menyetujui hasil revisi akhir.'],
                ['waktu' => '22 Nov 2026, 16:40 WIB', 'ket' => 'Desainer mengunggah pembaruan Revisi Ke-1 (material kaca & label emas).'],
                ['waktu' => '20 Nov 2026, 11:15 WIB', 'ket' => 'Hasil awal 3D diunggah untuk ditinjau klien.'],
                ['waktu' => '18 Nov 2026, 09:20 WIB', 'ket' => 'Pembayaran lunas dan pengerjaan dimulai oleh Raka Pratama.'],
            ],
        ],
    ];

    $pesananAwal = $daftarPesananLacak[3]; // Default tampilkan VIZ-20261118-072 (Selesai) sesuai wireframe
    $tahapanStepper = ['Menunggu', 'Dikerjakan', 'REVISI', 'Selesai'];
@endphp

<section class="lp-wrap" id="halamanLacakPesanan"
         data-url-tinjau="{{ route('klien.pesanan.tinjau') }}"
         data-url-final="{{ route('klien.pesanan.final') }}"
         data-url-buat="{{ route('klien.pesanan.buat') }}">
    <div class="container">

        {{-- Banner Notifikasi PERUBAHAN STATUS PESANAN (dapat ditutup dengan ikon x) --}}
        <div class="lp-notif-banner" id="bannerPerubahanStatus" role="status" aria-live="polite">
            <span class="lp-notif-ik"><i class="fa-solid fa-check"></i></span>
            <div class="lp-notif-isi">
                <strong>PERUBAHAN STATUS PESANAN</strong>
                <p id="teksNotifStatus">
                    Status pesanan <strong>{{ $daftarPesananLacak[2]['no_pesanan'] }}</strong> diperbarui menjadi <strong>{{ $daftarPesananLacak[2]['status'] }}</strong>
                </p>
            </div>
            <button type="button" class="lp-notif-tutup" id="btnTutupNotifStatus" aria-label="Tutup notifikasi">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        {{-- Navigasi Atas & Judul Halaman sesuai Wireframe 9 --}}
        <div class="lp-head">
            <a href="{{ route('publik.beranda') }}" class="lp-kembali">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali Ke Halaman Utama</span>
            </a>
            <h1 class="lp-judul">LACAK PROGRES PESANAN</h1>
            <p class="lp-sub">Pantau tahapan pengerjaan pesanan Anda secara real-time beserta riwayat pembaruan statusnya.</p>
        </div>

        {{-- Tata Letak 2 Kolom sesuai Wireframe 9 --}}
        <div class="lp-grid">

            {{-- ==================== KOLOM KIRI: CARI & HASIL PELACAKAN ==================== --}}
            <div class="lp-kolom-kiri">
                <div class="lp-panel">
                    {{-- Form Cari Nomor Pesanan --}}
                    <form id="formCariPesanan" class="lp-cari-blok" novalidate>
                        <label for="inputCariNoPesanan" class="lp-label">Cari Nomor Pesanan :</label>
                        <div class="lp-cari-bar">
                            <div class="lp-cari-input">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input type="text" id="inputCariNoPesanan"
                                       placeholder="Ketik No. Pesanan (contoh: VIZ-20261130-104)"
                                       autocomplete="off">
                            </div>
                            <button type="submit" class="lp-btn-cari" id="btnCariPesanan">Cari</button>
                        </div>

                        {{-- Contoh Nomor Pesanan Dummy untuk Uji Cepat Preview --}}
                        <div class="lp-contoh-wrap">
                            <span class="lp-contoh-lbl">Contoh No. Pesanan (klik untuk uji):</span>
                            <div class="lp-contoh-chips">
                                @foreach ($daftarPesananLacak as $item)
                                    <button type="button" class="lp-chip" data-pilih-no="{{ $item['no_pesanan'] }}">
                                        <span>{{ $item['no_pesanan'] }}</span>
                                        <small>{{ $item['status'] }}</small>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </form>

                    {{-- Kartu HASIL PELACAKAN : No. Pesanan --}}
                    <div class="kartu-status lp-hasil-kartu" id="kartuHasilPelacakan">
                        <div class="lp-hasil-kepala">
                            <h2>HASIL PELACAKAN : <span id="lacakNoPesanan">{{ $pesananAwal['no_pesanan'] }}</span></h2>
                            <span class="lp-pill-status selesai" id="lacakBadgeStatus">{{ $pesananAwal['status'] }}</span>
                        </div>

                        {{-- Info Ringkas Pesanan --}}
                        <div class="info-pesanan lp-info-grid">
                            <div class="lp-info-item">
                                <span class="lbl">Layanan</span>
                                <div class="val" id="lacakLayanan">{{ $pesananAwal['layanan'] }}</div>
                            </div>
                            <div class="lp-info-item">
                                <span class="lbl">Desainer</span>
                                <div class="val pekerja lp-pekerja">
                                    <span class="av" id="lacakDesainerIn">{{ $pesananAwal['desainer_in'] }}</span>
                                    <span id="lacakDesainer">{{ $pesananAwal['desainer'] }}</span>
                                </div>
                            </div>
                            <div class="lp-info-item">
                                <span class="lbl">Nama Proyek</span>
                                <div class="val" id="lacakNamaProyek">{{ $pesananAwal['nama_proyek'] }}</div>
                            </div>
                            <div class="lp-info-item">
                                <span class="lbl">Deadline</span>
                                <div class="val" id="lacakDeadline">{{ $pesananAwal['deadline'] }}</div>
                            </div>
                            <div class="lp-info-item lp-span-2">
                                <span class="lbl">Bayar</span>
                                <div class="val" id="lacakBayar">{{ $pesananAwal['bayar'] }}</div>
                            </div>
                        </div>

                        {{-- Stepper Progres Pengerjaan Real-Time --}}
                        <div class="lp-sub-blok">
                            <h3>Status Terkini</h3>
                            <ol class="stepper lp-stepper" id="stepperProgres" aria-label="Tahapan Pengerjaan Pesanan">
                                @foreach ($tahapanStepper as $idx => $labelTahap)
                                    @php
                                        $kelasTahap = $idx < $pesananAwal['tahap_idx']
                                            ? 'selesai'
                                            : ($idx === $pesananAwal['tahap_idx'] ? 'aktif' : '');
                                    @endphp
                                    <li class="lp-step {{ $kelasTahap }}" data-step-idx="{{ $idx }}">
                                        <span class="lp-step-dot">
                                            @if ($idx < $pesananAwal['tahap_idx'])
                                                <i class="fa-solid fa-check"></i>
                                            @else
                                                {{ $idx + 1 }}
                                            @endif
                                        </span>
                                        <span class="lp-step-lbl">{{ $labelTahap }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        {{-- Riwayat Perubahan Status Kronologis --}}
                        <div class="lp-sub-blok">
                            <h3>Riwayat Perubahan Status</h3>
                            <div class="lp-riwayat-box">
                                <div class="lp-riwayat-head">
                                    <span>Waktu (Time Stamp)</span>
                                    <span>Keterangan Status</span>
                                </div>
                                <ul class="lp-riwayat-list" id="daftarRiwayatStatus">
                                    @foreach ($pesananAwal['riwayat'] as $rw)
                                        <li>
                                            <time>{{ $rw['waktu'] }}</time>
                                            <span>{{ $rw['ket'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>

                        {{-- Tombol Aksi Lanjutan (dinamis mengikuti status pesanan) --}}
                        <div class="lp-aksi-lanjutan" id="wadahAksiLanjutan"></div>
                    </div>
                </div>
            </div>

            {{-- ==================== KOLOM KANAN: RIWAYAT PESANAN ==================== --}}
            <aside class="lp-kolom-kanan" aria-label="Riwayat Pesanan">
                <div class="lp-panel">
                    <div class="lp-riwayat-kepala">
                        <h2>Riwayat Pesanan</h2>
                        <div class="lp-urut-wrap">
                            <label for="selectUrutRiwayat" class="visually-hidden">Urutkan Riwayat</label>
                            <select id="selectUrutRiwayat" class="lp-urut-select">
                                <option value="terbaru">Urutkan: Terbaru</option>
                                <option value="terlama">Urutkan: Terlama</option>
                            </select>
                        </div>
                    </div>

                    <div class="lp-daftar-riwayat" id="daftarRiwayatPesanan">
                        @foreach ($daftarPesananLacak as $item)
                            <article class="lp-item-riwayat {{ $item['no_pesanan'] === $pesananAwal['no_pesanan'] ? 'terpilih' : '' }}"
                                     data-item-no="{{ $item['no_pesanan'] }}"
                                     data-urutan="{{ $item['urutan_ts'] }}">
                                <div class="lp-item-info">
                                    <div class="lp-item-atas">
                                        <strong>{{ $item['no_pesanan'] }}</strong>
                                        <span class="lp-pill-status {{ strtolower($item['status']) }}">{{ $item['status'] }}</span>
                                    </div>
                                    <div class="lp-item-proyek">{{ $item['nama_proyek'] }}</div>
                                    <small>{{ $item['timestamp'] }}</small>
                                </div>
                                <button type="button" class="lp-btn-lihat" data-lihat-no="{{ $item['no_pesanan'] }}">
                                    <span>Lihat</span>
                                    <i class="fa-solid fa-chevron-right"></i>
                                </button>
                            </article>
                        @endforeach
                    </div>
                </div>
            </aside>

        </div>
    </div>

    {{-- Data Dummy JSON untuk Pencarian & Pembaruan Dinamis di Vanilla JS --}}
    <script type="application/json" id="dataPesananLacak">@json($daftarPesananLacak)</script>
</section>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/klien-lacak-pesanan.js') }}"></script>
@endpush
