/* ==========================================================================
   Viz3D — Modul #6: Mengerjakan Pesanan Desainer (Wireframe 6, Vanilla JS)
   - S3-1-a : Melihat Daftar Tugas (4 kartu status, pencarian, filter)
   - S3-1-b : Melihat Detail Tugas Pesanan & Unduh Referensi
   - S3-2-a : Memperbarui Status Pengerjaan + log Riwayat
   - S3-3-a : Mengunggah Hasil Awal (Progres 0% -> 100%, Preview, Konfirmasi Kirim)
   - S3-6-b : Menerima Peringatan Deadline & Toast Tugas Baru Ditugaskan
   ========================================================================== */
(function () {
    'use strict';

    function escapeHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

    function waktuSekarang() {
        const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const d = new Date();
        const dua = (n) => String(n).padStart(2, '0');
        return `${dua(d.getDate())} ${bulan[d.getMonth()]} ${d.getFullYear()}, ${dua(d.getHours())}:${dua(d.getMinutes())}`;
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

    document.querySelectorAll('.ad-dlg').forEach((dlg) => {
        dlg.querySelectorAll('[data-tutup-dlg]').forEach((btn) => {
            btn.addEventListener('click', () => tutupDialog(dlg));
        });
        dlg.addEventListener('click', (e) => {
            if (e.target === dlg) tutupDialog(dlg);
        });
    });

    /* ==========================================================================
       1. HALAMAN TUGAS SAYA (S3-1-a & S3-6-b)
       ========================================================================== */
    const halTugas = document.getElementById('halamanTugasDesainer');
    if (halTugas) {
        const tbody = document.getElementById('tbodyTugasDesainer');
        const inputCari = document.getElementById('cariTugasDesainer');
        const selectStatus = document.getElementById('filterStatusTugas');
        const totalEl = document.getElementById('totalTugasDesainer');
        const kosongEl = document.getElementById('kosongTugasDesainer');
        const kartuList = [...document.querySelectorAll('#kartuFilterTugas [data-filter-tugas]')];

        let filterAktif = 'Semua';

        function hitungKartu() {
            const rows = [...tbody.querySelectorAll('tr')];
            const c = { Semua: rows.length, Dikerjakan: 0, Revisi: 0, Terlambat: 0 };

            rows.forEach((tr) => {
                if (tr.dataset.status === 'Dikerjakan') c.Dikerjakan++;
                if (tr.dataset.status === 'Revisi') c.Revisi++;
                if (tr.dataset.terlambat === '1') c.Terlambat++;
            });

            Object.entries(c).forEach(([k, v]) => {
                const el = document.querySelector(`[data-count-tugas="${k}"]`);
                if (el) el.textContent = v;
            });
        }

        function terapkanFilter() {
            const kata = inputCari.value.trim().toLowerCase();
            const drop = selectStatus.value;
            const targetStatus = drop || (filterAktif !== 'Semua' ? filterAktif : '');
            let tampil = 0;

            [...tbody.querySelectorAll('tr')].forEach((tr) => {
                let cocokStatus = true;
                if (targetStatus === 'Terlambat') {
                    cocokStatus = tr.dataset.terlambat === '1';
                } else if (targetStatus) {
                    cocokStatus = tr.dataset.status === targetStatus;
                }

                const cocokKata = !kata || (tr.dataset.cari || '').includes(kata);
                const cocok = cocokStatus && cocokKata;
                tr.hidden = !cocok;
                if (cocok) tampil++;
            });

            totalEl.textContent = tampil;
            kosongEl.hidden = tampil > 0;
        }

        function setFilterKartu(namaFilter) {
            filterAktif = namaFilter;
            selectStatus.value = namaFilter === 'Semua' ? '' : namaFilter;
            kartuList.forEach((k) => k.setAttribute('aria-pressed', k.dataset.filterTugas === namaFilter ? 'true' : 'false'));
            terapkanFilter();
        }

        kartuList.forEach((btn) => {
            btn.addEventListener('click', () => setFilterKartu(btn.dataset.filterTugas));
        });

        selectStatus.addEventListener('change', () => {
            const val = selectStatus.value || 'Semua';
            filterAktif = val;
            kartuList.forEach((k) => k.setAttribute('aria-pressed', k.dataset.filterTugas === val ? 'true' : 'false'));
            terapkanFilter();
        });

        inputCari.addEventListener('input', terapkanFilter);

        document.getElementById('btnSaringTerlambatCepat')?.addEventListener('click', () => {
            setFilterKartu('Terlambat');
        });

        // Toast PERINGATAN DEADLINE otomatis saat membuka halaman jika ada tugas terlambat (S3-6-b)
        const noTerlambat = halTugas.dataset.terlambatPertama;
        if (noTerlambat) {
            setTimeout(() => {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    timer: 4200,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    icon: 'warning',
                    title: 'PERINGATAN DEADLINE',
                    text: `Pesanan (${noTerlambat}) melewati batas waktu.`
                });
            }, 600);
        }

        // Simulasi Toast TUGAS BARU DITUGASKAN (Wireframe 6 kanan atas)
        document.getElementById('btnSimulasiTugasBaru')?.addEventListener('click', () => {
            const noBaru = halTugas.dataset.tugasBaru || 'VIZ-20261130-104';
            Swal.fire({
                toast: true,
                position: 'top-end',
                timer: 3500,
                timerProgressBar: true,
                showConfirmButton: false,
                icon: 'info',
                title: 'TUGAS BARU DITUGASKAN',
                text: `Anda mendapat tugas baru (${noBaru}).`
            });
        });

        hitungKartu();
        terapkanFilter();
    }

    /* ==========================================================================
       2. HALAMAN DETAIL TUGAS PESANAN (S3-1-b, S3-2-a, S3-3-a)
       ========================================================================== */
    const halDetail = document.getElementById('halamanDetailTugas');
    if (halDetail) {
        const noPesanan = halDetail.dataset.no;
        const headerStatusEl = document.getElementById('headerStatusTugas');
        const statusSaatIniEl = document.getElementById('statusSaatIniTugas');
        const selectStatusBaru = document.getElementById('pilihStatusBaruTugas');
        const riwayatList = document.getElementById('riwayatStatusTugas');

        function tambahLogRiwayat(status, ket) {
            riwayatList.querySelectorAll('li.sekarang').forEach((li) => li.classList.remove('sekarang'));
            const li = document.createElement('li');
            li.className = 'sekarang';
            li.innerHTML = `<strong>${escapeHtml(status)}</strong><small>${waktuSekarang()} — ${escapeHtml(ket)}</small>`;
            riwayatList.prepend(li);
        }

        // Unduh file referensi (S3-1-b)
        halDetail.querySelectorAll('[data-unduh-ref]').forEach((btn) => {
            btn.addEventListener('click', () => {
                Swal.fire({
                    toast: true, position: 'top-end', timer: 2400, showConfirmButton: false,
                    icon: 'info', title: 'Mengunduh File Referensi', text: btn.dataset.unduhRef
                });
            });
        });

        // S3-2-a: Update Status Pengerjaan
        document.getElementById('formUpdateStatusTugas')?.addEventListener('submit', (e) => {
            e.preventDefault();
            const statusBaru = selectStatusBaru.value;

            statusSaatIniEl.value = statusBaru;
            headerStatusEl.textContent = statusBaru;
            tambahLogRiwayat(statusBaru, `Desainer memperbarui status pengerjaan menjadi ${statusBaru}.`);

            Swal.fire({
                toast: true, position: 'top-end', timer: 2800, timerProgressBar: true,
                showConfirmButton: false, icon: 'success',
                title: 'Status Pengerjaan Diperbarui',
                text: `Pesanan ${noPesanan} sekarang berstatus "${statusBaru}".`
            });
        });

        // S3-3-a: Unggah Hasil Awal + Progres 0% -> 100% + Preview + Konfirmasi Kirim
        const zonaUnggah = document.getElementById('zonaUnggahHasilAwal');
        const inputFile = document.getElementById('inputFileHasilAwal');
        const labelFile = document.getElementById('labelFileHasilAwal');
        const btnPreview = document.getElementById('btnPreviewHasilAwal');
        const barProgres = document.getElementById('barProgresUnggah');
        const teksProgres = document.getElementById('teksProgresUnggah');
        const inputNote = document.getElementById('noteHasilAwal');

        const modalPreview = document.getElementById('modalPreviewHasilAwal');
        const wadahMedia = document.getElementById('wadahMediaPreview');
        const namaFilePrev = document.getElementById('namaFilePreview');

        let fileHasil = null;
        let urlBlobHasil = null;
        let timerProgres = null;

        function prosesFileUnggahan(file) {
            if (!file) return;
            fileHasil = file;
            if (urlBlobHasil) URL.revokeObjectURL(urlBlobHasil);
            urlBlobHasil = URL.createObjectURL(file);

            labelFile.textContent = file.name;
            btnPreview.disabled = true;
            barProgres.value = 0;
            barProgres.classList.remove('selesai');
            teksProgres.textContent = '0 %';

            clearInterval(timerProgres);
            let persen = 0;
            timerProgres = setInterval(() => {
                persen = Math.min(100, persen + 20);
                barProgres.value = persen;
                teksProgres.textContent = `${persen} %`;
                if (persen >= 100) {
                    clearInterval(timerProgres);
                    barProgres.classList.add('selesai');
                    btnPreview.disabled = false;
                }
            }, 90);
        }

        inputFile.addEventListener('change', () => {
            if (inputFile.files.length) prosesFileUnggahan(inputFile.files[0]);
        });

        ['dragenter', 'dragover'].forEach((ev) => zonaUnggah.addEventListener(ev, (e) => {
            e.preventDefault();
            zonaUnggah.classList.add('seret');
        }));
        ['dragleave', 'drop'].forEach((ev) => zonaUnggah.addEventListener(ev, (e) => {
            e.preventDefault();
            zonaUnggah.classList.remove('seret');
        }));
        zonaUnggah.addEventListener('drop', (e) => {
            if (e.dataTransfer?.files?.length) prosesFileUnggahan(e.dataTransfer.files[0]);
        });

        // Tombol Preview (mendukung gambar & model 3D .GLB)
        btnPreview.addEventListener('click', () => {
            if (!fileHasil || !urlBlobHasil) return;
            const namaLower = fileHasil.name.toLowerCase();

            if (namaLower.endsWith('.glb') || namaLower.endsWith('.gltf')) {
                wadahMedia.innerHTML = `<model-viewer src="${urlBlobHasil}" camera-controls auto-rotate style="width:100%;height:340px;"></model-viewer>`;
            } else if (fileHasil.type.startsWith('image/')) {
                wadahMedia.innerHTML = `<img src="${urlBlobHasil}" alt="Preview Hasil Awal" style="max-width:100%;max-height:360px;object-fit:contain;">`;
            } else {
                wadahMedia.innerHTML = `<div style="padding:2rem;text-align:center;"><i class="fa-regular fa-file-pdf" style="font-size:3rem;color:var(--or);"></i><p style="margin:.6rem 0 0;">Berkas siap dikirim: <strong>${escapeHtml(fileHasil.name)}</strong></p></div>`;
            }

            namaFilePrev.textContent = fileHasil.name;
            bukaDialog(modalPreview);
        });

        // Submit Kirim Hasil Awal -> Popup Konfirmasi "Kirim Hasil Awal" sesuai Wireframe 6
        document.getElementById('formUnggahHasilAwal')?.addEventListener('submit', (e) => {
            e.preventDefault();

            if (!fileHasil) {
                Swal.fire({
                    icon: 'warning',
                    title: 'File Hasil Awal Belum Dipilih',
                    text: 'Silakan unggah file hasil awal terlebih dahulu hingga progres mencapai 100%.',
                    confirmButtonText: 'Mengerti'
                });
                return;
            }

            Swal.fire({
                title: 'Kirim Hasil Awal',
                text: `Kirim file hasil awal (${noPesanan}) ke klien untuk ditinjau?`,
                icon: 'info',
                iconHtml: '<i class="fa-regular fa-eye"></i>',
                showCloseButton: true,
                showCancelButton: true,
                confirmButtonText: 'Ya Kirim',
                cancelButtonText: 'Batal',
                reverseButtons: true
            }).then((res) => {
                if (!res.isConfirmed) return;

                const catatan = inputNote.value.trim();
                statusSaatIniEl.value = 'Menunggu Tinjauan Klien';
                headerStatusEl.textContent = 'Menunggu Tinjauan Klien';
                selectStatusBaru.value = 'Menunggu Tinjauan Klien';

                tambahLogRiwayat(
                    'Hasil Awal Dikirim',
                    `File "${fileHasil.name}" dikirim ke klien.` + (catatan ? ` Note: "${catatan}"` : '')
                );

                Swal.fire({
                    toast: true, position: 'top-end', timer: 3200, timerProgressBar: true,
                    showConfirmButton: false, icon: 'success',
                    title: 'Hasil Awal Terkirim',
                    text: `Klien telah diberi notifikasi untuk meninjau hasil awal (${noPesanan}).`
                });
            });
        });
    }
})();
