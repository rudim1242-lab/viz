@extends('layout.publik')

@php
    $judul = $judul ?? 'Tinjau Hasil Awal — Viz3D Studio';
    $daftarPesananKlien = $daftarPesananKlien ?? [];
    $paketKuota = $paketKuota ?? [
        ['kode' => 'Kuota Biasa', 'tambah' => 2, 'harga' => 35000, 'ket' => 'Tambah +2 kali kuota revisi untuk pesanan ini'],
        ['kode' => 'Kuota Extra', 'tambah' => 5, 'harga' => 75000, 'ket' => 'Tambah +5 kali kuota revisi (lebih hemat untuk revisi detail)'],
    ];
    $bannerAksi = session('banner_aksi');
    $bannerTambahKuota = (int) session('banner_tambah_kuota', 0);
    $bukaModalKuota = (bool) session('buka_modal_kuota', false);
@endphp

@section('konten')
<main class="th-wrap" id="halamanTinjauHasil"
      data-no="{{ $pesananTinjau['no_pesanan'] ?? '' }}"
      data-kuota="{{ $pesananTinjau['kuota'] ?? 0 }}"
      data-sudah-disetujui="{{ !empty($pesananTinjau['sudah_disetujui']) ? '1' : '0' }}"
      data-buka-modal-kuota="{{ $bukaModalKuota ? '1' : '0' }}"
      data-url-komplain="{{ !empty($pesananTinjau['id']) ? route('klien.komplain', ['pesanan_id' => $pesananTinjau['id']]) : route('klien.komplain') }}"
      data-paket='@json($paketKuota)'>

    {{-- Navigasi Atas & Judul Halaman sesuai Wireframe 7 --}}
    <div class="th-header" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
        <div>
            <a href="{{ route('klien.pesanan.lacak') }}" class="btn-batal" style="min-height:36px;font-size:.86rem;">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali Ke Pesanan Saya</span>
            </a>
            <h1 class="mt-2 mb-0">Tinjau Hasil Awal</h1>
        </div>

        @if (count($daftarPesananKlien) > 1 && $pesananTinjau)
            <div style="min-width:240px;">
                <label for="pilihPesananTinjau" class="form-label small text-secondary mb-1">Pilih Pesanan Anda</label>
                <select id="pilihPesananTinjau" class="form-select form-select-sm"
                        onchange="if(this.value) window.location.href=this.value;">
                    @foreach ($daftarPesananKlien as $item)
                        <option value="{{ route('klien.pesanan.tinjau', $item['id']) }}"
                                @selected((int) $item['id'] === (int) $pesananTinjau['id'])>
                            {{ $item['no_pesanan'] }} — {{ $item['nama_proyek'] }} ({{ $item['status'] }})
                        </option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    @if (!$pesananTinjau)
        {{-- Kondisi Klien Belum Memiliki Pesanan di Database --}}
        <section class="th-card mt-3">
            <div class="th-card__body text-center py-5">
                <i class="fa-regular fa-folder-open mb-3" style="font-size:2.4rem;color:#9ca3af;"></i>
                <h2 style="font-size:1.15rem;font-weight:700;">Belum Ada Pesanan untuk Ditinjau</h2>
                <p class="text-secondary small mb-3">
                    Anda belum memiliki pesanan aktif di sistem. Buat pesanan layanan Desain Grafis atau 3D Modelling terlebih dahulu.
                </p>
                <a href="{{ route('klien.pesanan.buat') }}" class="btn-utama" style="min-height:40px;">
                    <i class="fa-solid fa-cart-plus"></i> Buat Pesanan Sekarang
                </a>
            </div>
        </section>
    @else
        {{-- ==================== 3 BANNER NOTIFIKASI (DAPAT DITUTUP ×) sesuai Wireframe 7 ==================== --}}
        <div class="th-banner-stack" aria-live="polite">
            <div class="th-banner" id="bannerHasilDisetujui" @if ($bannerAksi !== 'setujui') hidden @endif>
                <span class="th-banner__ikon"><i class="fa-solid fa-check"></i></span>
                <div class="th-banner__isi">
                    <strong>Hasil disetujui</strong>
                    <small>Pesanan telah diselesaikan dan desainer telah diberitahu untuk menyerahkan file final.</small>
                </div>
                <button type="button" class="nav-ikon-btn" data-tutup-banner aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="th-banner" id="bannerRevisiDikirim" @if ($bannerAksi !== 'revisi') hidden @endif>
                <span class="th-banner__ikon"><i class="fa-solid fa-check"></i></span>
                <div class="th-banner__isi">
                    <strong>Revisi Dikirim</strong>
                    <small>Permintaan revisi terkirim ke desainer. Sisa kuota revisi : <strong id="bannerSisaKuotaRevisi">{{ $pesananTinjau['kuota'] }}</strong></small>
                </div>
                <button type="button" class="nav-ikon-btn" data-tutup-banner aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="th-banner" id="bannerBayarBerhasil" @if ($bannerAksi !== 'kuota') hidden @endif>
                <span class="th-banner__ikon"><i class="fa-solid fa-check"></i></span>
                <div class="th-banner__isi">
                    <strong>Pembayaran Berhasil</strong>
                    <small id="teksBannerBayarKuota">
                        Pembayaran terverifikasi! Kuota revisi pesanan bertambah +{{ $bannerTambahKuota }}.
                    </small>
                </div>
                <button type="button" class="nav-ikon-btn" data-tutup-banner aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        {{-- ==================== TATA LETAK 2 KOLOM sesuai Wireframe 7 ==================== --}}
        <div class="th-grid">

            {{-- SISI KIRI: Pratinjau Utama + Pratinjau Pendukung + Note Desainer --}}
            <section class="th-card" aria-label="Pratinjau Hasil Awal">
                <div class="th-card__body">
                    @php $mediaPertama = $pesananTinjau['media'][0] ?? null; @endphp

                    <div class="th-preview-utama" id="kotakPreviewUtama">
                        @if ($mediaPertama && $mediaPertama['tipe'] === 'image')
                            <img src="{{ $mediaPertama['url'] }}"
                                 alt="{{ $mediaPertama['judul'] }}"
                                 id="gambarPreviewUtama">
                            <button type="button" class="btn-perbesar" id="btnLayarPenuhHasil" title="Perbesar Pratinjau">
                                <i class="fa-solid fa-expand"></i>
                            </button>
                        @elseif ($mediaPertama && $mediaPertama['tipe'] === '3d')
                            <model-viewer src="{{ $mediaPertama['url'] }}"
                                          alt="{{ $mediaPertama['judul'] }}"
                                          camera-controls auto-rotate
                                          style="width:100%;height:100%;min-height:320px;"></model-viewer>
                            <button type="button" class="btn-perbesar" id="btnLayarPenuhHasil" title="Perbesar Pratinjau">
                                <i class="fa-solid fa-expand"></i>
                            </button>
                        @elseif ($mediaPertama)
                            <div class="text-center p-4">
                                <i class="fa-regular fa-file-zipper mb-2" style="font-size:3rem;color:#FF8C00;"></i>
                                <div class="fw-semibold">{{ $mediaPertama['judul'] }}</div>
                                <a href="{{ route('klien.pesanan.tinjau.unduh', $pesananTinjau['id']) }}" class="btn-utama mt-3" style="min-height:36px;font-size:.86rem;">
                                    <i class="fa-solid fa-download"></i> Unduh File Hasil
                                </a>
                            </div>
                        @else
                            <div class="text-center p-4 text-secondary">
                                <i class="fa-regular fa-hourglass-half mb-2" style="font-size:2.4rem;color:#9ca3af;"></i>
                                <div class="fw-semibold text-dark">Hasil Desain Belum Diunggah</div>
                                <small>Desainer sedang mengerjakan pesanan Anda. Pratinjau akan muncul otomatis setelah hasil diunggah.</small>
                            </div>
                        @endif
                    </div>

                    {{-- Pratinjau Pendukung (Klik untuk mengganti tampilan utama bila ada gambar) --}}
                    @if (count($pesananTinjau['media']) > 1)
                        <div class="th-thumbs" id="daftarThumbHasil">
                            @foreach (array_slice($pesananTinjau['media'], 0, 3) as $idx => $m)
                                @if ($m['tipe'] === 'image')
                                    <button type="button"
                                            class="th-thumb {{ $idx === 0 ? 'aktif' : '' }}"
                                            data-ganti-preview="{{ $m['url'] }}"
                                            data-judul-preview="{{ $m['judul'] }}">
                                        <img src="{{ $m['url'] }}" alt="{{ $m['judul'] }}">
                                        <span>{{ $m['judul'] }}</span>
                                    </button>
                                @else
                                    <a href="{{ $m['url'] }}" target="_blank" rel="noopener" class="th-thumb" style="text-decoration:none;">
                                        <div style="height:80px;display:grid;place-items:center;background:#f9fafb;color:#FF8C00;font-size:1.6rem;">
                                            <i class="fa-solid {{ $m['tipe'] === '3d' ? 'fa-cube' : 'fa-file-arrow-down' }}"></i>
                                        </div>
                                        <span>{{ $m['judul'] }}</span>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    {{-- Note dari Desainer --}}
                    <div class="th-note">
                        <strong>Note :</strong>
                        <p>{{ $pesananTinjau['catatan'] }}</p>
                        @if ($pesananTinjau['ada_file_unduh'])
                            <div class="mt-2">
                                <a href="{{ route('klien.pesanan.tinjau.unduh', $pesananTinjau['id']) }}" class="btn-batal" style="min-height:34px;font-size:.82rem;">
                                    <i class="fa-solid fa-download"></i> Unduh File Hasil Desain
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </section>

            {{-- SISI KANAN: 3 Panel sesuai Wireframe 7 --}}
            <div class="th-panel-stack">

                {{-- Panel 1: Informasi Pemesanan (No. Pemesanan) --}}
                <section class="th-card" aria-labelledby="judulInfoPemesanan">
                    <div class="th-card__head" id="judulInfoPemesanan">
                        Informasi Pemesanan ({{ $pesananTinjau['no_pesanan'] }})
                    </div>
                    <div class="th-card__body">
                        <dl class="th-info-list">
                            <dt>Layanan</dt>
                            <dd>{{ $pesananTinjau['layanan'] }}</dd>

                            <dt>Desainer</dt>
                            <dd>{{ $pesananTinjau['desainer'] }}</dd>

                            <dt>Status</dt>
                            <dd><strong>{{ $pesananTinjau['status'] }}</strong></dd>

                            <dt>Diunggah (Kapan)</dt>
                            <dd>{{ $pesananTinjau['diunggah'] }}</dd>

                            <dt>Deadline</dt>
                            <dd>{{ $pesananTinjau['deadline'] }}</dd>
                        </dl>
                    </div>
                </section>

                {{-- Panel 2: Sisa Kuota Revisi --}}
                <section class="th-card" aria-labelledby="judulSisaKuota">
                    <div class="th-card__head" id="judulSisaKuota">Sisa Kuota Revisi</div>
                    <div class="th-card__body">
                        <div class="th-kuota-bar">
                            <div class="th-kuota-angka">
                                Kuota : <span id="tampilKuotaUtama">{{ $pesananTinjau['kuota'] }}</span>
                            </div>
                            <button type="button" class="btn-utama" id="btnBukaIsiUlangKuota"
                                    style="min-height:36px;padding:0 .95rem;font-size:.86rem;">
                                Isi Ulang Kuota
                            </button>
                        </div>
                    </div>
                </section>

                {{-- Panel 3: Keputusan Klien --}}
                <section class="th-card" aria-labelledby="judulKeputusanKlien">
                    <div class="th-card__head" id="judulKeputusanKlien">Keputusan Klien</div>
                    <div class="th-card__body">
                        <p class="mb-0" style="font-size:.92rem;color:#374151;" id="teksKeputusanKlien">
                            @if ($pesananTinjau['sudah_disetujui'])
                                Hasil pekerjaan telah disetujui dan pesanan berstatus Selesai. Anda dapat mengunduh file hasil desain kapan saja.
                            @else
                                Apakah hasil ini sudah sesuai dengan keinginan Anda?
                            @endif
                        </p>
                        <div class="th-keputusan-aksi">
                            <button type="button" class="btn-batal" id="btnKomplainHasil" style="min-height:38px;font-size:.88rem;">
                                Komplain
                            </button>
                            <button type="button" class="btn-batal" id="btnAjukanRevisi" style="min-height:38px;font-size:.88rem;"
                                    @disabled($pesananTinjau['sudah_disetujui'])>
                                Ajukan Revisi
                            </button>
                            <button type="button" class="btn-utama" id="btnSetujuiHasil" style="min-height:38px;font-size:.88rem;"
                                    @disabled($pesananTinjau['sudah_disetujui'])>
                                {{ $pesananTinjau['sudah_disetujui'] ? 'Sudah Disetujui' : 'Setujui' }}
                            </button>
                        </div>
                    </div>
                </section>

            </div>
        </div>

        {{-- ==================== POPUP 1: KONFIRMASI PERSETUJUAN HASIL (S4-3-d -> MySQL) ==================== --}}
        <dialog class="dlg-publik" id="modalKonfirmasiSetuju" style="width:min(440px,calc(100vw - 2rem));" aria-labelledby="judulKonfirmasiSetuju">
            <form action="{{ route('klien.pesanan.tinjau.setujui', $pesananTinjau['id']) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="dlg-publik__head" style="border-bottom:0;padding-bottom:0;">
                    <span></span>
                    <button type="button" class="nav-ikon-btn" data-tutup-modal aria-label="Tutup">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <div class="dlg-publik__body text-center" style="padding-top:.25rem;">
                    <div style="width:52px;height:52px;margin:0 auto .85rem;border-radius:50%;background:#fffbeb;border:2px solid #fde68a;color:#d97706;display:grid;place-items:center;font-size:1.35rem;">
                        <i class="fa-solid fa-exclamation"></i>
                    </div>
                    <h3 id="judulKonfirmasiSetuju" style="font-size:1.12rem;font-weight:700;margin-bottom:.45rem;">
                        KONFIRMASI PERSETUJUAN HASIL
                    </h3>
                    <p class="text-secondary small mb-0">
                        Setujui hasil pekerjaan ini? Setelah disetujui, pesanan berstatus Selesai dan tidak dapat direvisi lagi.
                    </p>
                </div>
                <div class="dlg-publik__foot">
                    <button type="button" class="btn-batal" data-tutup-modal style="min-height:38px;">Batal</button>
                    <button type="submit" class="btn-utama" id="btnYaSetujuiHasil" style="min-height:38px;">Ya Setujui</button>
                </div>
            </form>
        </dialog>

        {{-- ==================== POPUP 2: PENGAJUAN REVISI (No. Pesanan) (S4-7-a -> MySQL) ==================== --}}
        <dialog class="dlg-publik" id="modalPengajuanRevisi" aria-labelledby="judulPengajuanRevisi">
            <form id="formPengajuanRevisi" action="{{ route('klien.pesanan.tinjau.revisi', $pesananTinjau['id']) }}" method="POST" enctype="multipart/form-data" novalidate>
                @csrf
                <div class="dlg-publik__head">
                    <h3 id="judulPengajuanRevisi">PENGAJUAN REVISI ({{ $pesananTinjau['no_pesanan'] }})</h3>
                    <button type="button" class="nav-ikon-btn" data-tutup-modal aria-label="Tutup">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="dlg-publik__body">
                    <div style="margin-bottom:1rem;font-size:.9rem;">
                        <strong>Sisa Kuota Revisi Saat Ini : <span id="kuotaDiModalRevisi">{{ $pesananTinjau['kuota'] }}</span></strong>
                        <div class="text-secondary small">(Kuota akan berkurang 1 setelah revisi dikirim)</div>
                    </div>

                    <div class="od-field">
                        <label for="catatanPerbaikanRevisi">Catatan Perbaikan (Wajib diisi)</label>
                        <textarea id="catatanPerbaikanRevisi" name="catatan_perbaikan"
                                  placeholder="Tuliskan bagian yang perlu diperbaiki secara rinci (warna, posisi, pencahayaan, teks, dll.)..." required>{{ old('catatan_perbaikan') }}</textarea>
                    </div>

                    <div class="od-field">
                        <span class="od-label">Lampiran File Pendukung (Opsional - JPG/PNG/PDF) :</span>
                        <label class="od-drop" id="zonaLampiranRevisi">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <strong id="labelLampiranRevisi">Klik atau seret lampiran pendukung ke sini</strong>
                            <small>Format yang diizinkan: JPG, PNG, atau PDF (maks. 10 MB)</small>
                            <input type="file" id="inputLampiranRevisi" name="lampiran_revisi"
                                   accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" class="od-sr">
                        </label>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;font-size:.88rem;">
                        <span class="text-secondary fw-medium">Preview</span>
                        <button type="button" class="btn-batal" id="btnPreviewLampiranRevisi" disabled
                                style="min-height:34px;padding:0 .8rem;font-size:.82rem;">
                            <i class="fa-regular fa-eye"></i>
                            <span>Lihat Lampiran</span>
                        </button>
                    </div>
                </div>

                <div class="dlg-publik__foot">
                    <button type="button" class="btn-batal" data-tutup-modal style="min-height:38px;">Batal</button>
                    <button type="submit" class="btn-utama" style="min-height:38px;">Kirim Revisi</button>
                </div>
            </form>
        </dialog>

        {{-- ==================== POPUP 3: ISI ULANG KUOTA (No. Pesanan) (S4-9-a -> MySQL) ==================== --}}
        <dialog class="dlg-publik" id="modalIsiUlangKuota" aria-labelledby="judulIsiUlangKuota">
            <form id="formIsiUlangKuota" action="{{ route('klien.pesanan.tinjau.kuota', $pesananTinjau['id']) }}" method="POST" novalidate>
                @csrf
                <div class="dlg-publik__head">
                    <h3 id="judulIsiUlangKuota">ISI ULANG KUOTA ({{ $pesananTinjau['no_pesanan'] }})</h3>
                    <button type="button" class="nav-ikon-btn" data-tutup-modal aria-label="Tutup">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="dlg-publik__body">
                    <div style="margin-bottom:.75rem;font-size:.9rem;">
                        <strong>Sisa Kuota Revisi Saat Ini : <span id="kuotaDiModalTopup">{{ $pesananTinjau['kuota'] }}</span></strong>
                    </div>

                    <div class="th-peringatan-habis" id="pesanKuotaHabis" hidden>
                        Pengajuan revisi ditolak karena sisa kuota revisi pada ({{ $pesananTinjau['no_pesanan'] }}) sudah habis 0.
                    </div>

                    <div class="od-field">
                        <span class="od-label">Pilih Paket Isi Ulang Kuota Revisi</span>
                        <div class="th-paket-grid">
                            @foreach ($paketKuota as $idx => $pk)
                                <label class="od-pilih">
                                    <input type="radio" name="paket_kuota"
                                           value="{{ $pk['kode'] }}"
                                           data-tambah="{{ $pk['tambah'] }}"
                                           data-harga="{{ $pk['harga'] }}"
                                           @checked($idx === 0)>
                                    <span class="od-kotak od-paket">
                                        <strong>{{ $pk['kode'] }} (+{{ $pk['tambah'] }} Revisi)</strong>
                                        <span class="harga">Rp {{ number_format($pk['harga'], 0, ',', '.') }}</span>
                                        <small>{{ $pk['ket'] }}</small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="od-field">
                        <label for="metodeBayarKuota">Pilih Metode Pembayaran</label>
                        <select id="metodeBayarKuota" name="metode_bayar">
                            <option value="Transfer Bank">M-Banking / Transfer Bank</option>
                            <option value="E-Wallet">E-Wallet (GoPay / OVO / DANA)</option>
                            <option value="QRIS">QRIS</option>
                        </select>
                    </div>

                    <div class="od-total" style="flex-direction:column;align-items:stretch;gap:.35rem;">
                        <div style="font-size:.82rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.03em;">
                            Ringkasan Pembayaran
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:.88rem;">
                            <span>No. Pesanan</span>
                            <strong>{{ $pesananTinjau['no_pesanan'] }}</strong>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;">
                            <span>Total Pembayaran</span>
                            <strong id="totalBayarKuota">Rp 35.000</strong>
                        </div>
                    </div>
                </div>

                <div class="dlg-publik__foot">
                    <button type="button" class="btn-batal" data-tutup-modal style="min-height:38px;">Batal</button>
                    <button type="submit" class="btn-utama" style="min-height:38px;">Bayar</button>
                </div>
            </form>
        </dialog>
    @endif

</main>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/klien-tinjau-hasil.js') }}"></script>
@endpush
