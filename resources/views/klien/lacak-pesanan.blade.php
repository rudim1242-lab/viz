@extends('layout.publik')

@section('konten')
@php
    $judul = $judul ?? 'Lacak Progres Pesanan — Viz3D';
    $daftarPesananLacak = $daftarPesananLacak ?? [];
    $pesananAwal = $pesananAwal ?? ($daftarPesananLacak[0] ?? null);
    $tahapanStepper = ['Menunggu', 'Dikerjakan', 'REVISI', 'Selesai'];

    $kelasBadge = function (?string $status): string {
        $s = strtolower(trim((string) $status));
        if ($s === 'selesai') return 'selesai';
        if ($s === 'revisi') return 'revisi';
        if ($s === 'dikerjakan' || str_contains($s, 'tinjau')) return 'dikerjakan';
        return 'menunggu';
    };
@endphp

<section class="lp-wrap" id="halamanLacakPesanan"
         data-url-cari="{{ route('klien.pesanan.lacak.cari') }}"
         data-url-detail="{{ url('/pesanan/lacak/__ID__/detail') }}"
         data-url-tinjau="{{ url('/pesanan/tinjau-hasil/__ID__') }}"
         data-url-final="{{ url('/pesanan/hasil-final/__ID__') }}"
         data-url-komplain="{{ route('klien.komplain') }}"
         data-url-buat="{{ route('klien.pesanan.buat') }}">
    <div class="container">

        {{-- Banner Notifikasi PERUBAHAN STATUS PESANAN (hanya tampil jika ada pesanan) --}}
        @if ($pesananAwal)
            <div class="lp-notif-banner" id="bannerPerubahanStatus" role="status" aria-live="polite">
                <span class="lp-notif-ik"><i class="fa-solid fa-check"></i></span>
                <div class="lp-notif-isi">
                    <strong>PERUBAHAN STATUS PESANAN</strong>
                    <p id="teksNotifStatus">
                        Status terbaru pesanan <strong>{{ $pesananAwal['no_pesanan'] }}</strong>: <strong>{{ $pesananAwal['status'] }}</strong>
                    </p>
                </div>
                <button type="button" class="lp-notif-tutup" id="btnTutupNotifStatus" aria-label="Tutup notifikasi">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        @endif

        {{-- Navigasi Atas & Judul Halaman sesuai Wireframe 9 --}}
        <div class="lp-head">
            <a href="{{ route('publik.beranda') }}" class="lp-kembali">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Kembali Ke Halaman Utama</span>
            </a>
            <h1 class="lp-judul">LACAK PROGRES PESANAN</h1>
            <p class="lp-sub">Pantau tahapan pengerjaan pesanan Anda secara real-time beserta riwayat pembaruan statusnya.</p>
        </div>

        @if (!$pesananAwal)
            {{-- Kondisi Klien Belum Memiliki Pesanan di MySQL --}}
            <div class="lp-panel text-center py-5">
                <i class="fa-regular fa-folder-open mb-3" style="font-size:2.5rem;color:#9ca3af;"></i>
                <h2 style="font-size:1.2rem;font-weight:700;">Belum Ada Pesanan untuk Dilacak</h2>
                <p class="text-secondary small mb-3">
                    Anda belum memiliki pesanan terdaftar di akun ini. Buat pesanan baru untuk mulai melacak progres pengerjaan secara real-time.
                </p>
                <a href="{{ route('klien.pesanan.buat') }}" class="lp-btn-utama" style="display:inline-flex;">
                    <i class="fa-solid fa-cart-plus"></i>
                    <span>Buat Pesanan Sekarang</span>
                </a>
            </div>
        @else
            {{-- Tata Letak 2 Kolom sesuai Wireframe 9 --}}
            <div class="lp-grid">

                {{-- ==================== KOLOM KIRI: CARI & HASIL PELACAKAN ==================== --}}
                <div class="lp-kolom-kiri">
                    <div class="lp-panel">
                        {{-- Form Cari Nomor Pesanan -> POST /pesanan/lacak/cari --}}
                        <form id="formCariPesanan" class="lp-cari-blok" novalidate>
                            <label for="inputCariNoPesanan" class="lp-label">Cari Nomor Pesanan :</label>
                            <div class="lp-cari-bar">
                                <div class="lp-cari-input">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                    <input type="text" id="inputCariNoPesanan"
                                           placeholder="Ketik No. Pesanan Anda (contoh: {{ $pesananAwal['no_pesanan'] }})"
                                           autocomplete="off">
                                </div>
                                <button type="submit" class="lp-btn-cari" id="btnCariPesanan">Cari</button>
                            </div>

                            @if (count($daftarPesananLacak) > 1)
                                <div class="lp-contoh-wrap">
                                    <span class="lp-contoh-lbl">Pesanan Terbaru Anda:</span>
                                    <div class="lp-contoh-chips">
                                        @foreach (array_slice($daftarPesananLacak, 0, 5) as $item)
                                            <button type="button" class="lp-chip {{ $item['no_pesanan'] === $pesananAwal['no_pesanan'] ? 'aktif' : '' }}"
                                                    data-pilih-no="{{ $item['no_pesanan'] }}"
                                                    data-pilih-id="{{ $item['id'] }}">
                                                <span>{{ $item['no_pesanan'] }}</span>
                                                <small>{{ $item['status'] }}</small>
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </form>

                        {{-- Kartu HASIL PELACAKAN : No. Pesanan --}}
                        <div class="kartu-status lp-hasil-kartu" id="kartuHasilPelacakan">
                            <div class="lp-hasil-kepala">
                                <h2>HASIL PELACAKAN : <span id="lacakNoPesanan">{{ $pesananAwal['no_pesanan'] }}</span></h2>
                                <span class="lp-pill-status {{ $kelasBadge($pesananAwal['status']) }}" id="lacakBadgeStatus">{{ $pesananAwal['status'] }}</span>
                            </div>

                            {{-- Info Ringkas Pesanan --}}
                            <div class="info-pesanan lp-info-grid">
                                <div class="lp-info-item">
                                    <span class="lbl">Layanan</span>
                                    <div class="val" id="lacakLayanan">{{ $pesananAwal['layanan'] }}</div>
                                </div>
                                <div class="lp-info-item">
                                    <span class="lbl">Desainer</span>
                                    <div class="val pekerja lp-pekerja">
                                        <span class="av" id="lacakDesainerIn">{{ $pesananAwal['desainer_in'] }}</span>
                                        <span id="lacakDesainer">{{ $pesananAwal['desainer'] }}</span>
                                    </div>
                                </div>
                                <div class="lp-info-item">
                                    <span class="lbl">Nama Proyek</span>
                                    <div class="val" id="lacakNamaProyek">{{ $pesananAwal['nama_proyek'] }}</div>
                                </div>
                                <div class="lp-info-item">
                                    <span class="lbl">Deadline</span>
                                    <div class="val" id="lacakDeadline">{{ $pesananAwal['deadline'] }}</div>
                                </div>
                                <div class="lp-info-item lp-span-2">
                                    <span class="lbl">Bayar</span>
                                    <div class="val" id="lacakBayar">{{ $pesananAwal['bayar'] }}</div>
                                </div>
                            </div>

                            {{-- Stepper Progres Pengerjaan Real-Time --}}
                            <div class="lp-sub-blok">
                                <h3>Status Terkini</h3>
                                <ol class="stepper lp-stepper" id="stepperProgres" aria-label="Tahapan Pengerjaan Pesanan">
                                    @foreach ($tahapanStepper as $idx => $labelTahap)
                                        @php
                                            $kelasTahap = $idx < $pesananAwal['tahap_idx']
                                                ? 'selesai'
                                                : ($idx === $pesananAwal['tahap_idx'] ? 'aktif' : '');
                                        @endphp
                                        <li class="lp-step {{ $kelasTahap }}" data-step-idx="{{ $idx }}">
                                            <span class="lp-step-dot">
                                                @if ($idx < $pesananAwal['tahap_idx'] || ($idx === 3 && $pesananAwal['tahap_idx'] === 3))
                                                    <i class="fa-solid fa-check"></i>
                                                @else
                                                    {{ $idx + 1 }}
                                                @endif
                                            </span>
                                            <span class="lp-step-lbl">{{ $labelTahap }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            </div>

                            {{-- Riwayat Perubahan Status Kronologis dari MySQL --}}
                            <div class="lp-sub-blok">
                                <h3>Riwayat Perubahan Status</h3>
                                <div class="lp-riwayat-box">
                                    <div class="lp-riwayat-head">
                                        <span>Waktu (Time Stamp)</span>
                                        <span>Keterangan Status</span>
                                    </div>
                                    <ul class="lp-riwayat-list" id="daftarRiwayatStatus">
                                        @forelse ($pesananAwal['riwayat'] as $rw)
                                            <li>
                                                <time>{{ $rw['waktu'] }}</time>
                                                <span>{{ $rw['ket'] }}</span>
                                            </li>
                                        @empty
                                            <li>
                                                <time>-</time>
                                                <span>Belum ada catatan perubahan status.</span>
                                            </li>
                                        @endforelse
                                    </ul>
                                </div>
                            </div>

                            {{-- Tombol Aksi Lanjutan (dinamis mengikuti status pesanan) --}}
                            <div class="lp-aksi-lanjutan" id="wadahAksiLanjutan"></div>
                        </div>
                    </div>
                </div>

                {{-- ==================== KOLOM KANAN: RIWAYAT PESANAN ==================== --}}
                <aside class="lp-kolom-kanan" aria-label="Riwayat Pesanan">
                    <div class="lp-panel">
                        <div class="lp-riwayat-kepala">
                            <h2>Riwayat Pesanan</h2>
                            <div class="lp-urut-wrap">
                                <label for="selectUrutRiwayat" class="visually-hidden">Urutkan Riwayat</label>
                                <select id="selectUrutRiwayat" class="lp-urut-select">
                                    <option value="terbaru">Urutkan: Terbaru</option>
                                    <option value="terlama">Urutkan: Terlama</option>
                                </select>
                            </div>
                        </div>

                        <div class="lp-daftar-riwayat" id="daftarRiwayatPesanan">
                            @foreach ($daftarPesananLacak as $item)
                                <article class="lp-item-riwayat {{ $item['no_pesanan'] === $pesananAwal['no_pesanan'] ? 'terpilih' : '' }}"
                                         data-item-no="{{ $item['no_pesanan'] }}"
                                         data-item-id="{{ $item['id'] }}"
                                         data-urutan="{{ $item['urutan_ts'] }}">
                                    <div class="lp-item-info">
                                        <div class="lp-item-atas">
                                            <strong>{{ $item['no_pesanan'] }}</strong>
                                            <span class="lp-pill-status {{ $kelasBadge($item['status']) }}">{{ $item['status'] }}</span>
                                        </div>
                                        <div class="lp-item-proyek">{{ $item['nama_proyek'] }}</div>
                                        <small>{{ $item['timestamp'] }}</small>
                                    </div>
                                    <button type="button" class="lp-btn-lihat"
                                            data-lihat-no="{{ $item['no_pesanan'] }}"
                                            data-lihat-id="{{ $item['id'] }}">
                                        <span>Lihat</span>
                                        <i class="fa-solid fa-chevron-right"></i>
                                    </button>
                                </article>
                            @endforeach
                        </div>
                    </div>
                </aside>

            </div>
        @endif
    </div>

    {{-- Data Pesanan Asli dari MySQL untuk Inisialisasi Awal --}}
    <script type="application/json" id="dataPesananLacak">@json($daftarPesananLacak)</script>
    <script type="application/json" id="dataPesananAwal">@json($pesananAwal)</script>
</section>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/klien-lacak-pesanan.js') }}"></script>
    @if (session('midtrans_pending.no_pesanan'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof Swal === 'undefined') return;
                var noPesanan = @json(session('midtrans_pending.no_pesanan'));
                var urlCek = @json(route('pesanan.pembayaran.selesai')) + '?order_id=' + encodeURIComponent(noPesanan);
                Swal.fire({
                    icon: 'warning',
                    title: 'Menunggu Pembayaran (' + noPesanan + ')',
                    text: 'Pembayaran untuk pesanan ini masih berstatus PENDING di Midtrans. Selesaikan pembayaran lalu klik "Cek Status Pembayaran".',
                    showCancelButton: true,
                    confirmButtonText: 'Cek Status Pembayaran',
                    cancelButtonText: 'Tutup',
                    confirmButtonColor: '#00B7CD'
                }).then(function (res) {
                    if (res.isConfirmed) {
                        window.location.href = urlCek;
                    }
                });
            });
        </script>
    @endif
@endpush
