@extends('layout.desainer')

@section('judul', 'Revisi Dari Klien')

@php
    // ===== Data Dummy Daftar Pesanan Revisi Desainer (S3-4-a & S3-4-b) =====
    $daftarRevisi = [
        [
            'no_pesanan'     => 'VIZ-20261120-079',
            'layanan'        => 'Paket Basic — Poster Acara (Grafis)',
            'nama_proyek'    => 'Poster Seminar Teknologi AI Kampus',
            'klien'          => 'Kania Event',
            'deadline'       => '27 Nov 2026',
            'terlambat'      => true,
            'status'         => 'Menunggu Revisi',
            'revisi_ke'      => 2,
            'sisa_kuota'     => 1,
            'catatan_klien'  => 'Mohon ubah warna latar utama dari biru gelap ke gradien biru pastel agar teks judul lebih terbaca saat dicetak. Ukuran logo sponsor di bagian bawah juga diperbesar sekitar 20% dan sejajarkan jaraknya.',
            'lampiran_klien' => 'referensi-warna-poster-rev2.pdf',
            'hasil_awal_img' => asset('assets/images/contoh_poster_1.png'),
            'hasil_awal_ket' => 'Draf Awal v1 — Poster Seminar Teknologi AI (PNG 300 DPI)',
        ],
        [
            'no_pesanan'     => 'VIZ-20261121-084',
            'layanan'        => 'Paket Premium — 3D Karakter Maskot (3D)',
            'nama_proyek'    => 'Karakter Maskot 3D Robot Edukasi',
            'klien'          => 'Hendra Kusuma',
            'deadline'       => '28 Nov 2026',
            'terlambat'      => true,
            'status'         => 'Dikerjakan',
            'revisi_ke'      => 1,
            'sisa_kuota'     => 2,
            'catatan_klien'  => 'Proporsi kepala robot sudah bagus, namun ekspresi mata layar LED mohon dibuat lebih ramah (tersenyum melengkung) dan tambahkan aksen warna cyan di bagian antena serta telapak tangan.',
            'lampiran_klien' => 'sketsa-ekspresi-maskot.png',
            'hasil_awal_img' => asset('assets/images/contoh_3d_1.png'),
            'hasil_awal_ket' => 'Draf Awal v1 — Render Maskot 3D Robot Edukasi',
        ],
        [
            'no_pesanan'     => 'VIZ-20261130-104',
            'layanan'        => 'Paket Standard — Poster & Banner (Grafis)',
            'nama_proyek'    => 'Poster Festival Musik Senja 2026',
            'klien'          => 'Andi Wijaya',
            'deadline'       => '04 Des 2026',
            'terlambat'      => false,
            'status'         => 'Menunggu Revisi',
            'revisi_ke'      => 1,
            'sisa_kuota'     => 2,
            'catatan_klien'  => 'Tolong sesuaikan tipografi tanggal acara agar lebih tegas dengan kontras putih terang. Selain itu, tambahkan siluet panggung tipis di sisi kanan bawah supaya komposisi terlihat lebih seimbang.',
            'lampiran_klien' => 'catatan-layout-senja.jpg',
            'hasil_awal_img' => asset('assets/images/contoh_poster_2.png'),
            'hasil_awal_ket' => 'Draf Awal v1 — Poster Festival Musik Senja 2026',
        ],
        [
            'no_pesanan'     => 'VIZ-20261125-091',
            'layanan'        => 'Paket Standard — Banner Promosi (Grafis)',
            'nama_proyek'    => 'Banner Promo Akhir Tahun E-Commerce',
            'klien'          => 'Budi Santoso',
            'deadline'       => '02 Des 2026',
            'terlambat'      => false,
            'status'         => 'Dikerjakan',
            'revisi_ke'      => 1,
            'sisa_kuota'     => 2,
            'catatan_klien'  => 'Badge diskon 50% mohon diganti menjadi "Diskon s/d 60%" dengan warna oranye terang. Area produk di kanan bisa diperbesar sedikit agar detail kemasan lebih jelas di tampilan mobile.',
            'lampiran_klien' => 'copywriting-promo-baru.pdf',
            'hasil_awal_img' => asset('assets/images/contoh_poster_1.png'),
            'hasil_awal_ket' => 'Draf Awal v1 — Banner Promo Akhir Tahun',
        ],
        [
            'no_pesanan'     => 'VIZ-20261122-086',
            'layanan'        => 'Paket Standard — 3D Produk (.GLB) (3D)',
            'nama_proyek'    => 'Model 3D Kemasan Botol Serum',
            'klien'          => 'Mira Lestari',
            'deadline'       => '05 Des 2026',
            'terlambat'      => false,
            'status'         => 'Revisi Terkirim',
            'revisi_ke'      => 1,
            'sisa_kuota'     => 1,
            'catatan_klien'  => 'Tingkatkan efek kilap kaca (roughness lebih rendah) pada tutup pipet botol dan pertajam label emas di sisi depan botol.',
            'lampiran_klien' => 'referensi-material-kaca.png',
            'hasil_awal_img' => asset('assets/images/contoh_3d_1.png'),
            'hasil_awal_ket' => 'Draf Awal v1 — Model 3D Kemasan Botol Serum',
        ],
    ];

    $revisiTerlambat = collect($daftarRevisi)->where('terlambat', true)->values();

    $kelasStatusRevisi = fn ($st) => match ($st) {
        'Menunggu Revisi' => 'revisi',
        'Dikerjakan'      => 'dikerjakan',
        'Revisi Terkirim' => 'selesai',
        default           => 'menunggu',
    };
@endphp

@section('konten')
<div id="halamanRevisiDesainer">

    {{-- Banner Notifikasi Pojok Kanan Atas sesuai Wireframe 8 (dapat ditutup dengan ikon x) --}}
    <div class="ad-notif-stack" id="wadahNotifRevisi" aria-live="polite">
        <div class="ad-notif-float info" role="status" data-banner-notif="revisi-baru">
            <span class="ad-notif-ik"><i class="fa-solid fa-circle-info"></i></span>
            <div class="ad-notif-teks">
                <strong>PERMINTAAN REVISI BARU</strong>
                <p>Andi Wijaya mengajukan revisi pada VIZ-20261130-104</p>
            </div>
            <button type="button" class="ad-notif-x" data-tutup-notif aria-label="Tutup notifikasi">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        @if ($revisiTerlambat->count() > 0)
            <div class="ad-notif-float peringatan" role="alert" data-banner-notif="deadline">
                <span class="ad-notif-ik"><i class="fa-solid fa-circle-exclamation"></i></span>
                <div class="ad-notif-teks">
                    <strong>PERINGATAN DEADLINE</strong>
                    <p>Pesanan {{ $revisiTerlambat->first()['no_pesanan'] }} melewati batas waktu</p>
                </div>
                <button type="button" class="ad-notif-x" data-tutup-notif aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif
    </div>

    {{-- Header Halaman sesuai Wireframe 8 --}}
    <div class="ad-judul-halaman">
        <div>
            <h1>Revisi Dari Klien</h1>
            <p>Tinjau catatan perbaikan dari klien dan unggah hasil revisi sebelum tenggat waktu berakhir.</p>
        </div>
    </div>

    {{-- Banner PERINGATAN DEADLINE OTOMATIS sesuai Wireframe 8 --}}
    @if ($revisiTerlambat->count() > 0)
        <div class="ad-info peringatan" role="alert" style="background:#fffbeb;border:1px solid #fde68a;border-left:4px solid #d97706;">
            <i class="fa-regular fa-bell" style="color:#d97706;"></i>
            <div>
                <strong style="color:#92400e;">PERINGATAN DEADLINE OTOMATIS</strong>
                <div style="font-size:.86rem;color:#78350f;">
                    Terdapat <strong>{{ $revisiTerlambat->count() }} pesanan revisi</strong> melewati batas waktu
                    ({{ $revisiTerlambat->pluck('no_pesanan')->implode(', ') }}). Segera selesaikan dan unggah hasil revisi.
                </div>
            </div>
            <button type="button" class="ad-btn garis kecil" id="btnFilterTerlambatRevisi">Lihat Terlambat</button>
        </div>
    @endif

    {{-- Kartu Daftar Pesanan Revisi --}}
    <section class="ad-kartu" aria-label="Daftar Pesanan Revisi">
        {{-- Toolbar: Pencarian, Dropdown Filter Status, Total Tugas --}}
        <div class="ad-toolbar">
            <div class="ad-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="cariRevisiDesainer"
                       placeholder="Cari No. Pesanan, layanan, nama proyek, atau klien...">
            </div>

            <select class="ad-saring" id="filterStatusRevisi" aria-label="Filter Status Revisi">
                <option value="Semua">Status: Semua</option>
                <option value="Menunggu Revisi">Menunggu Revisi</option>
                <option value="Dikerjakan">Dikerjakan</option>
                <option value="Revisi Terkirim">Revisi Terkirim</option>
                <option value="Terlambat">Melewati Deadline</option>
            </select>

            <span class="ad-hitung" id="labelTotalRevisi">
                Total Tugas: <strong>{{ count($daftarRevisi) }}</strong>
            </span>
        </div>

        {{-- Tabel Daftar Pesanan Revisi --}}
        <div class="ad-tabel-wrap">
            <table class="ad-tabel" id="tabelRevisiDesainer">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Layanan &amp; Nama Proyek</th>
                        <th>Klien</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarRevisi as $rev)
                        <tr class="{{ $rev['terlambat'] ? 'lewat' : '' }}"
                            data-no="{{ $rev['no_pesanan'] }}"
                            data-layanan="{{ $rev['layanan'] }}"
                            data-proyek="{{ $rev['nama_proyek'] }}"
                            data-klien="{{ $rev['klien'] }}"
                            data-deadline="{{ $rev['deadline'] }}"
                            data-terlambat="{{ $rev['terlambat'] ? '1' : '0' }}"
                            data-status="{{ $rev['status'] }}"
                            data-revisi-ke="{{ $rev['revisi_ke'] }}"
                            data-sisa-kuota="{{ $rev['sisa_kuota'] }}"
                            data-catatan="{{ $rev['catatan_klien'] }}"
                            data-lampiran="{{ $rev['lampiran_klien'] }}"
                            data-hasil-img="{{ $rev['hasil_awal_img'] }}"
                            data-hasil-ket="{{ $rev['hasil_awal_ket'] }}">
                            <td>
                                <strong style="font-variant-numeric:tabular-nums;">{{ $rev['no_pesanan'] }}</strong>
                                <div style="font-size:.76rem;color:#6b7280;margin-top:.1rem;">Revisi Ke-{{ $rev['revisi_ke'] }}</div>
                            </td>
                            <td>
                                <div style="font-size:.8rem;color:#6b7280;font-weight:500;">{{ $rev['layanan'] }}</div>
                                <div style="font-weight:600;color:#111827;">{{ $rev['nama_proyek'] }}</div>
                            </td>
                            <td>{{ $rev['klien'] }}</td>
                            <td class="deadline">
                                <span style="font-weight:500;">{{ $rev['deadline'] }}</span>
                                @if ($rev['terlambat'])
                                    <div>
                                        <span class="ad-badge-telat">
                                            <i class="fa-solid fa-clock"></i> Terlambat
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td data-sel-status>
                                <span class="ad-lencana {{ $kelasStatusRevisi($rev['status']) }}">
                                    {{ $rev['status'] }}
                                </span>
                            </td>
                            <td>
                                <div class="ad-aksi">
                                    <button type="button" class="ad-btn garis kecil" data-buka-detail-revisi>
                                        Detail Revisi
                                    </button>
                                    <button type="button" class="ad-btn gelap kecil" data-buka-unggah-revisi>
                                        Unggah Hasil Revisi
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="ad-kosong" id="kosongRevisiDesainer" hidden>
                <i class="fa-regular fa-folder-open"></i>
                <p>Tidak ada pesanan revisi yang sesuai dengan pencarian atau filter status.</p>
            </div>
        </div>
    </section>

    {{-- ==================== MODAL 1: CATATAN REVISI (No. Pesanan) (S3-4-a) ==================== --}}
    <dialog class="ad-dlg" id="dlgCatatanRevisi" aria-labelledby="judulDlgCatatanRevisi">
        <div class="ad-dlg-kepala">
            <h2 id="judulDlgCatatanRevisi">CATATAN REVISI (<span id="revDetNo">-</span>)</h2>
            <button type="button" class="ad-tutup" data-tutup-dialog="dlgCatatanRevisi" aria-label="Tutup">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="ad-dlg-isi">
            {{-- Metadata Pesanan Revisi --}}
            <div class="ad-rev-meta">
                <div>
                    <span class="lbl">Revisi Ke</span>
                    <strong id="revDetKe">-</strong>
                </div>
                <div>
                    <span class="lbl">Sisa Kuota</span>
                    <strong id="revDetKuota">-</strong>
                </div>
                <div>
                    <span class="lbl">Layanan</span>
                    <strong id="revDetLayanan">-</strong>
                </div>
                <div>
                    <span class="lbl">Klien</span>
                    <strong id="revDetKlien">-</strong>
                </div>
                <div>
                    <span class="lbl">Deadline</span>
                    <strong id="revDetDeadline">-</strong>
                </div>
                <div>
                    <span class="lbl">Nama Proyek</span>
                    <strong id="revDetProyek">-</strong>
                </div>
            </div>

            {{-- Catatan Perbaikan --}}
            <div class="ad-field">
                <label>Catatan Perbaikan</label>
                <div class="ad-rev-note" id="revDetCatatan">-</div>
            </div>

            {{-- Lampiran File Klien --}}
            <div class="ad-field">
                <label>Lampiran File Klien</label>
                <div class="ad-rev-file">
                    <span class="nama">
                        <i class="fa-regular fa-file-lines"></i>
                        <span id="revDetLampiran">-</span>
                    </span>
                    <button type="button" class="ad-ikon" id="btnUnduhLampiranKlien" title="Unduh Lampiran Klien">
                        <i class="fa-solid fa-download"></i>
                    </button>
                </div>
            </div>

            {{-- Referensi Lama --}}
            <div class="ad-field" style="margin-bottom:0;">
                <label>Referensi Lama</label>
                <div class="ad-aksi">
                    <a href="{{ route('desainer.tugas.detail') }}" class="ad-btn garis kecil" id="btnLihatBriefAwal">
                        <i class="fa-regular fa-file-lines"></i>
                        <span>Lihat Brief Awal</span>
                    </a>
                    <button type="button" class="ad-btn garis kecil" id="btnLihatHasilAwal">
                        <i class="fa-regular fa-image"></i>
                        <span>Hasil Awal</span>
                    </button>
                </div>
            </div>
        </div>

        <div class="ad-dlg-kaki" style="justify-content:flex-start;">
            <button type="button" class="ad-btn garis" data-tutup-dialog="dlgCatatanRevisi">Kembali</button>
        </div>
    </dialog>

    {{-- ==================== MODAL 2: UNGGAH HASIL REVISI (No. Pesanan) (S3-4-b) ==================== --}}
    <dialog class="ad-dlg" id="dlgUnggahRevisi" aria-labelledby="judulDlgUnggahRevisi">
        <form id="formUnggahRevisi" action="#" method="POST" enctype="multipart/form-data" novalidate>
            <div class="ad-dlg-kepala">
                <h2 id="judulDlgUnggahRevisi">UNGGAH HASIL REVISI (<span id="revUpNo">-</span>)</h2>
                <button type="button" class="ad-tutup" data-tutup-dialog="dlgUnggahRevisi" aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="ad-dlg-isi">
                {{-- Metadata Pesanan Revisi --}}
                <div class="ad-rev-meta">
                    <div>
                        <span class="lbl">Revisi Ke</span>
                        <strong id="revUpKe">-</strong>
                    </div>
                    <div>
                        <span class="lbl">Sisa Kuota</span>
                        <strong id="revUpKuota">-</strong>
                    </div>
                    <div>
                        <span class="lbl">Layanan</span>
                        <strong id="revUpLayanan">-</strong>
                    </div>
                    <div>
                        <span class="lbl">Klien</span>
                        <strong id="revUpKlien">-</strong>
                    </div>
                    <div>
                        <span class="lbl">Deadline</span>
                        <strong id="revUpDeadline">-</strong>
                    </div>
                    <div>
                        <span class="lbl">Nama Proyek</span>
                        <strong id="revUpProyek">-</strong>
                    </div>
                </div>

                {{-- Area Unggah File Hasil Revisi --}}
                <div class="ad-field">
                    <label>File Hasil Revisi</label>
                    <label class="ad-unggah" id="zonaUnggahRevisi">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span id="labelFileRevisi">Klik atau seret file hasil revisi ke sini</span>
                        <small>PNG, JPG, WEBP, PDF, atau Model 3D (.GLB)</small>
                        <input type="file" id="inputFileRevisi" name="file_revisi"
                               accept="image/*,.pdf,.glb" class="ad-sr">
                    </label>
                </div>

                {{-- Tombol Preview --}}
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.75rem;font-size:.88rem;">
                    <span style="color:#6b7280;font-weight:500;">Preview</span>
                    <button type="button" class="ad-btn garis kecil" id="btnPreviewRevisi" disabled>
                        <i class="fa-regular fa-eye"></i>
                        <span>Lihat Preview</span>
                    </button>
                </div>

                {{-- Indikator Progres Unggah (0% hingga 100%) --}}
                <div style="margin-bottom:1rem;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.35rem;font-size:.84rem;">
                        <span style="color:#6b7280;font-weight:500;">Progres Unggah</span>
                        <strong id="teksProgresRevisi">0 %</strong>
                    </div>
                    <progress class="ad-progres" id="barProgresRevisi" value="0" max="100"></progress>
                </div>

                {{-- Kolom Note / Catatan Desainer --}}
                <div class="ad-field" style="margin-bottom:0;">
                    <label for="catatanDesainerRevisi">Catatan Desainer / Note</label>
                    <textarea id="catatanDesainerRevisi" name="catatan_desainer" rows="3"
                              placeholder="Tuliskan ringkasan perbaikan yang telah dilakukan untuk klien..."></textarea>
                </div>
            </div>

            <div class="ad-dlg-kaki">
                <button type="button" class="ad-btn garis" data-tutup-dialog="dlgUnggahRevisi">Batal</button>
                <button type="submit" class="ad-btn utama" id="btnKirimRevisi">Kirim</button>
            </div>
        </form>
    </dialog>

</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/desainer-revisi.js') }}"></script>
@endpush
