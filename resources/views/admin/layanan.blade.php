@extends('layout.admin')

@section('judul', 'Kelola Katalog Layanan')

@php
    // Data Dummy Katalog Layanan (S2-2-a & S2-2-b)
    $daftarLayanan = [
        [
            'id'        => 1,
            'nama'      => 'Desain Poster Acara & Festival (Basic)',
            'deskripsi' => 'Pembuatan poster 1 ukuran HD siap cetak dan publikasi media sosial, termasuk 1x kuota revisi.',
            'kategori'  => 'Desain Grafis',
            'harga'     => 75000,
            'estimasi'  => 2,
        ],
        [
            'id'        => 2,
            'nama'      => 'Paket Kampanye Poster & Banner Promosi (Standard)',
            'deskripsi' => 'Desain poster utama + adaptasi ukuran feed/story Instagram & file PDF/PNG tanpa kompresi (3x revisi).',
            'kategori'  => 'Desain Grafis',
            'harga'     => 175000,
            'estimasi'  => 3,
        ],
        [
            'id'        => 3,
            'nama'      => 'Branding & Visual Identity Lengkap (Premium)',
            'deskripsi' => 'Desain logo, poster, banner kampanye lengkap beserta file sumber editable PSD/AI (5x revisi).',
            'kategori'  => 'Desain Grafis',
            'harga'     => 350000,
            'estimasi'  => 5,
        ],
        [
            'id'        => 4,
            'nama'      => '3D Modelling Objek & Kemasan Produk (Basic)',
            'deskripsi' => 'Pemodelan 1 objek produk 3D sederhana lengkap dengan material dasar & render PNG HD (1x revisi).',
            'kategori'  => '3D Modelling',
            'harga'     => 150000,
            'estimasi'  => 3,
        ],
        [
            'id'        => 5,
            'nama'      => 'Visualisasi 3D Interior & Model Interaktif .GLB (Standard)',
            'deskripsi' => 'Pemodelan 3D ruangan interior atau produk bertekstur PBR lengkap + file WebGL .GLB (3x revisi).',
            'kategori'  => '3D Modelling',
            'harga'     => 350000,
            'estimasi'  => 4,
        ],
        [
            'id'        => 6,
            'nama'      => '3D Arsitektur Bangunan & Karakter Maskot (Premium)',
            'deskripsi' => 'Pemodelan 3D kompleks fasad bangunan/booth atau karakter siap animasi + file sumber .BLEND/.GLB (5x revisi).',
            'kategori'  => '3D Modelling',
            'harga'     => 750000,
            'estimasi'  => 7,
        ],
    ];

    $formatRupiah = fn ($angka) => 'Rp ' . number_format($angka, 0, ',', '.');
@endphp

@section('konten')
<div id="halamanAdminLayanan">

    {{-- Header Halaman sesuai Wireframe 1 Kiri Atas --}}
    <div class="ad-judul-halaman">
        <div>
            <h1>KELOLA KATALOG LAYANAN</h1>
            <p>Atur daftar layanan Desain Grafis &amp; 3D Modelling, harga paket, serta estimasi waktu pengerjaan.</p>
        </div>
        <div class="ad-kontrol">
            <a href="{{ route('publik.beranda') }}" class="ad-btn garis">
                <i class="fa-solid fa-house"></i>
                <span>Halaman Utama</span>
            </a>
            <button type="button" class="ad-btn utama" id="btnBukaTambahLayanan">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Layanan</span>
            </button>
        </div>
    </div>

    {{-- Kartu Tabel Katalog Layanan --}}
    <section class="ad-kartu" aria-label="Daftar Katalog Layanan">
        <div class="ad-toolbar">
            <div class="ad-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="cariLayananAdmin" placeholder="Cari nama atau deskripsi layanan..." autocomplete="off">
            </div>

            <select class="ad-saring" id="filterKategoriLayanan" aria-label="Filter Kategori Layanan">
                <option value="">Kategori (Semua)</option>
                <option value="Desain Grafis">Desain Grafis</option>
                <option value="3D Modelling">3D Modelling</option>
            </select>

            <span class="ad-hitung">Total Layanan: <strong id="totalLayananAdmin">{{ count($daftarLayanan) }}</strong></span>
        </div>

        <div class="ad-tabel-wrap">
            <table class="ad-tabel" id="tabelLayananAdmin">
                <thead>
                    <tr>
                        <th>Layanan</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Estimasi</th>
                        <th class="aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyLayananAdmin">
                    @foreach ($daftarLayanan as $d)
                        @php
                            $kelasKat = $d['kategori'] === '3D Modelling' ? 'd3' : 'grafis';
                            $ikonKat = $d['kategori'] === '3D Modelling' ? 'fa-cube' : 'fa-palette';
                        @endphp
                        <tr data-id="{{ $d['id'] }}"
                            data-nama="{{ $d['nama'] }}"
                            data-deskripsi="{{ $d['deskripsi'] }}"
                            data-kategori="{{ $d['kategori'] }}"
                            data-harga="{{ $d['harga'] }}"
                            data-estimasi="{{ $d['estimasi'] }}">
                            <td class="nama" data-label="Layanan">
                                <strong>{{ $d['nama'] }}</strong>
                                <small>{{ $d['deskripsi'] }}</small>
                            </td>
                            <td data-label="Kategori">
                                <span class="ad-lencana {{ $kelasKat }}">
                                    <i class="fa-solid {{ $ikonKat }}"></i>
                                    {{ $d['kategori'] }}
                                </span>
                            </td>
                            <td class="angka" data-label="Harga">
                                <strong>{{ $formatRupiah($d['harga']) }}</strong>
                            </td>
                            <td class="angka" data-label="Estimasi">
                                {{ $d['estimasi'] }} Hari
                            </td>
                            <td class="aksi" data-label="Aksi">
                                <button type="button" class="ad-btn garis kecil" data-aksi-layanan="ubah">Ubah</button>
                                <button type="button" class="ad-btn garis kecil" data-aksi-layanan="hapus">Hapus</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="ad-kosong" id="kosongLayananAdmin" hidden>
            <i class="fa-solid fa-layer-group"></i>
            <strong>Layanan tidak ditemukan</strong>
            <p>Ubah kata kunci pencarian atau filter kategori layanan.</p>
        </div>
    </section>

    {{-- ===== Modal Tambah Layanan & Ubah Layanan sesuai Wireframe 1 ===== --}}
    @foreach (['tambah' => 'Tambah Layanan', 'ubah' => 'Ubah Layanan'] as $mode => $judulModal)
        <dialog class="ad-dlg" id="modal-layanan-{{ $mode }}" aria-labelledby="judul-layanan-{{ $mode }}">
            <form id="form-layanan-{{ $mode }}" action="#" method="POST" novalidate>
                @csrf
                <input type="hidden" name="id_layanan" value="">

                <div class="ad-dlg-kepala">
                    <h2 id="judul-layanan-{{ $mode }}">{{ $judulModal }}</h2>
                    <button type="button" class="ad-ikon" data-tutup-dlg aria-label="Tutup">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="ad-dlg-isi">
                    {{-- Kategori (2 kotak sesuai Wireframe 1) --}}
                    <fieldset class="ad-field">
                        <legend>Kategori</legend>
                        <div class="ad-pilihan-dua">
                            <label class="ad-pilih">
                                <input type="radio" name="kategori" value="Desain Grafis" checked>
                                <span class="ad-kotak">
                                    <i class="fa-solid fa-palette"></i>
                                    <span>Desain Grafis</span>
                                </span>
                            </label>
                            <label class="ad-pilih">
                                <input type="radio" name="kategori" value="3D Modelling">
                                <span class="ad-kotak">
                                    <i class="fa-solid fa-cube"></i>
                                    <span>3D Modelling</span>
                                </span>
                            </label>
                        </div>
                    </fieldset>

                    {{-- Nama Layanan --}}
                    <div class="ad-field">
                        <label for="nama-layanan-{{ $mode }}">Nama Layanan</label>
                        <input type="text" id="nama-layanan-{{ $mode }}" name="nama"
                               placeholder="Contoh: Desain Poster Acara / 3D Interior Ruangan" required>
                    </div>

                    {{-- Deskripsi --}}
                    <div class="ad-field">
                        <label for="deskripsi-layanan-{{ $mode }}">Deskripsi</label>
                        <textarea id="deskripsi-layanan-{{ $mode }}" name="deskripsi"
                                  placeholder="Jelaskan rincian cakupan layanan, format file, dan kuota revisi..." required></textarea>
                    </div>

                    {{-- Harga & Estimasi (2 Kolom sesuai Wireframe 1) --}}
                    <div class="ad-dua">
                        <div class="ad-field">
                            <label for="harga-layanan-{{ $mode }}">Harga (Rp)</label>
                            <input type="number" id="harga-layanan-{{ $mode }}" name="harga" min="1000" step="5000"
                                   placeholder="175000" required>
                        </div>
                        <div class="ad-field">
                            <label for="estimasi-layanan-{{ $mode }}">Estimasi (Hari)</label>
                            <input type="number" id="estimasi-layanan-{{ $mode }}" name="estimasi" min="1" max="60"
                                   placeholder="3" required>
                        </div>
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
