@extends('layout.publik')

@php
    $judul = 'Tinjau Hasil Awal — Viz3D Studio';

    // ===== Data Dummy Pesanan & Hasil Awal untuk Tinjauan Klien (S4-3-d, S4-7-a, S4-9-a) =====
    $pesananTinjau = [
        'no_pesanan' => 'VIZ-20261125-091',
        'layanan'    => 'Paket Standard — Visualisasi 3D Interior & Render HD',
        'desainer'   => 'Raka Pratama',
        'diunggah'   => '30 Nov 2026, 11:40 WIB',
        'deadline'   => '03 Des 2026',
        'kuota'      => 3,
        'catatan'    => 'Halo! Berikut draf hasil awal visualisasi 3D ruang dapur modern sesuai brief dan palet kayu hangat yang diminta. Silakan periksa pencahayaan, komposisi furnitur, serta sudut kamera pendukung di bawah. Jika ada bagian yang ingin disesuaikan, silakan klik Ajukan Revisi.',
        'gambar'     => [
            ['judul' => 'Tampak Utama (Render HD)',     'url' => asset('assets/images/ruang_dapur.png')],
            ['judul' => 'Sudut Perspektif Eksterior',   'url' => asset('assets/images/bangunan.png')],
            ['judul' => 'Detail Material & Pencahayaan','url' => asset('assets/images/Dontwsteyourtime.png')],
        ],
    ];

    $paketKuota = [
        [
            'kode'   => 'Kuota Biasa',
            'tambah' => 2,
            'harga'  => 35000,
            'ket'    => 'Tambah +2 kali kuota revisi untuk pesanan ini',
        ],
        [
            'kode'   => 'Kuota Extra',
            'tambah' => 5,
            'harga'  => 75000,
            'ket'    => 'Tambah +5 kali kuota revisi (lebih hemat untuk revisi detail)',
        ],
    ];
@endphp

@section('konten')
<main class="th-wrap" id="halamanTinjauHasil"
      data-no="{{ $pesananTinjau['no_pesanan'] }}"
      data-kuota="{{ $pesananTinjau['kuota'] }}"
      data-paket='@json($paketKuota)'>

    {{-- Navigasi Atas & Judul Halaman sesuai Wireframe 7 --}}
    <div class="th-header">
        <a href="{{ route('publik.beranda') }}" class="btn-batal" style="min-height:36px;font-size:.86rem;">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali Ke Pesanan Saya</span>
        </a>
        <h1>Tinjau Hasil Awal</h1>
    </div>

    {{-- ==================== 3 BANNER NOTIFIKASI (DAPAT DITUTUP ×) sesuai Wireframe 7 ==================== --}}
    <div class="th-banner-stack" aria-live="polite">
        <div class="th-banner" id="bannerHasilDisetujui" hidden>
            <span class="th-banner__ikon"><i class="fa-solid fa-check"></i></span>
            <div class="th-banner__isi">
                <strong>Hasil disetujui</strong>
                <small>Desainer telah diberitahu untuk mengunggah file final.</small>
            </div>
            <button type="button" class="nav-ikon-btn" data-tutup-banner aria-label="Tutup notifikasi">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="th-banner" id="bannerRevisiDikirim" hidden>
            <span class="th-banner__ikon"><i class="fa-solid fa-check"></i></span>
            <div class="th-banner__isi">
                <strong>Revisi Dikirim</strong>
                <small>Permintaan revisi terkirim ke desainer. Sisa kuota revisi : <strong id="bannerSisaKuotaRevisi">2</strong></small>
            </div>
            <button type="button" class="nav-ikon-btn" data-tutup-banner aria-label="Tutup notifikasi">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="th-banner" id="bannerBayarBerhasil" hidden>
            <span class="th-banner__ikon"><i class="fa-solid fa-check"></i></span>
            <div class="th-banner__isi">
                <strong>Pembayaran Berhasil</strong>
                <small id="teksBannerBayarKuota">Pembayaran terverifikasi! Kuota revisi pesanan bertambah +2.</small>
            </div>
            <button type="button" class="nav-ikon-btn" data-tutup-banner aria-label="Tutup notifikasi">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    {{-- ==================== TATA LETAK 2 KOLOM sesuai Wireframe 7 ==================== --}}
    <div class="th-grid">

        {{-- SISI KIRI: Pratinjau Utama + 2 Pratinjau Pendukung + Note Desainer --}}
        <section class="th-card" aria-label="Pratinjau Hasil Awal">
            <div class="th-card__body">
                <div class="th-preview-utama" id="kotakPreviewUtama">
                    <img src="{{ $pesananTinjau['gambar'][0]['url'] }}"
                         alt="{{ $pesananTinjau['gambar'][0]['judul'] }}"
                         id="gambarPreviewUtama">
                    <button type="button" class="btn-perbesar" id="btnLayarPenuhHasil" title="Perbesar Pratinjau">
                        <i class="fa-solid fa-expand"></i>
                    </button>
                </div>

                {{-- 2 Kotak Pratinjau Pendukung (Klik untuk mengganti tampilan utama) --}}
                <div class="th-thumbs" id="daftarThumbHasil">
                    @foreach (array_slice($pesananTinjau['gambar'], 0, 2) as $idx => $img)
                        <button type="button"
                                class="th-thumb {{ $idx === 0 ? 'aktif' : '' }}"
                                data-ganti-preview="{{ $img['url'] }}"
                                data-judul-preview="{{ $img['judul'] }}">
                            <img src="{{ $img['url'] }}" alt="{{ $img['judul'] }}">
                            <span>{{ $img['judul'] }}</span>
                        </button>
                    @endforeach
                </div>

                {{-- Note dari Desainer --}}
                <div class="th-note">
                    <strong>Note :</strong>
                    <p>{{ $pesananTinjau['catatan'] }}</p>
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
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn-batal" id="btnSimulasiKuotaHabis"
                                    style="min-height:34px;padding:0 .7rem;font-size:.78rem;"
                                    title="Ubah sementara ke 0 untuk menguji skenario kuota habis">
                                Simulasi 0
                            </button>
                            <button type="button" class="btn-utama" id="btnBukaIsiUlangKuota"
                                    style="min-height:36px;padding:0 .95rem;font-size:.86rem;">
                                Isi Ulang Kuota
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Panel 3: Keputusan Klien --}}
            <section class="th-card" aria-labelledby="judulKeputusanKlien">
                <div class="th-card__head" id="judulKeputusanKlien">Keputusan Klien</div>
                <div class="th-card__body">
                    <p class="mb-0" style="font-size:.92rem;color:#374151;" id="teksKeputusanKlien">
                        Apakah hasil ini sudah sesuai dengan keinginan Anda?
                    </p>
                    <div class="th-keputusan-aksi">
                        <button type="button" class="btn-batal" id="btnKomplainHasil" style="min-height:38px;font-size:.88rem;">
                            Komplain
                        </button>
                        <button type="button" class="btn-batal" id="btnAjukanRevisi" style="min-height:38px;font-size:.88rem;">
                            Ajukan Revisi
                        </button>
                        <button type="button" class="btn-utama" id="btnSetujuiHasil" style="min-height:38px;font-size:.88rem;">
                            Setujui
                        </button>
                    </div>
                </div>
            </section>

        </div>
    </div>

    {{-- ==================== POPUP 1: KONFIRMASI PERSETUJUAN HASIL (S4-3-d) ==================== --}}
    <dialog class="dlg-publik" id="modalKonfirmasiSetuju" style="width:min(440px,calc(100vw - 2rem));" aria-labelledby="judulKonfirmasiSetuju">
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
                Setujui hasil pekerjaan ini? Setelah disetujui, pesanan tidak dapat direvisi lagi dan desainer akan mengunggah file final.
            </p>
        </div>
        <div class="dlg-publik__foot">
            <button type="button" class="btn-batal" data-tutup-modal style="min-height:38px;">Batal</button>
            <button type="button" class="btn-utama" id="btnYaSetujuiHasil" style="min-height:38px;">Ya Setujui</button>
        </div>
    </dialog>

    {{-- ==================== POPUP 2: PENGAJUAN REVISI (No. Pesanan) (S4-7-a) ==================== --}}
    <dialog class="dlg-publik" id="modalPengajuanRevisi" aria-labelledby="judulPengajuanRevisi">
        <form id="formPengajuanRevisi" action="#" method="POST" enctype="multipart/form-data" novalidate>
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
                              placeholder="Tuliskan bagian yang perlu diperbaiki secara rinci (warna, posisi, pencahayaan, teks, dll.)..." required></textarea>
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

    {{-- ==================== POPUP 3: ISI ULANG KUOTA (No. Pesanan) (S4-9-a) ==================== --}}
    <dialog class="dlg-publik" id="modalIsiUlangKuota" aria-labelledby="judulIsiUlangKuota">
        <form id="formIsiUlangKuota" action="#" method="POST" novalidate>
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
                        <option value="M-Banking / Transfer Bank">M-Banking / Transfer Bank</option>
                        <option value="E-Wallet (GoPay / OVO / DANA)">E-Wallet (GoPay / OVO / DANA)</option>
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

</main>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/klien-tinjau-hasil.js') }}"></script>
@endpush
