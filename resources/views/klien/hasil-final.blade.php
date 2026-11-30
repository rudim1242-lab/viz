@extends('layout.publik')

@php
    $judul = 'Tinjau Hasil Final — Viz3D Studio';

    // ===== Data Dummy Pesanan Selesai & Daftar File Final Tanpa Kompresi (S4-6-a) =====
    $pesananFinal = [
        'no_pesanan'       => 'VIZ-20261118-072',
        'layanan'          => 'Paket Premium — Visualisasi 3D Interior & Master Asset',
        'nama_klien'       => 'Andi Wijaya',
        'nama_proyek'      => 'Visualisasi 3D Interior Dapur Modern',
        'total_pembayaran' => 'Rp 750.000',
        'status_bayar'     => 'Lunas (QRIS)',
        'status_pesanan'   => 'SELESAI',
        'desainer'         => 'Raka Pratama',
        'spesialisasi'     => '3D Artist & Interior Visualizer',
        'catatan'          => 'Terima kasih telah memercayakan proyek ini kepada Viz3D! Seluruh file final beresolusi tinggi dan master aset 3D tanpa kompresi (.BLEND, .OBJ, .PSD, dan render 4K .PNG) telah diunggah dan siap diunduh. Jika membutuhkan bantuan membuka file master, silakan hubungi kami kapan saja.',
        'gambar'           => [
            ['judul' => 'Render Final Utama 4K (Lossless)', 'url' => asset('assets/images/ruang_dapur.png')],
            ['judul' => 'Sudut Perspektif Eksterior Final', 'url' => asset('assets/images/bangunan.png')],
            ['judul' => 'Detail Pencahayaan & Material',    'url' => asset('assets/images/Dontwsteyourtime.png')],
        ],
        'file_final'       => [
            [
                'id'     => 'file-blend',
                'nama'   => 'Viz3D_InteriorDapur_Master.blend',
                'format' => '.BLEND',
                'ukuran' => '865 MB',
                'ket'    => 'Scene master Blender lengkap dengan lighting, kamera, & material PBR asli',
            ],
            [
                'id'     => 'file-obj',
                'nama'   => 'Viz3D_InteriorDapur_Mesh.obj',
                'format' => '.OBJ',
                'ukuran' => '420 MB',
                'ket'    => 'Geometri mesh 3D resolusi tinggi tanpa kompresi (kompatibel lintas software)',
            ],
            [
                'id'     => 'file-psd',
                'nama'   => 'Viz3D_PostProcess_Layer.psd',
                'format' => '.PSD',
                'ukuran' => '310 MB',
                'ket'    => 'File Photoshop berlapis (color grading, depth pass, & ambient occlusion)',
            ],
            [
                'id'     => 'file-png',
                'nama'   => 'Viz3D_RenderFinal_4K_Lossless.png',
                'format' => '.PNG',
                'ukuran' => '48 MB',
                'ket'    => 'Hasil render akhir 3840×2160 px 16-bit tanpa kompresi',
            ],
        ],
    ];
@endphp

@section('konten')
<main class="th-wrap" id="halamanHasilFinal"
      data-no="{{ $pesananFinal['no_pesanan'] }}"
      data-desainer="{{ $pesananFinal['desainer'] }}">

    {{-- Navigasi Atas, Judul Halaman & Simulasi Kondisi S4-6-a --}}
    <div class="hf-header-bar">
        <div class="th-header" style="margin-bottom:0;">
            <a href="{{ route('klien.pesanan.lacak') }}" class="btn-batal" style="min-height:36px;font-size:.86rem;">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali Ke Lacak Status</span>
            </a>
            <h1>Tinjau Hasil Final</h1>
        </div>

        {{-- Kontrol Simulasi Kondisi S4-6-a (Terpenuhi vs Belum Terpenuhi) --}}
        <div class="hf-simulasi" role="group" aria-label="Simulasi Kondisi Unduh S4-6-a">
            <span class="hf-simulasi__lbl">Simulasi S4-6-a:</span>
            <button type="button" class="hf-sim-btn aktif" data-simulasi-mode="terpenuhi" aria-pressed="true">
                <i class="fa-solid fa-circle-check"></i>
                <span>Terpenuhi (Lunas &amp; Selesai)</span>
            </button>
            <button type="button" class="hf-sim-btn" data-simulasi-mode="belum" aria-pressed="false">
                <i class="fa-solid fa-lock"></i>
                <span>Belum Terpenuhi</span>
            </button>
        </div>
    </div>

    {{-- Banner Alasan Saat Mode Belum Terpenuhi Aktif --}}
    <div class="hf-banner-kunci" id="bannerKondisiBelumTerpenuhi" role="alert" hidden>
        <i class="fa-solid fa-triangle-exclamation"></i>
        <div>
            <strong>Unduhan File Final Dinonaktifkan</strong>
            <p>Syarat pengunduhan belum terpenuhi (status pembayaran <strong>Belum Lunas</strong> atau pesanan belum berstatus <strong>SELESAI</strong>). Selesaikan pelunasan dan persetujuan hasil terlebih dahulu untuk mengaktifkan tombol unduh.</p>
        </div>
    </div>

    {{-- ==================== TATA LETAK 2 KOLOM sesuai Wireframe 13 ==================== --}}
    <div class="th-grid">

        {{-- SISI KIRI: Pratinjau Utama + 2 Pratinjau Pendukung + Download Semua + Note + Daftar File Final --}}
        <section class="th-card" aria-label="Pratinjau dan File Hasil Final">
            <div class="th-card__body">
                {{-- Pratinjau Gambar Utama --}}
                <div class="th-preview-utama" id="kotakPreviewFinal">
                    <img src="{{ $pesananFinal['gambar'][0]['url'] }}"
                         alt="{{ $pesananFinal['gambar'][0]['judul'] }}"
                         id="gambarPreviewFinal">
                    <button type="button" class="btn-perbesar" id="btnLayarPenuhFinal" title="Perbesar Pratinjau">
                        <i class="fa-solid fa-expand"></i>
                    </button>
                </div>

                {{-- 2 Kotak Pratinjau Pendukung --}}
                <div class="th-thumbs" id="daftarThumbFinal">
                    @foreach (array_slice($pesananFinal['gambar'], 0, 2) as $idx => $img)
                        <button type="button"
                                class="th-thumb {{ $idx === 0 ? 'aktif' : '' }}"
                                data-ganti-preview-final="{{ $img['url'] }}"
                                data-judul-preview-final="{{ $img['judul'] }}">
                            <img src="{{ $img['url'] }}" alt="{{ $img['judul'] }}">
                            <span class="hf-thumb-expand" aria-hidden="true">
                                <i class="fa-solid fa-expand"></i>
                            </span>
                        </button>
                    @endforeach
                </div>

                {{-- Baris Tombol Download Semua & Ajukan Komplain --}}
                <div class="hf-aksi-utama">
                    <button type="button" class="hf-btn-download-all" id="btnDownloadSemua">
                        <i class="fa-solid fa-download"></i>
                        <span>Download Semua</span>
                    </button>

                    <button type="button" class="btn-batal" id="btnAjukanKomplainFinal" style="min-height:42px;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>Ajukan Komplain</span>
                    </button>
                </div>

                {{-- Note Penyerahan dari Desainer --}}
                <div class="th-note" style="margin-top:1.1rem;">
                    <strong>Note :</strong>
                    <p>{{ $pesananFinal['catatan'] }}</p>
                </div>

                {{-- Daftar File Final Asli Tanpa Kompresi (.blend, .obj, .psd, .png) --}}
                <div class="hf-file-section">
                    <div class="hf-file-head">
                        <div>
                            <h2>Daftar File Final</h2>
                            <small>4 berkas master — total ukuran 1,64 GB</small>
                        </div>
                        <span class="hf-file-ringkas" id="ringkasUnduhan">0 / {{ count($pesananFinal['file_final']) }} Diunduh</span>
                    </div>

                    <ul class="hf-file-list" id="daftarFileFinal">
                        @foreach ($pesananFinal['file_final'] as $file)
                            <li class="hf-file-item"
                                data-file-id="{{ $file['id'] }}"
                                data-file-nama="{{ $file['nama'] }}"
                                data-file-ukuran="{{ $file['ukuran'] }}"
                                data-status-unduh="belum">
                                <div class="hf-file-top">
                                    <div class="hf-file-info">
                                        <span class="hf-format-badge">{{ $file['format'] }}</span>
                                        <div class="hf-file-meta">
                                            <strong>{{ $file['nama'] }}</strong>
                                            <small>{{ $file['ket'] }}</small>
                                        </div>
                                    </div>
                                    <div class="hf-file-kanan">
                                        <span class="hf-ukuran">{{ $file['ukuran'] }}</span>
                                        <span class="hf-status-unduh belum" data-status-label>Belum diunduh</span>
                                        <button type="button" class="hf-btn-unduh-satu" data-unduh-file="{{ $file['id'] }}">
                                            <i class="fa-solid fa-download"></i>
                                            <span>Unduh</span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Indikator Progres Unduh 0% - 100% --}}
                                <div class="hf-prog-row">
                                    <progress class="hf-prog-bar" value="0" max="100" data-prog-bar></progress>
                                    <span class="hf-prog-pct" data-prog-pct>0%</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        {{-- SISI KANAN: 2 Panel sesuai Wireframe 13 --}}
        <aside class="th-panel-stack" aria-label="Ringkasan Pemesanan dan Rating Desainer">

            {{-- Panel 1: Ringkasan Pemesanan (No. Pemesanan) --}}
            <section class="th-card">
                <div class="th-card__head">
                    Ringkasan Pemesanan ({{ $pesananFinal['no_pesanan'] }})
                </div>
                <div class="th-card__body">
                    <dl class="th-info-list">
                        <dt>Layanan</dt>
                        <dd>{{ $pesananFinal['layanan'] }}</dd>

                        <dt>Nama</dt>
                        <dd>{{ $pesananFinal['nama_klien'] }} — {{ $pesananFinal['nama_proyek'] }}</dd>

                        <dt>Total Pembayaran</dt>
                        <dd>
                            <span>{{ $pesananFinal['total_pembayaran'] }}</span>
                            <span class="hf-pay-badge lunas" id="badgeStatusBayarFinal">{{ $pesananFinal['status_bayar'] }}</span>
                        </dd>

                        <dt>Status</dt>
                        <dd>
                            <span class="hf-status-badge selesai" id="badgeStatusPesananFinal">{{ $pesananFinal['status_pesanan'] }}</span>
                        </dd>
                    </dl>
                </div>
            </section>

            {{-- Panel 2: Rating dan Ulasan Desainer (No. Pemesanan) --}}
            <section class="th-card">
                <div class="th-card__head">
                    Rating dan Ulasan Desainer ({{ $pesananFinal['no_pesanan'] }})
                </div>
                <div class="th-card__body">
                    <form id="formRatingDesainer" action="#" method="POST" novalidate>
                        <div class="hf-desainer-row">
                            <span class="hf-desainer-av">{{ strtoupper(substr($pesananFinal['desainer'], 0, 2)) }}</span>
                            <div>
                                <div class="hf-desainer-lbl">Nama Desainer</div>
                                <strong>{{ $pesananFinal['desainer'] }}</strong>
                                <small>{{ $pesananFinal['spesialisasi'] }}</small>
                            </div>
                        </div>

                        <div class="hf-rating-blok">
                            <label class="hf-field-lbl">Rating Kepuasan Kinerja Desainer</label>
                            <div class="hf-stars" id="grupBintangRating" role="radiogroup" aria-label="Pilih rating bintang 1 sampai 5">
                                @for ($b = 1; $b <= 5; $b++)
                                    <button type="button" class="hf-star" data-nilai-bintang="{{ $b }}"
                                            aria-label="{{ $b }} bintang" aria-pressed="false">
                                        <i class="fa-regular fa-star"></i>
                                    </button>
                                @endfor
                            </div>
                            <div class="hf-rating-teks" id="labelNilaiRating">Pilih 1 hingga 5 bintang</div>
                        </div>

                        <div class="hf-ulasan-blok">
                            <label for="inputUlasanDesainer" class="hf-field-lbl">Ulasan (Opsional)</label>
                            <textarea id="inputUlasanDesainer" name="ulasan" rows="3"
                                      placeholder="Bagikan pengalaman Anda bekerja sama dengan desainer..."></textarea>
                        </div>

                        <div class="hf-rating-aksi">
                            <button type="button" class="btn-batal" id="btnBatalRating">Batal</button>
                            <button type="submit" class="btn-utama" id="btnKirimRating">Kirim Rating</button>
                        </div>
                    </form>
                </div>
            </section>

        </aside>
    </div>

    {{-- ==================== POPUP KONFIRMASI Kirim Rating sesuai Wireframe 13 ==================== --}}
    <dialog class="dlg-publik" id="dlgKonfirmasiRating" aria-labelledby="judulDlgKonfirmasiRating">
        <div class="dlg-publik__kepala">
            <h2 id="judulDlgKonfirmasiRating">KONFIRMASI Kirim Rating</h2>
            <button type="button" class="nav-ikon-btn" data-tutup-dlg-final="dlgKonfirmasiRating" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="dlg-publik__isi" style="text-align:center;padding:1.65rem 1.4rem;">
            <div class="hf-dlg-ikon">
                <i class="fa-solid fa-star"></i>
            </div>
            <h3 style="margin:.75rem 0 .4rem;font-size:1.05rem;font-weight:700;color:#111827;">KONFIRMASI Kirim Rating</h3>
            <p style="margin:0;font-size:.9rem;color:#4b5563;line-height:1.5;">
                Terima kasih! Ulasan dan rating untuk desainer berhasil disimpan.
            </p>
            <div class="hf-dlg-ringkas" id="ringkasRatingTersimpan"></div>
        </div>

        <div class="dlg-publik__kaki" style="justify-content:flex-start;">
            <button type="button" class="btn-batal" data-tutup-dlg-final="dlgKonfirmasiRating">Keluar</button>
        </div>
    </dialog>

</main>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/klien-hasil-final.js') }}"></script>
@endpush
