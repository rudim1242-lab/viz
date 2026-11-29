@extends('layout.desainer')

@section('judul', 'Portofolio Saya')

@php
    // ===== Data Dummy Portofolio Desainer (menggunakan aset nyata di public/assets/images & public/assets/3D) =====
    $profil = [
        'nama'         => 'Raka Pratama',
        'status'       => 'Tersedia',
        'spesialisasi' => ['Desain Grafis', '3D Modelling'],
    ];
    $profilNav = ['nama' => $profil['nama'], 'status' => $profil['status']];

    $daftarKarya = [
        [
            'id'        => 1,
            'kategori'  => 'Desain Grafis',
            'nama'      => 'Poster Time Management — Don\'t Waste Your Time',
            'deskripsi' => 'Desain poster tipografi kreatif bertema manajemen waktu dengan komposisi kontras modern.',
            'file'      => 'images/Dontwsteyourtime.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-28 14:20',
        ],
        [
            'id'        => 2,
            'kategori'  => '3D Modelling',
            'nama'      => 'Visualisasi 3D Interior Ruang Dapur Modern',
            'deskripsi' => 'Render arsitektur 3D ruang dapur minimalis dengan pencahayaan alami dan material kayu hangat.',
            'file'      => 'images/ruang_dapur.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-26 10:15',
        ],
        [
            'id'        => 3,
            'kategori'  => '3D Modelling',
            'nama'      => 'Model 3D Interaktif Karakter Udin Man (.GLB)',
            'deskripsi' => 'Karakter maskot 3D low-poly siap animasi yang dapat diputar 360 derajat secara interaktif.',
            'file'      => '3D/udin_man.glb',
            'poster'    => 'images/udin_man.png',
            'tipe'      => '3d',
            'waktu'     => '2026-11-24 16:40',
        ],
        [
            'id'        => 4,
            'kategori'  => 'Desain Grafis',
            'nama'      => 'Poster Kampanye Sosial & Edukasi MBG',
            'deskripsi' => 'Desain visual poster informatif dengan ilustrasi dan tata letak hierarki yang bersih.',
            'file'      => 'images/MBG.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-21 11:05',
        ],
        [
            'id'        => 5,
            'kategori'  => '3D Modelling',
            'nama'      => '3D Render Eksterior Bangunan Komersial',
            'deskripsi' => 'Pemodelan fasad bangunan modern lengkap dengan lanskap dan pencahayaan sore hari.',
            'file'      => 'images/bangunan.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-18 09:30',
        ],
        [
            'id'        => 6,
            'kategori'  => '3D Modelling',
            'nama'      => 'Model 3D Produk Botol Minuman (.GLB)',
            'deskripsi' => 'Objek 3D kemasan botol produk untuk pratinjau katalog interaktif berbasis WebGL.',
            'file'      => '3D/botol.glb',
            'poster'    => 'images/donut.png',
            'tipe'      => '3d',
            'waktu'     => '2026-11-15 19:50',
        ],
        [
            'id'        => 7,
            'kategori'  => 'Desain Grafis',
            'nama'      => 'Artwork Digital Brush Effect & Manipulasi Foto',
            'deskripsi' => 'Eksplorasi efek sapuan kuas digital beresolusi tinggi untuk sampul dan materi promosi.',
            'file'      => 'images/STATIC.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-12 13:25',
        ],
        [
            'id'        => 8,
            'kategori'  => '3D Modelling',
            'nama'      => 'Render 3D Produk Kuliner Ice Cream & Donut',
            'deskripsi' => 'Ilustrasi 3D makanan penutup dengan tekstur glasir mengilap dan warna pastel.',
            'file'      => 'images/ice cream.png',
            'tipe'      => 'image',
            'waktu'     => '2026-11-08 08:45',
        ],
        [
            'id'        => 9,
            'kategori'  => '3D Modelling',
            'nama'      => 'Model 3D Toko & Booth Pameran (.GLB)',
            'deskripsi' => 'Pemodelan 3D booth toko hasil ekspor Blender yang dapat diinspeksi langsung di browser.',
            'file'      => '3D/tokoblend.glb',
            'poster'    => 'images/coin.png',
            'tipe'      => '3d',
            'waktu'     => '2026-11-03 15:10',
        ],
    ];

    $formatWaktu = fn ($w) => \Carbon\Carbon::parse($w)->locale('id')->translatedFormat('d M Y, H:i');
@endphp

@section('konten')
<div id="halamanPortofolio">

    {{-- Header Halaman & Tombol Aksi Utama sesuai Wireframe 2 --}}
    <div class="ad-judul-halaman">
        <div>
            <h1>PORTOFOLIO SAYA</h1>
        </div>
        <div class="ad-kontrol">
            <a href="{{ url('/') }}" class="ad-btn garis">
                <i class="fa-solid fa-house"></i>
                <span>Halaman Utama</span>
            </a>
            <button type="button" class="ad-btn utama" id="tombolTambahKarya">
                <i class="fa-solid fa-plus"></i>
                <span>Tambah Karya</span>
            </button>
        </div>
    </div>

    {{-- ===== Kartu Profil Dan Ketersediaan (S3-8-a) ===== --}}
    <section class="ad-kartu ad-status" aria-labelledby="judulProfilKetersediaan">
        <div class="ad-status-ikon" aria-hidden="true">
            <i class="fa-solid fa-user-check"></i>
        </div>
        <div class="ad-status-info">
            <h2 id="judulProfilKetersediaan">Profil Dan Ketersediaan</h2>
            <div class="ad-profil-grid">
                <div class="ad-profil-item">
                    <small>Nama Desainer</small>
                    <strong id="profilNama">{{ $profil['nama'] }}</strong>
                </div>
                <div class="ad-profil-item">
                    <small>Status</small>
                    <div>
                        <span id="profilStatus"
                              data-status="{{ $profil['status'] }}"
                              class="ad-titik {{ strtolower($profil['status']) === 'tersedia' ? 'aktif' : 'mati' }}">{{ $profil['status'] }}</span>
                    </div>
                </div>
                <div class="ad-profil-item">
                    <small>Spesialisasi</small>
                    <div id="profilSpesialisasi"
                         data-spesialisasi='@json($profil['spesialisasi'])'
                         style="display:flex;flex-wrap:wrap;gap:.4rem;margin-top:.15rem;">
                        @foreach ($profil['spesialisasi'] as $sp)
                            <span class="ad-lencana {{ $sp === '3D Modelling' ? 'd3' : 'grafis' }}">
                                <i class="fa-solid {{ $sp === '3D Modelling' ? 'fa-cube' : 'fa-palette' }}"></i>
                                {{ $sp }}
                            </span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <button type="button" class="ad-btn garis" id="tombolUbahStatus">
            <i class="fa-solid fa-sliders"></i>
            <span>Ubah Status</span>
        </button>
    </section>

    {{-- ===== Galeri Portofolio Saya (S3-7-a & S3-7-b) ===== --}}
    <section class="ad-kartu" aria-label="Galeri Portofolio Saya">
        <div class="ad-toolbar">
            <div class="ad-cari">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" id="inputCari" placeholder="Cari nama atau deskripsi karya..." autocomplete="off">
            </div>

            <select class="ad-saring" id="filterKategori" aria-label="Filter Kategori">
                <option value="">Semua Kategori</option>
                <option value="Desain Grafis">Desain Grafis</option>
                <option value="3D Modelling">3D Modelling</option>
            </select>

            <span class="ad-hitung">Total Karya: <strong id="totalKarya">{{ count($daftarKarya) }}</strong></span>
        </div>

        <div class="ad-galeri" id="galeriKarya">
            @foreach ($daftarKarya as $karya)
                @php
                    $urlAset = asset('assets/' . $karya['file']);
                    $namaBerkas = basename($karya['file']);
                    $is3d = ($karya['tipe'] ?? 'image') === '3d';
                    $lencanaKelas = $karya['kategori'] === '3D Modelling' ? 'd3' : 'grafis';
                @endphp
                <article class="ad-karya"
                         data-id="{{ $karya['id'] }}"
                         data-kategori="{{ $karya['kategori'] }}"
                         data-nama="{{ $karya['nama'] }}"
                         data-deskripsi="{{ $karya['deskripsi'] }}"
                         data-gambar="{{ $urlAset }}"
                         data-file="{{ $namaBerkas }}"
                         data-tipe="{{ $is3d ? '3d' : 'image' }}">
                    <div class="ad-kotak-gambar">
                        @if ($is3d)
                            <model-viewer src="{{ $urlAset }}"
                                          @if(!empty($karya['poster'])) poster="{{ asset('assets/' . $karya['poster']) }}" @endif
                                          alt="{{ $karya['nama'] }}"
                                          camera-controls
                                          auto-rotate
                                          shadow-intensity="1"
                                          loading="lazy"></model-viewer>
                        @else
                            <img src="{{ $urlAset }}" alt="{{ $karya['nama'] }}" loading="lazy">
                        @endif
                        <span class="ad-lencana {{ $lencanaKelas }}">
                            <i class="fa-solid {{ $karya['kategori'] === '3D Modelling' ? 'fa-cube' : 'fa-palette' }}"></i>
                            {{ $karya['kategori'] }}
                        </span>
                    </div>

                    <div class="ad-karya-isi">
                        <strong title="{{ $karya['nama'] }}">{{ $karya['nama'] }}</strong>
                        <small class="ad-karya-waktu">{{ $formatWaktu($karya['waktu']) }}</small>
                    </div>

                    <div class="ad-karya-aksi">
                        <button type="button" class="ad-btn garis kecil" data-aksi="ubah">
                            <i class="fa-regular fa-pen-to-square"></i>
                            <span>Ubah</span>
                        </button>
                        <button type="button" class="ad-btn garis kecil" data-aksi="hapus">
                            <i class="fa-regular fa-trash-can"></i>
                            <span>Hapus</span>
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="ad-kosong" id="galeriKosong" @if(count($daftarKarya) > 0) hidden @endif>
            <i class="fa-regular fa-folder-open"></i>
            <strong>Belum ada karya yang ditemukan</strong>
            <p>Ubah kata kunci pencarian/filter kategori, atau tambahkan karya baru ke portofolio Anda.</p>
        </div>
    </section>

    {{-- ===== Modal 1: Tambah Karya (S3-7-a) & Modal 2: Ubah Karya (S3-7-b) ===== --}}
    @foreach (['tambah' => 'Tambah Karya', 'ubah' => 'Ubah Karya'] as $mode => $judulModal)
        <dialog class="ad-dlg" id="modal-{{ $mode }}" aria-labelledby="judul-modal-{{ $mode }}">
            <form id="form-{{ $mode }}" action="#" method="POST" enctype="multipart/form-data" novalidate>
                @csrf
                <input type="hidden" name="id_karya" value="">

                <div class="ad-dlg-kepala">
                    <h2 id="judul-modal-{{ $mode }}">{{ $judulModal }}</h2>
                    <button type="button" class="ad-ikon" data-tutup aria-label="Tutup">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="ad-dlg-isi">
                    {{-- Kategori (2 kotak pilihan sesuai Wireframe 2) --}}
                    <fieldset class="ad-field" data-field="kategori">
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
                        <p class="ad-galat" data-galat="kategori"></p>
                    </fieldset>

                    {{-- Nama Karya --}}
                    <div class="ad-field">
                        <label for="nama-{{ $mode }}">Nama Karya</label>
                        <input type="text" id="nama-{{ $mode }}" name="nama" maxlength="90"
                               placeholder="Contoh: Poster Festival Musik / Render Interior Dapur">
                        <p class="ad-galat" data-galat="nama"></p>
                    </div>

                    {{-- Deskripsi --}}
                    <div class="ad-field">
                        <label for="deskripsi-{{ $mode }}">Deskripsi</label>
                        <textarea id="deskripsi-{{ $mode }}" name="deskripsi" maxlength="350"
                                  placeholder="Jelaskan konsep, teknik, atau detail karya portofolio ini..."></textarea>
                        <p class="ad-galat" data-galat="deskripsi"></p>
                    </div>

                    {{-- Gambar Atau Hasil render --}}
                    <div class="ad-field">
                        <span class="ad-lbl">Gambar Atau Hasil render</span>
                        <label class="ad-unggah" data-zona-unggah>
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span>Klik atau seret gambar / file 3D (.glb) ke sini</span>
                            <small>Mendukung PNG, JPG, WEBP, SVG, atau model 3D (.GLB)</small>
                            <input type="file" name="gambar" accept="image/*,.glb,model/gltf-binary" class="ad-sr">
                        </label>
                        <p class="ad-galat" data-galat="gambar"></p>

                        {{-- Pratinjau file baru yang dipilih --}}
                        <div class="ad-pratinjau" data-pratinjau-baru hidden>
                            <div data-media-baru></div>
                            <div class="ket">
                                <strong data-nama-baru>-</strong>
                                <small data-ukuran-baru>File baru siap disimpan</small>
                            </div>
                            <button type="button" class="ad-ikon" data-hapus-file title="Batalkan file baru">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        {{-- Pratinjau Gambar Saat Ini khusus Modal Ubah Karya (sesuai Wireframe 2) --}}
                        @if ($mode === 'ubah')
                            <div class="ad-pratinjau" id="kotakGambarSaatIni">
                                <div id="mediaGambarSaatIni">
                                    <img src="" alt="Gambar Saat Ini" id="gambarSaatIni">
                                </div>
                                <div class="ket">
                                    <strong>Gambar Saat Ini</strong>
                                    <small id="namaGambarSaatIni">-</small>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="ad-dlg-kaki">
                    <button type="button" class="ad-btn garis" data-tutup>Batal</button>
                    <button type="submit" class="ad-btn utama">Simpan</button>
                </div>
            </form>
        </dialog>
    @endforeach

    {{-- ===== Modal 3: Atur Ketersediaan (S3-8-a) ===== --}}
    <dialog class="ad-dlg kecil" id="modal-ketersediaan" aria-labelledby="judul-modal-ketersediaan">
        <form id="form-ketersediaan" action="#" method="POST" novalidate>
            @csrf
            <div class="ad-dlg-kepala">
                <h2 id="judul-modal-ketersediaan">Atur Ketersediaan</h2>
                <button type="button" class="ad-ikon" data-tutup aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="ad-dlg-isi">
                {{-- Status Ketersediaan (2 kotak sesuai Wireframe 2) --}}
                <fieldset class="ad-field" data-field="status">
                    <legend>Status Ketersediaan</legend>
                    <div class="ad-pilihan-dua">
                        <label class="ad-pilih">
                            <input type="radio" name="status" value="Tersedia" @checked($profil['status'] === 'Tersedia')>
                            <span class="ad-kotak">
                                <i class="fa-solid fa-circle-check"></i>
                                <span>Tersedia</span>
                            </span>
                        </label>
                        <label class="ad-pilih">
                            <input type="radio" name="status" value="Sibuk" @checked($profil['status'] === 'Sibuk')>
                            <span class="ad-kotak">
                                <i class="fa-solid fa-clock"></i>
                                <span>Sibuk</span>
                            </span>
                        </label>
                    </div>
                    <p class="ad-galat" data-galat="status"></p>
                </fieldset>

                {{-- Spesialisasi (2 kotak sesuai Wireframe 2) --}}
                <fieldset class="ad-field" data-field="spesialisasi">
                    <legend>Spesialisasi</legend>
                    <div class="ad-pilihan-dua">
                        <label class="ad-pilih">
                            <input type="checkbox" name="spesialisasi[]" value="Desain Grafis"
                                   @checked(in_array('Desain Grafis', $profil['spesialisasi']))>
                            <span class="ad-kotak">
                                <i class="fa-solid fa-palette"></i>
                                <span>Desain Grafis</span>
                            </span>
                        </label>
                        <label class="ad-pilih">
                            <input type="checkbox" name="spesialisasi[]" value="3D Modelling"
                                   @checked(in_array('3D Modelling', $profil['spesialisasi']))>
                            <span class="ad-kotak">
                                <i class="fa-solid fa-cube"></i>
                                <span>3D Modelling</span>
                            </span>
                        </label>
                    </div>
                    <p class="ad-galat" data-galat="spesialisasi"></p>
                </fieldset>
            </div>

            <div class="ad-dlg-kaki">
                <button type="button" class="ad-btn garis" data-tutup>Tidak</button>
                <button type="submit" class="ad-btn utama">Simpan</button>
            </div>
        </form>
    </dialog>

</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/desainer-portofolio.js') }}"></script>
@endpush
