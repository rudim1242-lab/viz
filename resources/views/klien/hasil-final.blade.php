@extends('layout.publik')

@php
    $judul = $judul ?? 'Tinjau Hasil Final — Viz3D Studio';
    $daftarPesananFinal = $daftarPesananFinal ?? [];
    $ratingTersimpanFlash = (bool) session('rating_tersimpan', false);
@endphp

@section('konten')
<main class="th-wrap" id="halamanHasilFinal"
      data-no="{{ $pesananFinal['no_pesanan'] ?? '' }}"
      data-desainer="{{ $pesananFinal['desainer'] ?? '' }}"
      data-rating-awal="{{ $pesananFinal['rating_desainer'] ?? 0 }}"
      data-rating-flash="{{ $ratingTersimpanFlash ? '1' : '0' }}"
      data-url-komplain="{{ !empty($pesananFinal['id']) ? route('klien.komplain', ['pesanan_id' => $pesananFinal['id']]) : route('klien.komplain') }}">

    {{-- Navigasi Atas & Judul Halaman sesuai Wireframe 13 --}}
    <div class="hf-header-bar">
        <div class="th-header" style="margin-bottom:0;">
            <a href="{{ route('klien.pesanan.lacak') }}" class="btn-batal" style="min-height:36px;font-size:.86rem;">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali Ke Lacak Status</span>
            </a>
            <h1>Tinjau Hasil Final</h1>
        </div>

        @if (count($daftarPesananFinal) > 1 && $pesananFinal)
            <div style="min-width:240px;">
                <label for="pilihPesananFinal" class="form-label small text-secondary mb-1">Pilih Pesanan Selesai</label>
                <select id="pilihPesananFinal" class="form-select form-select-sm"
                        onchange="if(this.value) window.location.href=this.value;">
                    @foreach ($daftarPesananFinal as $item)
                        <option value="{{ route('klien.pesanan.final', $item['id']) }}"
                                @selected((int) $item['id'] === (int) $pesananFinal['id'])>
                            {{ $item['no_pesanan'] }} — {{ $item['nama_proyek'] }}@if (!empty($item['rating_desainer'])) (★ {{ $item['rating_desainer'] }}/5)@endif
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    @if (!$pesananFinal)
        <section class="th-card mt-3">
            <div class="th-card__body text-center py-5">
                <i class="fa-regular fa-folder-open mb-3" style="font-size:2.4rem;color:#9ca3af;"></i>
                <h2 style="font-size:1.15rem;font-weight:700;">Belum Ada File Hasil Final</h2>
                <p class="text-secondary small mb-3">
                    File hasil final akan muncul di sini setelah pesanan selesai dikerjakan dan diunggah oleh desainer.
                </p>
                <a href="{{ route('klien.pesanan.lacak') }}" class="btn-utama" style="min-height:40px;">
                    <i class="fa-solid fa-magnifying-glass-location"></i> Lacak Progres Pesanan
                </a>
            </div>
        </section>
    @else
        {{-- Banner Alasan Saat Syarat Unduh Belum Terpenuhi (S4-6-a) --}}
        @if (!$pesananFinal['bisa_unduh'])
            <div class="hf-banner-kunci" id="bannerKondisiBelumTerpenuhi" role="alert">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div>
                    <strong>Unduhan File Final Belum Tersedia</strong>
                    <p>
                        @if (!$pesananFinal['lunas'] || !$pesananFinal['selesai'])
                            Syarat pengunduhan belum terpenuhi (status pembayaran harus <strong>Lunas</strong> dan pesanan berstatus <strong>SELESAI</strong>).
                        @else
                            Desainer belum mengunggah berkas master hasil final untuk pesanan ini. Silakan cek kembali beberapa saat lagi.
                        @endif
                    </p>
                </div>
            </div>
        @endif

        {{-- ==================== TATA LETAK 2 KOLOM sesuai Wireframe 13 ==================== --}}
        <div class="th-grid">

            {{-- SISI KIRI: Pratinjau Utama + Pendukung + Download Semua + Note + Daftar File Final --}}
            <section class="th-card" aria-label="Pratinjau dan File Hasil Final">
                <div class="th-card__body">
                    @php $mediaUtama = $pesananFinal['media'][0] ?? null; @endphp

                    {{-- Pratinjau Gambar / 3D Utama --}}
                    <div class="th-preview-utama" id="kotakPreviewFinal">
                        @if ($mediaUtama && $mediaUtama['tipe'] === 'image')
                            <img src="{{ $mediaUtama['url'] }}"
                                 alt="{{ $mediaUtama['judul'] }}"
                                 id="gambarPreviewFinal">
                            <button type="button" class="btn-perbesar" id="btnLayarPenuhFinal" title="Perbesar Pratinjau">
                                <i class="fa-solid fa-expand"></i>
                            </button>
                        @elseif ($mediaUtama && $mediaUtama['tipe'] === '3d')
                            <model-viewer src="{{ $mediaUtama['url'] }}"
                                          alt="{{ $mediaUtama['judul'] }}"
                                          camera-controls auto-rotate
                                          style="width:100%;height:100%;min-height:320px;"></model-viewer>
                            <button type="button" class="btn-perbesar" id="btnLayarPenuhFinal" title="Perbesar Pratinjau">
                                <i class="fa-solid fa-expand"></i>
                            </button>
                        @else
                            <div class="text-center p-4 text-secondary">
                                <i class="fa-regular fa-file-zipper mb-2" style="font-size:2.6rem;color:#FF8C00;"></i>
                                <div class="fw-semibold text-dark">Arsip Master Hasil Final</div>
                                <small>Gunakan tombol Unduh di bawah untuk mengunduh berkas master asli tanpa kompresi.</small>
                            </div>
                        @endif
                    </div>

                    {{-- Pratinjau Pendukung --}}
                    @if (count($pesananFinal['media']) > 1)
                        <div class="th-thumbs" id="daftarThumbFinal">
                            @foreach (array_slice($pesananFinal['media'], 0, 2) as $idx => $m)
                                @if ($m['tipe'] === 'image')
                                    <button type="button"
                                            class="th-thumb {{ $idx === 0 ? 'aktif' : '' }}"
                                            data-ganti-preview-final="{{ $m['url'] }}"
                                            data-judul-preview-final="{{ $m['judul'] }}">
                                        <img src="{{ $m['url'] }}" alt="{{ $m['judul'] }}">
                                        <span class="hf-thumb-expand" aria-hidden="true">
                                            <i class="fa-solid fa-expand"></i>
                                        </span>
                                    </button>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    {{-- Baris Tombol Download Semua & Ajukan Komplain --}}
                    <div class="hf-aksi-utama">
                        <button type="button" class="hf-btn-download-all" id="btnDownloadSemua"
                                @disabled(!$pesananFinal['bisa_unduh'])>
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

                    {{-- Daftar File Final Asli dari MySQL (diunggah Desainer pada Proses #12) --}}
                    <div class="hf-file-section">
                        <div class="hf-file-head">
                            <div>
                                <h2>Daftar File Final</h2>
                                <small>
                                    {{ count($pesananFinal['file_final']) }} berkas master — total ukuran {{ $pesananFinal['total_ukuran_teks'] }}
                                </small>
                            </div>
                            <span class="hf-file-ringkas {{ $pesananFinal['jumlah_unduh'] > 0 ? 'selesai' : '' }}" id="ringkasUnduhan">
                                {{ $pesananFinal['jumlah_unduh'] }}× Diunduh
                            </span>
                        </div>

                        @if (empty($pesananFinal['file_final']))
                            <div class="p-3 rounded-3 border bg-light text-secondary small text-center">
                                Belum ada file master final yang diunggah oleh desainer.
                            </div>
                        @else
                            <ul class="hf-file-list" id="daftarFileFinal">
                                @foreach ($pesananFinal['file_final'] as $file)
                                    <li class="hf-file-item"
                                        data-file-nama="{{ $file['nama'] }}"
                                        data-unduh-url="{{ route('klien.pesanan.final.unduh', [$pesananFinal['id'], $file['index']]) }}">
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
                                                @if ($pesananFinal['bisa_unduh'] && $file['tersedia'])
                                                    <a href="{{ route('klien.pesanan.final.unduh', [$pesananFinal['id'], $file['index']]) }}"
                                                       class="hf-btn-unduh-satu" style="text-decoration:none;">
                                                        <i class="fa-solid fa-download"></i>
                                                        <span>Unduh</span>
                                                    </a>
                                                @else
                                                    <button type="button" class="hf-btn-unduh-satu" disabled>
                                                        <i class="fa-solid fa-lock"></i>
                                                        <span>Terkunci</span>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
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
                                <span class="hf-pay-badge {{ $pesananFinal['lunas'] ? 'lunas' : 'belum' }}" id="badgeStatusBayarFinal">
                                    {{ $pesananFinal['status_bayar'] }}
                                </span>
                            </dd>

                            <dt>Status</dt>
                            <dd>
                                <span class="hf-status-badge {{ $pesananFinal['selesai'] ? 'selesai' : 'belum' }}" id="badgeStatusPesananFinal">
                                    {{ $pesananFinal['status_pesanan'] }}
                                </span>
                            </dd>

                            @if (!empty($pesananFinal['terakhir_diunduh']))
                                <dt>Terakhir Diunduh</dt>
                                <dd>{{ $pesananFinal['terakhir_diunduh'] }}</dd>
                            @endif
                        </dl>
                    </div>
                </section>

                {{-- Panel 2: Rating dan Ulasan Desainer (No. Pemesanan -> MySQL) --}}
                <section class="th-card">
                    <div class="th-card__head">
                        Rating dan Ulasan Desainer ({{ $pesananFinal['no_pesanan'] }})
                    </div>
                    <div class="th-card__body">
                        @php $sudahRating = !empty($pesananFinal['rating_desainer']); @endphp
                        <form id="formRatingDesainer" action="{{ route('klien.pesanan.final.rating', $pesananFinal['id']) }}" method="POST" novalidate>
                            @csrf
                            <input type="hidden" name="rating" id="inputNilaiRating" value="{{ $pesananFinal['rating_desainer'] ?? 0 }}">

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
                                        @php $aktifBintang = $sudahRating && $b <= (int) $pesananFinal['rating_desainer']; @endphp
                                        <button type="button" class="hf-star {{ $aktifBintang ? 'aktif' : '' }}" data-nilai-bintang="{{ $b }}"
                                                aria-label="{{ $b }} bintang" aria-pressed="{{ $aktifBintang ? 'true' : 'false' }}"
                                                @disabled($sudahRating)>
                                            <i class="{{ $aktifBintang ? 'fa-solid' : 'fa-regular' }} fa-star"></i>
                                        </button>
                                    @endfor
                                </div>
                                <div class="hf-rating-teks" id="labelNilaiRating">
                                    {{ $sudahRating ? $pesananFinal['rating_desainer'] . '/5 Bintang — Tersimpan' : 'Pilih 1 hingga 5 bintang' }}
                                </div>
                            </div>

                            <div class="hf-ulasan-blok">
                                <label for="inputUlasanDesainer" class="hf-field-lbl">Ulasan (Opsional)</label>
                                <textarea id="inputUlasanDesainer" name="ulasan" rows="3" maxlength="500"
                                          placeholder="Bagikan pengalaman Anda bekerja sama dengan desainer..."
                                          @readonly($sudahRating)>{{ old('ulasan', $pesananFinal['ulasan_desainer']) }}</textarea>
                            </div>

                            <div class="hf-rating-aksi">
                                <button type="button" class="btn-batal" id="btnBatalRating" @disabled($sudahRating)>Batal</button>
                                <button type="submit" class="btn-utama" id="btnKirimRating" @disabled($sudahRating)>
                                    {{ $sudahRating ? 'Rating Tersimpan' : 'Kirim Rating' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </section>

            </aside>
        </div>

        {{-- ==================== POPUP KONFIRMASI Kirim Rating sesuai Wireframe 13 ==================== --}}
        <dialog class="dlg-publik" id="dlgKonfirmasiRating" style="width:min(440px,calc(100vw - 2rem));" aria-labelledby="judulDlgKonfirmasiRating">
            <div class="dlg-publik__head" style="border-bottom:0;padding-bottom:0;">
                <span></span>
                <button type="button" class="nav-ikon-btn" data-tutup-dlg-final="dlgKonfirmasiRating" aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="dlg-publik__body" style="text-align:center;padding-top:.25rem;">
                <div class="hf-dlg-ikon">
                    <i class="fa-solid fa-star"></i>
                </div>
                <h3 id="judulDlgKonfirmasiRating" style="margin:.75rem 0 .4rem;font-size:1.1rem;font-weight:700;color:#111827;">KONFIRMASI Kirim Rating</h3>
                <p style="margin:0;font-size:.9rem;color:#4b5563;line-height:1.5;">
                    Terima kasih! Ulasan dan rating untuk desainer berhasil disimpan.
                </p>
                <div class="hf-dlg-ringkas" id="ringkasRatingTersimpan">
                    @if (!empty($pesananFinal['rating_desainer']))
                        <strong>{{ $pesananFinal['desainer'] }}</strong> — {{ $pesananFinal['rating_desainer'] }}/5 Bintang
                    @endif
                </div>
            </div>

            <div class="dlg-publik__foot" style="justify-content:flex-start;">
                <button type="button" class="btn-batal" data-tutup-dlg-final="dlgKonfirmasiRating" style="min-height:38px;">Keluar</button>
            </div>
        </dialog>
    @endif

</main>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/klien-hasil-final.js') }}"></script>
@endpush
