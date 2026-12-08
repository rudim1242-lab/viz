@extends('layout.admin')

@section('judul', 'Kelola Komplain')

@php
    $ringkasanStatus = $ringkasanStatus ?? [
        'Semua'    => 0,
        'Diterima' => 0,
        'Diproses' => 0,
        'Selesai'  => 0,
        'Ditolak'  => 0,
    ];
    $daftarKomplain = $daftarKomplain ?? [];
    $daftarDesainer = $daftarDesainer ?? [];

    $kelasBadgeKomplain = fn (?string $st) => match ($st) {
        'Diterima' => 'menunggu',
        'Diproses' => 'dikerjakan',
        'Selesai'  => 'selesai',
        'Ditolak'  => 'nonaktif',
        default    => 'menunggu',
    };
@endphp

@section('konten')
<div id="halamanAdminKomplain"
     data-url-detail="{{ url('/admin/komplain/__ID__/detail') }}"
     data-url-status="{{ url('/admin/komplain/__ID__/status') }}"
     data-url-refund="{{ url('/admin/komplain/__ID__/refund') }}"
     data-url-reassign="{{ url('/admin/komplain/__ID__/reassign') }}">

    {{-- Header Halaman sesuai Wireframe 11 --}}
    <div class="ad-judul-halaman">
        <div>
            <h1>KELOLA Komplain</h1>
            <p>Tinjau laporan komplain klien, periksa bukti pendukung, dan tetapkan keputusan mediasi, refund, atau re-assign desainer.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="ad-kartu" style="border-color:#fecaca;background:#fef2f2;color:#991b1b;margin-bottom:1rem;padding:.9rem 1.1rem;">
            <strong style="display:block;margin-bottom:.3rem;">Periksa kembali isian penanganan komplain:</strong>
            <ul style="margin:0;padding-left:1.2rem;font-size:.88rem;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ===== 5 Kartu Ringkasan Status sesuai Wireframe 11 ===== --}}
    <div class="ad-stat-grid lima" id="kartuFilterStatusKomplain" role="group" aria-label="Filter Status Komplain">
        <button type="button" class="ad-stat" data-filter-status="Semua" aria-pressed="true">
            <span class="ik"><i class="fa-solid fa-layer-group"></i></span>
            <span>
                <strong data-count="Semua">{{ $ringkasanStatus['Semua'] }}</strong>
                <span class="lbl">Semua</span>
            </span>
        </button>

        <button type="button" class="ad-stat" data-filter-status="Diterima" aria-pressed="false">
            <span class="ik or"><i class="fa-solid fa-inbox"></i></span>
            <span>
                <strong data-count="Diterima">{{ $ringkasanStatus['Diterima'] }}</strong>
                <span class="lbl">Diterima</span>
            </span>
        </button>

        <button type="button" class="ad-stat" data-filter-status="Diproses" aria-pressed="false">
            <span class="ik cy"><i class="fa-solid fa-spinner"></i></span>
            <span>
                <strong data-count="Diproses">{{ $ringkasanStatus['Diproses'] }}</strong>
                <span class="lbl">Diproses</span>
            </span>
        </button>

        <button type="button" class="ad-stat" data-filter-status="Selesai" aria-pressed="false">
            <span class="ik hi"><i class="fa-solid fa-circle-check"></i></span>
            <span>
                <strong data-count="Selesai">{{ $ringkasanStatus['Selesai'] }}</strong>
                <span class="lbl">Selesai</span>
            </span>
        </button>

        <button type="button" class="ad-stat" data-filter-status="Ditolak" aria-pressed="false">
            <span class="ik"><i class="fa-solid fa-circle-xmark"></i></span>
            <span>
                <strong data-count="Ditolak">{{ $ringkasanStatus['Ditolak'] }}</strong>
                <span class="lbl">Ditolak</span>
            </span>
        </button>
    </div>

    {{-- ===== Kartu Tabel Kelola Komplain sesuai Wireframe 11 ===== --}}
    <section class="ad-kartu" aria-label="Daftar Komplain Masuk">
        <div class="ad-toolbar">
            <div class="ad-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="cariKomplainAdmin"
                       placeholder="Cari No. Tiket, No. Pesanan, Klien, Desainer, atau masalah..."
                       autocomplete="off">
            </div>

            <select class="ad-saring" id="filterKategoriKomplain" aria-label="Filter Kategori Komplain">
                <option value="">Kategori (Semua)</option>
                <option value="Ketidaksesuaian Hasil">Ketidaksesuaian Hasil</option>
                <option value="Keterlambatan Pengerjaan">Keterlambatan Pengerjaan</option>
                <option value="Kualitas File/Render">Kualitas File/Render</option>
                <option value="Komunikasi Desainer">Komunikasi Desainer</option>
                <option value="Lainnya">Lainnya</option>
            </select>

            <span class="ad-hitung">Total Pesanan: <strong id="totalKomplainAdmin">{{ count($daftarKomplain) }}</strong></span>
        </div>

        <div class="ad-tabel-wrap">
            <table class="ad-tabel" id="tabelKomplainAdmin">
                <thead>
                    <tr>
                        <th>No. Tiket</th>
                        <th>No. Pesanan</th>
                        <th>Tanggal</th>
                        <th>Desainer</th>
                        <th>Klien</th>
                        <th>Masalah</th>
                        <th class="aksi">Status &amp; Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyKomplainAdmin">
                    @forelse ($daftarKomplain as $item)
                        @php
                            $teksCari = strtolower(
                                $item['no_tiket'] . ' ' .
                                $item['no_pesanan'] . ' ' .
                                $item['desainer'] . ' ' .
                                $item['klien'] . ' ' .
                                $item['kategori_komplain'] . ' ' .
                                $item['deskripsi'] . ' ' .
                                $item['status_komplain']
                            );
                        @endphp
                        <tr data-id="{{ $item['id'] }}"
                            data-status="{{ $item['status_komplain'] }}"
                            data-kategori="{{ $item['kategori_komplain'] }}"
                            data-pencarian="{{ $teksCari }}">
                            <td data-label="No. Tiket">
                                <strong>{{ $item['no_tiket'] }}</strong>
                            </td>
                            <td data-label="No. Pesanan">
                                <strong>{{ $item['no_pesanan'] }}</strong>
                                <small style="display:block;color:#64748b;">{{ $item['layanan'] }}</small>
                            </td>
                            <td data-label="Tanggal" style="white-space:nowrap;font-size:.84rem;color:#475569;">
                                {{ $item['tanggal'] }}
                            </td>
                            <td data-label="Desainer">{{ $item['desainer'] }}</td>
                            <td data-label="Klien">{{ $item['klien'] }}</td>
                            <td data-label="Masalah" style="max-width:260px;">
                                <span class="ad-lencana" style="margin-bottom:.25rem;display:inline-block;">{{ $item['kategori_komplain'] }}</span>
                                <div style="font-size:.84rem;color:#334155;">{{ \Illuminate\Support\Str::limit($item['deskripsi'], 85) }}</div>
                            </td>
                            <td class="aksi" data-label="Status & Aksi">
                                <div style="display:inline-flex;align-items:center;gap:.45rem;flex-wrap:wrap;justify-content:flex-end;">
                                    <span class="ad-lencana {{ $kelasBadgeKomplain($item['status_komplain']) }}">
                                        {{ $item['status_komplain'] }}
                                    </span>
                                    <button type="button" class="ad-btn garis kecil" data-tinjau-komplain="{{ $item['id'] }}">
                                        Tinjau
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr id="barisKosongKomplainAdmin">
                            <td colspan="7">
                                <div class="ad-kosong" style="padding:2rem 1rem;">
                                    <i class="fa-regular fa-circle-check"></i>
                                    <strong>Belum ada laporan komplain masuk</strong>
                                    <p>Laporan komplain yang diajukan klien pada Proses #10 akan muncul otomatis di sini.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="ad-kosong" id="kosongFilterKomplainAdmin" hidden>
            <i class="fa-solid fa-magnifying-glass"></i>
            <strong>Data komplain tidak ditemukan</strong>
            <p>Ubah kata kunci pencarian, kategori, atau kartu status filter.</p>
        </div>
    </section>

    {{-- ==================== MODAL 1: TINJAU KOMPLAIN (No. Tiket) — Wireframe 11 ==================== --}}
    <dialog class="ad-dlg" id="dlgTinjauKomplain" style="width:min(620px,calc(100vw - 2rem));" aria-labelledby="judulDlgTinjauKomplain">
        <div class="ad-dlg-head">
            <h2 id="judulDlgTinjauKomplain">TINJAU KOMPLAIN (No. Tiket)</h2>
            <button type="button" class="ad-dlg-x" data-tutup-ad-dlg="dlgTinjauKomplain" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="formStatusKomplainAdmin" method="POST" action="" novalidate>
            @csrf
            @method('PUT')
            <div class="ad-dlg-body">
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.65rem;margin-bottom:.9rem;padding:.75rem .9rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;font-size:.86rem;">
                    <div><span style="color:#64748b;display:block;font-size:.76rem;">No. Pesanan</span><strong id="tjNoPesanan">-</strong></div>
                    <div><span style="color:#64748b;display:block;font-size:.76rem;">Klien</span><strong id="tjNamaKlien">-</strong></div>
                    <div><span style="color:#64748b;display:block;font-size:.76rem;">Desainer</span><strong id="tjNamaDesainer">-</strong></div>
                    <div><span style="color:#64748b;display:block;font-size:.76rem;">Status Saat Ini</span><strong id="tjStatusSaatIni">-</strong></div>
                </div>

                <div class="ad-field">
                    <label>Keluhan Klien :</label>
                    <div id="tjKeluhanKlien" style="padding:.75rem .9rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;font-size:.88rem;color:#1e293b;white-space:pre-line;min-height:64px;">-</div>
                </div>

                <div class="ad-field">
                    <label>Bukti Klien</label>
                    <div id="tjBuktiWadah" style="padding:.65rem .9rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;font-size:.86rem;">
                        <span style="color:#64748b;">Memuat bukti...</span>
                    </div>
                </div>

                <hr style="border:0;border-top:1px solid #e2e8f0;margin:1rem 0;">

                <div style="font-size:.82rem;font-weight:800;letter-spacing:.03em;color:#0f172a;margin-bottom:.65rem;">
                    KEPUTUSAN &amp; TANGGAPAN ADMIN
                </div>

                <div class="ad-field">
                    <label for="selectStatusKomplainAdmin">Ubah Status Komplain :</label>
                    <select id="selectStatusKomplainAdmin" name="status_komplain" required>
                        <option value="Diproses">Diproses</option>
                        <option value="Ditolak">Ditolak</option>
                        <option value="Selesai">Selesai</option>
                    </select>
                </div>

                <div class="ad-field">
                    <label for="inputTanggapanAdmin" id="labelTanggapanAdmin">Alasan Penolakan / Tanggapan Admin</label>
                    <textarea id="inputTanggapanAdmin" name="tanggapan_admin" rows="3" maxlength="1000"
                              placeholder="Tulis alasan penolakan atau tanggapan resmi Admin untuk klien..."></textarea>
                </div>

                <div class="ad-field" id="blokTindakanLanjutan">
                    <label>Tindakan Lanjutan (Jika Diproses)</label>
                    <div style="display:flex;flex-wrap:wrap;gap:.65rem;">
                        <button type="button" class="ad-btn garis" id="btnBukaRefund" style="flex:1;min-width:170px;">
                            <i class="fa-solid fa-money-bill-transfer"></i>
                            <span>Proses Refund</span>
                        </button>
                        <button type="button" class="ad-btn garis" id="btnBukaReassign" style="flex:1;min-width:170px;">
                            <i class="fa-solid fa-user-pen"></i>
                            <span>Re-assign Desainer</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="ad-dlg-foot" style="justify-content:flex-start;">
                <button type="button" class="ad-btn garis" data-tutup-ad-dlg="dlgTinjauKomplain">Batal</button>
                <button type="button" class="ad-btn utama" id="btnSimpanStatusKomplain">Simpan</button>
            </div>
        </form>
    </dialog>

    {{-- ==================== MODAL 2: PROSES REFUND (No. Tiket) — Wireframe 11 (S2-5-c) ==================== --}}
    <dialog class="ad-dlg" id="dlgProsesRefund" style="width:min(480px,calc(100vw - 2rem));" aria-labelledby="judulDlgProsesRefund">
        <div class="ad-dlg-head">
            <h2 id="judulDlgProsesRefund">PROSES REFUND (No. Tiket)</h2>
            <button type="button" class="ad-dlg-x" data-tutup-ad-dlg="dlgProsesRefund" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="formProsesRefundAdmin" method="POST" action="" novalidate>
            @csrf
            @method('PUT')
            <div class="ad-dlg-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.55rem;margin-bottom:.9rem;padding:.7rem .85rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;font-size:.85rem;">
                    <div><span style="color:#64748b;display:block;font-size:.75rem;">No Pesanan</span><strong id="rfNoPesanan">-</strong></div>
                    <div><span style="color:#64748b;display:block;font-size:.75rem;">Nama Klien</span><strong id="rfNamaKlien">-</strong></div>
                </div>

                <div class="ad-field">
                    <label for="inputNominalRefund">Nominal Refund (Rp)</label>
                    <input type="number" id="inputNominalRefund" name="nominal_refund" min="1000" step="1000" required placeholder="Contoh: 150000">
                </div>

                <div class="ad-field">
                    <label for="selectMetodeRefund">Metode Pengembalian Dana</label>
                    <select id="selectMetodeRefund" name="metode_refund" required>
                        <option value="Transfer Bank">Transfer Bank</option>
                        <option value="E-Wallet (GoPay / OVO / DANA)">E-Wallet (GoPay / OVO / DANA)</option>
                        <option value="Midtrans Refund">Midtrans Refund</option>
                    </select>
                </div>

                <div class="ad-field">
                    <label for="inputCatatanRefund">Catatan</label>
                    <textarea id="inputCatatanRefund" name="catatan_refund" rows="3" maxlength="1000"
                              placeholder="Catatan pengembalian dana atau nomor referensi transfer..."></textarea>
                </div>
            </div>

            <div class="ad-dlg-foot" style="justify-content:flex-start;">
                <button type="button" class="ad-btn garis" data-tutup-ad-dlg="dlgProsesRefund">Tidak</button>
                <button type="button" class="ad-btn utama" id="btnLanjutKonfRefund">Konfirmasi Refund</button>
            </div>
        </form>
    </dialog>

    {{-- ==================== MODAL 3: ALIHKAN PROYEK RE-ASSIGN (No. Tiket) — Wireframe 11 (S2-5-d) ==================== --}}
    <dialog class="ad-dlg" id="dlgReassignKomplain" style="width:min(480px,calc(100vw - 2rem));" aria-labelledby="judulDlgReassign">
        <div class="ad-dlg-head">
            <h2 id="judulDlgReassign">ALIHKAN PROYEK RE-ASSIGN (No. Tiket)</h2>
            <button type="button" class="ad-dlg-x" data-tutup-ad-dlg="dlgReassignKomplain" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="formReassignKomplainAdmin" method="POST" action="" novalidate>
            @csrf
            @method('PUT')
            <div class="ad-dlg-body">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:.55rem;margin-bottom:.9rem;padding:.7rem .85rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;font-size:.85rem;">
                    <div><span style="color:#64748b;display:block;font-size:.75rem;">No Pesanan</span><strong id="raNoPesanan">-</strong></div>
                    <div><span style="color:#64748b;display:block;font-size:.75rem;">Desainer Lama</span><strong id="raDesainerLama">-</strong></div>
                </div>

                <div class="ad-field">
                    <label for="selectDesainerPengganti">Desainer Pengganti</label>
                    <select id="selectDesainerPengganti" name="id_desainer_pengganti" required>
                        <option value="">-- Pilih Desainer Pengganti --</option>
                        @foreach ($daftarDesainer as $ds)
                            <option value="{{ $ds['id'] }}">
                                {{ $ds['nama'] }} — {{ $ds['spesialisasi'] }} (Beban: {{ $ds['beban'] }} • {{ $ds['status'] }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="ad-field">
                    <label for="inputAlasanPengalihan">Alasan Pengalihan</label>
                    <textarea id="inputAlasanPengalihan" name="alasan_pengalihan" rows="3" maxlength="1000" required
                              placeholder="Jelaskan alasan pengalihan proyek ke desainer pengganti..."></textarea>
                </div>
            </div>

            <div class="ad-dlg-foot" style="justify-content:flex-start;">
                <button type="button" class="ad-btn garis" data-tutup-ad-dlg="dlgReassignKomplain">Tidak</button>
                <button type="button" class="ad-btn utama" id="btnLanjutKonfReassign">Simpan Re-Assign</button>
            </div>
        </form>
    </dialog>

    {{-- ==================== MODAL 4: KONFIRMASI PENANGANAN KOMPLAIN — Wireframe 11 Kanan Atas ==================== --}}
    <dialog class="ad-dlg" id="dlgKonfirmasiPenanganan" style="width:min(420px,calc(100vw - 2rem));" aria-labelledby="judulDlgKonfPenanganan">
        <div class="ad-dlg-head" style="border-bottom:0;padding-bottom:0;">
            <span></span>
            <button type="button" class="ad-dlg-x" data-tutup-ad-dlg="dlgKonfirmasiPenanganan" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="ad-dlg-body" style="text-align:center;padding-top:.2rem;">
            <div style="display:inline-grid;place-items:center;width:54px;height:54px;border-radius:50%;background:#fffbeb;border:2px solid #fde68a;color:#d97706;font-size:1.4rem;">
                <i class="fa-solid fa-exclamation"></i>
            </div>
            <h3 id="judulDlgKonfPenanganan" style="margin:.75rem 0 .4rem;font-size:1.1rem;font-weight:700;color:#0f172a;">
                Konfirmasi Penanganan Komplain
            </h3>
            <p id="teksKonfPenanganan" style="margin:0;font-size:.88rem;color:#475569;line-height:1.5;">
                Simpan keputusan penanganan komplain? Notifikasi akan dikirim ke klien.
            </p>
        </div>

        <div class="ad-dlg-foot" style="justify-content:flex-start;">
            <button type="button" class="ad-btn garis" data-tutup-ad-dlg="dlgKonfirmasiPenanganan">Tutup</button>
            <button type="button" class="ad-btn utama" id="btnYaLanjutkanPenanganan">Ya Lanjutkan</button>
        </div>
    </dialog>

</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/admin-komplain.js') }}"></script>
@endpush
