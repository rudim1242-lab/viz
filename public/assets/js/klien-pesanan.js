/* ==========================================================================
   Viz3D — Modul #4: Memesan dan Membayar Layanan (Terhubung 100% ke Database)
   - S4-2-b : Membuat Pesanan (Langkah 1 - 4)
   - S4-8-a : Memilih Desainer (Otomatis / Pilih Sendiri dari DB users)
   - S4-2-d : Submit Pembayaran Nyata ke Cpesanan@store & Popup Pembayaran Berhasil
   ========================================================================== */
(function () {
    'use strict';

    const root = document.getElementById('halamanBuatPesanan');
    if (!root) return;

    const LAYANAN = JSON.parse(root.dataset.layanan || '[]');
    const OPSI = JSON.parse(root.dataset.opsi || '{}');
    const DESAINER = JSON.parse(root.dataset.desainer || '[]');
    const METODE = JSON.parse(root.dataset.metode || '{}');
    const noPesananSukses = (root.dataset.noPesananSukses || '').trim();
    const apiSnapUrl = (root.dataset.apiSnapUrl || '/api/v1/pembayaran/snap').trim();
    const apiStatusBase = (root.dataset.apiStatusBase || '/api/v1/pembayaran').replace(/\/+$/, '');
    const pembayaranSelesaiUrl = (root.dataset.pembayaranSelesaiUrl || '/pesanan/pembayaran-selesai').trim();
    const pendingNoPesanan = (root.dataset.pendingNoPesanan || '').trim();
    const klienIdLogin = (root.dataset.klienId || '').trim();
    const midtransEnabled = root.dataset.midtransEnabled !== '0';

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
    const btnBayarPesan = document.getElementById('btnBayarPesan');

    const modalSukses = document.getElementById('modalBayarBerhasil');
    const noPesananEl = document.getElementById('nomorPesananHasil');
    const infoPenugasanHasil = document.getElementById('infoPenugasanHasil');
    const namaDesainerHasil = document.getElementById('namaDesainerHasil');
    const statusPengerjaanHasil = document.getElementById('statusPengerjaanHasil');

    const panelStatusMidtrans = document.getElementById('panelStatusMidtrans');
    const judulStatusMidtrans = document.getElementById('judulStatusMidtrans');
    const teksStatusMidtrans = document.getElementById('teksStatusMidtrans');
    const btnCekStatusMidtrans = document.getElementById('btnCekStatusMidtrans');
    const btnBukaUlangSnap = document.getElementById('btnBukaUlangSnap');

    let stepAktif = 1;
    let fileAktif = null;
    let snapTokenAktif = '';
    let noPesananAktif = '';
    let desainerAktif = '';
    let statusPengerjaanAktif = '';

    /* ---------------- Utilitas ---------------- */
    function escapeHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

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

    function layananTerpilih() {
        const idPilih = Number(form.querySelector('input[name="id_layanan"]:checked')?.value || 0);
        return LAYANAN.find((l) => Number(l.id) === idPilih) || null;
    }

    function setGalat(step, pesan) {
        const el = form.querySelector(`[data-galat-step="${step}"]`);
        if (el) el.textContent = pesan || '';
    }

    /* ---------------- 1. Sinkronisasi Kategori -> Layanan DB, Jenis, Format, Desainer DB ---------------- */
    function muatOpsiKategori() {
        const kat = kategoriTerpilih();
        const opsi = OPSI[kat] || { jenis: [], format: [] };
        const daftarLayanan = LAYANAN.filter((l) => l.kategori === kat);

        selectJenis.innerHTML = opsi.jenis
            .map((j) => `<option value="${escapeHtml(j)}">${escapeHtml(j)}</option>`)
            .join('');

        selectFormat.innerHTML = opsi.format
            .map((f) => `<option value="${escapeHtml(f)}">${escapeHtml(f)}</option>`)
            .join('');

        if (daftarLayanan.length === 0) {
            wadahPaket.innerHTML = `
                <div class="p-3 rounded-3 border bg-light text-secondary small" style="grid-column:1 / -1;">
                    Belum ada paket layanan aktif untuk kategori <strong>${escapeHtml(kat)}</strong> di basis data.
                    Tambahkan layanan melalui <strong>Panel Admin &rarr; Kelola Layanan</strong>.
                </div>
            `;
        } else {
            wadahPaket.innerHTML = daftarLayanan.map((l, idx) => `
                <label class="od-pilih">
                    <input type="radio" name="id_layanan" value="${l.id}" ${idx === 0 ? 'checked' : ''}>
                    <span class="od-kotak od-paket">
                        <strong>${escapeHtml(l.nama)}</strong>
                        <span class="harga">${formatRupiah(l.harga)}</span>
                        <small>${escapeHtml(l.ket)} (${l.estimasi} hari)</small>
                    </span>
                </label>
            `).join('');
        }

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

        const cocok = DESAINER.filter((d) => Array.isArray(d.spesialisasi) && d.spesialisasi.includes(kat));
        selectDesainer.disabled = false;

        if (cocok.length === 0) {
            selectDesainer.innerHTML = '<option value="">Belum ada desainer tersedia (akan masuk antrean)</option>';
            infoDesainer.textContent = 'Belum ada desainer aktif dengan spesialisasi ' + kat + '. Pesanan akan otomatis masuk antrean Admin.';
            return;
        }

        selectDesainer.innerHTML =
            '<option value="">-- Pilih Nama Desainer --</option>' +
            cocok.map((d) => {
                const penuh = d.status === 'Penuh';
                return `<option value="${d.id}" data-nama="${escapeHtml(d.nama)}" ${penuh ? 'disabled' : ''}>${escapeHtml(d.nama)} (${escapeHtml(d.status)} • Beban ${escapeHtml(d.beban)})</option>`;
            }).join('');

        infoDesainer.textContent = 'Menampilkan desainer aktif spesialisasi ' + kat + ' dari database. Desainer berstatus Penuh tidak dapat dipilih.';
    }

    form.querySelectorAll('input[name="kategori"]').forEach((r) => {
        r.addEventListener('change', muatOpsiKategori);
    });

    form.querySelectorAll('input[name="mode_desainer"]').forEach((r) => {
        r.addEventListener('change', muatOpsiDesainer);
    });

    /* ---------------- 2. Unggah File Referensi (JPG/PNG/PDF, Tersinkron ke Input Form) ---------------- */
    function renderDaftarFile() {
        if (!fileAktif) {
            listFile.innerHTML = '';
            return;
        }
        listFile.innerHTML = `
            <li>
                <i class="fa-regular fa-file-lines" style="color:var(--oranye);"></i>
                <span class="nama" title="${escapeHtml(fileAktif.name)}">${escapeHtml(fileAktif.name)}</span>
                <span class="ukuran">${formatUkuran(fileAktif.size)}</span>
                <button type="button" data-hapus-ref="0" aria-label="Hapus file">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </li>
        `;
    }

    function setFileReferensi(file) {
        if (!file) return;
        const ekstensiValid = /\.(jpe?g|png|pdf)$/i;
        if (!ekstensiValid.test(file.name)) {
            Swal.fire({
                toast: true, position: 'top-end', timer: 2800, showConfirmButton: false,
                icon: 'warning', title: 'Format file referensi harus JPG, PNG, atau PDF.'
            });
            inputFile.value = '';
            return;
        }
        if (file.size > 10 * 1024 * 1024) {
            Swal.fire({
                toast: true, position: 'top-end', timer: 2800, showConfirmButton: false,
                icon: 'warning', title: `File "${file.name}" melebihi batas 10 MB.`
            });
            inputFile.value = '';
            return;
        }

        fileAktif = file;

        // Sinkronkan ke inputFile agar terkirim pada form POST multipart
        if (typeof DataTransfer !== 'undefined') {
            const dt = new DataTransfer();
            dt.items.add(file);
            inputFile.files = dt.files;
        }
        renderDaftarFile();
    }

    inputFile.addEventListener('change', () => {
        if (inputFile.files && inputFile.files[0]) {
            setFileReferensi(inputFile.files[0]);
        }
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
        if (e.dataTransfer?.files?.[0]) setFileReferensi(e.dataTransfer.files[0]);
    });

    listFile.addEventListener('click', (e) => {
        if (!e.target.closest('[data-hapus-ref]')) return;
        fileAktif = null;
        inputFile.value = '';
        renderDaftarFile();
    });

    /* ---------------- 3. Ringkasan Pesanan (Langkah 4) & Pembayaran (Langkah 5) ---------------- */
    function isiRingkasan() {
        const kat = kategoriTerpilih();
        const lay = layananTerpilih();
        const modeDes = form.querySelector('input[name="mode_desainer"]:checked')?.value || 'Otomatis';
        const optTerpilih = selectDesainer.options[selectDesainer.selectedIndex];
        const namaDes = modeDes === 'Pilih Sendiri' && selectDesainer.value
            ? (optTerpilih?.dataset?.nama || optTerpilih?.textContent || 'Dipilih Sendiri')
            : 'Otomatis (Dipilihkan Sistem)';

        document.getElementById('ringkasLayanan').textContent = lay ? `${kat} — ${lay.nama}` : kat;
        document.getElementById('ringkasNama').textContent = document.getElementById('namaProyek').value.trim() || '-';
        document.getElementById('ringkasJenis').textContent = selectJenis.value || '-';
        document.getElementById('ringkasDeadline').textContent = formatTanggal(document.getElementById('tenggatProyek').value);
        document.getElementById('ringkasFile').textContent = fileAktif ? fileAktif.name : 'Tidak ada file diunggah';
        document.getElementById('ringkasLink').textContent = document.getElementById('linkReferensi').value.trim() || '-';
        document.getElementById('ringkasFormat').textContent = selectFormat.value || '-';
        document.getElementById('ringkasDesainer').textContent = namaDes;

        const hargaFmt = formatRupiah(lay ? lay.harga : 0);
        document.getElementById('ringkasTotal').textContent = hargaFmt;
        totalFinalEl.textContent = hargaFmt;
    }

    function muatPenyediaBayar() {
        const metode = form.querySelector('input[name="metode_bayar"]:checked')?.value || 'Transfer Bank';
        const daftar = METODE[metode] || [];

        if (metode === 'QRIS') {
            grupPenyedia.hidden = true;
            kotakQris.hidden = false;
            selectPenyedia.innerHTML = `<option value="${escapeHtml(daftar[0] || 'QRIS')}">${escapeHtml(daftar[0] || 'QRIS')}</option>`;
        } else {
            grupPenyedia.hidden = false;
            kotakQris.hidden = true;
            selectPenyedia.innerHTML = daftar.map((o) => `<option value="${escapeHtml(o)}">${escapeHtml(o)}</option>`).join('');
        }
    }

    form.querySelectorAll('input[name="metode_bayar"]').forEach((r) => {
        r.addEventListener('change', muatPenyediaBayar);
    });

    /* ---------------- 4. Navigasi & Validasi Stepper 1 - 5 ---------------- */
    function validasiStep(step) {
        setGalat(step, '');

        if (step === 1) {
            if (!selectJenis.value || !layananTerpilih()) {
                setGalat(1, 'Pilih kategori, jenis pekerjaan, dan paket layanan aktif terlebih dahulu.');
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
            if (modeDes === 'Pilih Sendiri' && !selectDesainer.value && DESAINER.length > 0) {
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

    /* ---------------- 5. Integrasi REST API Midtrans Snap Sandbox (/api/v1/pembayaran/...) ---------------- */
    function tampilkanModalSukses(noPesanan, namaDesainer, statusPengerjaan) {
        if (panelStatusMidtrans) panelStatusMidtrans.hidden = true;
        if (noPesananEl) noPesananEl.textContent = noPesanan || '-';
        if (namaDesainerHasil) namaDesainerHasil.textContent = namaDesainer || 'Antrean Penugasan Admin';
        if (statusPengerjaanHasil) statusPengerjaanHasil.textContent = statusPengerjaan || 'Antrean';
        if (infoPenugasanHasil) infoPenugasanHasil.hidden = false;

        if (modalSukses) {
            if (typeof modalSukses.showModal === 'function') {
                if (!modalSukses.open) modalSukses.showModal();
            } else {
                modalSukses.setAttribute('open', '');
            }
        }
    }

    function tampilkanPanelStatus(judul, teks) {
        if (!panelStatusMidtrans) return;
        panelStatusMidtrans.hidden = false;
        if (judulStatusMidtrans) judulStatusMidtrans.textContent = judul;
        if (teksStatusMidtrans) teksStatusMidtrans.textContent = teks;
    }

    function pulihkanTombolBayar() {
        if (!btnBayarPesan) return;
        btnBayarPesan.disabled = false;
        btnBayarPesan.textContent = 'Bayar dan Pesan';
    }

    async function cekStatusKeServer(otomatisDariSukses) {
        if (!noPesananAktif) return;

        if (btnCekStatusMidtrans) {
            btnCekStatusMidtrans.disabled = true;
            btnCekStatusMidtrans.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Memeriksa...';
        }

        try {
            const url = `${apiStatusBase}/${encodeURIComponent(noPesananAktif)}/status`;
            const res = await fetch(url, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
            });
            const json = await res.json().catch(() => ({}));
            const d = json.data || {};

            if (res.ok && json.status === 'success' && d.lunas) {
                tampilkanModalSukses(
                    d.no_pesanan || noPesananAktif,
                    d.desainer || desainerAktif,
                    d.status_pengerjaan || statusPengerjaanAktif
                );
                return;
            }

            if (otomatisDariSukses) {
                tampilkanModalSukses(
                    d.no_pesanan || noPesananAktif,
                    d.desainer || desainerAktif,
                    d.status_pengerjaan || statusPengerjaanAktif
                );
                return;
            }

            const pesan = json.message || 'Pembayaran masih menunggu konfirmasi Midtrans.';
            tampilkanPanelStatus('Menunggu Pembayaran (' + noPesananAktif + ')', pesan);
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'info',
                    title: 'Status Pembayaran',
                    text: pesan,
                    confirmButtonText: 'Mengerti',
                });
            }
        } catch (err) {
            const pesanErr = 'Gagal memeriksa status pembayaran ke server. Coba beberapa saat lagi.';
            tampilkanPanelStatus('Gagal Memeriksa Status', pesanErr);
        } finally {
            if (btnCekStatusMidtrans) {
                btnCekStatusMidtrans.disabled = false;
                btnCekStatusMidtrans.innerHTML = '<i class="fa-solid fa-rotate me-1"></i> Cek Status Pembayaran';
            }
        }
    }

    function tampilkanSwalStatusMidtrans(icon, judul, teks) {
        if (typeof Swal === 'undefined') return;
        Swal.fire({
            icon: icon,
            title: judul,
            text: teks,
            showDenyButton: true,
            showCancelButton: true,
            confirmButtonText: 'Cek Status Pembayaran',
            denyButtonText: 'Lanjutkan Pembayaran',
            cancelButtonText: 'Tutup',
            confirmButtonColor: '#00B7CD',
            denyButtonColor: '#FF8C00',
        }).then((result) => {
            if (result.isConfirmed) {
                cekStatusKeServer(false);
            } else if (result.isDenied) {
                bukaPopupSnap();
            }
        });
    }

    function bukaPopupSnap() {
        if (!snapTokenAktif) {
            setGalat(5, 'Snap Token belum tersedia. Silakan klik "Bayar dan Pesan" kembali.');
            return;
        }

        if (typeof window.snap === 'undefined' || typeof window.snap.pay !== 'function') {
            setGalat(5, 'Library Midtrans Snap (snap.js) gagal dimuat. Periksa koneksi internet dan MIDTRANS_CLIENT_KEY.');
            tampilkanPanelStatus(
                'Menunggu Pembayaran (' + noPesananAktif + ')',
                'Script Midtrans Snap belum termuat. Anda dapat memeriksa status atau memuat ulang halaman.'
            );
            pulihkanTombolBayar();
            return;
        }

        window.snap.pay(snapTokenAktif, {
            onSuccess: async function (result) {
                const orderId = (result && result.order_id) ? String(result.order_id).trim() : noPesananAktif;
                if (orderId) {
                    try {
                        await fetch(`${apiStatusBase}/${encodeURIComponent(orderId)}/status`, {
                            method: 'GET',
                            headers: { 'Accept': 'application/json' },
                        });
                    } catch (e) {
                        // Tetap lanjutkan redirect agar server memverifikasi ulang pada /pesanan/pembayaran-selesai
                    }
                    window.location.href = `${pembayaranSelesaiUrl}?order_id=${encodeURIComponent(orderId)}`;
                    return;
                }
                cekStatusKeServer(true);
                pulihkanTombolBayar();
            },
            onPending: function () {
                const judul = 'Menunggu Pembayaran (' + noPesananAktif + ')';
                const teks = 'Pesanan Anda telah tersimpan. Selesaikan pembayaran sesuai instruksi Midtrans, lalu klik "Cek Status Pembayaran".';
                tampilkanPanelStatus(judul, teks);
                pulihkanTombolBayar();
                tampilkanSwalStatusMidtrans('warning', judul, teks);
            },
            onError: function (result) {
                const judul = 'Pembayaran Belum Berhasil (' + noPesananAktif + ')';
                const teks = result?.status_message || 'Terjadi kendala saat memproses pembayaran di Midtrans.';
                tampilkanPanelStatus(judul, teks);
                pulihkanTombolBayar();
                tampilkanSwalStatusMidtrans('error', judul, teks);
            },
            onClose: function () {
                const judul = 'Popup Pembayaran Ditutup (' + noPesananAktif + ')';
                const teks = 'Anda menutup jendela pembayaran sebelum selesai. Klik "Lanjutkan Pembayaran" atau "Cek Status Pembayaran" bila sudah transfer.';
                tampilkanPanelStatus(judul, teks);
                pulihkanTombolBayar();
                tampilkanSwalStatusMidtrans('warning', judul, teks);
            },
        });
    }

    btnCekStatusMidtrans?.addEventListener('click', () => cekStatusKeServer(false));
    btnBukaUlangSnap?.addEventListener('click', () => bukaPopupSnap());

    form.addEventListener('submit', async (e) => {
        setGalat(5, '');

        const metode = form.querySelector('input[name="metode_bayar"]:checked')?.value;
        const lay = layananTerpilih();
        if (!metode || !lay) {
            e.preventDefault();
            setGalat(5, 'Pastikan paket layanan dan metode pembayaran sudah dipilih.');
            return;
        }

        if (!midtransEnabled) {
            if (btnBayarPesan) {
                btnBayarPesan.disabled = true;
                btnBayarPesan.textContent = 'Memproses...';
            }
            return;
        }

        e.preventDefault();

        if (btnBayarPesan) {
            btnBayarPesan.disabled = true;
            btnBayarPesan.textContent = 'Menghubungkan Midtrans...';
        }

        const modeDesainer = form.querySelector('input[name="mode_desainer"]:checked')?.value || 'Otomatis';
        const dataObj = {
            id_layanan: Number(lay.id),
            kategori: kategoriTerpilih(),
            jenis_pekerjaan: selectJenis.value || '',
            nama_proyek: document.getElementById('namaProyek').value.trim(),
            deskripsi: document.getElementById('deskripsiProyek').value.trim(),
            tenggat: document.getElementById('tenggatProyek').value,
            format_hasil: selectFormat.value || '',
            mode_desainer: modeDesainer,
            id_desainer: modeDesainer === 'Pilih Sendiri' && selectDesainer.value ? Number(selectDesainer.value) : null,
            id_klien: klienIdLogin ? Number(klienIdLogin) : null,
            link_referensi: document.getElementById('linkReferensi').value.trim() || null,
            metode_bayar: metode,
            penyedia_bayar: selectPenyedia.value || metode,
        };

        try {
            let fetchOptions;
            if (fileAktif) {
                const fd = new FormData();
                Object.entries(dataObj).forEach(([k, v]) => {
                    if (v !== null && v !== undefined && v !== '') fd.append(k, String(v));
                });
                fd.append('file_referensi', fileAktif);
                fetchOptions = {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' },
                    body: fd,
                };
            } else {
                fetchOptions = {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(dataObj),
                };
            }

            const res = await fetch(apiSnapUrl, fetchOptions);
            const json = await res.json().catch(() => ({}));

            if (!res.ok || json.status !== 'success' || !json.data?.snap_token) {
                let pesan = (typeof json.message === 'string' && json.message.trim() !== '')
                    ? json.message.trim()
                    : 'Gagal membuat transaksi Midtrans (HTTP ' + res.status + ').';

                if (json.errors && typeof json.errors === 'object') {
                    const pertama = Object.values(json.errors).flat()[0];
                    if (pertama) pesan = pertama;
                } else if (Array.isArray(json.data?.error_messages) && json.data.error_messages.length > 0) {
                    const detailMidtrans = json.data.error_messages.join('; ');
                    if (!pesan.includes(detailMidtrans)) {
                        pesan += ' — ' + detailMidtrans;
                    }
                }

                setGalat(5, pesan);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Transaksi Midtrans Gagal',
                        text: pesan,
                        confirmButtonText: 'Mengerti',
                    });
                }
                pulihkanTombolBayar();
                return;
            }

            snapTokenAktif = json.data.snap_token;
            noPesananAktif = json.data.no_pesanan || '';
            desainerAktif = json.data.desainer || 'Antrean Penugasan Admin';
            statusPengerjaanAktif = json.data.status_pengerjaan || 'Antrean';

            bukaPopupSnap();
        } catch (err) {
            const pesan = 'Tidak dapat terhubung ke endpoint API pembayaran (/api/v1/pembayaran/snap).';
            setGalat(5, pesan);
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Koneksi Gagal',
                    text: pesan,
                    confirmButtonText: 'Mengerti',
                });
            }
            pulihkanTombolBayar();
        }
    });

    /* ---------------- 6. Tampilkan Popup Pembayaran Berhasil / Pending dari Flash Session DB ---------------- */
    if (noPesananSukses && modalSukses) {
        if (noPesananEl) noPesananEl.textContent = noPesananSukses;
        if (typeof modalSukses.showModal === 'function') {
            modalSukses.showModal();
        } else {
            modalSukses.setAttribute('open', '');
        }
    } else if (pendingNoPesanan && typeof Swal !== 'undefined') {
        noPesananAktif = pendingNoPesanan;
        Swal.fire({
            icon: 'warning',
            title: 'Menunggu Pembayaran (' + pendingNoPesanan + ')',
            text: 'Pembayaran untuk pesanan ini masih berstatus PENDING di Midtrans. Klik "Cek Status Pembayaran" setelah Anda menyelesaikan transaksi.',
            showCancelButton: true,
            confirmButtonText: 'Cek Status Pembayaran',
            cancelButtonText: 'Tutup',
            confirmButtonColor: '#00B7CD',
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = `${pembayaranSelesaiUrl}?order_id=${encodeURIComponent(pendingNoPesanan)}`;
            }
        });
    }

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
