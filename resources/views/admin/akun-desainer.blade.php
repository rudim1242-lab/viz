@extends('layout.admin')

@section('judul', 'Kelola Akun Desainer')

@php
    // Data Dummy Akun Desainer Aktif (S2-7-d)
    $daftarAkunDesainer = [
        [
            'id'            => 1,
            'nama'          => 'Raka Pratama',
            'whatsapp'      => '0812-3456-7803',
            'email'         => 'raka@viz3d.id',
            'tipe'          => 'Internal',
            'pesanan_aktif' => 2,
            'aktif'         => true,
        ],
        [
            'id'            => 2,
            'nama'          => 'Bagas Prakoso',
            'whatsapp'      => '0813-7788-9900',
            'email'         => 'bagas@viz3d.id',
            'tipe'          => 'Internal',
            'pesanan_aktif' => 0,
            'aktif'         => true,
        ],
        [
            'id'            => 3,
            'nama'          => 'Sinta Maharani',
            'whatsapp'      => '0852-1122-3344',
            'email'         => 'sinta.design@gmail.com',
            'tipe'          => 'Freelance',
            'pesanan_aktif' => 0,
            'aktif'         => true,
        ],
        [
            'id'            => 4,
            'nama'          => 'Dimas Arya',
            'whatsapp'      => '0819-4455-6677',
            'email'         => 'dimas.keyart@gmail.com',
            'tipe'          => 'Freelance',
            'pesanan_aktif' => 1,
            'aktif'         => true,
        ],
        [
            'id'            => 5,
            'nama'          => 'Citra Lestari',
            'whatsapp'      => '0821-6677-8899',
            'email'         => 'citra.3d@gmail.com',
            'tipe'          => 'Freelance',
            'pesanan_aktif' => 0,
            'aktif'         => true,
        ],
    ];
@endphp

@section('konten')
<div id="halamanAdminAkunDesainer">

    {{-- Header Halaman sesuai Wireframe 1 Bawah Kiri --}}
    <div class="ad-judul-halaman">
        <div>
            <h1>KELOLA Akun Desainer</h1>
            <p>Kelola status aktif akun desainer Internal maupun Freelance (akun dengan pesanan aktif tidak dapat dinonaktifkan).</p>
        </div>
    </div>

    <section class="ad-kartu" aria-label="Daftar Akun Desainer">
        <div class="ad-toolbar">
            <div class="ad-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="cariAkunDesainerAdmin" placeholder="Cari nama, email, atau tipe desainer (Internal/Freelance)..." autocomplete="off">
            </div>

            <span class="ad-hitung">Total data desainer: <strong id="totalAkunDesainerAdmin">{{ count($daftarAkunDesainer) }}</strong></span>
        </div>

        <div class="ad-tabel-wrap">
            <table class="ad-tabel" id="tabelAkunDesainerAdmin">
                <thead>
                    <tr>
                        <th>Desainer</th>
                        <th>Tipe Desainer</th>
                        <th>Pesanan Aktif</th>
                        <th class="aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyAkunDesainerAdmin">
                    @foreach ($daftarAkunDesainer as $d)
                        <tr data-id="{{ $d['id'] }}"
                            data-nama="{{ $d['nama'] }}"
                            data-tipe="{{ $d['tipe'] }}"
                            data-pesanan="{{ $d['pesanan_aktif'] }}"
                            data-aktif="{{ $d['aktif'] ? '1' : '0' }}">
                            <td class="nama" data-label="Desainer">
                                <strong>{{ $d['nama'] }}</strong>
                                <small>{{ $d['whatsapp'] }}</small>
                                <small>{{ $d['email'] }}</small>
                            </td>
                            <td data-label="Tipe Desainer">
                                <span class="ad-lencana {{ $d['tipe'] === 'Internal' ? 'grafis' : 'd3' }}">
                                    {{ $d['tipe'] }}
                                </span>
                            </td>
                            <td class="angka" data-label="Pesanan Aktif">
                                <strong>{{ $d['pesanan_aktif'] }}</strong> Pesanan
                            </td>
                            <td class="aksi" data-label="Aksi">
                                <button type="button" class="ad-btn garis kecil" data-toggle-akun-desainer>
                                    {{ $d['aktif'] ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="ad-kosong" id="kosongAkunDesainerAdmin" hidden>
            <i class="fa-solid fa-users-slash"></i>
            <strong>Data desainer tidak ditemukan</strong>
            <p>Ubah kata kunci pencarian Anda.</p>
        </div>
    </section>

</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/admin-panel.js') }}"></script>
@endpush
