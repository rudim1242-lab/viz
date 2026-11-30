@extends('layout.admin')

@section('judul', 'Kelola Akun Desainer')

@php
    // Data Akun Desainer dari Basis Data (S2-7-d)
    $daftarAkunDesainer = collect($daftarAkunDb ?? [])->map(function ($row) {
        return [
            'id'            => $row->id,
            'nama'          => $row->nama ?? '-',
            'whatsapp'      => $row->no_whatsapp ?? '-',
            'email'         => $row->email ?? '-',
            'tipe'          => $row->tipe_desainer ?? 'Freelance',
            'pesanan_aktif' => (int) ($row->pesanan_aktif ?? 0),
            'aktif'         => strtolower((string) ($row->status_akun ?? 'Aktif')) === 'aktif',
        ];
    })->all();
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
