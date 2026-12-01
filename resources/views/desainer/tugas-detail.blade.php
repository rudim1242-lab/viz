@extends('layout.desainer')

@section('judul', 'Detail Tugas Pesanan')

@php
    // Data nyata dari MySQL melalui CdesainerPesanan@detail (S3-1-b, S3-2-a, S3-3-a)
    $tugas = $tugas ?? [
        'id'                  => 0,
        'no_pesanan'          => '-',
        'klien'               => '-',
        'layanan'             => '-',
        'nama_proyek'         => '-',
        'deadline'            => '-',
        'status'              => 'Dikerjakan',
        'deskripsi'           => '-',
        'file_referensi'      => '',
        'nama_file_referensi' => '',
        'link_ref'            => '',
        'file_hasil_awal'     => '',
        'catatan_hasil_awal'  => '',
        'catatan_revisi'      => '',
        'riwayat'             => [],
    ];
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
                @if (!empty($tugas['file_referensi']))
                    <ul class="ad-berkas-list">
                        <li style="border:1px solid #e5e7eb;background:#fafafa;">
                            <i class="fa-regular fa-file-lines"></i>
                            <span>{{ $tugas['nama_file_referensi'] }}</span>
                            <a href="{{ route('desainer.tugas.referensi', $tugas['id']) }}" class="ad-ikon" title="Unduh {{ $tugas['nama_file_referensi'] }}">
                                <i class="fa-solid fa-download"></i>
                            </a>
                        </li>
                    </ul>
                @else
                    <div class="ad-detail-val" style="color:#6b7280;">Tidak ada file referensi diunggah klien.</div>
                @endif
            </div>

            <div class="ad-field">
                <label>Link Referensi</label>
                <div class="ad-detail-val" style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;">
                    @if (!empty($tugas['link_ref']))
                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $tugas['link_ref'] }}</span>
                        <a href="{{ $tugas['link_ref'] }}" target="_blank" rel="noopener" class="ad-ikon" title="Buka Link Referensi">
                            <i class="fa-solid fa-link"></i>
                        </a>
                    @else
                        <span style="color:#6b7280;">Tidak ada link referensi</span>
                    @endif
                </div>
            </div>

            @if (!empty($tugas['catatan_revisi']))
                <div class="ad-field">
                    <label>Catatan Revisi Klien</label>
                    <div class="ad-detail-val" style="background:#fffbeb;border-color:#fde68a;color:#78350f;">{{ $tugas['catatan_revisi'] }}</div>
                </div>
            @endif

            <div style="margin-top:1.15rem;">
                <a href="{{ route('desainer.tugas') }}" class="ad-btn garis">Kembali</a>
            </div>
        </section>

        {{-- ==================== PANEL KANAN: UPDATE STATUS & UNGGAH HASIL AWAL ==================== --}}
        <div style="display:flex;flex-direction:column;gap:1rem;">

            {{-- Panel Kanan Atas: UPDATE STATUS (S3-2-a) --}}
            <section class="ad-kartu ad-kartu-isi" aria-labelledby="judulUpdateStatus">
                <h2 class="ad-kartu-judul" id="judulUpdateStatus">UPDATE STATUS</h2>

                <form id="formUpdateStatusTugas" action="{{ route('desainer.tugas.status', $tugas['id']) }}" method="POST" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="ad-field">
                        <label for="statusSaatIniTugas">Status Saat Ini</label>
                        <input type="text" id="statusSaatIniTugas" value="{{ $tugas['status'] }}" readonly>
                    </div>

                    <div class="ad-field">
                        <label for="pilihStatusBaruTugas">Pilih Status Baru</label>
                        <select id="pilihStatusBaruTugas" name="status_baru">
                            <option value="Dikerjakan" @selected($tugas['status'] === 'Dikerjakan')>Dikerjakan</option>
                            <option value="Menunggu Tinjauan Klien" @selected($tugas['status'] === 'Menunggu Tinjauan Klien')>Menunggu Tinjauan Klien</option>
                            <option value="Revisi" @selected($tugas['status'] === 'Revisi')>Revisi</option>
                            <option value="Selesai" @selected($tugas['status'] === 'Selesai')>Selesai</option>
                        </select>
                    </div>

                    <div class="ad-field">
                        <label>Riwayat</label>
                        <div class="ad-riwayat-box">
                            <ul class="ad-tl" id="riwayatStatusTugas">
                                @forelse ($tugas['riwayat'] as $idx => $rw)
                                    <li class="{{ $idx === 0 ? 'sekarang' : '' }}">
                                        <strong>{{ $rw['status'] }}</strong>
                                        <small>{{ $rw['waktu'] }} — {{ $rw['ket'] }}</small>
                                    </li>
                                @empty
                                    <li>
                                        <strong>Belum ada riwayat</strong>
                                        <small>Riwayat perubahan status akan tampil di sini.</small>
                                    </li>
                                @endforelse
                            </ul>
                        </div>
                    </div>

                    <button type="submit" class="ad-btn utama">Simpan Status</button>
                </form>
            </section>

            {{-- Panel Kanan Bawah: UNGGAH HASIL AWAL (S3-3-a) --}}
            <section class="ad-kartu ad-kartu-isi" aria-labelledby="judulUnggahHasilAwal">
                <h2 class="ad-kartu-judul" id="judulUnggahHasilAwal">UNGGAH HASIL AWAL</h2>

                @if (!empty($tugas['file_hasil_awal']))
                    <div class="ad-detail-val" style="margin-bottom:.75rem;display:flex;align-items:center;justify-content:space-between;gap:.5rem;background:#f0fdf4;border-color:#bbf7d0;">
                        <span style="font-size:.84rem;color:#166534;">
                            <i class="fa-solid fa-circle-check"></i>
                            Terunggah: <strong>{{ basename($tugas['file_hasil_awal']) }}</strong>
                        </span>
                        <a href="{{ asset($tugas['file_hasil_awal']) }}" target="_blank" rel="noopener" class="ad-btn garis kecil">Lihat</a>
                    </div>
                @endif

                <form id="formUnggahHasilAwal" action="{{ route('desainer.tugas.hasil-awal', $tugas['id']) }}" method="POST" enctype="multipart/form-data" novalidate>
                    @csrf
                    <div class="ad-field">
                        <label class="ad-unggah" id="zonaUnggahHasilAwal">
                            <i class="fa-solid fa-cloud-arrow-up"></i>
                            <span id="labelFileHasilAwal">Klik atau seret file hasil awal ke sini</span>
                            <small>PNG, JPG, WEBP, PDF, ZIP, RAR, atau Model 3D (.GLB)</small>
                            <input type="file" id="inputFileHasilAwal" name="file_hasil_awal"
                                   accept="image/*,.pdf,.glb,.gltf,.zip,.rar" class="ad-sr">
                        </label>
                    </div>

                    <div class="ad-field">
                        <label for="noteHasilAwal">Note</label>
                        <input type="text" id="noteHasilAwal" name="note" value="{{ old('note', $tugas['catatan_hasil_awal']) }}"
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
