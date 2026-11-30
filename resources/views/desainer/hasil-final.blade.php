@extends('layout.desainer')

@section('judul', 'Hasil Final')

@php
    // ===== Data Dummy Daftar Pesanan Hasil Final Desainer (S3-3-b) =====
    $daftarHasilFinal = [
        [
            'no_pesanan'     => 'VIZ-20261121-084',
            'layanan'        => 'Paket Premium — 3D Karakter Maskot (3D)',
            'nama_proyek'    => 'Karakter Maskot 3D Robot Edukasi',
            'klien'          => 'Hendra Kusuma',
            'deadline'       => '28 Nov 2026',
            'terlambat'      => true,
            'status'         => 'Siap Upload Final',
            'disetujui'      => true,
            'bayar_lunas'    => true,
            'ket_syarat'     => 'Hasil revisi disetujui klien & pembayaran lunas',
        ],
        [
            'no_pesanan'     => 'VIZ-20261125-091',
            'layanan'        => 'Paket Standard — Visualisasi 3D Interior (3D)',
            'nama_proyek'    => 'Visualisasi 3D Interior Dapur Modern',
            'klien'          => 'Andi Wijaya',
            'deadline'       => '03 Des 2026',
            'terlambat'      => false,
            'status'         => 'Siap Upload Final',
            'disetujui'      => true,
            'bayar_lunas'    => true,
            'ket_syarat'     => 'Hasil awal disetujui klien & pembayaran lunas',
        ],
        [
            'no_pesanan'     => 'VIZ-20261127-098',
            'layanan'        => 'Paket Standard — Banner Promosi (Grafis)',
            'nama_proyek'    => 'Banner Promo Akhir Tahun E-Commerce',
            'klien'          => 'Budi Santoso',
            'deadline'       => '04 Des 2026',
            'terlambat'      => false,
            'status'         => 'Siap Upload Final',
            'disetujui'      => true,
            'bayar_lunas'    => true,
            'ket_syarat'     => 'Hasil revisi ke-1 disetujui klien & pembayaran lunas',
        ],
        [
            'no_pesanan'     => 'VIZ-20261130-104',
            'layanan'        => 'Paket Basic — Poster Acara (Grafis)',
            'nama_proyek'    => 'Poster Festival Musik Senja 2026',
            'klien'          => 'Kania Event',
            'deadline'       => '06 Des 2026',
            'terlambat'      => false,
            'status'         => 'Menunggu Persetujuan',
            'disetujui'      => false,
            'bayar_lunas'    => false,
            'ket_syarat'     => 'Klien belum menyetujui hasil awal / pelunasan belum terverifikasi',
        ],
        [
            'no_pesanan'     => 'VIZ-20261118-072',
            'layanan'        => 'Paket Premium — 3D Produk (.GLB/.BLEND) (3D)',
            'nama_proyek'    => 'Model 3D Kemasan Botol Serum',
            'klien'          => 'Mira Lestari',
            'deadline'       => '25 Nov 2026',
            'terlambat'      => false,
            'status'         => 'SELESAI',
            'disetujui'      => true,
            'bayar_lunas'    => true,
            'ket_syarat'     => 'File final telah diunggah & diserahkan ke klien',
        ],
    ];

    $finalTerlambat = collect($daftarHasilFinal)->where('terlambat', true)->values();

    $kelasStatusFinal = fn ($st) => match ($st) {
        'Siap Upload Final'    => 'dikerjakan',
        'Menunggu Persetujuan' => 'revisi',
        'SELESAI'              => 'selesai',
        default                => 'menunggu',
    };
@endphp

@section('konten')
<div id="halamanHasilFinalDesainer">

    {{-- Banner Notifikasi Pojok Kanan Atas: FILE FINAL TERKIRIM sesuai Wireframe 12 --}}
    <div class="ad-notif-stack" aria-live="polite">
        <div class="ad-notif-float sukses" id="bannerFileFinalTerkirim" role="status" hidden>
            <span class="ad-notif-ik"><i class="fa-solid fa-check"></i></span>
            <div class="ad-notif-teks">
                <strong>FILE FINAL TERKIRIM</strong>
                <p id="teksBannerFinalTerkirim">File final terupload &amp; notifikasi unduh dikirim ke klien</p>
            </div>
            <button type="button" class="ad-notif-x" id="btnTutupBannerFinal" aria-label="Tutup notifikasi">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    {{-- Header Halaman sesuai Wireframe 12 --}}
    <div class="ad-judul-halaman">
        <div>
            <h1>Hasil Final</h1>
            <p>Unggah berkas master hasil final tanpa kompresi (.OBJ, .BLEND, .PSD, .AI, .ZIP, .PNG) untuk pesanan yang telah disetujui klien.</p>
        </div>
    </div>

    {{-- Banner PERINGATAN DEADLINE OTOMATIS sesuai Wireframe 12 --}}
    @if ($finalTerlambat->count() > 0)
        <div class="ad-info peringatan" id="bannerPeringatanDeadlineFinal" role="alert" style="background:#fffbeb;border:1px solid #fde68a;border-left:4px solid #d97706;">
            <i class="fa-regular fa-bell" style="color:#d97706;"></i>
            <div>
                <strong style="color:#92400e;">PERINGATAN DEADLINE OTOMATIS</strong>
                <div style="font-size:.86rem;color:#78350f;">
                    Terdapat <strong>{{ $finalTerlambat->count() }} pesanan siap final</strong> melewati batas waktu
                    ({{ $finalTerlambat->pluck('no_pesanan')->implode(', ') }}). Segera unggah file final agar status menjadi SELESAI.
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:.45rem;margin-left:auto;flex-shrink:0;">
                <button type="button" class="ad-btn garis kecil" id="btnFilterTerlambatFinal">Lihat Terlambat</button>
                <button type="button" class="ad-notif-x" id="btnTutupPeringatanDeadline" aria-label="Tutup peringatan deadline" title="Tutup peringatan" style="color:#92400e;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>
    @endif

    {{-- Kartu Daftar Pesanan Hasil Final --}}
    <section class="ad-kartu" aria-label="Daftar Pesanan Hasil Final">
        {{-- Toolbar: Pencarian, Dropdown Filter Status, Total Tugas --}}
        <div class="ad-toolbar">
            <div class="ad-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="cariHasilFinal"
                       placeholder="Cari No. Pesanan, layanan, nama proyek, atau klien...">
            </div>

            <select class="ad-saring" id="filterStatusFinal" aria-label="Filter Status Hasil Final">
                <option value="Semua">Status: Semua</option>
                <option value="Siap Upload Final">Siap Upload Final</option>
                <option value="Menunggu Persetujuan">Menunggu Persetujuan</option>
                <option value="SELESAI">SELESAI</option>
                <option value="Terlambat">Melewati Deadline</option>
            </select>

            <span class="ad-hitung" id="labelTotalFinal">
                Total Tugas: <strong>{{ count($daftarHasilFinal) }}</strong>
            </span>
        </div>

        {{-- Tabel Daftar Pesanan sesuai Wireframe 12 --}}
        <div class="ad-tabel-wrap">
            <table class="ad-tabel" id="tabelHasilFinal">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Layanan &amp; Klien</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($daftarHasilFinal as $item)
                        <tr class="{{ $item['terlambat'] ? 'lewat' : '' }}"
                            data-no="{{ $item['no_pesanan'] }}"
                            data-layanan="{{ $item['layanan'] }}"
                            data-proyek="{{ $item['nama_proyek'] }}"
                            data-klien="{{ $item['klien'] }}"
                            data-deadline="{{ $item['deadline'] }}"
                            data-terlambat="{{ $item['terlambat'] ? '1' : '0' }}"
                            data-status="{{ $item['status'] }}"
                            data-disetujui="{{ $item['disetujui'] ? '1' : '0' }}"
                            data-lunas="{{ $item['bayar_lunas'] ? '1' : '0' }}"
                            data-ket-syarat="{{ $item['ket_syarat'] }}">
                            <td>
                                <strong style="font-variant-numeric:tabular-nums;">{{ $item['no_pesanan'] }}</strong>
                            </td>
                            <td>
                                <div style="font-size:.78rem;color:#6b7280;font-weight:500;">{{ $item['layanan'] }}</div>
                                <div style="font-weight:600;color:#111827;">{{ $item['nama_proyek'] }}</div>
                                <div style="font-size:.82rem;color:#4b5563;margin-top:.12rem;">
                                    <i class="fa-regular fa-user" style="font-size:.74rem;margin-right:.25rem;color:#9ca3af;"></i>
                                    {{ $item['klien'] }}
                                    @if (!$item['disetujui'] || !$item['bayar_lunas'])
                                        <span class="ad-tag-syarat belum">Belum Disetujui / Belum Lunas</span>
                                    @else
                                        <span class="ad-tag-syarat ok">Disetujui &amp; Lunas</span>
                                    @endif
                                </div>
                            </td>
                            <td class="deadline">
                                <span style="font-weight:500;">{{ $item['deadline'] }}</span>
                                @if ($item['terlambat'])
                                    <div>
                                        <span class="ad-badge-telat">
                                            <i class="fa-solid fa-clock"></i> Terlambat
                                        </span>
                                    </div>
                                @endif
                            </td>
                            <td data-sel-status-final>
                                <span class="ad-lencana {{ $kelasStatusFinal($item['status']) }}">
                                    {{ $item['status'] }}
                                </span>
                            </td>
                            <td>
                                <div class="ad-aksi">
                                    <button type="button"
                                            class="ad-btn {{ $item['status'] === 'SELESAI' ? 'garis' : 'utama' }} kecil"
                                            data-buka-upload-final>
                                        <i class="fa-solid fa-cloud-arrow-up"></i>
                                        <span>{{ $item['status'] === 'SELESAI' ? 'Upload Ulang Final' : 'Upload Hasil Final' }}</span>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="ad-kosong" id="kosongHasilFinal" hidden>
                <i class="fa-regular fa-folder-open"></i>
                <p>Tidak ada pesanan yang sesuai dengan pencarian atau filter status.</p>
            </div>
        </div>
    </section>

    {{-- ==================== MODAL: Upload FILE FINAL (No Pesanan) (S3-3-b) ==================== --}}
    <dialog class="ad-dlg" id="dlgUploadFinal" aria-labelledby="judulDlgUploadFinal">
        <form id="formUploadFinal" action="#" method="POST" enctype="multipart/form-data" novalidate>
            <div class="ad-dlg-kepala">
                <h2 id="judulDlgUploadFinal">Upload FILE FINAL (<span id="fnNo">-</span>)</h2>
                <button type="button" class="ad-tutup" data-tutup-dlg-final="dlgUploadFinal" aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="ad-dlg-isi">
                {{-- Metadata Pesanan sesuai Wireframe 12 --}}
                <div class="ad-rev-meta">
                    <div>
                        <span class="lbl">Layanan</span>
                        <strong id="fnLayanan">-</strong>
                    </div>
                    <div>
                        <span class="lbl">Klien</span>
                        <strong id="fnKlien">-</strong>
                    </div>
                    <div>
                        <span class="lbl">Nama</span>
                        <strong id="fnProyek">-</strong>
                    </div>
                    <div>
                        <span class="lbl">Deadline</span>
                        <strong id="fnDeadline">-</strong>
                    </div>
                    <div>
                        <span class="lbl">Persetujuan Klien</span>
                        <strong id="fnPersetujuan" style="color:#047857;">Disetujui Klien</strong>
                    </div>
                    <div>
                        <span class="lbl">Pembayaran</span>
                        <strong id="fnPembayaran" style="color:#047857;">Terverifikasi Lunas</strong>
                    </div>
                </div>

                {{-- Area Upload File Final Tanpa Kompresi --}}
                <div class="ad-field">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;margin-bottom:.4rem;flex-wrap:wrap;">
                        <label style="margin:0;">Upload File Final (Tanpa Kompresi — Maks. 2 GB)</label>
                        <button type="button" class="ad-btn garis kecil" id="btnSimulasiFileBesar"
                                title="Tambahkan sampel file besar dummy (.blend & .obj) untuk uji cepat">
                            <i class="fa-solid fa-cube"></i>
                            <span>+ Simulasi File Besar (.blend / .obj)</span>
                        </button>
                    </div>
                    <label class="ad-unggah" id="zonaUnggahFinal">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <span id="labelZonaFinal">Klik atau seret file final tanpa kompresi ke sini</span>
                        <small>Format didukung: .OBJ, .BLEND, .PSD, .AI, .ZIP, .RAR, .GLB, .PNG (Maks. 2 GB)</small>
                        <input type="file" id="inputFileFinal" name="file_final[]" multiple
                               accept=".obj,.blend,.psd,.ai,.zip,.rar,.glb,.png,.jpg,.jpeg" class="ad-sr">
                    </label>
                </div>

                {{-- Daftar File Final yang Dipilih Beserta Ukuran --}}
                <ul class="ad-final-list" id="daftarBerkasFinal" hidden></ul>

                {{-- Opsi Simulasi Koneksi Terputus (S3-3-b) --}}
                <label class="ad-final-sim-cek">
                    <input type="checkbox" id="cekSimulasiPutus">
                    <span>Simulasikan <strong>koneksi terputus di 60%</strong> saat mengunggah (untuk uji tombol Lanjutkan Unggahan)</span>
                </label>

                {{-- Kotak Status Koneksi Terputus + Tombol Resume --}}
                <div class="ad-final-terputus" id="kotakKoneksiTerputus" hidden>
                    <div class="teks">
                        <i class="fa-solid fa-wifi"></i>
                        <div>
                            <strong>Koneksi Terputus saat Unggah (60%)</strong>
                            <small>Unggahan terjeda otomatis. Klik tombol di kanan untuk melanjutkan tanpa mengulang dari awal.</small>
                        </div>
                    </div>
                    <button type="button" class="ad-btn utama kecil" id="btnLanjutkanUnggahan">
                        <i class="fa-solid fa-play"></i>
                        <span>Lanjutkan Unggahan</span>
                    </button>
                </div>

                {{-- Baris Preview --}}
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.7rem;font-size:.88rem;">
                    <span style="color:#6b7280;font-weight:500;">Preview</span>
                    <button type="button" class="ad-btn garis kecil" id="btnPreviewFinal" disabled>
                        <i class="fa-regular fa-eye"></i>
                        <span>Lihat Preview</span>
                    </button>
                </div>

                {{-- Indikator Progres Unggah (0% hingga 100%) --}}
                <div style="margin-bottom:1rem;">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.35rem;font-size:.84rem;">
                        <span style="color:#6b7280;font-weight:500;">Progres Unggah</span>
                        <strong id="teksProgresFinal">0 %</strong>
                    </div>
                    <progress class="ad-progres" id="barProgresFinal" value="0" max="100"></progress>
                </div>

                {{-- Catatan Penyerahan untuk Klien (Opsional) --}}
                <div class="ad-field" style="margin-bottom:0;">
                    <label for="catatanFinalKlien">Catatan Penyerahan untuk Klien (Opsional)</label>
                    <textarea id="catatanFinalKlien" name="catatan_final" rows="3"
                              placeholder="Tuliskan keterangan penyerahan file master atau panduan membuka file 3D/PSD..."></textarea>
                </div>
            </div>

            <div class="ad-dlg-kaki">
                <button type="button" class="ad-btn garis" data-tutup-dlg-final="dlgUploadFinal">Kembali</button>
                <button type="submit" class="ad-btn utama" id="btnKirimFinal">Kirim</button>
            </div>
        </form>
    </dialog>

</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/desainer-hasil-final.js') }}"></script>
@endpush
