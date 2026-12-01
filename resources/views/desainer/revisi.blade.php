@extends('layout.desainer')

@section('judul', 'Revisi Dari Klien')

@php
    // Data nyata dari MySQL melalui CdesainerRevisi@index (S3-4-a & S3-4-b)
    $daftarRevisi = $daftarRevisi ?? [];

    $revisiTerlambat = collect($daftarRevisi)->where('terlambat', true)->values();
    $revisiMenunggu = collect($daftarRevisi)->where('status', 'Menunggu Revisi')->values();

    $kelasStatusRevisi = fn ($st) => match ($st) {
        'Menunggu Revisi' => 'revisi',
        'Dikerjakan'      => 'dikerjakan',
        'Revisi Terkirim' => 'selesai',
        default           => 'menunggu',
    };
@endphp

@section('konten')
<div id="halamanRevisiDesainer"
     data-url-kirim="{{ url('/desainer/revisi/__ID__/kirim') }}"
     data-url-lampiran="{{ url('/desainer/revisi/__ID__/lampiran') }}"
     data-url-brief="{{ url('/desainer/tugas/__ID__') }}">

    {{-- Banner Notifikasi Pojok Kanan Atas sesuai Wireframe 8 (dapat ditutup dengan ikon x) --}}
    <div class="ad-notif-stack" id="wadahNotifRevisi" aria-live="polite">
        @if ($revisiMenunggu->count() > 0)
            <div class="ad-notif-float info" role="status" data-banner-notif="revisi-baru">
                <span class="ad-notif-ik"><i class="fa-solid fa-circle-info"></i></span>
                <div class="ad-notif-teks">
                    <strong>PERMINTAAN REVISI BARU</strong>
                    <p>{{ $revisiMenunggu->first()['klien'] }} mengajukan revisi pada {{ $revisiMenunggu->first()['no_pesanan'] }}</p>
                </div>
                <button type="button" class="ad-notif-x" data-tutup-notif aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif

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
                            data-id="{{ $rev['id'] }}"
                            data-no="{{ $rev['no_pesanan'] }}"
                            data-layanan="{{ $rev['layanan'] }}"
                            data-proyek="{{ $rev['nama_proyek'] }}"
                            data-klien="{{ $rev['klien'] }}"
                            data-deadline="{{ $rev['deadline'] }}"
                            data-terlambat="{{ $rev['terlambat'] ? '1' : '0' }}"
                            data-status="{{ $rev['status'] }}"
                            data-bisa-unggah="{{ !empty($rev['bisa_unggah']) ? '1' : '0' }}"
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
                                    @if (!empty($rev['bisa_unggah']))
                                        <button type="button" class="ad-btn gelap kecil" data-buka-unggah-revisi>
                                            Unggah Hasil Revisi
                                        </button>
                                    @else
                                        <button type="button" class="ad-btn garis kecil" disabled>
                                            Menunggu Klien
                                        </button>
                                    @endif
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
                    <a href="#" class="ad-ikon" id="btnUnduhLampiranKlien" title="Unduh Lampiran Klien" hidden>
                        <i class="fa-solid fa-download"></i>
                    </a>
                </div>
            </div>

            {{-- Referensi Lama --}}
            <div class="ad-field" style="margin-bottom:0;">
                <label>Referensi Lama</label>
                <div class="ad-aksi">
                    <a href="#" class="ad-btn garis kecil" id="btnLihatBriefAwal">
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

    {{-- ==================== MODAL 2: UNGGAH HASIL REVISI (No. Pesanan) (S3-4-b -> MySQL) ==================== --}}
    <dialog class="ad-dlg" id="dlgUnggahRevisi" aria-labelledby="judulDlgUnggahRevisi">
        <form id="formUnggahRevisi" action="#" method="POST" enctype="multipart/form-data" novalidate>
            @csrf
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
