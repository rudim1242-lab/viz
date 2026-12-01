/* ==========================================================================
   Viz3D — Modul #5: Mengelola Pesanan Admin (Terhubung 100% ke Database MySQL)
   - S2-1-a : Melihat Pesanan Baru (Kartu Antrean/Baru, cari, filter, Detail)
   - S2-1-d : Mengubah Penugasan & Menugaskan Pesanan Antrean -> PUT /admin/pesanan/{id}/tugaskan
   - S2-4-a : Memperbarui Status Pesanan -> PUT /admin/pesanan/{id}/status
   - S2-4-c : Memantau Status, Verifikasi Pembayaran, & Pembatalan/Refund
   ========================================================================== */
(function () {
    'use strict';

    const root = document.getElementById('halamanAdminPesanan');
    if (!root) return;

    const DESAINER = JSON.parse(root.dataset.desainer || '[]');
    const URL_STATUS = root.dataset.urlStatus || '';
    const URL_TUGASKAN = root.dataset.urlTugaskan || '';
    const URL_PEMBAYARAN = root.dataset.urlPembayaran || '';
    const URL_BATAL = root.dataset.urlBatal || '';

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

    const formVerifBayar = document.getElementById('formVerifikasiBayarAdmin');
    const inputAksiBayar = document.getElementById('inputAksiBayarAdmin');
    const inputCatatanBayar = document.getElementById('inputCatatanBayarAdmin');
    const aksiVerifikasiBayar = document.getElementById('aksiVerifikasiBayar');

    const formBatalPesanan = document.getElementById('formBatalPesananAdmin');
    const inputAlasanBatal = document.getElementById('inputAlasanBatalAdmin');
    const inputRefund = document.getElementById('inputRefundAdmin');
    const btnBatalkanPesanan = document.getElementById('btnBatalkanPesanan');

    const btnUnduhRef = document.getElementById('btnUnduhRefAdmin');
    const btnLinkRef = document.getElementById('btnLinkRefAdmin');

    let statusFilterAktif = 'Semua';
    let barisAktif = null;

    /* ---------------- Utilitas ---------------- */
    function escapeHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

    function bangunUrl(template, id) {
        return template.replace('__ID__', encodeURIComponent(String(id)));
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
            if (lewat && st !== 'Selesai' && st !== 'Batal') hitung['Melewati Deadline']++;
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
                cocokStatus = lewat && st !== 'Selesai' && st !== 'Batal';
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
        document.getElementById('detDeadline').textContent = d.deadline + (d.lewat === '1' && d.status !== 'Selesai' && d.status !== 'Batal' ? ' (Melewati Deadline)' : '');
        document.getElementById('detDesainer').textContent = d.desainer || 'Belum Ditugaskan';
        document.getElementById('detDeskripsi').textContent = d.deskripsi || '-';
        document.getElementById('detReferensi').textContent = d.referensi || 'Tidak ada file referensi';

        // Tautan file & link referensi nyata
        if (btnUnduhRef) {
            if (d.referensiUrl) {
                btnUnduhRef.href = d.referensiUrl;
                btnUnduhRef.hidden = false;
            } else {
                btnUnduhRef.href = '#';
                btnUnduhRef.hidden = true;
            }
        }
        if (btnLinkRef) {
            if (d.linkReferensi) {
                btnLinkRef.href = d.linkReferensi;
                btnLinkRef.hidden = false;
            } else {
                btnLinkRef.href = '#';
                btnLinkRef.hidden = true;
            }
        }

        // Tampilkan tombol verifikasi pembayaran bila belum Lunas dan belum Batal
        if (aksiVerifikasiBayar) {
            const belumLunas = d.bayarRaw !== 'Lunas' && d.bayarRaw !== 'Refund' && d.status !== 'Batal';
            aksiVerifikasiBayar.hidden = !belumLunas;
        }

        // Tampilkan tombol batalkan / refund bila pesanan belum Selesai & belum Batal
        if (btnBatalkanPesanan) {
            const bisaBatal = d.status !== 'Selesai' && d.status !== 'Batal';
            btnBatalkanPesanan.hidden = !bisaBatal;
        }

        const wadahRiwayat = document.getElementById('detRiwayatList');
        if (riwayat.length === 0) {
            wadahRiwayat.innerHTML = '<li><strong>Belum ada riwayat</strong><small>Riwayat perubahan status akan tercatat di sini.</small></li>';
        } else {
            wadahRiwayat.innerHTML = riwayat.map((r, idx) => `
                <li class="${idx === 0 ? 'sekarang' : ''}">
                    <strong>${escapeHtml(r.status)}</strong>
                    <small>${escapeHtml(r.waktu)} — ${escapeHtml(r.ket)}</small>
                </li>
            `).join('');
        }
    }

    tbody.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-lihat-detail]');
        if (!btn) return;
        barisAktif = btn.closest('tr');
        if (!barisAktif) return;

        renderDetailPesanan(barisAktif);
        bukaDialog(modalDetail);
    });

    /* ---------------- 3. Sub-Modal Ubah Riwayat / Status (S2-4-a -> MySQL) ---------------- */
    document.getElementById('btnBukaUbahRiwayat')?.addEventListener('click', () => {
        if (!barisAktif) return;
        const id = barisAktif.dataset.id;
        const statusKini = barisAktif.dataset.status;

        formUbah.action = bangunUrl(URL_STATUS, id);
        document.getElementById('statusSaatIniInput').value = statusKini;
        document.getElementById('catatanStatusBaru').value = '';
        formUbah.querySelectorAll('input[name="status_baru"]').forEach((r) => {
            r.checked = r.value === statusKini;
        });

        bukaDialog(modalUbah);
    });

    formUbah?.addEventListener('submit', (e) => {
        const statusBaru = formUbah.querySelector('input[name="status_baru"]:checked')?.value;
        if (!statusBaru) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Pilih Status Baru',
                text: 'Silakan pilih salah satu status pengerjaan baru sebelum menyimpan.',
                confirmButtonText: 'Mengerti'
            });
        }
    });

    /* ---------------- 4. Sub-Modal TUGASKAN / UBAH PENUGASAN (S2-1-d -> MySQL) ---------------- */
    document.getElementById('btnBukaTugaskan')?.addEventListener('click', () => {
        if (!barisAktif) return;
        const d = barisAktif.dataset;

        formTugas.action = bangunUrl(URL_TUGASKAN, d.id);
        document.getElementById('tugasNoPesanan').value = d.no;
        document.getElementById('tugasKategori').value = d.kategori;
        document.getElementById('tugasStatusBayar').value = d.bayar;

        const selectDes = document.getElementById('pilihDesainerTugas');
        const cocok = DESAINER.filter((ds) => Array.isArray(ds.spesialisasi) && ds.spesialisasi.includes(d.kategori));
        const daftarOpsi = cocok.length > 0 ? cocok : DESAINER;

        if (daftarOpsi.length === 0) {
            selectDes.innerHTML = '<option value="">Belum ada akun desainer aktif di database</option>';
        } else {
            selectDes.innerHTML =
                '<option value="">-- Pilih Desainer Tersedia --</option>' +
                daftarOpsi.map((ds) => {
                    const penuh = ds.status === 'Penuh';
                    const dipilih = String(ds.id) === String(d.idDesainer) ? 'selected' : '';
                    return `<option value="${ds.id}" ${penuh && !dipilih ? 'disabled' : ''} ${dipilih}>${escapeHtml(ds.nama)} (${escapeHtml(ds.status)} • Beban ${escapeHtml(ds.beban)})</option>`;
                }).join('');
        }

        bukaDialog(modalTugas);
    });

    formTugas?.addEventListener('submit', (e) => {
        const idDesainer = document.getElementById('pilihDesainerTugas').value;
        if (!idDesainer) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Pilih Desainer',
                text: 'Silakan pilih salah satu desainer yang tersedia sesuai kategori keahlian.',
                confirmButtonText: 'Mengerti'
            });
        }
    });

    /* ---------------- 5. Verifikasi Pembayaran (Konfirmasi Lunas / Tolak -> MySQL) ---------------- */
    function prosesVerifikasiBayar(aksi) {
        if (!barisAktif || !formVerifBayar) return;
        const d = barisAktif.dataset;
        const isLunas = aksi === 'lunas';

        tutupDialog(modalDetail);
        Swal.fire({
            icon: isLunas ? 'question' : 'warning',
            title: isLunas ? `Konfirmasi Lunas (${d.no})?` : `Tolak Pembayaran (${d.no})?`,
            text: isLunas
                ? 'Status pembayaran akan diperbarui menjadi Lunas & Terverifikasi di database.'
                : 'Status pembayaran akan ditandai Gagal / Ditolak di database.',
            input: 'text',
            inputPlaceholder: 'Catatan admin (opsional)...',
            showCancelButton: true,
            confirmButtonText: isLunas ? 'Ya, Konfirmasi Lunas' : 'Ya, Tolak',
            cancelButtonText: 'Batal',
            reverseButtons: true,
        }).then((hasil) => {
            if (!hasil.isConfirmed) return;
            formVerifBayar.action = bangunUrl(URL_PEMBAYARAN, d.id);
            inputAksiBayar.value = aksi;
            inputCatatanBayar.value = hasil.value || '';
            formVerifBayar.submit();
        });
    }

    document.getElementById('btnKonfirmasiLunas')?.addEventListener('click', () => prosesVerifikasiBayar('lunas'));
    document.getElementById('btnTolakBayar')?.addEventListener('click', () => prosesVerifikasiBayar('tolak'));

    /* ---------------- 6. Pembatalan / Refund Pesanan (-> MySQL) ---------------- */
    btnBatalkanPesanan?.addEventListener('click', () => {
        if (!barisAktif || !formBatalPesanan) return;
        const d = barisAktif.dataset;
        const sudahLunas = d.bayarRaw === 'Lunas';

        tutupDialog(modalDetail);
        Swal.fire({
            icon: 'warning',
            title: sudahLunas ? `Batalkan & Refund (${d.no})?` : `Batalkan Pesanan (${d.no})?`,
            text: sudahLunas
                ? 'Pesanan akan dibatalkan dan status pembayaran ditandai Refund.'
                : 'Pesanan akan dibatalkan dan dicatat pada riwayat status.',
            input: 'textarea',
            inputPlaceholder: 'Tuliskan alasan pembatalan / refund (wajib diisi)...',
            inputValidator: (val) => (!val || !val.trim() ? 'Alasan pembatalan wajib diisi.' : null),
            showCancelButton: true,
            confirmButtonText: sudahLunas ? 'Ya, Batalkan & Refund' : 'Ya, Batalkan',
            cancelButtonText: 'Kembali',
            reverseButtons: true,
        }).then((hasil) => {
            if (!hasil.isConfirmed) return;
            formBatalPesanan.action = bangunUrl(URL_BATAL, d.id);
            inputAlasanBatal.value = (hasil.value || '').trim();
            inputRefund.value = sudahLunas ? '1' : '0';
            formBatalPesanan.submit();
        });
    });

    // Inisialisasi awal
    hitungKartuStatus();
    saringPesanan();
})();
