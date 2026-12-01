/* ==========================================================================
   Viz3D — Modul #7: Meninjau Hasil & Mengajukan Revisi (Terhubung 100% ke MySQL)
   - S4-3-d : Meninjau Hasil Awal, Layar Penuh, & Setujui Hasil -> PUT /pesanan/tinjau-hasil/{id}/setujui
   - S4-7-a : Mengajukan Revisi -> POST /pesanan/tinjau-hasil/{id}/revisi
   - S4-9-a : Mengisi Ulang Kuota Revisi -> POST /pesanan/tinjau-hasil/{id}/isi-ulang-kuota
   ========================================================================== */
(function () {
    'use strict';

    const root = document.getElementById('halamanTinjauHasil');
    if (!root) return;

    const sisaKuota = Number(root.dataset.kuota) || 0;
    const sudahDisetujui = root.dataset.sudahDisetujui === '1';
    const bukaModalKuotaOtomatis = root.dataset.bukaModalKuota === '1';

    let fileLampiran = null;
    let urlLampiran = null;

    const gambarUtama = document.getElementById('gambarPreviewUtama');
    const kotakUtama = document.getElementById('kotakPreviewUtama');
    const thumbs = [...document.querySelectorAll('#daftarThumbHasil [data-ganti-preview]')];

    const pesanKuotaHabis = document.getElementById('pesanKuotaHabis');
    const modalSetuju = document.getElementById('modalKonfirmasiSetuju');
    const modalRevisi = document.getElementById('modalPengajuanRevisi');
    const modalTopup = document.getElementById('modalIsiUlangKuota');

    const formRevisi = document.getElementById('formPengajuanRevisi');
    const formTopup = document.getElementById('formIsiUlangKuota');

    const btnKomplain = document.getElementById('btnKomplainHasil');
    const btnRevisi = document.getElementById('btnAjukanRevisi');
    const btnSetujui = document.getElementById('btnSetujuiHasil');

    const zonaLampiran = document.getElementById('zonaLampiranRevisi');
    const inputLampiran = document.getElementById('inputLampiranRevisi');
    const labelLampiran = document.getElementById('labelLampiranRevisi');
    const btnPreviewLampiran = document.getElementById('btnPreviewLampiranRevisi');
    const totalBayarKuota = document.getElementById('totalBayarKuota');

    function formatRupiah(angka) {
        return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
    }

    function bukaDialog(dlg) {
        if (!dlg) return;
        if (typeof dlg.showModal === 'function') dlg.showModal();
        else dlg.setAttribute('open', '');
    }

    function tutupDialog(dlg) {
        if (!dlg) return;
        if (typeof dlg.close === 'function') dlg.close();
        else dlg.removeAttribute('open');
    }

    document.querySelectorAll('.dlg-publik').forEach((dlg) => {
        dlg.querySelectorAll('[data-tutup-modal]').forEach((btn) => {
            btn.addEventListener('click', () => tutupDialog(dlg));
        });
        dlg.addEventListener('click', (e) => {
            if (e.target === dlg) tutupDialog(dlg);
        });
    });

    document.querySelectorAll('[data-tutup-banner]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const banner = btn.closest('.th-banner');
            if (banner) banner.hidden = true;
        });
    });

    /* ---------------- 1. Pratinjau Gambar Utama & Thumbnail Pendukung (S4-3-d) ---------------- */
    thumbs.forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!gambarUtama) return;
            gambarUtama.src = btn.dataset.gantiPreview;
            gambarUtama.alt = btn.dataset.judulPreview || 'Pratinjau Hasil Awal';
            thumbs.forEach((t) => t.classList.toggle('aktif', t === btn));
        });
    });

    document.getElementById('btnLayarPenuhHasil')?.addEventListener('click', () => {
        if (!kotakUtama) return;
        if (!document.fullscreenElement && kotakUtama.requestFullscreen) {
            kotakUtama.requestFullscreen().catch(() => {});
        } else if (document.exitFullscreen) {
            document.exitFullscreen().catch(() => {});
        }
    });

    /* ---------------- 2. Keputusan Klien: Setujui Hasil (S4-3-d -> Form PUT MySQL) ---------------- */
    btnSetujui?.addEventListener('click', () => {
        if (sudahDisetujui) return;
        bukaDialog(modalSetuju);
    });

    /* ---------------- 3. Tombol Komplain ---------------- */
    btnKomplain?.addEventListener('click', () => {
        Swal.fire({
            icon: 'info',
            title: 'Pengajuan Komplain',
            text: 'Fitur Komplain Saya akan tersedia pada Modul #10 (Wireframe 10).',
            confirmButtonText: 'Mengerti'
        });
    });

    /* ---------------- 4. Ajukan Revisi & Isi Ulang Kuota (S4-7-a & S4-9-a -> MySQL) ---------------- */
    function perbaruiTotalKuota() {
        if (!formTopup || !totalBayarKuota) return;
        const terpilih = formTopup.querySelector('input[name="paket_kuota"]:checked');
        const harga = terpilih ? Number(terpilih.dataset.harga) : 0;
        totalBayarKuota.textContent = formatRupiah(harga);
    }

    function bukaModalTopup(karenaHabis) {
        if (pesanKuotaHabis) pesanKuotaHabis.hidden = !karenaHabis;
        perbaruiTotalKuota();
        bukaDialog(modalTopup);
    }

    btnRevisi?.addEventListener('click', () => {
        if (sudahDisetujui) return;
        if (sisaKuota <= 0) {
            bukaModalTopup(true);
            return;
        }
        bukaDialog(modalRevisi);
    });

    document.getElementById('btnBukaIsiUlangKuota')?.addEventListener('click', () => {
        bukaModalTopup(sisaKuota <= 0);
    });

    function resetLampiran() {
        fileLampiran = null;
        if (urlLampiran) {
            URL.revokeObjectURL(urlLampiran);
            urlLampiran = null;
        }
        if (inputLampiran) inputLampiran.value = '';
        if (labelLampiran) labelLampiran.textContent = 'Klik atau seret lampiran pendukung ke sini';
        if (btnPreviewLampiran) btnPreviewLampiran.disabled = true;
    }

    function prosesLampiran(file) {
        if (!file) return;
        const nama = file.name.toLowerCase();
        const validExt = nama.endsWith('.jpg') || nama.endsWith('.jpeg') || nama.endsWith('.png') || nama.endsWith('.pdf');

        if (!validExt) {
            resetLampiran();
            Swal.fire({
                icon: 'warning',
                title: 'Format File Tidak Didukung',
                text: 'Lampiran file pendukung hanya boleh berformat JPG, PNG, atau PDF.',
                confirmButtonText: 'Mengerti'
            });
            return;
        }

        if (file.size > 10 * 1024 * 1024) {
            resetLampiran();
            Swal.fire({
                icon: 'warning',
                title: 'Ukuran File Terlalu Besar',
                text: 'Ukuran maksimal lampiran pendukung adalah 10 MB.',
                confirmButtonText: 'Mengerti'
            });
            return;
        }

        fileLampiran = file;
        if (typeof DataTransfer !== 'undefined' && inputLampiran) {
            const dt = new DataTransfer();
            dt.items.add(file);
            inputLampiran.files = dt.files;
        }

        if (urlLampiran) URL.revokeObjectURL(urlLampiran);
        urlLampiran = URL.createObjectURL(file);
        if (labelLampiran) labelLampiran.textContent = file.name;
        if (btnPreviewLampiran) btnPreviewLampiran.disabled = false;
    }

    inputLampiran?.addEventListener('change', () => {
        if (inputLampiran.files.length) prosesLampiran(inputLampiran.files[0]);
    });

    ['dragenter', 'dragover'].forEach((ev) => zonaLampiran?.addEventListener(ev, (e) => {
        e.preventDefault();
        zonaLampiran.classList.add('seret');
    }));
    ['dragleave', 'drop'].forEach((ev) => zonaLampiran?.addEventListener(ev, (e) => {
        e.preventDefault();
        zonaLampiran.classList.remove('seret');
    }));
    zonaLampiran?.addEventListener('drop', (e) => {
        if (e.dataTransfer?.files?.length) prosesLampiran(e.dataTransfer.files[0]);
    });

    btnPreviewLampiran?.addEventListener('click', () => {
        if (!fileLampiran || !urlLampiran) return;
        const isPdf = fileLampiran.name.toLowerCase().endsWith('.pdf');
        Swal.fire({
            title: 'Preview Lampiran',
            html: isPdf
                ? `<div class="py-3"><i class="fa-regular fa-file-pdf" style="font-size:2.8rem;color:#dc2626;"></i><p class="mt-2 mb-0">${fileLampiran.name}</p></div>`
                : `<img src="${urlLampiran}" alt="Preview Lampiran" style="max-width:100%;max-height:340px;border-radius:8px;">`,
            confirmButtonText: 'Tutup'
        });
    });

    formRevisi?.addEventListener('submit', (e) => {
        const catatan = document.getElementById('catatanPerbaikanRevisi')?.value.trim() || '';
        if (!catatan) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Catatan Perbaikan Wajib Diisi',
                text: 'Tuliskan rincian perbaikan yang Anda inginkan sebelum mengirim revisi.',
                confirmButtonText: 'Mengerti'
            });
        }
    });

    formTopup?.querySelectorAll('input[name="paket_kuota"]').forEach((r) => {
        r.addEventListener('change', perbaruiTotalKuota);
    });

    perbaruiTotalKuota();
    if (bukaModalKuotaOtomatis) {
        bukaModalTopup(true);
    }
})();
