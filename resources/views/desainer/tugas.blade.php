@extends('layout.desainer')

@section('judul', 'Tugas Saya')

@php
    // ===== Data Dummy Daftar Tugas Desainer (S3-1-a & S3-6-b) =====
    $daftarTugasDesainer = [
        [
            'no_pesanan'  => 'VIZ-20261121-084',
            'layanan'     => 'Paket Premium — 3D Karakter Maskot',
            'nama_proyek' => 'Karakter Maskot 3D Robot Edukasi',
            'klien'       => 'Hendra Kusuma',
            'deadline'    => '28 Nov 2026',
            'terlambat'   => true,
            'status'      => 'Dikerjakan',
        ],
        [
            'no_pesanan'  => 'VIZ-20261120-079',
            'layanan'     => 'Paket Basic — Poster Acara',
            'nama_proyek' => 'Poster Seminar Teknologi AI Kampus',
            'klien'       => 'Kania Event',
            'deadline'    => '27 Nov 2026',
            'terlambat'   => true,
            'status'      => 'Revisi',
        ],
        [
            'no_pesanan'  => 'VIZ-20261130-104',
            'layanan'     => 'Paket Standard — Poster & Banner',
            'nama_proyek' => 'Poster Festival Musik Senja 2026',
            'klien'       => 'Andi Wijaya',
            'deadline'    => '04 Des 2026',
            'terlambat'   => false,
            'status'      => 'Dikerjakan',
        ],
        [
            'no_pesanan'  => 'VIZ-20261127-098',
            'layanan'     => 'Paket Standard — 3D Produk (.GLB)',
            'nama_proyek' => 'Model 3D Kemasan Botol Serum',
            'klien'       => 'Mira Lestari',
            'deadline'    => '02 Des 2026',
            'terlambat'   => false,
            'status'      => 'Dikerjakan',
        ],
        [
            'no_pesanan'  => 'VIZ-20261125-091',
            'layanan'     => 'Paket Standard — Banner Promosi',
            'nama_proyek' => 'Banner Promo Akhir Tahun E-Commerce',
            'klien'       => 'Budi Santoso',
            'deadline'    => '01 Des 2026',
            'terlambat'   => false,
            'status'      => 'Revisi',
        ],
    ];

    $tugasTerlambat = collect($daftarTugasDesainer)->where('terlambat', true)->values();
    $kelasStatus = fn ($st) => match ($st) {
        'Dikerjakan' => 'dikerjakan',
        'Revisi'     => 'revisi',
        'Selesai'    => 'selesai',
        default      => 'menunggu',
    };
@endphp

@section('konten')
<div id="halamanTugasDesainer"
     data-terlambat-pertama="{{ $tugasTerlambat->first()['no_pesanan'] ?? '' }}"
     data-tugas-baru="{{ $daftarTugasDesainer[2]['no_pesanan'] ?? '' }}">

    {{-- Header Halaman sesuai Wireframe 6 Atas --}}
    <div class="ad-judul-halaman">
        <div>
            <h1>TUGAS SAYA</h1>
            <p>Pantau daftar pesanan yang ditugaskan kepada Anda, tenggat pengerjaan, dan unggah hasil awal.</p>
        </div>
        <div class="ad-kontrol">
            <button type="button" class="ad-btn garis kecil" id="btnSimulasiTugasBaru" title="Simulasi Toast Tugas Baru">
                <i class="fa-regular fa-bell"></i>
                <span>Cek Tugas Baru</span>
            </button>
        </div>
    </div>

    {{-- Banner PERINGATAN DEADLINE OTOMATIS sesuai Wireframe 6 (S3-6-b) --}}
    @if ($tugasTerlambat->count() > 0)
        <div class="ad-info peringatan" role="alert" style="background:#fffbeb;border-left-color:#d97706;border:1px solid #fde68a;border-left-width:4px;">
            <i class="fa-regular fa-bell" style="color:#d97706;"></i>
            <div>
                <strong style="color:#92400e;">PERINGATAN DEADLINE OTOMATIS</strong>
                <div style="font-size:.86rem;color:#78350f;">
                    Terdapat <strong>{{ $tugasTerlambat->count() }} tugas</strong> melewati batas waktu
                    ({{ $tugasTerlambat->pluck('no_pesanan')->implode(', ') }}). Segera perbarui progres atau unggah hasil.
                </div>
            </div>
            <button type="button" class="ad-btn garis kecil" id="btnSaringTerlambatCepat">Lihat Terlambat</button>
        </div>
    @endif

    {{-- 4 Kartu Ringkasan Status sesuai Wireframe 6 --}}
    <div class="ad-stat-grid" id="kartuFilterTugas" role="group" aria-label="Filter Status Tugas">
        <button type="button" class="ad-stat" data-filter-tugas="Semua" aria-pressed="true">
            <span class="ik"><i class="fa-solid fa-list-check"></i></span>
            <span>
                <strong data-count-tugas="Semua">{{ count($daftarTugasDesainer) }}</strong>
                <span class="lbl">Semua</span>
            </span>
        </button>

        <button type="button" class="ad-stat" data-filter-tugas="Dikerjakan" aria-pressed="false">
            <span class="ik cy"><i class="fa-solid fa-spinner"></i></span>
            <span>
                <strong data-count-tugas="Dikerjakan">0</strong>
                <span class="lbl">Dikerjakan</span>
            </span>
        </button>

        <button type="button" class="ad-stat" data-filter-tugas="Revisi" aria-pressed="false">
            <span class="ik or"><i class="fa-solid fa-rotate"></i></span>
            <span>
                <strong data-count-tugas="Revisi">0</strong>
                <span class="lbl">Revisi</span>
            </span>
        </button>

        <button type="button" class="ad-stat" data-filter-tugas="Terlambat" aria-pressed="false">
            <span class="ik hi"><i class="fa-solid fa-clock"></i></span>
            <span>
                <strong data-count-tugas="Terlambat">0</strong>
                <span class="lbl">Terlambat</span>
            </span>
        </button>
    </div>

    {{-- Kartu Tabel Daftar Tugas --}}
    <section class="ad-kartu" aria-label="Daftar Tugas Pesanan Desainer">
        <div class="ad-toolbar">
            <div class="ad-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="cariTugasDesainer" placeholder="Cari No. Pesanan, Layanan, Nama Proyek, atau Klien..." autocomplete="off">
            </div>

            <select class="ad-saring" id="filterStatusTugas" aria-label="Filter Status Tugas">
                <option value="">Status (Semua)</option>
                <option value="Dikerjakan">Dikerjakan</option>
                <option value="Revisi">Revisi</option>
                <option value="Terlambat">Terlambat</option>
            </select>

            <span class="ad-hitung">Total Tugas: <strong id="totalTugasDesainer">{{ count($daftarTugasDesainer) }}</strong></span>
        </div>

        <div class="ad-tabel-wrap">
            <table class="ad-tabel" id="tabelTugasDesainer">
                <thead>
                    <tr>
                        <th>No. Pesanan</th>
                        <th>Layanan &amp; Nama Proyek</th>
                        <th>Klien</th>
                        <th>Deadline</th>
                        <th class="aksi">Status</th>
                    </tr>
                </thead>
                <tbody id="tbodyTugasDesainer">
                    @foreach ($daftarTugasDesainer as $t)
                        <tr class="{{ $t['terlambat'] ? 'lewat' : '' }}"
                            data-no="{{ $t['no_pesanan'] }}"
                            data-status="{{ $t['status'] }}"
                            data-terlambat="{{ $t['terlambat'] ? '1' : '0' }}"
                            data-cari="{{ strtolower($t['no_pesanan'] . ' ' . $t['layanan'] . ' ' . $t['nama_proyek'] . ' ' . $t['klien']) }}">
                            <td class="mono" data-label="No. Pesanan">
                                <strong>{{ $t['no_pesanan'] }}</strong>
                            </td>
                            <td class="nama" data-label="Layanan &amp; Nama Proyek">
                                <strong>{{ $t['layanan'] }}</strong>
                                <small>{{ $t['nama_proyek'] }}</small>
                            </td>
                            <td data-label="Klien">
                                {{ $t['klien'] }}
                            </td>
                            <td class="angka" data-label="Deadline">
                                <div>{{ $t['deadline'] }}</div>
                                @if ($t['terlambat'])
                                    <span class="ad-badge-telat"><i class="fa-solid fa-triangle-exclamation"></i> Terlambat</span>
                                @endif
                            </td>
                            <td class="aksi" data-label="Status">
                                <span class="ad-st {{ $kelasStatus($t['status']) }}" style="margin-right:.45rem;">{{ $t['status'] }}</span>
                                <a href="{{ route('desainer.tugas.detail', ['no' => $t['no_pesanan']]) }}"
                                   class="ad-btn garis kecil">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="ad-kosong" id="kosongTugasDesainer" hidden>
            <i class="fa-solid fa-clipboard-check"></i>
            <strong>Tidak ada tugas yang cocok</strong>
            <p>Ubah filter status atau kata kunci pencarian tugas Anda.</p>
        </div>
    </section>

</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/desainer-tugas.js') }}"></script>
@endpush
