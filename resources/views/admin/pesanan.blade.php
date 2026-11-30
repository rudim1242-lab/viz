@extends('layout.admin')

@section('judul', 'Kelola Pesanan')

@php
    // ===== Data Dummy Pesanan Masuk & Penugasan Desainer (S2-1-a, S2-1-d, S2-4-a, S2-4-c) =====
    $daftarDesainerTersedia = [
        ['nama' => 'Raka Pratama',   'spesialisasi' => ['Desain Grafis', '3D Modelling'], 'status' => 'Tersedia', 'beban' => '2/4'],
        ['nama' => 'Nadia Putri',    'spesialisasi' => ['Desain Grafis'],                 'status' => 'Tersedia', 'beban' => '1/4'],
        ['nama' => 'Bagas Prakoso',  'spesialisasi' => ['3D Modelling'],                  'status' => 'Tersedia', 'beban' => '1/4'],
        ['nama' => 'Sinta Maharani', 'spesialisasi' => ['Desain Grafis'],                 'status' => 'Tersedia', 'beban' => '0/4'],
        ['nama' => 'Citra Lestari',  'spesialisasi' => ['3D Modelling'],                  'status' => 'Tersedia', 'beban' => '1/4'],
        ['nama' => 'Dimas Arya',     'spesialisasi' => ['Desain Grafis'],                 'status' => 'Penuh',    'beban' => '4/4'],
    ];

    $daftarPesananAdmin = [
        [
            'no_pesanan'   => 'VIZ-20261130-104',
            'klien'        => 'Andi Wijaya',
            'layanan'      => 'Paket Standard — Poster & Banner',
            'kategori'     => 'Desain Grafis',
            'nama_proyek'  => 'Poster Festival Musik Senja 2026',
            'harga'        => 175000,
            'status_bayar' => 'Lunas (QRIS)',
            'deadline'     => '04 Des 2026',
            'lewat'        => false,
            'status'       => 'Antrean/Baru',
            'desainer'     => '',
            'deskripsi'    => 'Poster ukuran A3 & adaptasi feed Instagram dengan palet senja hangat dan tipografi modern.',
            'referensi'    => 'brief-festival-senja.pdf',
            'riwayat'      => [
                ['waktu' => '30 Nov 2026, 10:15', 'status' => 'Antrean/Baru', 'ket' => 'Pembayaran terverifikasi Lunas; pesanan masuk antrean penugasan Admin.'],
            ],
        ],
        [
            'no_pesanan'   => 'VIZ-20261130-103',
            'klien'        => 'Studio Karsa',
            'layanan'      => 'Paket Premium — 3D Interior',
            'kategori'     => '3D Modelling',
            'nama_proyek'  => 'Render 3D Interior Ruang Kafe Industrial',
            'harga'        => 750000,
            'status_bayar' => 'Lunas (Transfer BCA)',
            'deadline'     => '06 Des 2026',
            'lewat'        => false,
            'status'       => 'Antrean/Baru',
            'desainer'     => '',
            'deskripsi'    => 'Visualisasi 3D ruang kafe 6x8m gaya industrial kayu-besi, 3 sudut kamera + file .BLEND & .GLB.',
            'referensi'    => 'denah-kafe-karsa.zip',
            'riwayat'      => [
                ['waktu' => '30 Nov 2026, 09:05', 'status' => 'Antrean/Baru', 'ket' => 'Pesanan baru diterima dan menunggu penugasan desainer 3D.'],
            ],
        ],
        [
            'no_pesanan'   => 'VIZ-20261127-098',
            'klien'        => 'Mira Lestari',
            'layanan'      => 'Paket Standard — 3D Produk (.GLB)',
            'kategori'     => '3D Modelling',
            'nama_proyek'  => 'Model 3D Kemasan Botol Serum',
            'harga'        => 350000,
            'status_bayar' => 'Lunas (GoPay)',
            'deadline'     => '02 Des 2026',
            'lewat'        => false,
            'status'       => 'Dikerjakan',
            'desainer'     => 'Bagas Prakoso',
            'deskripsi'    => 'Model 3D botol kaca buram dengan label emas untuk katalog web interaktif (.GLB).',
            'referensi'    => 'label-serum-v2.png',
            'riwayat'      => [
                ['waktu' => '28 Nov 2026, 11:20', 'status' => 'Dikerjakan',   'ket' => 'Bagas Prakoso memulai pemodelan & teksturing PBR.'],
                ['waktu' => '27 Nov 2026, 15:40', 'status' => 'Antrean/Baru', 'ket' => 'Pesanan ditugaskan otomatis ke Bagas Prakoso.'],
            ],
        ],
        [
            'no_pesanan'   => 'VIZ-20261125-091',
            'klien'        => 'Budi Santoso',
            'layanan'      => 'Paket Standard — Banner Promosi',
            'kategori'     => 'Desain Grafis',
            'nama_proyek'  => 'Banner Promo Akhir Tahun E-Commerce',
            'harga'        => 175000,
            'status_bayar' => 'Lunas (Transfer Mandiri)',
            'deadline'     => '01 Des 2026',
            'lewat'        => false,
            'status'       => 'Revisi',
            'desainer'     => 'Nadia Putri',
            'deskripsi'    => 'Set banner utama website & sosial media promo diskon 50% akhir tahun.',
            'referensi'    => 'brand-guideline-budi.pdf',
            'riwayat'      => [
                ['waktu' => '29 Nov 2026, 16:10', 'status' => 'Revisi',       'ket' => 'Klien mengajukan Revisi #1: perbesar tipografi diskon & cerahkan aksen warna.'],
                ['waktu' => '26 Nov 2026, 10:00', 'status' => 'Dikerjakan',   'ket' => 'Nadia Putri mengunggah draf hasil awal.'],
                ['waktu' => '25 Nov 2026, 13:15', 'status' => 'Antrean/Baru', 'ket' => 'Pesanan masuk & ditugaskan ke Nadia Putri.'],
            ],
        ],
        [
            'no_pesanan'   => 'VIZ-20261121-084',
            'klien'        => 'Hendra Kusuma',
            'layanan'      => 'Paket Premium — 3D Karakter Maskot',
            'kategori'     => '3D Modelling',
            'nama_proyek'  => 'Karakter Maskot 3D Robot Edukasi',
            'harga'        => 750000,
            'status_bayar' => 'Lunas (Transfer BCA)',
            'deadline'     => '28 Nov 2026',
            'lewat'        => true,
            'status'       => 'Dikerjakan',
            'desainer'     => 'Raka Pratama',
            'deskripsi'    => 'Pemodelan karakter robot stylized siap rigging & ekspor .GLB untuk aplikasi belajar.',
            'referensi'    => 'sketsa-robot-hendra.png',
            'riwayat'      => [
                ['waktu' => '29 Nov 2026, 08:00', 'status' => 'Dikerjakan',   'ket' => 'Peringatan otomatis: proyek melewati batas waktu (Deadline 28 Nov 2026).'],
                ['waktu' => '22 Nov 2026, 09:30', 'status' => 'Dikerjakan',   'ket' => 'Raka Pratama mengerjakan tahap rigging & shading.'],
            ],
        ],
        [
            'no_pesanan'   => 'VIZ-20261120-079',
            'klien'        => 'Kania Event',
            'layanan'      => 'Paket Basic — Poster Acara',
            'kategori'     => 'Desain Grafis',
            'nama_proyek'  => 'Poster Seminar Teknologi AI Kampus',
            'harga'        => 75000,
            'status_bayar' => 'Lunas (OVO)',
            'deadline'     => '27 Nov 2026',
            'lewat'        => true,
            'status'       => 'Revisi',
            'desainer'     => 'Sinta Maharani',
            'deskripsi'    => 'Poster seminar nasional bertema AI dengan foto 3 pembicara dan QR pendaftaran.',
            'referensi'    => 'foto-pembicara.zip',
            'riwayat'      => [
                ['waktu' => '28 Nov 2026, 08:00', 'status' => 'Revisi',       'ket' => 'Melewati deadline saat tahap Revisi #2; peringatan terkirim ke desainer.'],
                ['waktu' => '25 Nov 2026, 14:45', 'status' => 'Revisi',       'ket' => 'Klien meminta perubahan urutan nama pembicara.'],
            ],
        ],
        [
            'no_pesanan'   => 'VIZ-20261118-072',
            'klien'        => 'Kedai Kopi Nusantara',
            'layanan'      => 'Paket Standard — Logo & Identitas',
            'kategori'     => 'Desain Grafis',
            'nama_proyek'  => 'Logo & Kemasan Cup Kopi Nusantara',
            'harga'        => 175000,
            'status_bayar' => 'Lunas (QRIS)',
            'deadline'     => '24 Nov 2026',
            'lewat'        => false,
            'status'       => 'Selesai',
            'desainer'     => 'Raka Pratama',
            'deskripsi'    => 'Logo minimalis modern bertema biji kopi lokal + desain stiker gelas.',
            'referensi'    => 'moodboard-kopi.pdf',
            'riwayat'      => [
                ['waktu' => '23 Nov 2026, 17:30', 'status' => 'Selesai',      'ket' => 'File final diunggah & disetujui klien. Pesanan selesai.'],
                ['waktu' => '19 Nov 2026, 10:10', 'status' => 'Dikerjakan',   'ket' => 'Raka Pratama mulai pengerjaan konsep logo.'],
            ],
        ],
    ];

    $formatRupiah = fn ($angka) => 'Rp ' . number_format($angka, 0, ',', '.');

    $kelasStatus = fn ($st) => match ($st) {
        'Antrean/Baru' => 'menunggu',
        'Dikerjakan'   => 'dikerjakan',
        'Revisi'       => 'revisi',
        'Selesai'      => 'selesai',
        default        => 'menunggu',
    };
@endphp

@section('konten')
<div id="halamanAdminPesanan" data-desainer='@json($daftarDesainerTersedia)'>

    {{-- Header Halaman sesuai Wireframe 5 --}}
    <div class="ad-judul-halaman">
        <div>
            <h1>KELOLA Pesanan</h1>
            <p>Pantau pesanan masuk, tugaskan desainer untuk pesanan antrean, dan perbarui status pengerjaan.</p>
        </div>
    </div>

    {{-- ===== 5 Kartu Ringkasan Status sesuai Wireframe 5 ===== --}}
    <div class="ad-stat-grid lima" id="kartuFilterStatusPesanan" role="group" aria-label="Filter Status Pesanan">
        <button type="button" class="ad-stat" data-filter-status="Semua" aria-pressed="true">
            <span class="ik"><i class="fa-solid fa-layer-group"></i></span>
            <span>
                <strong data-count="Semua">{{ count($daftarPesananAdmin) }}</strong>
                <span class="lbl">Semua</span>
            </span>
        </button>

        <button type="button" class="ad-stat" data-filter-status="Antrean/Baru" aria-pressed="false">
            <span class="ik or"><i class="fa-solid fa-inbox"></i></span>
            <span>
                <strong data-count="Antrean/Baru">0</strong>
                <span class="lbl">Antrean/Baru</span>
            </span>
        </button>

        <button type="button" class="ad-stat" data-filter-status="Dikerjakan" aria-pressed="false">
            <span class="ik cy"><i class="fa-solid fa-spinner"></i></span>
            <span>
                <strong data-count="Dikerjakan">0</strong>
                <span class="lbl">Dikerjakan</span>
            </span>
        </button>

        <button type="button" class="ad-stat" data-filter-status="Revisi" aria-pressed="false">
            <span class="ik or"><i class="fa-solid fa-rotate"></i></span>
            <span>
                <strong data-count="Revisi">0</strong>
                <span class="lbl">Revisi</span>
            </span>
        </button>

        <button type="button" class="ad-stat" data-filter-status="Melewati Deadline" aria-pressed="false">
            <span class="ik hi"><i class="fa-solid fa-clock"></i></span>
            <span>
                <strong data-count="Melewati Deadline">0</strong>
                <span class="lbl">Melewati Deadline</span>
            </span>
        </button>
    </div>

    {{-- ===== Kartu Tabel Kelola Pesanan sesuai Wireframe 5 ===== --}}
    <section class="ad-kartu" aria-label="Daftar Pesanan Klien">
        <div class="ad-toolbar">
            <div class="ad-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="cariPesananAdmin" placeholder="Cari No. Pesanan, Klien, Nama Proyek, atau Desainer..." autocomplete="off">
            </div>

            <select class="ad-saring" id="filterKategoriPesanan" aria-label="Filter Kategori">
                <option value="">Kategori (Semua)</option>
                <option value="Desain Grafis">Desain Grafis</option>
                <option value="3D Modelling">3D Modelling</option>
            </select>

            <span class="ad-hitung">Total Pesanan: <strong id="totalPesananAdmin">{{ count($daftarPesananAdmin) }}</strong></span>
        </div>

        <div class="ad-tabel-wrap">
            <table class="ad-tabel" id="tabelPesananAdmin">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Klien</th>
                        <th>Layanan</th>
                        <th>Harga</th>
                        <th>Deadline</th>
                        <th>Pengerjaan</th>
                        <th>Desainer</th>
                        <th class="aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyPesananAdmin">
                    @foreach ($daftarPesananAdmin as $p)
                        <tr class="{{ $p['lewat'] ? 'lewat' : '' }}"
                            data-no="{{ $p['no_pesanan'] }}"
                            data-klien="{{ $p['klien'] }}"
                            data-layanan="{{ $p['layanan'] }}"
                            data-kategori="{{ $p['kategori'] }}"
                            data-proyek="{{ $p['nama_proyek'] }}"
                            data-harga="{{ $formatRupiah($p['harga']) }}"
                            data-bayar="{{ $p['status_bayar'] }}"
                            data-deadline="{{ $p['deadline'] }}"
                            data-lewat="{{ $p['lewat'] ? '1' : '0' }}"
                            data-status="{{ $p['status'] }}"
                            data-desainer="{{ $p['desainer'] }}"
                            data-deskripsi="{{ $p['deskripsi'] }}"
                            data-referensi="{{ $p['referensi'] }}"
                            data-riwayat='@json($p['riwayat'])'>
                            <td class="mono" data-label="No. Pesanan">
                                <strong>{{ $p['no_pesanan'] }}</strong>
                            </td>
                            <td data-label="Klien">
                                {{ $p['klien'] }}
                            </td>
                            <td class="nama" data-label="Layanan">
                                <strong>{{ $p['layanan'] }}</strong>
                                <small>({{ $p['kategori'] }})</small>
                                <small>{{ $p['nama_proyek'] }}</small>
                            </td>
                            <td class="angka" data-label="Harga">
                                <strong>{{ $formatRupiah($p['harga']) }}</strong>
                            </td>
                            <td class="angka" data-label="Deadline">
                                <div>{{ $p['deadline'] }}</div>
                                @if ($p['lewat'])
                                    <span class="ad-badge-telat"><i class="fa-solid fa-triangle-exclamation"></i> Lewat Deadline</span>
                                @endif
                            </td>
                            <td data-label="Pengerjaan">
                                <span class="ad-st {{ $kelasStatus($p['status']) }}" data-sel-status>{{ $p['status'] }}</span>
                            </td>
                            <td data-label="Desainer" data-sel-desainer>
                                @if (!empty($p['desainer']))
                                    <strong>{{ $p['desainer'] }}</strong>
                                @else
                                    <span class="belum-ditugaskan">Belum Ditugaskan</span>
                                @endif
                            </td>
                            <td class="aksi" data-label="Aksi">
                                <button type="button" class="ad-btn garis kecil" data-lihat-detail>Lihat Detail</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="ad-kosong" id="kosongPesananAdmin" hidden>
            <i class="fa-solid fa-box-open"></i>
            <strong>Pesanan tidak ditemukan</strong>
            <p>Ubah filter kartu status, kategori layanan, atau kata kunci pencarian.</p>
        </div>
    </section>

    {{-- ==================== MODAL 1: DETAIL PESANAN (No. Pesanan) sesuai Wireframe 5 ==================== --}}
    <dialog class="ad-dlg" id="modalDetailPesanan" aria-labelledby="judulDetailPesanan">
        <div class="ad-dlg-bungkus">
            <div class="ad-dlg-kepala">
                <h2 id="judulDetailPesanan">DETAIL PESANAN (<span id="detNoPesanan">-</span>)</h2>
                <button type="button" class="ad-ikon" data-tutup-dlg aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="ad-dlg-isi">
                <div class="ad-detail-baris">
                    <span class="lbl">Klien</span>
                    <div class="ad-detail-val" id="detKlien">-</div>
                </div>
                <div class="ad-detail-baris">
                    <span class="lbl">Layanan</span>
                    <div class="ad-detail-val" id="detLayanan">-</div>
                </div>
                <div class="ad-dua" style="margin-bottom:.65rem;">
                    <div class="ad-field" style="margin:0;">
                        <label>Total Harga</label>
                        <div class="ad-detail-val" id="detHarga">-</div>
                    </div>
                    <div class="ad-field" style="margin:0;">
                        <label>Status Bayar</label>
                        <div class="ad-detail-val" id="detStatusBayar">-</div>
                    </div>
                </div>
                <div class="ad-detail-baris">
                    <span class="lbl">Deadline</span>
                    <div class="ad-detail-val" id="detDeadline">-</div>
                </div>
                <div class="ad-detail-baris">
                    <span class="lbl">Desainer</span>
                    <div class="ad-detail-val" id="detDesainer">-</div>
                </div>
                <div class="ad-field" style="margin-bottom:.75rem;">
                    <label>Deskripsi</label>
                    <div class="ad-detail-val" id="detDeskripsi" style="min-height:60px;line-height:1.45;">-</div>
                </div>
                <div class="ad-detail-baris">
                    <span class="lbl">File Referensi</span>
                    <div class="ad-detail-val" style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
                        <span id="detReferensi">-</span>
                        <button type="button" class="ad-btn garis kecil" id="btnUnduhRefAdmin">
                            <i class="fa-solid fa-download"></i> Unduh
                        </button>
                    </div>
                </div>

                <div class="ad-field" style="margin-bottom:0;">
                    <label>Riwayat Status</label>
                    <div class="ad-riwayat-box">
                        <ul class="ad-tl" id="detRiwayatList"></ul>
                    </div>
                </div>
            </div>

            <div class="ad-dlg-kaki" style="justify-content:flex-start;">
                <button type="button" class="ad-btn garis" data-tutup-dlg>Batal</button>
                <button type="button" class="ad-btn garis" id="btnBukaUbahRiwayat">Ubah Status</button>
                <button type="button" class="ad-btn utama" id="btnBukaTugaskan">Tugaskan / Ubah Desainer</button>
            </div>
        </div>
    </dialog>

    {{-- ==================== MODAL 2: UBAH RIWAYAT / STATUS (S2-4-a) sesuai Wireframe 5 ==================== --}}
    <dialog class="ad-dlg kecil" id="modalUbahRiwayat" aria-labelledby="judulUbahRiwayat">
        <form id="formUbahRiwayat" action="#" method="POST" novalidate>
            <div class="ad-dlg-kepala">
                <h2 id="judulUbahRiwayat">Ubah Riwayat</h2>
                <button type="button" class="ad-ikon" data-tutup-dlg aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="ad-dlg-isi">
                <div class="ad-field">
                    <label for="statusSaatIniInput">Status Saat Ini</label>
                    <input type="text" id="statusSaatIniInput" readonly>
                </div>

                <fieldset class="ad-field">
                    <legend>Status Pengerjaan Baru</legend>
                    <div class="ad-pilihan-dua">
                        @foreach (['Antrean/Baru', 'Dikerjakan', 'Revisi', 'Selesai'] as $st)
                            <label class="ad-pilih">
                                <input type="radio" name="status_baru" value="{{ $st }}">
                                <span class="ad-kotak" style="justify-content:center;padding:.55rem .7rem;">
                                    <span>{{ $st }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="ad-field" style="margin-bottom:0;">
                    <label for="catatanStatusBaru">Catatan Riwayat (Opsional)</label>
                    <input type="text" id="catatanStatusBaru" name="catatan"
                           placeholder="Contoh: Status diperbarui oleh Admin setelah konfirmasi progres">
                </div>
            </div>

            <div class="ad-dlg-kaki" style="justify-content:flex-start;">
                <button type="button" class="ad-btn garis" data-tutup-dlg>Tidak</button>
                <button type="submit" class="ad-btn utama">Simpan</button>
            </div>
        </form>
    </dialog>

    {{-- ==================== MODAL 3: TUGASKAN / UBAH PENUGASAN (S2-1-d) sesuai Wireframe 5 ==================== --}}
    <dialog class="ad-dlg kecil" id="modalTugaskanDesainer" aria-labelledby="judulTugaskanDesainer">
        <form id="formTugaskanDesainer" action="#" method="POST" novalidate>
            <div class="ad-dlg-kepala">
                <h2 id="judulTugaskanDesainer">TUGASKAN / UBAH PENUGASAN</h2>
                <button type="button" class="ad-ikon" data-tutup-dlg aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="ad-dlg-isi">
                <div class="ad-field">
                    <label for="tugasNoPesanan">No Pesanan</label>
                    <input type="text" id="tugasNoPesanan" readonly>
                </div>
                <div class="ad-field">
                    <label for="tugasKategori">Kategori Layanan</label>
                    <input type="text" id="tugasKategori" readonly>
                </div>
                <div class="ad-field">
                    <label for="tugasStatusBayar">Status Bayar</label>
                    <input type="text" id="tugasStatusBayar" readonly>
                </div>
                <div class="ad-field" style="margin-bottom:0;">
                    <label for="pilihDesainerTugas">Pilih Desainer Tersedia (Sesuai Kategori Keahlian) :</label>
                    <select id="pilihDesainerTugas" name="desainer" required></select>
                </div>
            </div>

            <div class="ad-dlg-kaki" style="justify-content:flex-start;">
                <button type="button" class="ad-btn garis" data-tutup-dlg>Tidak</button>
                <button type="submit" class="ad-btn utama">Simpan</button>
            </div>
        </form>
    </dialog>

</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/admin-pesanan.js') }}"></script>
@endpush
