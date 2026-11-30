/* ==========================================================================
   Viz3D — Modul #4: Memesan dan Membayar Layanan (Wizard 5 Langkah, Vanilla JS)
   - S4-2-b : Membuat Pesanan (Langkah 1 - 4)
   - S4-8-a : Memilih Desainer (Otomatis / Pilih Sendiri)
   - S4-2-d : Melakukan Pembayaran & Popup Pembayaran Berhasil ([No. Pesanan])
   ========================================================================== */
(function () {
    'use strict';

    const root = document.getElementById('halamanBuatPesanan');
    if (!root) return;

    const KATALOG = JSON.parse(root.dataset.katalog || '{}');
    const DESAINER = JSON.parse(root.dataset.desainer || '[]');
    const METODE = JSON.parse(root.dataset.metode || '{}');

    const form = document.getElementById('formWizardPesanan');
    const judulEl = document.getElementById('judulWizardPesanan');
    const panes = [...form.querySelectorAll('[data-pane]')];
    const steps = [...document.querySelectorAll('[data-step-indikator]')];

    const selectJenis = document.getElementById('jenisPekerjaan');
    const wadahPaket = document.getElementById('wadahPaketLayanan');
    const selectFormat = document.getElementById('formatHasil');
    const selectDesainer = document.getElementById('pilihDesainer');
    const infoDesainer = document.getElementById('infoDesainerOrder');

    const zonaDrop = document.getElementById('zonaFileReferensi');
    const inputFile = document.getElementById('inputFileReferensi');
    const listFile = document.getElementById('daftarFileReferensi');

    const grupPenyedia = document.getElementById('grupPilihPenyedia');
    const selectPenyedia = document.getElementById('pilihPenyediaBayar');
    const kotakQris = document.getElementById('kotakQrisBayar');
    const totalFinalEl = document.getElementById('totalBayarFinal');

    const modalSukses = document.getElementById('modalBayarBerhasil');
    const noPesananEl = document.getElementById('nomorPesananHasil');

    let stepAktif = 1;
    let fileTerpilih = [];

    /* ---------------- Utilitas ---------------- */
    function formatRupiah(angka) {
        return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
    }

    function formatUkuran(bytes) {
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function formatTanggal(isoDate) {
        if (!isoDate) return '-';
        const d = new Date(isoDate + 'T00:00:00');
        const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return `${String(d.getDate()).padStart(2, '0')} ${bulan[d.getMonth()]} ${d.getFullYear()}`;
    }

    function kategoriTerpilih() {
        return form.querySelector('input[name="kategori"]:checked')?.value || 'Desain Grafis';
    }

    function paketTerpilih() {
        const kode = form.querySelector('input[name="paket"]:checked')?.value;
        const daftar = KATALOG[kategoriTerpilih()]?.paket || [];
        return daftar.find((p) => p.kode === kode) || daftar[0] || null;
    }

    function setGalat(step, pesan) {
        const el = form.querySelector(`[data-galat-step="${step}"]`);
        if (el) el.textContent = pesan || '';
    }

    /* ---------------- 1. Sinkronisasi Kategori -> Jenis, Paket, Format, Desainer ---------------- */
    function muatOpsiKategori() {
        const kat = kategoriTerpilih();
        const data = KATALOG[kat];
        if (!data) return;

        // Jenis Pekerjaan
        selectJenis.innerHTML = data.jenis
            .map((j) => `<option value="${j}">${j}</option>`)
            .join('');

        // Format Hasil
        selectFormat.innerHTML = data.format
            .map((f) => `<option value="${f}">${f}</option>`)
            .join('');

        // Kartu Paket (Basic / Standard / Premium)
        wadahPaket.innerHTML = data.paket.map((p, idx) => `
            <label class="od-pilih">
                <input type="radio" name="paket" value="${p.kode}" ${idx === 1 ? 'checked' : ''}>
                <span class="od-kotak od-paket">
                    <strong>${p.kode}</strong>
                    <span class="harga">${formatRupiah(p.harga)}</span>
                    <small>${p.ket}</small>
                </span>
            </label>
        `).join('');

        // Perbarui opsi Desainer sesuai kategori keahlian
        muatOpsiDesainer();
    }

    function muatOpsiDesainer() {
        const kat = kategoriTerpilih();
        const mode = form.querySelector('input[name="mode_desainer"]:checked')?.value || 'Otomatis';

        if (mode === 'Otomatis') {
            selectDesainer.disabled = true;
            selectDesainer.innerHTML = '<option value="">Dipilihkan otomatis oleh sistem</option>';
            infoDesainer.textContent = 'Sistem akan menugaskan desainer terbaik yang tersedia sesuai spesialisasi dan beban kerja terendah.';
            return;
        }

        const cocok = DESAINER.filter((d) => d.spesialisasi.includes(kat));
        selectDesainer.disabled = false;
        selectDesainer.innerHTML =
            '<option value="">-- Pilih Nama Desainer --</option>' +
            cocok.map((d) => {
                const penuh = d.status === 'Penuh';
                return `<option value="${d.nama}" ${penuh ? 'disabled' : ''}>${d.nama} (${d.status} • Beban ${d.beban})</option>`;
            }).join('');
        infoDesainer.textContent = 'Menampilkan desainer dengan spesialisasi ' + kat + '. Desainer berstatus Penuh tidak dapat dipilih.';
    }

    form.querySelectorAll('input[name="kategori"]').forEach((r) => {
        r.addEventListener('change', muatOpsiKategori);
    });

    form.querySelectorAll('input[name="mode_desainer"]').forEach((r) => {
        r.addEventListener('change', muatOpsiDesainer);
    });

    /* ---------------- 2. Unggah File Referensi (Langkah 3) ---------------- */
    function renderDaftarFile() {
        listFile.innerHTML = fileTerpilih.map((f, idx) => `
            <li>
                <i class="fa-regular fa-file-lines" style="color:var(--oranye);"></i>
                <span class="nama" title="${f.name}">${f.name}</span>
                <span class="ukuran">${formatUkuran(f.size)}</span>
                <button type="button" data-hapus-ref="${idx}" aria-label="Hapus file">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </li>
        `).join('');
    }

    function tambahFile(files) {
        [...files].forEach((f) => {
            if (f.size > 25 * 1024 * 1024) {
                Swal.fire({
                    toast: true, position: 'top-end', timer: 2600, showConfirmButton: false,
                    icon: 'warning', title: `File "${f.name}" melebihi batas 25 MB.`
                });
                return;
            }
            if (!fileTerpilih.some((x) => x.name === f.name && x.size === f.size)) {
                fileTerpilih.push(f);
            }
        });
        renderDaftarFile();
    }

    inputFile.addEventListener('change', () => {
        if (inputFile.files.length) tambahFile(inputFile.files);
        inputFile.value = '';
    });

    ['dragenter', 'dragover'].forEach((ev) => zonaDrop.addEventListener(ev, (e) => {
        e.preventDefault();
        zonaDrop.classList.add('seret');
    }));
    ['dragleave', 'drop'].forEach((ev) => zonaDrop.addEventListener(ev, (e) => {
        e.preventDefault();
        zonaDrop.classList.remove('seret');
    }));
    zonaDrop.addEventListener('drop', (e) => {
        if (e.dataTransfer?.files?.length) tambahFile(e.dataTransfer.files);
    });

    listFile.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-hapus-ref]');
        if (!btn) return;
        fileTerpilih.splice(Number(btn.dataset.hapusRef), 1);
        renderDaftarFile();
    });

    /* ---------------- 3. Ringkasan Pesanan (Langkah 4) & Metode Pembayaran (Langkah 5) ---------------- */
    function isiRingkasan() {
        const kat = kategoriTerpilih();
        const paket = paketTerpilih();
        const modeDes = form.querySelector('input[name="mode_desainer"]:checked')?.value || 'Otomatis';
        const namaDes = modeDes === 'Pilih Sendiri' && selectDesainer.value
            ? selectDesainer.value
            : 'Otomatis (Dipilihkan Sistem)';

        document.getElementById('ringkasLayanan').textContent = `${kat} — Paket ${paket ? paket.kode : '-'}`;
        document.getElementById('ringkasNama').textContent = document.getElementById('namaProyek').value.trim() || '-';
        document.getElementById('ringkasJenis').textContent = selectJenis.value || '-';
        document.getElementById('ringkasDeadline').textContent = formatTanggal(document.getElementById('tenggatProyek').value);
        document.getElementById('ringkasFile').textContent = fileTerpilih.length
            ? fileTerpilih.map((f) => f.name).join(', ')
            : 'Tidak ada file diunggah';
        document.getElementById('ringkasLink').textContent = document.getElementById('linkReferensi').value.trim() || '-';
        document.getElementById('ringkasFormat').textContent = selectFormat.value || '-';
        document.getElementById('ringkasDesainer').textContent = namaDes;

        const hargaFmt = formatRupiah(paket ? paket.harga : 0);
        document.getElementById('ringkasTotal').textContent = hargaFmt;
        totalFinalEl.textContent = hargaFmt;
    }

    function muatPenyediaBayar() {
        const metode = form.querySelector('input[name="metode_bayar"]:checked')?.value || 'Transfer Bank';
        const daftar = METODE[metode] || [];

        if (metode === 'QRIS') {
            grupPenyedia.hidden = true;
            kotakQris.hidden = false;
            selectPenyedia.innerHTML = `<option value="${daftar[0] || 'QRIS'}">${daftar[0] || 'QRIS'}</option>`;
        } else {
            grupPenyedia.hidden = false;
            kotakQris.hidden = true;
            selectPenyedia.innerHTML = daftar.map((o) => `<option value="${o}">${o}</option>`).join('');
        }
    }

    form.querySelectorAll('input[name="metode_bayar"]').forEach((r) => {
        r.addEventListener('change', muatPenyediaBayar);
    });

    /* ---------------- 4. Navigasi & Validasi Stepper 1 - 5 ---------------- */
    function validasiStep(step) {
        setGalat(step, '');

        if (step === 1) {
            if (!selectJenis.value || !paketTerpilih()) {
                setGalat(1, 'Pilih kategori, jenis pekerjaan, dan paket layanan terlebih dahulu.');
                return false;
            }
        }

        if (step === 2) {
            const nama = document.getElementById('namaProyek').value.trim();
            const desk = document.getElementById('deskripsiProyek').value.trim();
            const tgl = document.getElementById('tenggatProyek').value;
            const modeDes = form.querySelector('input[name="mode_desainer"]:checked')?.value;

            if (!nama) {
                setGalat(2, 'Nama Proyek wajib diisi.');
                return false;
            }
            if (!desk) {
                setGalat(2, 'Deskripsi brief proyek wajib diisi.');
                return false;
            }
            if (!tgl) {
                setGalat(2, 'Tenggat Yang Diinginkan wajib dipilih.');
                return false;
            }
            if (modeDes === 'Pilih Sendiri' && !selectDesainer.value) {
                setGalat(2, 'Pilih Nama Desainer atau ubah pilihan ke Otomatis.');
                return false;
            }
        }

        if (step === 3) {
            const link = document.getElementById('linkReferensi').value.trim();
            if (link && !/^https?:\/\/.+/i.test(link)) {
                setGalat(3, 'Link Referensi harus diawali http:// atau https://.');
                return false;
            }
        }

        return true;
    }

    function pindahStep(targetStep) {
        stepAktif = targetStep;

        if (stepAktif >= 4) isiRingkasan();

        // Ubah judul kartu: "Buat Pesanan" (1-4) -> "Pembayaran" (5) sesuai Wireframe 4
        judulEl.textContent = stepAktif === 5 ? 'Pembayaran' : 'Buat Pesanan';

        panes.forEach((p) => {
            p.classList.toggle('aktif', Number(p.dataset.pane) === stepAktif);
        });

        steps.forEach((s) => {
            const n = Number(s.dataset.stepIndikator);
            s.classList.toggle('aktif', n === stepAktif);
            s.classList.toggle('selesai', n < stepAktif);
        });

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    form.querySelectorAll('[data-lanjut]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!validasiStep(stepAktif)) return;
            if (stepAktif < 5) pindahStep(stepAktif + 1);
        });
    });

    form.querySelectorAll('[data-kembali]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (stepAktif > 1) pindahStep(stepAktif - 1);
        });
    });

    /* ---------------- 5. Submit Pembayaran & Popup Pembayaran Berhasil (S4-2-d) ---------------- */
    function buatNoPesanan() {
        const d = new Date();
        const tgl = `${d.getFullYear()}${String(d.getMonth() + 1).padStart(2, '0')}${String(d.getDate()).padStart(2, '0')}`;
        const acak = String(Math.floor(100 + Math.random() * 900));
        return `VIZ-${tgl}-${acak}`;
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const metode = form.querySelector('input[name="metode_bayar"]:checked')?.value;
        if (!metode) {
            setGalat(5, 'Pilih metode pembayaran terlebih dahulu.');
            return;
        }

        const noPesanan = buatNoPesanan();
        noPesananEl.textContent = noPesanan;

        if (typeof modalSukses.showModal === 'function') {
            modalSukses.showModal();
        } else {
            modalSukses.setAttribute('open', '');
        }
    });

    document.getElementById('btnSalinNoPesanan')?.addEventListener('click', () => {
        navigator.clipboard?.writeText(noPesananEl.textContent.trim()).then(() => {
            Swal.fire({
                toast: true, position: 'top-end', timer: 2000, showConfirmButton: false,
                icon: 'success', title: 'Nomor pesanan disalin.'
            });
        });
    });

    document.getElementById('btnTutupSuksesX')?.addEventListener('click', () => {
        modalSukses.close?.();
    });

    // Inisialisasi awal
    muatOpsiKategori();
    muatPenyediaBayar();
})();
