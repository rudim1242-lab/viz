@extends('layout.admin')

@section('judul', 'Kelola Pesanan')

@php
    // Data Pesanan Masuk & Penugasan Desainer (S2-1-a, S2-1-d, S2-4-a, S2-4-c)
    $daftarDesainerTersedia = $daftarDesainerTersedia ?? [];
    $daftarPesananAdmin = $daftarPesananAdmin ?? [];

    $formatRupiah = fn ($angka) => 'Rp ' . number_format($angka, 0, ',', '.');

    $kelasStatus = fn ($st) => match ($st) {
        'Antrean/Baru' => 'menunggu',
        'Dikerjakan'   => 'dikerjakan',
        'Revisi'       => 'revisi',
        'Selesai'      => 'selesai',
        'Batal'        => 'nonaktif',
        default        => 'menunggu',
    };
@endphp

@section('konten')
<div id="halamanAdminPesanan"
     data-desainer='@json($daftarDesainerTersedia)'
     data-url-status="{{ url('/admin/pesanan/__ID__/status') }}"
     data-url-tugaskan="{{ url('/admin/pesanan/__ID__/tugaskan') }}"
     data-url-pembayaran="{{ url('/admin/pesanan/__ID__/pembayaran') }}"
     data-url-batal="{{ url('/admin/pesanan/__ID__/batal') }}">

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
                            data-id="{{ $p['id'] }}"
                            data-no="{{ $p['no_pesanan'] }}"
                            data-klien="{{ $p['klien'] }}"
                            data-layanan="{{ $p['layanan'] }}"
                            data-kategori="{{ $p['kategori'] }}"
                            data-proyek="{{ $p['nama_proyek'] }}"
                            data-harga="{{ $formatRupiah($p['harga']) }}"
                            data-bayar="{{ $p['status_bayar_info'] ?? $p['status_bayar'] }}"
                            data-bayar-raw="{{ $p['status_bayar'] }}"
                            data-deadline="{{ $p['deadline'] }}"
                            data-lewat="{{ $p['lewat'] ? '1' : '0' }}"
                            data-status="{{ $p['status'] }}"
                            data-id-desainer="{{ $p['id_desainer'] ?? '' }}"
                            data-desainer="{{ $p['desainer'] }}"
                            data-deskripsi="{{ $p['deskripsi'] }}"
                            data-referensi="{{ $p['referensi'] }}"
                            data-referensi-url="{{ !empty($p['referensi_path']) ? asset($p['referensi_path']) : '' }}"
                            data-link-referensi="{{ $p['link_referensi'] ?? '' }}"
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
                        <div class="ad-detail-val" style="display:flex;align-items:center;justify-content:space-between;gap:.45rem;flex-wrap:wrap;">
                            <span id="detStatusBayar">-</span>
                            <span id="aksiVerifikasiBayar" style="display:inline-flex;gap:.35rem;" hidden>
                                <button type="button" class="ad-btn gelap kecil" id="btnKonfirmasiLunas" style="min-height:28px;padding:0 .6rem;font-size:.75rem;">
                                    Konfirmasi Lunas
                                </button>
                                <button type="button" class="ad-btn bahaya kecil" id="btnTolakBayar" style="min-height:28px;padding:0 .6rem;font-size:.75rem;">
                                    Tolak
                                </button>
                            </span>
                        </div>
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
                    <div class="ad-detail-val" style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;flex-wrap:wrap;">
                        <span id="detReferensi">-</span>
                        <span style="display:inline-flex;gap:.4rem;">
                            <a href="#" class="ad-btn garis kecil" id="btnLinkRefAdmin" target="_blank" rel="noopener" hidden>
                                <i class="fa-solid fa-link"></i> Link
                            </a>
                            <a href="#" class="ad-btn garis kecil" id="btnUnduhRefAdmin" download hidden>
                                <i class="fa-solid fa-download"></i> Unduh
                            </a>
                        </span>
                    </div>
                </div>

                <div class="ad-field" style="margin-bottom:0;">
                    <label>Riwayat Status</label>
                    <div class="ad-riwayat-box">
                        <ul class="ad-tl" id="detRiwayatList"></ul>
                    </div>
                </div>
            </div>

            <div class="ad-dlg-kaki" style="justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
                <div style="display:flex;flex-wrap:wrap;gap:.5rem;">
                    <button type="button" class="ad-btn garis" data-tutup-dlg>Batal</button>
                    <button type="button" class="ad-btn garis" id="btnBukaUbahRiwayat">Ubah Status</button>
                    <button type="button" class="ad-btn utama" id="btnBukaTugaskan">Tugaskan / Ubah Desainer</button>
                </div>
                <button type="button" class="ad-btn bahaya kecil" id="btnBatalkanPesanan" hidden>
                    <i class="fa-solid fa-ban"></i> Batalkan / Refund
                </button>
            </div>
        </div>
    </dialog>

    {{-- Form tersembunyi untuk Verifikasi Pembayaran & Pembatalan/Refund ke MySQL --}}
    <form id="formVerifikasiBayarAdmin" action="#" method="POST" hidden>
        @csrf
        @method('PUT')
        <input type="hidden" name="aksi_bayar" id="inputAksiBayarAdmin" value="">
        <input type="hidden" name="catatan" id="inputCatatanBayarAdmin" value="">
    </form>

    <form id="formBatalPesananAdmin" action="#" method="POST" hidden>
        @csrf
        @method('PUT')
        <input type="hidden" name="alasan_batal" id="inputAlasanBatalAdmin" value="">
        <input type="hidden" name="refund" id="inputRefundAdmin" value="0">
    </form>

    {{-- ==================== MODAL 2: UBAH RIWAYAT / STATUS (S2-4-a) sesuai Wireframe 5 ==================== --}}
    <dialog class="ad-dlg kecil" id="modalUbahRiwayat" aria-labelledby="judulUbahRiwayat">
        <form id="formUbahRiwayat" action="#" method="POST" novalidate>
            @csrf
            @method('PUT')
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
            @csrf
            @method('PUT')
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
                    <select id="pilihDesainerTugas" name="id_desainer" required></select>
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
