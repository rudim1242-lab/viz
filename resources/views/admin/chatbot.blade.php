@extends('layout.admin')

@section('judul', 'Kelola Chatbot')

@php
    // Data Dummy Tanya Jawab ChatBot (S2-3-a & S2-3-b)
    $statusChatbot = [
        'aktif' => true,
        'waktu' => '29 Nov 2026, 14:10',
    ];

    $daftarFaqAdmin = [
        [
            'id'         => 1,
            'pertanyaan' => 'Apa saja rekomendasi paket dan kisaran harga layanan di Viz3D?',
            'jawaban'    => 'Viz3D menyediakan Paket Basic (mulai Rp75.000), Paket Standard (Rp175.000–Rp350.000, 3x revisi), dan Paket Premium (Rp350.000–Rp750.000, 5x revisi + source file).',
            'waktu'      => '28 Nov 2026, 16:30',
        ],
        [
            'id'         => 2,
            'pertanyaan' => 'Kategori layanan apa saja yang tersedia di Viz3D?',
            'jawaban'    => 'Tersedia 2 kategori utama: Jasa Desain Grafis (Poster, Banner, Logo) dan Jasa 3D Modelling (Interior, Produk, Karakter, serta file WebGL .GLB).',
            'waktu'      => '27 Nov 2026, 11:15',
        ],
        [
            'id'         => 3,
            'pertanyaan' => 'Bagaimana cara melakukan pemesanan dan pembayaran?',
            'jawaban'    => 'Pemesanan dilakukan melalui 5 Langkah Wizard: Pilih Layanan -> Brief Projek -> Referensi -> Periksa Pesanan -> Pembayaran (Transfer Bank, E-Wallet, atau QRIS).',
            'waktu'      => '25 Nov 2026, 09:45',
        ],
        [
            'id'         => 4,
            'pertanyaan' => 'Bagaimana ketentuan kuota revisi jika hasil awal belum sesuai?',
            'jawaban'    => 'Setiap paket memiliki kuota revisi (Basic 1x, Standard 3x, Premium 5x). Jika kuota habis, Klien dapat membeli paket Isi Ulang Kuota Revisi.',
            'waktu'      => '22 Nov 2026, 14:20',
        ],
        [
            'id'         => 5,
            'pertanyaan' => 'Apakah saya bisa memilih desainer sendiri saat memesan?',
            'jawaban'    => 'Ya, pada langkah Brief Projek Anda dapat memilih metode penugasan Otomatis atau Pilih Sendiri dari daftar desainer yang berstatus Tersedia.',
            'waktu'      => '19 Nov 2026, 10:05',
        ],
    ];
@endphp

@section('konten')
<div id="halamanAdminChatbot">

    {{-- Header Halaman sesuai Wireframe 1 Tengah Kiri --}}
    <div class="ad-judul-halaman">
        <div>
            <h1>KELOLA Chatbot</h1>
            <p>Atur status operasional Viz3D Assistant dan kelola basis pengetahuan tanya jawab otomatis.</p>
        </div>
    </div>

    {{-- ===== Kartu Kontrol Status Chatbot (S2-3-b) ===== --}}
    <section class="ad-kartu ad-status" aria-labelledby="judulStatusChatbot">
        <div class="ad-status-ikon">
            <i class="fa-solid fa-robot"></i>
        </div>
        <div class="ad-status-info">
            <h2 id="judulStatusChatbot">
                <span>Status :</span>
                <span id="badgeStatusChatbot"
                      data-aktif="{{ $statusChatbot['aktif'] ? '1' : '0' }}"
                      class="ad-titik {{ $statusChatbot['aktif'] ? 'aktif' : 'mati' }}">
                    {{ $statusChatbot['aktif'] ? 'Aktif' : 'Nonaktif' }}
                </span>
            </h2>
            <p id="ketStatusChatbot">
                Viz3D Assistant saat ini dapat diakses oleh Pengunjung &amp; Klien untuk konsultasi paket layanan.
            </p>
            <small class="text-secondary d-block mt-1">
                Terakhir diperbarui: <strong id="waktuStatusChatbot">{{ $statusChatbot['waktu'] }}</strong>
            </small>
        </div>
        <button type="button" class="ad-btn garis" id="btnToggleStatusChatbot">
            <i class="fa-solid fa-power-off"></i>
            <span>Aktif/Nonaktifkan</span>
        </button>
    </section>

    {{-- ===== Tabel Data Tanya Jawab (S2-3-a) ===== --}}
    <section class="ad-kartu" aria-labelledby="judulDataTanyaJawab">
        <div class="ad-kartu-kepala">
            <div>
                <h2 id="judulDataTanyaJawab">Data Tanya Jawab</h2>
                <p>Daftar pertanyaan/kata kunci beserta jawaban yang disiapkan untuk ChatBot.</p>
            </div>
            <button type="button" class="ad-btn utama" id="btnBukaTambahChatbot">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Data</span>
            </button>
        </div>

        <div class="ad-toolbar">
            <div class="ad-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="cariFaqAdmin" placeholder="Cari pertanyaan atau isi jawaban..." autocomplete="off">
            </div>

            <span class="ad-hitung">Total Tanya Jawab: <strong id="totalFaqAdmin">{{ count($daftarFaqAdmin) }}</strong></span>
        </div>

        <div class="ad-tabel-wrap">
            <table class="ad-tabel" id="tabelFaqAdmin">
                <thead>
                    <tr>
                        <th>Pertanyaan (Opsional)</th>
                        <th>Jawaban yang diinginkan</th>
                        <th>Diperbarui (Timestamp)</th>
                        <th class="aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyFaqAdmin">
                    @foreach ($daftarFaqAdmin as $d)
                        <tr data-id="{{ $d['id'] }}"
                            data-pertanyaan="{{ $d['pertanyaan'] }}"
                            data-jawaban="{{ $d['jawaban'] }}">
                            <td class="tanya" data-label="Pertanyaan">
                                <strong>{{ $d['pertanyaan'] }}</strong>
                            </td>
                            <td class="jawab" data-label="Jawaban">
                                <span>{{ $d['jawaban'] }}</span>
                            </td>
                            <td class="angka" data-label="Diperbarui">
                                {{ $d['waktu'] }}
                            </td>
                            <td class="aksi" data-label="Aksi">
                                <button type="button" class="ad-btn garis kecil" data-aksi-faq="ubah">Ubah</button>
                                <button type="button" class="ad-btn garis kecil" data-aksi-faq="hapus">Hapus</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="ad-kosong" id="kosongFaqAdmin" hidden>
            <i class="fa-solid fa-comments"></i>
            <strong>Data tanya jawab tidak ditemukan</strong>
            <p>Ubah kata kunci pencarian atau tambahkan pasangan tanya jawab baru.</p>
        </div>
    </section>

    {{-- ===== Modal Tambah Data Chatbot & Ubah Data Chatbot sesuai Wireframe 1 ===== --}}
    @foreach (['tambah' => 'Tambah Data Chatbot', 'ubah' => 'Ubah Data Chatbot'] as $mode => $judulModal)
        <dialog class="ad-dlg" id="modal-chatbot-{{ $mode }}" aria-labelledby="judul-chatbot-{{ $mode }}">
            <form id="form-chatbot-{{ $mode }}" action="#" method="POST" novalidate>
                @csrf
                <input type="hidden" name="id_faq" value="">

                <div class="ad-dlg-kepala">
                    <h2 id="judul-chatbot-{{ $mode }}">{{ $judulModal }}</h2>
                    <button type="button" class="ad-ikon" data-tutup-dlg aria-label="Tutup">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="ad-dlg-isi">
                    <div class="ad-field">
                        <label for="pertanyaan-chatbot-{{ $mode }}">Pertanyaan (Opsional)</label>
                        <input type="text" id="pertanyaan-chatbot-{{ $mode }}" name="pertanyaan"
                               placeholder="Contoh: Berapa harga paket 3D Modelling Standard?">
                    </div>

                    <div class="ad-field">
                        <label for="jawaban-chatbot-{{ $mode }}">Jawaban yang diinginkan</label>
                        <textarea id="jawaban-chatbot-{{ $mode }}" name="jawaban" style="height:150px;"
                                  placeholder="Tuliskan jawaban lengkap yang akan ditampilkan Viz3D Assistant..." required></textarea>
                    </div>
                </div>

                <div class="ad-dlg-kaki">
                    <button type="button" class="ad-btn garis" data-tutup-dlg>Batal</button>
                    <button type="submit" class="ad-btn utama">Simpan</button>
                </div>
            </form>
        </dialog>
    @endforeach

</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/admin-panel.js') }}"></script>
@endpush
