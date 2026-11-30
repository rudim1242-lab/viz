@extends('layout.desainer')

@section('judul', 'Detail Tugas Pesanan')

@php
    // ===== Data Dummy Detail Tugas Pesanan (S3-1-b, S3-2-a, S3-3-a) =====
    $semuaTugas = [
        'VIZ-20261121-084' => [
            'no_pesanan'  => 'VIZ-20261121-084',
            'klien'       => 'Hendra Kusuma',
            'layanan'     => 'Paket Premium — 3D Karakter Maskot (3D Modelling)',
            'nama_proyek' => 'Karakter Maskot 3D Robot Edukasi',
            'deadline'    => '28 Nov 2026 (Melewati Deadline)',
            'status'      => 'Dikerjakan',
            'deskripsi'   => 'Pemodelan karakter maskot robot edukasi bergaya stylized low-poly, warna utama putih-biru-oranye, siap rigging dan ekspor format .GLB serta render PNG HD.',
            'file_ref'    => ['sketsa-robot-hendra.png', 'palet-warna-brand.pdf'],
            'link_ref'    => 'https://drive.google.com/drive/folders/referensi-robot-edukasi',
            'riwayat'     => [
                ['waktu' => '29 Nov 2026, 08:00', 'status' => 'Dikerjakan', 'ket' => 'Peringatan otomatis: melewati batas waktu pengerjaan.'],
                ['waktu' => '22 Nov 2026, 09:30', 'status' => 'Dikerjakan', 'ket' => 'Desainer memulai tahap modelling & teksturing PBR.'],
                ['waktu' => '21 Nov 2026, 14:00', 'status' => 'Ditugaskan', 'ket' => 'Tugas diterima oleh Raka Pratama.'],
            ],
        ],
        'VIZ-20261120-079' => [
            'no_pesanan'  => 'VIZ-20261120-079',
            'klien'       => 'Kania Event',
            'layanan'     => 'Paket Basic — Poster Acara (Desain Grafis)',
            'nama_proyek' => 'Poster Seminar Teknologi AI Kampus',
            'deadline'    => '27 Nov 2026 (Melewati Deadline)',
            'status'      => 'Revisi',
            'deskripsi'   => 'Poster seminar nasional AI ukuran A3 & rasio 4:5 Instagram, memuat foto 3 pembicara, jadwal acara, dan QR pendaftaran.',
            'file_ref'    => ['foto-pembicara.zip', 'logo-kampus.png'],
            'link_ref'    => 'https://figma.com/file/referensi-poster-seminar-ai',
            'riwayat'     => [
                ['waktu' => '28 Nov 2026, 08:00', 'status' => 'Revisi',     'ket' => 'Melewati deadline pada tahap Revisi #2.'],
                ['waktu' => '25 Nov 2026, 14:45', 'status' => 'Revisi',     'ket' => 'Klien meminta perubahan urutan nama pembicara.'],
            ],
        ],
        'VIZ-20261130-104' => [
            'no_pesanan'  => 'VIZ-20261130-104',
            'klien'       => 'Andi Wijaya',
            'layanan'     => 'Paket Standard — Poster & Banner (Desain Grafis)',
            'nama_proyek' => 'Poster Festival Musik Senja 2026',
            'deadline'    => '04 Des 2026',
            'status'      => 'Dikerjakan',
            'deskripsi'   => 'Poster acara festival musik nuansa matahari terbenam modern beserta adaptasi ukuran feed & story Instagram.',
            'file_ref'    => ['brief-festival-senja.pdf', 'logo-sponsor.zip'],
            'link_ref'    => 'https://pinterest.com/viz3d/festival-music-poster-ref',
            'riwayat'     => [
                ['waktu' => '30 Nov 2026, 10:30', 'status' => 'Dikerjakan', 'ket' => 'Tugas baru diterima dan mulai pengerjaan sketsa layout.'],
            ],
        ],
        'VIZ-20261127-098' => [
            'no_pesanan'  => 'VIZ-20261127-098',
            'klien'       => 'Mira Lestari',
            'layanan'     => 'Paket Standard — 3D Produk (.GLB)',
            'nama_proyek' => 'Model 3D Kemasan Botol Serum',
            'deadline'    => '02 Des 2026',
            'status'      => 'Dikerjakan',
            'deskripsi'   => 'Model 3D botol kaca buram 30ml dengan pipet emas dan label grafis resolusi tinggi untuk katalog interaktif.',
            'file_ref'    => ['label-serum-v2.png'],
            'link_ref'    => 'https://drive.google.com/drive/folders/kemasan-serum-mira',
            'riwayat'     => [
                ['waktu' => '28 Nov 2026, 11:20', 'status' => 'Dikerjakan', 'ket' => 'Tahap pemodelan botol dan penerapan material kaca PBR.'],
            ],
        ],
        'VIZ-20261125-091' => [
            'no_pesanan'  => 'VIZ-20261125-091',
            'klien'       => 'Budi Santoso',
            'layanan'     => 'Paket Standard — Banner Promosi (Desain Grafis)',
            'nama_proyek' => 'Banner Promo Akhir Tahun E-Commerce',
            'deadline'    => '01 Des 2026',
            'status'      => 'Revisi',
            'deskripsi'   => 'Set banner utama website 1920x600 dan banner Instagram promo diskon 50% akhir tahun.',
            'file_ref'    => ['brand-guideline-budi.pdf'],
            'link_ref'    => 'https://drive.google.com/drive/folders/banner-promo-budi',
            'riwayat'     => [
                ['waktu' => '29 Nov 2026, 16:10', 'status' => 'Revisi',     'ket' => 'Klien mengajukan Revisi #1: perbesar tipografi angka diskon.'],
                ['waktu' => '26 Nov 2026, 10:00', 'status' => 'Dikerjakan', 'ket' => 'Draf hasil awal diunggah ke klien.'],
            ],
        ],
    ];

    $noDipilih = request()->query('no', 'VIZ-20261130-104');
    $tugas = $semuaTugas[$noDipilih] ?? reset($semuaTugas);
@endphp

@section('konten')
<div id="halamanDetailTugas" data-no="{{ $tugas['no_pesanan'] }}">

    {{-- Tombol Kembali Ke Daftar Tugas sesuai Wireframe 6 Bawah --}}
    <div style="margin-bottom:.85rem;">
        <a href="{{ route('desainer.tugas') }}" class="ad-btn garis kecil">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Kembali Ke Daftar Tugas</span>
        </a>
    </div>

    <div class="ad-judul-halaman">
        <div>
            <h1>
                DETAIL TUGAS PESANAN
                (<span id="headerNoTugas">{{ $tugas['no_pesanan'] }}</span>,
                <span id="headerStatusTugas" style="color:var(--or);">{{ $tugas['status'] }}</span>)
            </h1>
            <p>{{ $tugas['nama_proyek'] }}</p>
        </div>
    </div>

    {{-- Layout 2 Kolom sesuai Wireframe 6 Bawah --}}
    <div class="ad-dua-kolom">

        {{-- ==================== PANEL KIRI: BRIEF & REFERENSI PESANAN (S3-1-b) ==================== --}}
        <section class="ad-kartu ad-kartu-isi" aria-labelledby="judulBriefTugas">
            <h2 class="ad-kartu-judul" id="judulBriefTugas">BRIEF &amp; REFERENSI PESANAN</h2>

            <div class="ad-detail-baris">
                <span class="lbl">Nama</span>
                <div class="ad-detail-val">{{ $tugas['klien'] }}</div>
            </div>
            <div class="ad-detail-baris">
                <span class="lbl">Layanan</span>
                <div class="ad-detail-val">{{ $tugas['layanan'] }}</div>
            </div>
            <div class="ad-detail-baris">
                <span class="lbl">No. Pesanan</span>
                <div class="ad-detail-val"><strong>{{ $tugas['no_pesanan'] }}</strong></div>
            </div>
            <div class="ad-detail-baris">
                <span class="lbl">Deadline</span>
                <div class="ad-detail-val">{{ $tugas['deadline'] }}</div>
            </div>

            <div class="ad-field" style="margin-top:.85rem;">
                <label>Deskripsi</label>
                <div class="ad-detail-val" style="min-height:84px;line-height:1.5;">{{ $tugas['deskripsi'] }}</div>
            </div>

            <div class="ad-field">
                <label>File Referensi</label>
                <ul class="ad-berkas-list">
                    @foreach ($tugas['file_ref'] as $fileRef)
                        <li style="border:1px solid #e5e7eb;background:#fafafa;">
                            <i class="fa-regular fa-file-lines"></i>
                            <span>{{ $fileRef }}</span>
                            <button type="button" class="ad-ikon" data-unduh-ref="{{ $fileRef }}" title="Unduh {{ $fileRef }}">
                                <i class="fa-solid fa-download"></i>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="ad-field">
                <label>Link Referensi</label>
                <div class="ad-detail-val" style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
                    <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $tugas['link_ref'] }}</span>
                    <a href="{{ $tugas['link_ref'] }}" target="_blank" rel="noopener" class="ad-ikon" title="Buka Link Referensi">
                        <i class="fa-solid fa-link"></i>
                    </a>
                </div>
            </div>

            <div style="margin-top:1.15rem;">
                <a href="{{ route('desainer.tugas') }}" class="ad-btn garis">Kembali</a>
            </div>
        </section>

        {{-- ==================== PANEL KANAN: UPDATE STATUS & UNGGAH HASIL AWAL ==================== --}}
        <div style="display:flex;flex-direction:column;gap:1rem;">

            {{-- Panel Kanan Atas: UPDATE STATUS (S3-2-a) --}}
            <section class="ad-kartu ad-kartu-isi" aria-labelledby="judulUpdateStatus">
                <h2 class="ad-kartu-judul" id="judulUpdateStatus">UPDATE STATUS</h2>

                <form id="formUpdateStatusTugas" action="#" method="POST" novalidate>
                    <div class="ad-field">
                        <label for="statusSaatIniTugas">Status Saat Ini</label>
                        <input type="text" id="statusSaatIniTugas" value="{{ $tugas['status'] }}" readonly>
                    </div>

                    <div class="ad-field">
                        <label for="pilihStatusBaruTugas">Pilih Status Baru</label>
                        <select id="pilihStatusBaruTugas" name="status_baru">
                            <option value="Dikerjakan" @selected($tugas['status'] === 'Dikerjakan')>Dikerjakan</option>
                            <option value="Menunggu Tinjauan Klien">Menunggu Tinjauan Klien</option>
                            <option value="Revisi" @selected($tugas['status'] === 'Revisi')>Revisi</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>

                    <div class="ad-field">
                        <label>Riwayat</label>
                        <div class="ad-riwayat-box">
                            <ul class="ad-tl" id="riwayatStatusTugas">
                                @foreach ($tugas['riwayat'] as $idx => $rw)
                                    <li class="{{ $idx === 0 ? 'sekarang' : '' }}">
                                        <strong>{{ $rw['status'] }}</strong>
                                        <small>{{ $rw['waktu'] }} — {{ $rw['ket'] }}</small>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>

                    <button type="submit" class="ad-btn utama">Simpan Status</button>
                </form>
            </section>

            {{-- Panel Kanan Bawah: UNGGAH HASIL AWAL (S3-3-a) --}}
            <section class="ad-kartu ad-kartu-isi" aria-labelledby="judulUnggahHasilAwal">
                <h2 class="ad-kartu-judul" id="judulUnggahHasilAwal">UNGGAH HASIL AWAL</h2>

                <form id="formUnggahHasilAwal" action="#" method="POST" enctype="multipart/form-data" novalidate>
                    <div class="ad-field">
                        <label class="ad-unggah" id="zonaUnggahHasilAwal">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span id="labelFileHasilAwal">Klik atau seret file hasil awal ke sini</span>
                            <small>PNG, JPG, WEBP, PDF, atau Model 3D (.GLB)</small>
                            <input type="file" id="inputFileHasilAwal" name="file_hasil_awal"
                                   accept="image/*,.pdf,.glb" class="ad-sr">
                        </label>
                    </div>

                    <div class="ad-field">
                        <label for="noteHasilAwal">Note</label>
                        <input type="text" id="noteHasilAwal" name="note"
                               placeholder="Tuliskan catatan pengerjaan awal untuk klien...">
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.65rem;font-size:.88rem;">
                        <span style="color:#6b7280;font-weight:500;">Preview</span>
                        <button type="button" class="ad-btn garis kecil" id="btnPreviewHasilAwal" disabled>
                            <i class="fa-regular fa-eye"></i>
                            <span>Lihat Preview</span>
                        </button>
                    </div>

                    <div style="margin-bottom:1rem;">
                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.35rem;font-size:.84rem;">
                            <span style="color:#6b7280;font-weight:500;">Progres Unggah</span>
                            <strong id="teksProgresUnggah">0 %</strong>
                        </div>
                        <progress class="ad-progres" id="barProgresUnggah" value="0" max="100"></progress>
                    </div>

                    <button type="submit" class="ad-btn utama" id="btnKirimHasilAwal">Kirim</button>
                </form>
            </section>

        </div>
    </div>

    {{-- ==================== MODAL PRATINJAU HASIL AWAL ==================== --}}
    <dialog class="ad-dlg" id="modalPreviewHasilAwal" aria-labelledby="judulModalPreview">
        <div class="ad-dlg-bungkus">
            <div class="ad-dlg-kepala">
                <h2 id="judulModalPreview">Preview Hasil Awal</h2>
                <button type="button" class="ad-ikon" data-tutup-dlg aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="ad-dlg-isi">
                <div id="wadahMediaPreview" style="width:100%;min-height:280px;display:grid;place-items:center;background:#f3f4f6;border-radius:10px;overflow:hidden;"></div>
                <p id="namaFilePreview" style="margin:.65rem 0 0;font-size:.86rem;color:#6b7280;text-align:center;">-</p>
            </div>
            <div class="ad-dlg-kaki">
                <button type="button" class="ad-btn garis" data-tutup-dlg>Tutup</button>
            </div>
        </div>
    </dialog>

</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/desainer-tugas.js') }}"></script>
@endpush
