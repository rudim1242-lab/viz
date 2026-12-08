@extends('layout.publik')

@php
    $judul = $judul ?? 'Komplain Saya — Viz3D Studio';
    $daftarKomplain = $daftarKomplain ?? [];
    $pesananTersedia = $pesananTersedia ?? [];
    $pesananPraPilih = $pesananPraPilih ?? null;
    $komplainSukses = session('komplain_sukses');

    $kelasStatusKomplain = function (?string $st): string {
        $s = strtolower(trim((string) $st));
        if ($s === 'selesai') return 'selesai';
        if ($s === 'diproses') return 'diproses';
        if ($s === 'ditolak') return 'ditolak';
        return 'diterima';
    };
@endphp

@section('konten')
<main class="km-wrap" id="halamanKomplainSaya"
      data-url-detail="{{ url('/komplain/__ID__/detail') }}"
      data-pra-pilih="{{ $pesananPraPilih ?? '' }}"
      data-buka-modal-error="{{ $errors->any() ? '1' : '0' }}">

    {{-- Navigasi Atas sesuai Wireframe 10 --}}
    <div class="km-top-nav">
        <a href="{{ route('publik.beranda') }}" class="btn-batal" style="min-height:36px;font-size:.86rem;">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali Ke Halaman Utama</span>
        </a>
    </div>

    {{-- Banner Notifikasi Komplain Dikirim sesuai Wireframe 10 Kanan Atas --}}
    @if (!empty($komplainSukses))
        <div class="km-banner-sukses" id="bannerKomplainDikirim" role="status" aria-live="polite">
            <span class="km-banner-ik"><i class="fa-solid fa-check"></i></span>
            <div class="km-banner-isi">
                <strong>Komplain Dikirim</strong>
                <p>
                    Komplain berhasil dikirim dengan <strong>{{ $komplainSukses['no_tiket'] }}</strong>
                    (Pesanan {{ $komplainSukses['no_pesanan'] }}), notifikasi diteruskan ke Admin.
                </p>
            </div>
            <button type="button" class="km-banner-tutup" id="btnTutupBannerKomplain" aria-label="Tutup notifikasi">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    @endif

    {{-- Header Halaman: KOMPLAIN SAYA + Tombol Ajukan Komplain (Wireframe 10) --}}
    <div class="km-head">
        <div>
            <h1>KOMPLAIN SAYA</h1>
            <p class="text-secondary small mb-0">
                Ajukan keluhan pesanan disertai bukti pendukung dan pantau status penanganan dari Admin Viz3D.
            </p>
        </div>
        <button type="button" class="btn-utama" id="btnBukaAjukanKomplain" style="min-height:42px;">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span>Ajukan Komplain</span>
        </button>
    </div>

    {{-- Kartu Daftar Komplain (Wireframe 10) --}}
    <section class="km-kartu" aria-label="Daftar Tiket Komplain Saya">
        <div class="km-toolbar">
            <div class="km-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="cariKomplainKlien"
                       placeholder="Cari No. Tiket, No. Pesanan, atau kata kunci masalah..."
                       autocomplete="off">
            </div>

            <div class="km-filter-wrap">
                <select id="filterStatusKomplain" aria-label="Filter Status Komplain">
                    <option value="">Status (Semua)</option>
                    <option value="Diterima">Diterima</option>
                    <option value="Diproses">Diproses</option>
                    <option value="Selesai">Selesai</option>
                    <option value="Ditolak">Ditolak</option>
                </select>
            </div>
        </div>

        <div class="km-tabel-wrap">
            <table class="km-tabel" id="tabelKomplainKlien">
                <thead>
                    <tr>
                        <th>No. Tiket</th>
                        <th>No. Pesanan</th>
                        <th>Tanggal</th>
                        <th>Masalah</th>
                        <th class="text-end">Status</th>
                    </tr>
                </thead>
                <tbody id="tbodyKomplainKlien">
                    @forelse ($daftarKomplain as $item)
                        @php
                            $teksCari = strtolower(
                                $item['no_tiket'] . ' ' .
                                $item['no_pesanan'] . ' ' .
                                $item['nama_proyek'] . ' ' .
                                $item['kategori_komplain'] . ' ' .
                                $item['deskripsi'] . ' ' .
                                $item['status_komplain']
                            );
                        @endphp
                        <tr class="km-row"
                            data-id="{{ $item['id'] }}"
                            data-status="{{ $item['status_komplain'] }}"
                            data-pencarian="{{ $teksCari }}"
                            title="Klik untuk melihat detail & tanggapan Admin">
                            <td data-label="No. Tiket">
                                <strong class="km-tiket">{{ $item['no_tiket'] }}</strong>
                            </td>
                            <td data-label="No. Pesanan">
                                <strong>{{ $item['no_pesanan'] }}</strong>
                                <small class="d-block text-secondary">{{ $item['nama_proyek'] }}</small>
                            </td>
                            <td data-label="Tanggal" class="km-tgl">{{ $item['tanggal'] }}</td>
                            <td data-label="Masalah" class="km-masalah">
                                <span class="km-kat-pill">{{ $item['kategori_komplain'] }}</span>
                                <p class="mb-0">{{ \Illuminate\Support\Str::limit($item['deskripsi'], 110) }}</p>
                                @if (!empty($item['tanggapan_admin']))
                                    <small class="km-ada-tanggapan">
                                        <i class="fa-solid fa-reply"></i> Ada tanggapan Admin — klik untuk detail
                                    </small>
                                @endif
                            </td>
                            <td data-label="Status" class="text-end">
                                <button type="button" class="km-status-btn {{ $kelasStatusKomplain($item['status_komplain']) }}"
                                        data-buka-detail-komplain="{{ $item['id'] }}">
                                    {{ $item['status_komplain'] }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr id="barisKomplainKosongAwal">
                            <td colspan="5">
                                <div class="km-kosong">
                                    <i class="fa-regular fa-comment-dots"></i>
                                    <strong>Belum Ada Pengajuan Komplain</strong>
                                    <p>Jika terdapat kendala pada pesanan Anda, tekan tombol <strong>Ajukan Komplain</strong> di kanan atas.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="km-kosong" id="komplainKosongFilter" hidden>
            <i class="fa-solid fa-magnifying-glass"></i>
            <strong>Tiket komplain tidak ditemukan</strong>
            <p>Coba ubah kata kunci pencarian atau filter status.</p>
        </div>
    </section>

    {{-- ==================== MODAL 1: PENGAJUAN KOMPLAIN (NO. PESANAN) — Wireframe 10 Kanan Bawah ==================== --}}
    <dialog class="dlg-publik km-dlg-form" id="dlgAjukanKomplain" aria-labelledby="judulDlgAjukanKomplain">
        <div class="dlg-publik__head">
            <h3 id="judulDlgAjukanKomplain">PENGAJUAN KOMPLAIN (<span id="labelNoPesananModal">NO. PESANAN</span>)</h3>
            <button type="button" class="nav-ikon-btn" data-tutup-km-dlg="dlgAjukanKomplain" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="formAjukanKomplain" action="{{ route('klien.komplain.simpan') }}" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="dlg-publik__body">
                @if ($errors->any())
                    <div class="alert alert-danger small mb-3" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="km-field">
                    <label for="pilihPesananKomplain">Pilih Pesanan yang Dikomplain</label>
                    <select id="pilihPesananKomplain" name="id_pesanan" required>
                        <option value="">-- Pilih Pesanan --</option>
                        @foreach ($pesananTersedia as $psn)
                            @php $adaAktif = !empty($psn['tiket_aktif']); @endphp
                            <option value="{{ $psn['id'] }}"
                                    data-no-pesanan="{{ $psn['no_pesanan'] }}"
                                    data-desainer="{{ $psn['desainer'] }}"
                                    @selected((int) old('id_pesanan', $pesananPraPilih) === (int) $psn['id'] && !$adaAktif)
                                    @disabled($adaAktif)>
                                {{ $psn['no_pesanan'] }} — {{ $psn['nama_proyek'] }} ({{ $psn['layanan'] }})@if($adaAktif) [Komplain Aktif: {{ $psn['tiket_aktif'] }}]@endif
                            </option>
                        @endforeach
                    </select>
                    @if (empty($pesananTersedia))
                        <small class="text-secondary d-block mt-1">
                            Belum ada pesanan berstatus Lunas yang dapat diajukan komplain.
                        </small>
                    @endif
                </div>

                <div class="km-field">
                    <label for="kategoriKomplain">Kategori Masalah</label>
                    <select id="kategoriKomplain" name="kategori_komplain">
                        @foreach (['Ketidaksesuaian Hasil', 'Keterlambatan Pengerjaan', 'Kualitas File/Render', 'Komunikasi Desainer', 'Lainnya'] as $kat)
                            <option value="{{ $kat }}" @selected(old('kategori_komplain', 'Ketidaksesuaian Hasil') === $kat)>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="km-field">
                    <label for="deskripsiKomplain">Detail Masalah</label>
                    <textarea id="deskripsiKomplain" name="deskripsi" rows="4" maxlength="2000" required
                              placeholder="Jelaskan kendala atau ketidaksesuaian hasil dengan brief secara rinci...">{{ old('deskripsi') }}</textarea>
                </div>

                <div class="km-field">
                    <label for="inputBuktiKomplain">Bukti File Pendukung</label>
                    <label class="km-dropzone" id="zonaBuktiKomplain" for="inputBuktiKomplain">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <strong id="teksDropBukti">Klik atau seret file bukti pendukung ke sini</strong>
                        <small>Format JPG, PNG, WEBP, PDF, atau ZIP (maks. 10 MB)</small>
                        <input type="file" id="inputBuktiKomplain" name="bukti_lampiran"
                               accept=".jpg,.jpeg,.png,.webp,.pdf,.zip" class="od-sr">
                    </label>

                    <div class="km-preview-bar">
                        <button type="button" class="km-btn-preview" id="btnPreviewBukti" disabled>
                            <span>Preview</span>
                            <i class="fa-regular fa-eye"></i>
                        </button>
                        <span class="km-file-info" id="infoFileBukti">Belum ada file dipilih</span>
                        <button type="button" class="km-btn-hapus-file" id="btnHapusBukti" hidden aria-label="Hapus file">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="dlg-publik__foot" style="justify-content:flex-start;">
                <button type="button" class="btn-batal" data-tutup-km-dlg="dlgAjukanKomplain">Batal</button>
                <button type="button" class="btn-utama" id="btnLanjutKonfirmasiKomplain" @disabled(empty($pesananTersedia))>
                    Kirim Komplain
                </button>
            </div>
        </form>
    </dialog>

    {{-- ==================== MODAL 2: KONFIRMASI KIRIM KOMPLAIN — Wireframe 10 Kanan Tengah ==================== --}}
    <dialog class="dlg-publik" id="dlgKonfirmasiKomplain" style="width:min(420px,calc(100vw - 2rem));" aria-labelledby="judulDlgKonfKomplain">
        <div class="dlg-publik__head" style="border-bottom:0;padding-bottom:0;">
            <span></span>
            <button type="button" class="nav-ikon-btn" data-tutup-km-dlg="dlgKonfirmasiKomplain" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="dlg-publik__body text-center" style="padding-top:.25rem;">
            <div class="km-konf-ikon">
                <i class="fa-solid fa-exclamation"></i>
            </div>
            <h3 id="judulDlgKonfKomplain" style="font-size:1.15rem;font-weight:700;margin:.75rem 0 .4rem;">Kirim Komplain</h3>
            <p class="text-secondary small mb-0" style="line-height:1.55;">
                Kirim pengajuan komplain untuk pesanan <strong id="konfNoPesananKomplain">[No. Pesanan]</strong>.<br>
                Admin akan meninjau laporan Anda.
            </p>
        </div>

        <div class="dlg-publik__foot" style="justify-content:flex-start;">
            <button type="button" class="btn-batal" data-tutup-km-dlg="dlgKonfirmasiKomplain">Tutup</button>
            <button type="button" class="btn-utama" id="btnKonfirmasiKirimKomplain">Kirim</button>
        </div>
    </dialog>

    {{-- ==================== MODAL 3: PREVIEW BUKTI SEBELUM KIRIM ==================== --}}
    <dialog class="dlg-publik" id="dlgPreviewBukti" style="width:min(640px,calc(100vw - 2rem));" aria-labelledby="judulDlgPreviewBukti">
        <div class="dlg-publik__head">
            <h3 id="judulDlgPreviewBukti">Pratinjau Bukti Pendukung</h3>
            <button type="button" class="nav-ikon-btn" data-tutup-km-dlg="dlgPreviewBukti" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="dlg-publik__body text-center" id="isiPreviewBukti"></div>
        <div class="dlg-publik__foot" style="justify-content:flex-end;">
            <button type="button" class="btn-batal" data-tutup-km-dlg="dlgPreviewBukti">Tutup</button>
        </div>
    </dialog>

    {{-- ==================== MODAL 4: DETAIL KOMPLAIN & TANGGAPAN ADMIN ==================== --}}
    <dialog class="dlg-publik" id="dlgDetailKomplain" style="width:min(600px,calc(100vw - 2rem));" aria-labelledby="judulDlgDetailKomplain">
        <div class="dlg-publik__head">
            <h3 id="judulDlgDetailKomplain">Detail Komplain</h3>
            <button type="button" class="nav-ikon-btn" data-tutup-km-dlg="dlgDetailKomplain" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="dlg-publik__body" id="isiDetailKomplain">
            <p class="text-secondary small text-center py-3 mb-0">Memuat detail komplain...</p>
        </div>
        <div class="dlg-publik__foot" style="justify-content:flex-end;">
            <button type="button" class="btn-batal" data-tutup-km-dlg="dlgDetailKomplain">Tutup</button>
        </div>
    </dialog>

</main>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/klien-komplain.js') }}"></script>
@endpush
