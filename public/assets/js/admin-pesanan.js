/* ==========================================================================
   Viz3D — Modul #5: Mengelola Pesanan Admin (Wireframe 5, Vanilla JS)
   - S2-1-a : Melihat Pesanan Baru (Kartu Antrean/Baru, cari, filter, Detail)
   - S2-1-d : Mengubah Penugasan & Menugaskan Pesanan Antrean
   - S2-4-a : Memperbarui Status Pesanan (Ubah Riwayat + log timeline)
   - S2-4-c : Memantau Status Pesanan (5 kartu ringkasan + counter otomatis)
   ========================================================================== */
(function () {
    'use strict';

    const root = document.getElementById('halamanAdminPesanan');
    if (!root) return;

    const DESAINER = JSON.parse(root.dataset.desainer || '[]');
    const tbody = document.getElementById('tbodyPesananAdmin');
    const inputCari = document.getElementById('cariPesananAdmin');
    const selectKat = document.getElementById('filterKategoriPesanan');
    const totalEl = document.getElementById('totalPesananAdmin');
    const kosongEl = document.getElementById('kosongPesananAdmin');
    const kartuFilter = [...document.querySelectorAll('#kartuFilterStatusPesanan [data-filter-status]')];

    const modalDetail = document.getElementById('modalDetailPesanan');
    const modalUbah = document.getElementById('modalUbahRiwayat');
    const modalTugas = document.getElementById('modalTugaskanDesainer');
    const formUbah = document.getElementById('formUbahRiwayat');
    const formTugas = document.getElementById('formTugaskanDesainer');

    let statusFilterAktif = 'Semua';
    let barisAktif = null;

    /* ---------------- Utilitas ---------------- */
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

    function kelasStatus(st) {
        if (st === 'Dikerjakan') return 'dikerjakan';
        if (st === 'Revisi') return 'revisi';
        if (st === 'Selesai') return 'selesai';
        return 'menunggu';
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

    function toastSukses(judul, pesan) {
        Swal.fire({
            toast: true, position: 'top-end', timer: 2800, timerProgressBar: true,
            showConfirmButton: false, icon: 'success', title: judul, text: pesan || ''
        });
    }

    document.querySelectorAll('.ad-dlg').forEach((dlg) => {
        dlg.querySelectorAll('[data-tutup-dlg]').forEach((btn) => {
            btn.addEventListener('click', () => tutupDialog(dlg));
        });
        dlg.addEventListener('click', (e) => {
            if (e.target === dlg) tutupDialog(dlg);
        });
    });

    /* ---------------- 1. Hitung 5 Kartu Ringkasan & Saring Tabel (S2-1-a & S2-4-c) ---------------- */
    function hitungKartuStatus() {
        const baris = [...tbody.querySelectorAll('tr')];
        const hitung = {
            'Semua': baris.length,
            'Antrean/Baru': 0,
            'Dikerjakan': 0,
            'Revisi': 0,
            'Melewati Deadline': 0
        };

        baris.forEach((tr) => {
            const st = tr.dataset.status;
            const lewat = tr.dataset.lewat === '1';
            if (st === 'Antrean/Baru') hitung['Antrean/Baru']++;
            if (st === 'Dikerjakan') hitung['Dikerjakan']++;
            if (st === 'Revisi') hitung['Revisi']++;
            if (lewat && st !== 'Selesai') hitung['Melewati Deadline']++;
        });

        Object.entries(hitung).forEach(([k, v]) => {
            const el = document.querySelector(`[data-count="${k}"]`);
            if (el) el.textContent = v;
        });
    }

    function saringPesanan() {
        const kata = inputCari.value.trim().toLowerCase();
        const kat = selectKat.value;
        let tampil = 0;

        [...tbody.querySelectorAll('tr')].forEach((tr) => {
            const st = tr.dataset.status;
            const lewat = tr.dataset.lewat === '1';
            const teks = `${tr.dataset.no} ${tr.dataset.klien} ${tr.dataset.layanan} ${tr.dataset.proyek} ${tr.dataset.desainer} ${st}`.toLowerCase();

            let cocokStatus = true;
            if (statusFilterAktif === 'Melewati Deadline') {
                cocokStatus = lewat && st !== 'Selesai';
            } else if (statusFilterAktif !== 'Semua') {
                cocokStatus = st === statusFilterAktif;
            }

            const cocok = cocokStatus && (!kat || tr.dataset.kategori === kat) && (!kata || teks.includes(kata));
            tr.hidden = !cocok;
            if (cocok) tampil++;
        });

        totalEl.textContent = tampil;
        kosongEl.hidden = tampil > 0;
    }

    kartuFilter.forEach((btn) => {
        btn.addEventListener('click', () => {
            statusFilterAktif = btn.dataset.filterStatus;
            kartuFilter.forEach((k) => k.setAttribute('aria-pressed', k === btn ? 'true' : 'false'));
            saringPesanan();
        });
    });

    inputCari.addEventListener('input', saringPesanan);
    selectKat.addEventListener('change', saringPesanan);

    /* ---------------- 2. Modal DETAIL PESANAN (No. Pesanan) ---------------- */
    function renderDetailPesanan(tr) {
        const d = tr.dataset;
        const riwayat = JSON.parse(d.riwayat || '[]');

        document.getElementById('detNoPesanan').textContent = d.no;
        document.getElementById('detKlien').textContent = d.klien;
        document.getElementById('detLayanan').textContent = `${d.layanan} (${d.kategori}) — ${d.proyek}`;
        document.getElementById('detHarga').textContent = d.harga;
        document.getElementById('detStatusBayar').textContent = d.bayar;
        document.getElementById('detDeadline').textContent = d.deadline + (d.lewat === '1' && d.status !== 'Selesai' ? ' (Melewati Deadline)' : '');
        document.getElementById('detDesainer').textContent = d.desainer || 'Belum Ditugaskan';
        document.getElementById('detDeskripsi').textContent = d.deskripsi;
        document.getElementById('detReferensi').textContent = d.referensi || 'Tidak ada file';

        document.getElementById('detRiwayatList').innerHTML = riwayat.map((r, idx) => `
            <li class="${idx === 0 ? 'sekarang' : ''}">
                <strong>${escapeHtml(r.status)}</strong>
                <small>${escapeHtml(r.waktu)} — ${escapeHtml(r.ket)}</small>
            </li>
        `).join('');
    }

    tbody.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-lihat-detail]');
        if (!btn) return;
        barisAktif = btn.closest('tr');
        if (!barisAktif) return;

        renderDetailPesanan(barisAktif);
        bukaDialog(modalDetail);
    });

    document.getElementById('btnUnduhRefAdmin')?.addEventListener('click', () => {
        if (!barisAktif) return;
        toastSukses('Mengunduh File Referensi', barisAktif.dataset.referensi);
    });

    /* ---------------- 3. Sub-Modal Ubah Riwayat / Status (S2-4-a) ---------------- */
    document.getElementById('btnBukaUbahRiwayat').addEventListener('click', () => {
        if (!barisAktif) return;
        const statusKini = barisAktif.dataset.status;

        document.getElementById('statusSaatIniInput').value = statusKini;
        document.getElementById('catatanStatusBaru').value = '';
        formUbah.querySelectorAll('input[name="status_baru"]').forEach((r) => {
            r.checked = r.value === statusKini;
        });

        bukaDialog(modalUbah);
    });

    formUbah.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!barisAktif) return;

        const statusBaru = formUbah.querySelector('input[name="status_baru"]:checked')?.value;
        if (!statusBaru) return;

        const catatan = document.getElementById('catatanStatusBaru').value.trim()
            || `Admin memperbarui status pesanan menjadi ${statusBaru}.`;

        barisAktif.dataset.status = statusBaru;
        const badgeSel = barisAktif.querySelector('[data-sel-status]');
        if (badgeSel) {
            badgeSel.textContent = statusBaru;
            badgeSel.className = 'ad-st ' + kelasStatus(statusBaru);
        }

        if (statusBaru === 'Selesai') {
            barisAktif.classList.remove('lewat');
        }

        // Tambah log baru ke Riwayat Status
        const riwayat = JSON.parse(barisAktif.dataset.riwayat || '[]');
        riwayat.unshift({ waktu: waktuSekarang(), status: statusBaru, ket: catatan });
        barisAktif.dataset.riwayat = JSON.stringify(riwayat);

        tutupDialog(modalUbah);
        renderDetailPesanan(barisAktif);
        hitungKartuStatus();
        saringPesanan();

        toastSukses(
            'Status Pesanan Diperbarui',
            `${barisAktif.dataset.no} sekarang berstatus "${statusBaru}". Notifikasi dikirim ke Klien.`
        );
    });

    /* ---------------- 4. Sub-Modal TUGASKAN / UBAH PENUGASAN (S2-1-d) ---------------- */
    document.getElementById('btnBukaTugaskan').addEventListener('click', () => {
        if (!barisAktif) return;
        const d = barisAktif.dataset;

        document.getElementById('tugasNoPesanan').value = d.no;
        document.getElementById('tugasKategori').value = d.kategori;
        document.getElementById('tugasStatusBayar').value = d.bayar;

        const selectDes = document.getElementById('pilihDesainerTugas');
        const cocok = DESAINER.filter((ds) => ds.spesialisasi.includes(d.kategori));

        selectDes.innerHTML =
            '<option value="">-- Pilih Desainer Tersedia --</option>' +
            cocok.map((ds) => {
                const penuh = ds.status === 'Penuh';
                const dipilih = ds.nama === d.desainer ? 'selected' : '';
                return `<option value="${escapeHtml(ds.nama)}" ${penuh ? 'disabled' : ''} ${dipilih}>${escapeHtml(ds.nama)} (${ds.status} • Beban ${ds.beban})</option>`;
            }).join('');

        bukaDialog(modalTugas);
    });

    formTugas.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!barisAktif) return;

        const desainerBaru = document.getElementById('pilihDesainerTugas').value;
        if (!desainerBaru) {
            Swal.fire({
                icon: 'warning',
                title: 'Pilih Desainer',
                text: 'Silakan pilih salah satu desainer yang tersedia sesuai kategori keahlian.',
                confirmButtonText: 'Mengerti'
            });
            return;
        }

        const desainerLama = barisAktif.dataset.desainer;
        barisAktif.dataset.desainer = desainerBaru;

        const selDes = barisAktif.querySelector('[data-sel-desainer]');
        if (selDes) {
            selDes.innerHTML = `<strong>${escapeHtml(desainerBaru)}</strong>`;
        }

        // Bila pesanan sebelumnya Antrean/Baru, otomatis ubah ke Dikerjakan
        if (barisAktif.dataset.status === 'Antrean/Baru') {
            barisAktif.dataset.status = 'Dikerjakan';
            const badgeSel = barisAktif.querySelector('[data-sel-status]');
            if (badgeSel) {
                badgeSel.textContent = 'Dikerjakan';
                badgeSel.className = 'ad-st dikerjakan';
            }
        }

        const ketTugas = desainerLama
            ? `Admin mengalihkan penugasan dari ${desainerLama} ke ${desainerBaru}.`
            : `Admin menugaskan pesanan antrean kepada ${desainerBaru}.`;

        const riwayat = JSON.parse(barisAktif.dataset.riwayat || '[]');
        riwayat.unshift({ waktu: waktuSekarang(), status: barisAktif.dataset.status, ket: ketTugas });
        barisAktif.dataset.riwayat = JSON.stringify(riwayat);

        tutupDialog(modalTugas);
        renderDetailPesanan(barisAktif);
        hitungKartuStatus();
        saringPesanan();

        toastSukses(
            'Penugasan Desainer Disimpan',
            `${barisAktif.dataset.no} ditugaskan ke ${desainerBaru}. Notifikasi tugas baru terkirim.`
        );
    });

    // Inisialisasi awal
    hitungKartuStatus();
    saringPesanan();
})();
