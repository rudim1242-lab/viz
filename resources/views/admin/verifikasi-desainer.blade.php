@extends('layout.admin')

@section('judul', 'Verifikasi Pendaftaran Desainer Freelance')

@php
    // Data Calon Desainer Freelance dari Basis Data (S2-7-b)
    $daftarPendaftarDesainer = collect($daftarPendaftarDb ?? [])->map(function ($row) {
        $spes = is_array($row->spesialisasi)
            ? $row->spesialisasi
            : array_values(array_filter(array_map('trim', explode(',', (string) ($row->spesialisasi ?? '')))));
        $sampelRaw = is_array($row->sampel_portofolio)
            ? $row->sampel_portofolio
            : (json_decode((string) ($row->sampel_portofolio ?? '[]'), true) ?: []);
        $sampel = collect($sampelRaw)->map(function ($s, $i) {
            if (is_array($s)) {
                $path = $s['path'] ?? '';
                $url = !empty($s['url']) ? $s['url'] : ($path ? asset($path) : '');
                return ['judul' => $s['judul'] ?? ($path ? basename($path) : ('Sampel #' . ($i + 1))), 'url' => $url];
            }
            return ['judul' => basename((string) $s), 'url' => asset((string) $s)];
        })->all();

        return [
            'id'           => $row->id,
            'nama'         => $row->nama ?? '-',
            'whatsapp'     => $row->no_whatsapp ?? '-',
            'email'        => $row->email ?? '-',
            'spesialisasi' => $spes,
            'status'       => $row->status_verifikasi ?? 'Menunggu Verif.',
            'komisi'       => (int) ($row->komisi_persen ?? 70),
            'sampel'       => $sampel,
        ];
    })->all();
@endphp

@section('konten')
<div id="halamanAdminVerifikasi">

    {{-- Header Halaman sesuai Wireframe 1 Tengah Kanan --}}
    <div class="ad-judul-halaman">
        <div>
            <h1>KELOLA VERIFIKASI PENDAFTARAN DESAINER FREELANCE</h1>
            <p>Tinjau biodata, spesialisasi, dan sampel portofolio calon desainer freelance beserta penetapan bagi hasil komisi.</p>
        </div>
    </div>

    <section class="ad-kartu" aria-label="Daftar Pendaftar Desainer Freelance">
        <div class="ad-toolbar">
            <div class="ad-cari">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="search" id="cariVerifikasiAdmin" placeholder="Cari nama, email, atau spesialisasi pendaftar..." autocomplete="off">
            </div>

            <span class="ad-hitung">Total data desainer: <strong id="totalVerifikasiAdmin">{{ count($daftarPendaftarDesainer) }}</strong></span>
        </div>

        <div class="ad-tabel-wrap">
            <table class="ad-tabel" id="tabelVerifikasiAdmin">
                <thead>
                    <tr>
                        <th>Desainer</th>
                        <th>Spesialisasi</th>
                        <th class="aksi">Status</th>
                    </tr>
                </thead>
                <tbody id="tbodyVerifikasiAdmin">
                    @foreach ($daftarPendaftarDesainer as $d)
                        <tr data-id="{{ $d['id'] }}"
                            data-nama="{{ $d['nama'] }}"
                            data-whatsapp="{{ $d['whatsapp'] }}"
                            data-email="{{ $d['email'] }}"
                            data-spesialisasi='@json($d['spesialisasi'])'
                            data-komisi="{{ $d['komisi'] }}"
                            data-sampel='@json($d['sampel'])'
                            data-url-setujui="{{ route('admin.verifikasi-desainer.setujui', $d['id']) }}"
                            data-url-tolak="{{ route('admin.verifikasi-desainer.tolak', $d['id']) }}">
                            <td class="nama" data-label="Desainer">
                                <strong>{{ $d['nama'] }}</strong>
                                <small>{{ $d['whatsapp'] }}</small>
                                <small>{{ $d['email'] }}</small>
                            </td>
                            <td data-label="Spesialisasi">
                                @foreach ($d['spesialisasi'] as $sp)
                                    <span class="ad-lencana {{ $sp === '3D Modelling' ? 'd3' : 'grafis' }}" style="margin-right:.25rem;">
                                        <i class="fa-solid {{ $sp === '3D Modelling' ? 'fa-cube' : 'fa-palette' }}"></i>
                                        {{ $sp }}
                                    </span>
                                @endforeach
                            </td>
                            <td class="aksi" data-label="Status">
                                <div style="display:inline-flex;flex-direction:column;align-items:flex-end;gap:.35rem;">
                                    <span class="ad-st menunggu" data-badge-verif>{{ $d['status'] }}</span>
                                    <button type="button" class="ad-btn garis kecil" data-tinjau-desainer>Tinjau</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="ad-kosong" id="kosongVerifikasiAdmin" @if(count($daftarPendaftarDesainer) > 0) hidden @endif>
            <i class="fa-solid fa-user-check"></i>
            <strong>Tidak ada pengajuan verifikasi desainer</strong>
            <p>Seluruh pendaftaran desainer freelance telah ditinjau.</p>
        </div>
    </section>

    {{-- Form Tersembunyi untuk Tolak Pengajuan Desainer (PUT) --}}
    <form id="formTolakDesainerAdmin" action="" method="POST" style="display:none;">
        @csrf
        @method('PUT')
        <input type="hidden" name="alasan" id="inputAlasanTolakDesainer" value="">
    </form>

    {{-- ===== Modal TINJAU DESAINER sesuai Wireframe 1 Tengah Kanan ===== --}}
    <dialog class="ad-dlg" id="modalTinjauDesainer" aria-labelledby="judulTinjauDesainer">
        <form id="formTinjauDesainer" action="" method="POST" novalidate>
            @csrf
            @method('PUT')
            <div class="ad-dlg-kepala">
                <h2 id="judulTinjauDesainer">TINJAU DESAINER</h2>
                <button type="button" class="ad-ikon" data-tutup-dlg aria-label="Tutup">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="ad-dlg-isi">
                {{-- Nama & No Telpon / No Wa --}}
                <div class="ad-dua">
                    <div class="ad-field">
                        <label for="tinjauNama">Nama</label>
                        <input type="text" id="tinjauNama" readonly>
                    </div>
                    <div class="ad-field">
                        <label for="tinjauWa">No Telpon / No Wa</label>
                        <input type="text" id="tinjauWa" readonly>
                    </div>
                </div>

                {{-- Email --}}
                <div class="ad-field">
                    <label for="tinjauEmail">Email</label>
                    <input type="text" id="tinjauEmail" readonly>
                </div>

                {{-- Spesialisasi (2 kotak sesuai Wireframe 1) --}}
                <div class="ad-field">
                    <span class="ad-lbl">Spesialisasi</span>
                    <div class="ad-pilihan-dua" id="tinjauSpesialisasi">
                        <div class="ad-kotak" data-kotak-spes="Desain Grafis">
                            <i class="fa-solid fa-palette"></i>
                            <span>Desain Grafis</span>
                        </div>
                        <div class="ad-kotak" data-kotak-spes="3D Modelling">
                            <i class="fa-solid fa-cube"></i>
                            <span>3D Modelling</span>
                        </div>
                    </div>
                </div>

                {{-- Sampel CV / Portofolio (3 Kotak Pratinjau + Ikon Unduh sesuai Wireframe 1) --}}
                <div class="ad-field">
                    <span class="ad-lbl">Sampel CV / Portofolio</span>
                    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.65rem;" id="wadahSampelTinjau"></div>
                </div>

                {{-- Persentase Bagi Hasil / Komisi Desainer (%) --}}
                <div class="ad-field" style="margin-bottom:0;">
                    <label for="tinjauKomisi">Persentase Bagi Hasil / Komisi Desainer (%) :</label>
                    <div class="ad-awalan">
                        <input type="number" id="tinjauKomisi" name="komisi" min="10" max="95" value="75" class="pr" required>
                        <span class="kanan">% Komisi</span>
                    </div>
                </div>
            </div>

            <div class="ad-dlg-kaki" style="justify-content:flex-start;">
                <button type="button" class="ad-btn garis" data-tutup-dlg>Batal</button>
                <button type="button" class="ad-btn bahaya" id="btnTolakDesainer">Tolak</button>
                <button type="submit" class="ad-btn utama" id="btnSetujuiDesainer">Setujui Akun</button>
            </div>
        </form>
    </dialog>

</div>
@endsection

@push('skrip')
    <script src="{{ asset('assets/js/admin-panel.js') }}"></script>
@endpush
