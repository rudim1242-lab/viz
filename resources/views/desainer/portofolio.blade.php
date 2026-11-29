@extends('layout.desainer')

@section('judul', $judul ?? 'Portofolio Saya')

@php
    // Profil & status ketersediaan: ambil dari tabel desainer jika tersedia, atau session / default
    $profilSession = session('profil_desainer');
    if (!empty($profilDesainer)) {
        $spesDb = json_decode($profilDesainer->spesialisasi ?? '[]', true);
        $profil = [
            'nama'         => $profilDesainer->nama ?? (auth()->user()->name ?? 'Raka Pratama'),
            'status'       => $profilDesainer->status_ketersediaan ?? 'Tersedia',
            'spesialisasi' => is_array($spesDb) && count($spesDb) ? $spesDb : ['Desain Grafis', '3D Modelling'],
        ];
    } elseif (is_array($profilSession)) {
        $profil = $profilSession;
    } else {
        $profil = [
            'nama'         => auth()->user()->name ?? 'Raka Pratama',
            'status'       => 'Tersedia',
            'spesialisasi' => ['Desain Grafis', '3D Modelling'],
        ];
    }

    $profilNav = ['nama' => $profil['nama'], 'status' => $profil['status']];
    $daftarKarya = $daftarKarya ?? collect();
    $formatWaktu = fn ($w) => $w ? \Carbon\Carbon::parse($w)->locale('id')->translatedFormat('d M Y, H:i') : '-';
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
                <input type="search" id="inputCari" value="{{ request('cari') }}" placeholder="Cari nama atau deskripsi karya..." autocomplete="off">
            </div>

            <select class="ad-saring" id="filterKategori" aria-label="Filter Kategori">
                <option value="">Semua Kategori</option>
                <option value="Desain Grafis" @selected(request('kategori') === 'Desain Grafis')>Desain Grafis</option>
                <option value="3D Modelling" @selected(request('kategori') === '3D Modelling')>3D Modelling</option>
            </select>

            <span class="ad-hitung">Total Karya: <strong id="totalKarya">{{ count($daftarKarya) }}</strong></span>
        </div>

        <div class="ad-galeri" id="galeriKarya">
            @foreach ($daftarKarya as $d)
                @php
                    $urlAset = asset($d->file_karya);
                    $namaBerkas = basename($d->file_karya);
                    $is3d = ($d->tipe_file ?? 'image') === '3d';
                    $lencanaKelas = $d->kategori === '3D Modelling' ? 'd3' : 'grafis';
                @endphp
                <article class="ad-karya"
                         data-id="{{ $d->id }}"
                         data-kategori="{{ $d->kategori }}"
                         data-nama="{{ $d->nama_karya }}"
                         data-deskripsi="{{ $d->deskripsi }}"
                         data-gambar="{{ $urlAset }}"
                         data-file="{{ $namaBerkas }}"
                         data-tipe="{{ $is3d ? '3d' : 'image' }}"
                         data-url-update="{{ route('desainer.portofolio.update', $d->id) }}">
                    <div class="ad-kotak-gambar">
                        @if ($is3d)
                            <model-viewer src="{{ $urlAset }}"
                                          alt="{{ $d->nama_karya }}"
                                          camera-controls
                                          auto-rotate
                                          shadow-intensity="1"
                                          loading="lazy"></model-viewer>
                        @else
                            <img src="{{ $urlAset }}" alt="{{ $d->nama_karya }}" loading="lazy">
                        @endif
                        <span class="ad-lencana {{ $lencanaKelas }}">
                            <i class="fa-solid {{ $d->kategori === '3D Modelling' ? 'fa-cube' : 'fa-palette' }}"></i>
                            {{ $d->kategori }}
                        </span>
                    </div>

                    <div class="ad-karya-isi">
                        <strong title="{{ $d->nama_karya }}">{{ $d->nama_karya }}</strong>
                        <small class="ad-karya-waktu">{{ $formatWaktu($d->created_at) }}</small>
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

                    <form id="delete-form-{{ $d->id }}"
                          action="{{ route('desainer.portofolio.hapus', $d->id) }}"
                          method="POST"
                          hidden>
                        @csrf
                        @method('DELETE')
                    </form>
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
            <form id="form-{{ $mode }}"
                  action="{{ $mode === 'tambah' ? route('desainer.portofolio.simpan') : '' }}"
                  method="POST"
                  enctype="multipart/form-data"
                  novalidate>
                @csrf
                @if ($mode === 'ubah')
                    @method('PUT')
                @endif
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
                        <p class="ad-galat" data-galat="kategori">@error('kategori'){{ $message }}@enderror</p>
                    </fieldset>

                    {{-- Nama Karya --}}
                    <div class="ad-field">
                        <label for="nama-{{ $mode }}">Nama Karya</label>
                        <input type="text" id="nama-{{ $mode }}" name="nama" maxlength="90"
                               value="{{ $mode === 'tambah' ? old('nama') : '' }}"
                               placeholder="Contoh: Poster Festival Musik / Render Interior Dapur">
                        <p class="ad-galat" data-galat="nama">@error('nama'){{ $message }}@enderror</p>
                    </div>

                    {{-- Deskripsi --}}
                    <div class="ad-field">
                        <label for="deskripsi-{{ $mode }}">Deskripsi</label>
                        <textarea id="deskripsi-{{ $mode }}" name="deskripsi" maxlength="350"
                                  placeholder="Jelaskan konsep, teknik, atau detail karya portofolio ini...">{{ $mode === 'tambah' ? old('deskripsi') : '' }}</textarea>
                        <p class="ad-galat" data-galat="deskripsi">@error('deskripsi'){{ $message }}@enderror</p>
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
                        <p class="ad-galat" data-galat="gambar">@error('gambar'){{ $message }}@enderror</p>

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
        <form id="form-ketersediaan"
              action="{{ route('desainer.portofolio.ketersediaan') }}"
              method="POST"
              novalidate>
            @csrf
            @method('PUT')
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

    @if (session('status'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    timer: 2800,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    icon: @json(session('status')['icon'] ?? 'success'),
                    title: @json(session('status')['pesan'] ?? 'Berhasil.'),
                    background: @json(session('status')['bg'] ?? '#9FED72'),
                    color: @json(session('status')['teks'] ?? '#143601'),
                    iconColor: @json(session('status')['teks'] ?? '#143601')
                });
            });
        </script>
    @endif

    @if ($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                Swal.fire({
                    icon: 'warning',
                    title: 'Validasi Gagal',
                    html: @json(implode('<br>', $errors->all())),
                    background: '#FFCB56',
                    color: '#3D2800',
                    iconColor: '#3D2800',
                    confirmButtonText: 'Mengerti',
                    buttonsStyling: false,
                    customClass: { confirmButton: 'ad-btn gelap' }
                });
            });
        </script>
    @endif
@endpush
