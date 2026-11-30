/* ==========================================================================
   Viz3D — Modul #7: Meninjau Hasil & Mengajukan Revisi (Wireframe 7, Vanilla JS)
   - S4-3-d : Meninjau Hasil Awal (Ganti pratinjau, Layar Penuh, Setujui Hasil)
   - S4-7-a : Mengajukan Revisi (Validasi catatan & JPG/PNG/PDF, Preview, Kuota -1)
   - S4-9-a : Mengisi Ulang Kuota Revisi (Otomatis saat kuota 0, Paket Biasa/Extra)
   ========================================================================== */
(function () {
    'use strict';

    const root = document.getElementById('halamanTinjauHasil');
    if (!root) return;

    let sisaKuota = Number(root.dataset.kuota) || 0;
    let sudahDisetujui = false;
    let fileLampiran = null;
    let urlLampiran = null;

    const gambarUtama = document.getElementById('gambarPreviewUtama');
    const kotakUtama = document.getElementById('kotakPreviewUtama');
    const thumbs = [...document.querySelectorAll('#daftarThumbHasil [data-ganti-preview]')];

    const tampilKuotaUtama = document.getElementById('tampilKuotaUtama');
    const kuotaModalRevisi = document.getElementById('kuotaDiModalRevisi');
    const kuotaModalTopup = document.getElementById('kuotaDiModalTopup');
    const pesanKuotaHabis = document.getElementById('pesanKuotaHabis');

    const bannerSetuju = document.getElementById('bannerHasilDisetujui');
    const bannerRevisi = document.getElementById('bannerRevisiDikirim');
    const bannerBayar = document.getElementById('bannerBayarBerhasil');
    const bannerSisaKuota = document.getElementById('bannerSisaKuotaRevisi');
    const teksBannerBayar = document.getElementById('teksBannerBayarKuota');

    const modalSetuju = document.getElementById('modalKonfirmasiSetuju');
    const modalRevisi = document.getElementById('modalPengajuanRevisi');
    const modalTopup = document.getElementById('modalIsiUlangKuota');

    const formRevisi = document.getElementById('formPengajuanRevisi');
    const formTopup = document.getElementById('formIsiUlangKuota');

    const btnKomplain = document.getElementById('btnKomplainHasil');
    const btnRevisi = document.getElementById('btnAjukanRevisi');
    const btnSetujui = document.getElementById('btnSetujuiHasil');
    const teksKeputusan = document.getElementById('teksKeputusanKlien');

    const zonaLampiran = document.getElementById('zonaLampiranRevisi');
    const inputLampiran = document.getElementById('inputLampiranRevisi');
    const labelLampiran = document.getElementById('labelLampiranRevisi');
    const btnPreviewLampiran = document.getElementById('btnPreviewLampiranRevisi');

    const totalBayarKuota = document.getElementById('totalBayarKuota');

    /* ---------------- Utilitas ---------------- */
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

    function sinkronKuota() {
        tampilKuotaUtama.textContent = sisaKuota;
        kuotaModalRevisi.textContent = sisaKuota;
        kuotaModalTopup.textContent = sisaKuota;
    }

    function tampilkanBanner(bannerEl) {
        [bannerSetuju, bannerRevisi, bannerBayar].forEach((b) => {
            if (b) b.hidden = true;
        });
        if (bannerEl) {
            bannerEl.hidden = false;
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    // Tutup modal (tombol Batal / ikon X / klik backdrop)
    document.querySelectorAll('.dlg-publik').forEach((dlg) => {
        dlg.querySelectorAll('[data-tutup-modal]').forEach((btn) => {
            btn.addEventListener('click', () => tutupDialog(dlg));
        });
        dlg.addEventListener('click', (e) => {
            if (e.target === dlg) tutupDialog(dlg);
        });
    });

    // Tutup banner notifikasi (ikon X)
    document.querySelectorAll('[data-tutup-banner]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const banner = btn.closest('.th-banner');
            if (banner) banner.hidden = true;
        });
    });

    /* ---------------- 1. Pratinjau Gambar Utama & Thumbnail Pendukung (S4-3-d) ---------------- */
    thumbs.forEach((btn) => {
        btn.addEventListener('click', () => {
            gambarUtama.src = btn.dataset.gantiPreview;
            gambarUtama.alt = btn.dataset.judulPreview || 'Pratinjau Hasil Awal';
            thumbs.forEach((t) => t.classList.toggle('aktif', t === btn));
        });
    });

    document.getElementById('btnLayarPenuhHasil')?.addEventListener('click', () => {
        if (!document.fullscreenElement && kotakUtama.requestFullscreen) {
            kotakUtama.requestFullscreen().catch(() => {});
        } else if (document.exitFullscreen) {
            document.exitFullscreen().catch(() => {});
        }
    });

    /* ---------------- 2. Simulasi Kuota 0 (untuk pengujian cepat S4-9-a) ---------------- */
    document.getElementById('btnSimulasiKuotaHabis')?.addEventListener('click', () => {
        sisaKuota = 0;
        sinkronKuota();
        Swal.fire({
            toast: true, position: 'top-end', timer: 2500, showConfirmButton: false,
            icon: 'info', title: 'Simulasi aktif: Sisa Kuota Revisi diset ke 0.'
        });
    });

    /* ---------------- 3. Keputusan Klien: Setujui Hasil (S4-3-d) ---------------- */
    btnSetujui.addEventListener('click', () => {
        if (sudahDisetujui) return;
        bukaDialog(modalSetuju);
    });

    document.getElementById('btnYaSetujuiHasil').addEventListener('click', () => {
        sudahDisetujui = true;
        tutupDialog(modalSetuju);

        btnSetujui.disabled = true;
        btnRevisi.disabled = true;
        btnSetujui.textContent = 'Sudah Disetujui';
        teksKeputusan.textContent = 'Hasil awal telah disetujui. Desainer sedang menyiapkan file final tanpa kompresi untuk Anda unduh.';

        tampilkanBanner(bannerSetuju);
    });

    /* ---------------- 4. Tombol Komplain (Info Modul Komplain) ---------------- */
    btnKomplain.addEventListener('click', () => {
        Swal.fire({
            icon: 'info',
            title: 'Pengajuan Komplain',
            text: 'Fitur Komplain Saya akan tersedia pada Modul #10 (Wireframe 10).',
            confirmButtonText: 'Mengerti'
        });
    });

    /* ---------------- 5. Ajukan Revisi & Pengalihan Otomatis ke Isi Ulang Kuota (S4-7-a) ---------------- */
    function bukaModalTopup(karenaHabis) {
        sinkronKuota();
        pesanKuotaHabis.hidden = !karenaHabis;
        perbaruiTotalKuota();
        bukaDialog(modalTopup);
    }

    btnRevisi.addEventListener('click', () => {
        if (sudahDisetujui) return;

        if (sisaKuota <= 0) {
            bukaModalTopup(true);
            return;
        }

        sinkronKuota();
        formRevisi.reset();
        resetLampiran();
        bukaDialog(modalRevisi);
    });

    document.getElementById('btnBukaIsiUlangKuota').addEventListener('click', () => {
        bukaModalTopup(sisaKuota <= 0);
    });

    // Validasi & Unggah Lampiran Pendukung (JPG/PNG/PDF)
    function resetLampiran() {
        fileLampiran = null;
        if (urlLampiran) {
            URL.revokeObjectURL(urlLampiran);
            urlLampiran = null;
        }
        inputLampiran.value = '';
        labelLampiran.textContent = 'Klik atau seret lampiran pendukung ke sini';
        btnPreviewLampiran.disabled = true;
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
        if (urlLampiran) URL.revokeObjectURL(urlLampiran);
        urlLampiran = URL.createObjectURL(file);
        labelLampiran.textContent = file.name;
        btnPreviewLampiran.disabled = false;
    }

    inputLampiran.addEventListener('change', () => {
        if (inputLampiran.files.length) prosesLampiran(inputLampiran.files[0]);
    });

    ['dragenter', 'dragover'].forEach((ev) => zonaLampiran.addEventListener(ev, (e) => {
        e.preventDefault();
        zonaLampiran.classList.add('seret');
    }));
    ['dragleave', 'drop'].forEach((ev) => zonaLampiran.addEventListener(ev, (e) => {
        e.preventDefault();
        zonaLampiran.classList.remove('seret');
    }));
    zonaLampiran.addEventListener('drop', (e) => {
        if (e.dataTransfer?.files?.length) prosesLampiran(e.dataTransfer.files[0]);
    });

    btnPreviewLampiran.addEventListener('click', () => {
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

    formRevisi.addEventListener('submit', (e) => {
        e.preventDefault();
        const catatan = document.getElementById('catatanPerbaikanRevisi').value.trim();

        if (!catatan) {
            Swal.fire({
                icon: 'warning',
                title: 'Catatan Perbaikan Wajib Diisi',
                text: 'Tuliskan rincian perbaikan yang Anda inginkan sebelum mengirim revisi.',
                confirmButtonText: 'Mengerti'
            });
            return;
        }

        sisaKuota = Math.max(0, sisaKuota - 1);
        sinkronKuota();
        bannerSisaKuota.textContent = sisaKuota;

        tutupDialog(modalRevisi);
        tampilkanBanner(bannerRevisi);
    });

    /* ---------------- 6. Isi Ulang Kuota Revisi (S4-9-a) ---------------- */
    function perbaruiTotalKuota() {
        const terpilih = formTopup.querySelector('input[name="paket_kuota"]:checked');
        const harga = terpilih ? Number(terpilih.dataset.harga) : 0;
        totalBayarKuota.textContent = formatRupiah(harga);
    }

    formTopup.querySelectorAll('input[name="paket_kuota"]').forEach((r) => {
        r.addEventListener('change', perbaruiTotalKuota);
    });

    formTopup.addEventListener('submit', (e) => {
        e.preventDefault();
        const terpilih = formTopup.querySelector('input[name="paket_kuota"]:checked');
        if (!terpilih) return;

        const tambah = Number(terpilih.dataset.tambah) || 0;
        sisaKuota += tambah;
        sinkronKuota();

        teksBannerBayar.textContent = `Pembayaran terverifikasi! Kuota revisi pesanan bertambah +${tambah} (Total kuota saat ini: ${sisaKuota}).`;
        tutupDialog(modalTopup);
        tampilkanBanner(bannerBayar);
    });

    // Inisialisasi awal
    sinkronKuota();
    perbaruiTotalKuota();
})();
