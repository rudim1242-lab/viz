@extends('layout.publik')

@php
    // Opsi referensi statis UI (jenis pekerjaan, format hasil, & saluran pembayaran) — seluruh layanan, harga, & desainer berasal dari Database
    $opsiKategori = [
        'Desain Grafis' => [
            'jenis'  => ['Poster Acara / Festival', 'Banner Promosi / Sosmed', 'Logo & Identitas Brand', 'Ilustrasi & Artwork Digital'],
            'format' => ['PNG / JPG Resolusi Tinggi', 'PDF Siap Cetak + PNG', 'PSD / AI (Source File) + PNG'],
        ],
        '3D Modelling' => [
            'jenis'  => ['3D Interior & Arsitektur', '3D Produk & Kemasan (.GLB)', '3D Karakter & Maskot', '3D Booth / Eksterior Bangunan'],
            'format' => ['PNG Render HD + .GLB Interaktif', '.BLEND / .OBJ + Tekstur PBR', 'Paket Lengkap (.BLEND, .GLB, Render 4K)'],
        ],
    ];

    $metodeBayar = [
        'Transfer Bank' => ['BCA — 8270 1234 5678 (a.n. Viz3D Studio)', 'Mandiri — 1310 0098 7654 (a.n. Viz3D Studio)', 'BRI — 0029 0100 4321 (a.n. Viz3D Studio)', 'BNI — 0987 6543 21 (a.n. Viz3D Studio)'],
        'E-Wallet'      => ['GoPay — 0812-3456-7890 (Viz3D Studio)', 'OVO — 0812-3456-7890 (Viz3D Studio)', 'DANA — 0812-3456-7890 (Viz3D Studio)', 'ShopeePay — 0812-3456-7890 (Viz3D Studio)'],
        'QRIS'          => ['QRIS Instan Viz3D (Semua Bank & E-Wallet)'],
    ];

    $layananJson = collect($layanan ?? [])->map(function ($row) {
        return [
            'id'       => (int) $row->id,
            'kategori' => $row->kategori,
            'nama'     => $row->nama_layanan,
            'harga'    => (int) $row->harga,
            'estimasi' => (int) $row->estimasi_hari,
            'ket'      => $row->deskripsi,
        ];
    })->values()->all();

    $suksesPesanan = session('pesanan_sukses');
@endphp

@section('konten')
<main class="od-wrap" id="halamanBuatPesanan"
      data-layanan='@json($layananJson)'
      data-opsi='@json($opsiKategori)'
      data-desainer='@json($desainer ?? [])'
      data-metode='@json($metodeBayar)'
      data-kategori-awal="{{ old('kategori', $kategoriAwal ?? 'Desain Grafis') }}"
      data-no-pesanan-sukses="{{ $suksesPesanan['no_pesanan'] ?? '' }}"
      data-cek-pembayaran-url="{{ route('pesanan.cek-pembayaran') }}"
      data-api-snap-url="{{ url('/api/v1/pembayaran/snap') }}"
      data-api-status-base="{{ url('/api/v1/pembayaran') }}"
      data-pembayaran-selesai-url="{{ route('pesanan.pembayaran.selesai') }}"
      data-pending-no-pesanan="{{ session('midtrans_pending.no_pesanan', '') }}"
      data-klien-id="{{ Auth::id() ?? '' }}"
      data-midtrans-enabled="{{ filter_var(config('services.midtrans.enabled', true), FILTER_VALIDATE_BOOLEAN) ? '1' : '0' }}">

    <div class="od-card">
        {{-- Judul Kartu (Berubah menjadi "Pembayaran" di Langkah 5 sesuai Wireframe 4) --}}
        <h1 class="od-judul" id="judulWizardPesanan">Buat Pesanan</h1>

        {{-- Stepper 1 - 5 sesuai Wireframe 4 --}}
        <ol class="od-stepper" id="stepperPesanan" aria-label="Tahapan Pemesanan">
            <li class="od-step aktif" data-step-indikator="1">
                <span class="od-no">1</span>
                <span class="od-lbl">Layanan</span>
            </li>
            <li class="od-step" data-step-indikator="2">
                <span class="od-no">2</span>
                <span class="od-lbl">Brief</span>
            </li>
            <li class="od-step" data-step-indikator="3">
                <span class="od-no">3</span>
                <span class="od-lbl">Referensi</span>
            </li>
            <li class="od-step" data-step-indikator="4">
                <span class="od-no">4</span>
                <span class="od-lbl">Periksa</span>
            </li>
            <li class="od-step" data-step-indikator="5">
                <span class="od-no">5</span>
                <span class="od-lbl">Bayar</span>
            </li>
        </ol>

        @if ($errors->any())
            <div class="alert alert-danger border mb-3 small" role="alert">
                <strong>Mohon periksa kembali isian pesanan Anda:</strong>
                <ul class="mb-0 mt-1 ps-3">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="formWizardPesanan" action="{{ route('pesanan.store') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf

            {{-- ==================== LANGKAH 1: PILIH LAYANAN (S4-2-b) ==================== --}}
            <fieldset class="od-pane aktif" data-pane="1">
                <legend>Pilih Layanan</legend>

                <div class="od-tile-dua">
                    <label class="od-pilih">
                        <input type="radio" name="kategori" value="Desain Grafis" @checked(old('kategori', $kategoriAwal ?? 'Desain Grafis') === 'Desain Grafis')>
                        <span class="od-kotak od-tile">
                            <i class="fa-solid fa-palette"></i>
                            <span>
                                <strong>Desain Grafis</strong>
                                <small>Poster, Banner, Logo</small>
                            </span>
                        </span>
                    </label>

                    <label class="od-pilih">
                        <input type="radio" name="kategori" value="3D Modelling" @checked(old('kategori', $kategoriAwal ?? 'Desain Grafis') === '3D Modelling')>
                        <span class="od-kotak od-tile">
                            <i class="fa-solid fa-cube"></i>
                            <span>
                                <strong>3D Modelling</strong>
                                <small>Interior, Produk, .GLB</small>
                            </span>
                        </span>
                    </label>
                </div>

                <div class="od-field">
                    <label for="jenisPekerjaan">Jenis Pekerjaan</label>
                    <select id="jenisPekerjaan" name="jenis_pekerjaan" required></select>
                </div>

                <div class="od-field">
                    <span class="od-label">Pilih Layanan (Paket Aktif Database)</span>
                    <div class="od-paket-grid" id="wadahPaketLayanan"></div>
                </div>

                <p class="od-galat" data-galat-step="1"></p>

                <div class="od-nav">
                    <button type="button" class="od-btn" data-lanjut>Lanjut</button>
                </div>
            </fieldset>

            {{-- ==================== LANGKAH 2: BRIEF PROJEK & DESAINER (S4-2-b & S4-8-a) ==================== --}}
            <fieldset class="od-pane" data-pane="2">
                <legend>Brief Projek</legend>

                <div class="od-field">
                    <label for="namaProyek">Nama Proyek</label>
                    <input type="text" id="namaProyek" name="nama_proyek" maxlength="150" value="{{ old('nama_proyek') }}"
                           placeholder="Contoh: Poster Festival Musik Senja / Render Interior Dapur" required>
                </div>

                <div class="od-field">
                    <label for="deskripsiProyek">Deskripsi</label>
                    <textarea id="deskripsiProyek" name="deskripsi" maxlength="2000"
                              placeholder="Jelaskan konsep, ukuran, gaya warna, teks yang dicantumkan, atau detail objek 3D..." required>{{ old('deskripsi') }}</textarea>
                </div>

                <div class="od-dua">
                    <div class="od-field">
                        <label for="tenggatProyek">Tenggat Yang Diinginkan</label>
                        <input type="date" id="tenggatProyek" name="tenggat" value="{{ old('tenggat') }}" min="{{ date('Y-m-d', strtotime('+1 day')) }}" required>
                    </div>
                    <div class="od-field">
                        <label for="formatHasil">Format Hasil</label>
                        <select id="formatHasil" name="format_hasil" required></select>
                    </div>
                </div>

                {{-- Pilihan Desainer: Otomatis vs Pilih Sendiri (S4-8-a) --}}
                <div class="od-field">
                    <span class="od-label">Desainer</span>
                    <div class="od-desainer">
                        <div class="od-seg">
                            <label class="od-pilih">
                                <input type="radio" name="mode_desainer" value="Otomatis" @checked(old('mode_desainer', 'Otomatis') === 'Otomatis')>
                                <span class="od-kotak">Otomatis</span>
                            </label>
                            <label class="od-pilih">
                                <input type="radio" name="mode_desainer" value="Pilih Sendiri" @checked(old('mode_desainer') === 'Pilih Sendiri')>
                                <span class="od-kotak">Pilih Sendiri</span>
                            </label>
                        </div>
                        <select id="pilihDesainer" name="id_desainer" aria-label="Nama Desainer" disabled>
                            <option value="">Dipilihkan otomatis oleh sistem</option>
                        </select>
                    </div>
                    <p class="od-bantuan" id="infoDesainerOrder">
                        Sistem akan menugaskan desainer terbaik yang tersedia sesuai spesialisasi dan beban kerja terendah.
                    </p>
                </div>

                <p class="od-galat" data-galat-step="2"></p>

                <div class="od-nav">
                    <button type="button" class="od-btn-kembali" data-kembali>Kembali</button>
                    <button type="button" class="od-btn" data-lanjut>Lanjut</button>
                </div>
            </fieldset>

            {{-- ==================== LANGKAH 3: REFERENSI (S4-2-b) ==================== --}}
            <fieldset class="od-pane" data-pane="3">
                <legend>Referensi</legend>

                <div class="od-field">
                    <span class="od-label">File Referensi (Opsional — JPG/PNG/PDF)</span>
                    <label class="od-drop" id="zonaFileReferensi">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <strong style="font-size:.9rem;">Klik atau seret file referensi ke sini</strong>
                        <small>Format JPG, PNG, atau PDF (maks. 10 MB)</small>
                        <input type="file" id="inputFileReferensi" name="file_referensi"
                               accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" class="od-sr">
                    </label>
                    <ul class="od-berkas" id="daftarFileReferensi"></ul>
                </div>

                <div class="od-field">
                    <label for="linkReferensi">Link Referensi (Opsional)</label>
                    <input type="url" id="linkReferensi" name="link_referensi" value="{{ old('link_referensi') }}"
                           placeholder="https://drive.google.com/... atau tautan Pinterest / Figma">
                </div>

                <p class="od-galat" data-galat-step="3"></p>

                <div class="od-nav">
                    <button type="button" class="od-btn-kembali" data-kembali>Kembali</button>
                    <button type="button" class="od-btn" data-lanjut>Lanjut</button>
                </div>
            </fieldset>

            {{-- ==================== LANGKAH 4: PERIKSA LAGI PESANAN MU (S4-2-b) ==================== --}}
            <fieldset class="od-pane" data-pane="4">
                <legend>Periksa Lagi Pesanan mu</legend>

                <dl class="od-ringkas">
                    <dt>Layanan</dt>
                    <dd id="ringkasLayanan">-</dd>

                    <dt>Nama Proyek</dt>
                    <dd id="ringkasNama">-</dd>

                    <dt>Jenis Layanan</dt>
                    <dd id="ringkasJenis">-</dd>

                    <dt>Deadline</dt>
                    <dd id="ringkasDeadline">-</dd>

                    <dt>File Referensi</dt>
                    <dd id="ringkasFile">Tidak ada file diunggah</dd>

                    <dt>Link Referensi</dt>
                    <dd id="ringkasLink">-</dd>

                    <dt>Format Hasil Akhir</dt>
                    <dd id="ringkasFormat">-</dd>

                    <dt>Nama Desainer</dt>
                    <dd id="ringkasDesainer">Otomatis (Dipilihkan Sistem)</dd>
                </dl>

                <div class="od-total">
                    <span>Estimasi Total Bayar</span>
                    <strong id="ringkasTotal">Rp 0</strong>
                </div>

                <div class="od-nav">
                    <button type="button" class="od-btn-kembali" data-kembali>Kembali</button>
                    <button type="button" class="od-btn" data-lanjut>Lanjut</button>
                </div>
            </fieldset>

            {{-- ==================== LANGKAH 5: PEMBAYARAN (S4-2-d) ==================== --}}
            <fieldset class="od-pane" data-pane="5">
                <legend>Metode Pembayaran</legend>

                <div class="od-metode">
                    <label class="od-pilih">
                        <input type="radio" name="metode_bayar" value="Transfer Bank" @checked(old('metode_bayar', 'Transfer Bank') === 'Transfer Bank')>
                        <span class="od-kotak">
                            <i class="fa-solid fa-building-columns"></i>
                            <strong>Transfer Bank</strong>
                        </span>
                    </label>

                    <label class="od-pilih">
                        <input type="radio" name="metode_bayar" value="E-Wallet" @checked(old('metode_bayar') === 'E-Wallet')>
                        <span class="od-kotak">
                            <i class="fa-solid fa-wallet"></i>
                            <strong>E-Wallet</strong>
                        </span>
                    </label>

                    <label class="od-pilih">
                        <input type="radio" name="metode_bayar" value="QRIS" @checked(old('metode_bayar') === 'QRIS')>
                        <span class="od-kotak">
                            <i class="fa-solid fa-qrcode"></i>
                            <strong>QRIS</strong>
                        </span>
                    </label>
                </div>

                <div class="od-field" id="grupPilihPenyedia">
                    <label for="pilihPenyediaBayar">Pilih (Bank atau E-Wallet)</label>
                    <select id="pilihPenyediaBayar" name="penyedia_bayar" required></select>
                </div>

                <div class="od-qris-box" id="kotakQrisBayar" hidden>
                    <div class="od-qris-qr"><i class="fa-solid fa-qrcode"></i></div>
                    <div>
                        <strong class="d-block" style="font-size:.92rem;">QRIS Viz3D Studio</strong>
                        <small class="text-secondary">Pindai melalui aplikasi mobile banking atau e-wallet, lalu tekan "Bayar dan Pesan" untuk verifikasi otomatis.</small>
                    </div>
                </div>

                <div class="od-total">
                    <span>Total Bayar</span>
                    <strong id="totalBayarFinal">Rp 0</strong>
                </div>

                <p class="od-galat mt-2" data-galat-step="5"></p>

                <div class="p-3 rounded-3 border bg-light mt-3" id="panelStatusMidtrans" hidden>
                    <div class="d-flex align-items-start gap-2 mb-2">
                        <i class="fa-solid fa-clock text-warning mt-1"></i>
                        <div>
                            <strong class="d-block small" id="judulStatusMidtrans">Menunggu Pembayaran</strong>
                            <small class="text-secondary d-block" id="teksStatusMidtrans">
                                Selesaikan pembayaran melalui Midtrans, lalu klik "Cek Status Pembayaran" untuk verifikasi.
                            </small>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <button type="button" class="od-btn" id="btnCekStatusMidtrans" style="min-height:38px;padding:0 1rem;font-size:.86rem;">
                            <i class="fa-solid fa-rotate me-1"></i> Cek Status Pembayaran
                        </button>
                        <button type="button" class="od-btn-kembali" id="btnBukaUlangSnap" style="min-height:38px;padding:0 1rem;font-size:.86rem;">
                            <i class="fa-solid fa-credit-card me-1"></i> Lanjutkan Pembayaran
                        </button>
                    </div>
                </div>

                <div class="od-nav">
                    <button type="button" class="od-btn-kembali" data-kembali>Kembali</button>
                    <button type="submit" class="od-btn" id="btnBayarPesan">Bayar dan Pesan</button>
                </div>
            </fieldset>
        </form>
    </div>

    {{-- ==================== POPUP PEMBAYARAN BERHASIL (Wireframe 4 Kanan Bawah — Data Asli DB) ==================== --}}
    <dialog class="dlg-publik" id="modalBayarBerhasil" style="width:min(420px,calc(100vw - 2rem));" aria-labelledby="judulBayarBerhasil">
        <div class="dlg-publik__head" style="border-bottom:0;padding-bottom:0;">
            <span></span>
            <button type="button" class="nav-ikon-btn" id="btnTutupSuksesX" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="dlg-publik__body text-center" style="padding-top:.25rem;">
            <div style="width:54px;height:54px;margin:0 auto .85rem;border-radius:50%;background:#f0fdf4;border:2px solid #bbf7d0;color:#16a34a;display:grid;place-items:center;font-size:1.4rem;">
                <i class="fa-solid fa-check"></i>
            </div>
            <h3 id="judulBayarBerhasil" style="font-size:1.2rem;font-weight:700;margin-bottom:.35rem;">Pembayaran Berhasil</h3>
            <p class="text-secondary small mb-3">berikut merupakan No. Pesanan anda:</p>

            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;padding:.65rem .9rem;background:#f9fafb;border:1px solid #e5e7eb;border-radius:10px;margin-bottom:.6rem;">
                <strong id="nomorPesananHasil" style="font-size:1.05rem;letter-spacing:.03em;color:#111827;">{{ $suksesPesanan['no_pesanan'] ?? '-' }}</strong>
                <button type="button" class="btn-batal" id="btnSalinNoPesanan" style="min-height:32px;padding:0 .75rem;font-size:.8rem;">
                    <i class="fa-regular fa-copy"></i> Salin
                </button>
            </div>
            <small class="text-secondary d-block mb-1" id="infoPenugasanHasil" @if (empty($suksesPesanan)) hidden @endif>
                Penugasan: <strong id="namaDesainerHasil">{{ $suksesPesanan['desainer'] ?? '-' }}</strong>
                (<span id="statusPengerjaanHasil">{{ $suksesPesanan['status'] ?? '-' }}</span>)
            </small>
            <small class="text-secondary d-block">Simpan nomor ini untuk melacak progres pesanan Anda secara real-time.</small>
        </div>
        <div class="dlg-publik__foot" style="justify-content:flex-start;">
            <a href="{{ route('publik.beranda') }}" class="btn-batal" style="min-height:36px;">Keluar</a>
        </div>
    </dialog>

</main>
@endsection

@push('skrip')
    @if (filter_var(config('services.midtrans.enabled', true), FILTER_VALIDATE_BOOLEAN))
        @php
            $midtransClientKey = trim((string) config('services.midtrans.client_key'));
            $midtransSandbox = !filter_var(config('services.midtrans.is_production', false), FILTER_VALIDATE_BOOLEAN)
                || str_starts_with($midtransClientKey, 'SB-');
            $snapJsUrl = $midtransSandbox
                ? 'https://app.sandbox.midtrans.com/snap/snap.js'
                : 'https://app.midtrans.com/snap/snap.js';
        @endphp
        <script src="{{ $snapJsUrl }}" data-client-key="{{ $midtransClientKey }}"></script>
    @endif
    <script src="{{ asset('assets/js/klien-pesanan.js') }}"></script>
@endpush
