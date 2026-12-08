/* ==========================================================================
   Viz3D — Modul #11: Kelola Komplain Admin (100% Data MySQL)
   - S2-5-a : Filter 5 Kartu Status, Pencarian, Filter Kategori, & Tinjau Detail
   - S2-5-b : Ubah Status & Tanggapan Admin
   - S2-5-c : Proses Refund
   - S2-5-d : Re-assign Desainer Pengganti
   ========================================================================== */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var root = document.getElementById('halamanAdminKomplain');
        if (!root) return;

        var urlDetailTpl = root.dataset.urlDetail || '/admin/komplain/__ID__/detail';
        var urlStatusTpl = root.dataset.urlStatus || '/admin/komplain/__ID__/status';
        var urlRefundTpl = root.dataset.urlRefund || '/admin/komplain/__ID__/refund';
        var urlReassignTpl = root.dataset.urlReassign || '/admin/komplain/__ID__/reassign';

        var kartuStatusBtns = Array.from(document.querySelectorAll('#kartuFilterStatusKomplain [data-filter-status]'));
        var inputCari = document.getElementById('cariKomplainAdmin');
        var selectKategori = document.getElementById('filterKategoriKomplain');
        var totalEl = document.getElementById('totalKomplainAdmin');
        var rows = Array.from(document.querySelectorAll('#tbodyKomplainAdmin tr[data-id]'));
        var kosongFilter = document.getElementById('kosongFilterKomplainAdmin');

        var dlgTinjau = document.getElementById('dlgTinjauKomplain');
        var dlgRefund = document.getElementById('dlgProsesRefund');
        var dlgReassign = document.getElementById('dlgReassignKomplain');
        var dlgKonf = document.getElementById('dlgKonfirmasiPenanganan');

        var formStatus = document.getElementById('formStatusKomplainAdmin');
        var formRefund = document.getElementById('formProsesRefundAdmin');
        var formReassign = document.getElementById('formReassignKomplainAdmin');

        var judulTinjau = document.getElementById('judulDlgTinjauKomplain');
        var tjNoPesanan = document.getElementById('tjNoPesanan');
        var tjNamaKlien = document.getElementById('tjNamaKlien');
        var tjNamaDesainer = document.getElementById('tjNamaDesainer');
        var tjStatusSaatIni = document.getElementById('tjStatusSaatIni');
        var tjKeluhanKlien = document.getElementById('tjKeluhanKlien');
        var tjBuktiWadah = document.getElementById('tjBuktiWadah');
        var selectStatus = document.getElementById('selectStatusKomplainAdmin');
        var inputTanggapan = document.getElementById('inputTanggapanAdmin');
        var blokTindakan = document.getElementById('blokTindakanLanjutan');
        var btnBukaRefund = document.getElementById('btnBukaRefund');
        var btnBukaReassign = document.getElementById('btnBukaReassign');
        var btnSimpanStatus = document.getElementById('btnSimpanStatusKomplain');

        var judulRefund = document.getElementById('judulDlgProsesRefund');
        var rfNoPesanan = document.getElementById('rfNoPesanan');
        var rfNamaKlien = document.getElementById('rfNamaKlien');
        var inputNominalRefund = document.getElementById('inputNominalRefund');
        var inputCatatanRefund = document.getElementById('inputCatatanRefund');
        var btnLanjutRefund = document.getElementById('btnLanjutKonfRefund');

        var judulReassign = document.getElementById('judulDlgReassign');
        var raNoPesanan = document.getElementById('raNoPesanan');
        var raDesainerLama = document.getElementById('raDesainerLama');
        var selectDesainerBaru = document.getElementById('selectDesainerPengganti');
        var inputAlasanReassign = document.getElementById('inputAlasanPengalihan');
        var btnLanjutReassign = document.getElementById('btnLanjutKonfReassign');

        var teksKonf = document.getElementById('teksKonfPenanganan');
        var btnYaLanjutkan = document.getElementById('btnYaLanjutkanPenanganan');

        var statusAktif = 'Semua';
        var komplainAktif = null;
        var formTertunda = null;

        function escapeHtml(teks) {
            var div = document.createElement('div');
            div.textContent = teks == null ? '' : String(teks);
            return div.innerHTML;
        }

        function bukaDialog(dlg) {
            if (!dlg) return;
            if (typeof dlg.showModal === 'function') {
                if (!dlg.open) dlg.showModal();
            } else {
                dlg.setAttribute('open', '');
            }
        }

        function tutupDialog(dlg) {
            if (!dlg) return;
            if (typeof dlg.close === 'function') {
                if (dlg.open) dlg.close();
            } else {
                dlg.removeAttribute('open');
            }
        }

        function notifPeringatan(title, text) {
            if (typeof Swal === 'undefined') {
                alert(title + ': ' + text);
                return;
            }
            Swal.fire({
                icon: 'warning',
                title: title,
                text: text,
                confirmButtonText: 'Mengerti'
            });
        }

        /* ---------------- 1. Filter 5 Kartu Status, Pencarian, & Kategori (S2-5-a) ---------------- */
        function saringTabel() {
            if (rows.length === 0) return;
            var kata = (inputCari ? inputCari.value : '').trim().toLowerCase();
            var katFilter = (selectKategori ? selectKategori.value : '').trim();
            var tampil = 0;

            rows.forEach(function (tr) {
                var st = tr.dataset.status || '';
                var kat = tr.dataset.kategori || '';
                var teks = tr.dataset.pencarian || '';

                var cocokSt = statusAktif === 'Semua' || st === statusAktif;
                var cocokKat = !katFilter || kat === katFilter;
                var cocokKata = !kata || teks.indexOf(kata) !== -1;
                var cocok = cocokSt && cocokKat && cocokKata;

                tr.hidden = !cocok;
                if (cocok) tampil++;
            });

            if (totalEl) totalEl.textContent = String(tampil);
            if (kosongFilter) kosongFilter.hidden = tampil > 0;
        }

        kartuStatusBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                statusAktif = btn.getAttribute('data-filter-status') || 'Semua';
                kartuStatusBtns.forEach(function (b) {
                    b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
                });
                saringTabel();
            });
        });

        if (inputCari) inputCari.addEventListener('input', saringTabel);
        if (selectKategori) selectKategori.addEventListener('change', saringTabel);

        /* ---------------- 2. Sinkron Tampilan Tindakan Lanjutan sesuai Status ---------------- */
        function perbaruiBlokTindakan() {
            if (!selectStatus || !blokTindakan) return;
            blokTindakan.hidden = selectStatus.value !== 'Diproses';
        }
        if (selectStatus) {
            selectStatus.addEventListener('change', perbaruiBlokTindakan);
        }

        /* ---------------- 3. Buka Modal TINJAU KOMPLAIN via AJAX MySQL ---------------- */
        async function bukaModalTinjau(id) {
            komplainAktif = null;
            if (judulTinjau) judulTinjau.textContent = 'TINJAU KOMPLAIN (Memuat...)';
            if (tjKeluhanKlien) tjKeluhanKlien.textContent = 'Memuat data komplain...';
            if (tjBuktiWadah) tjBuktiWadah.innerHTML = '<span style="color:#64748b;">Memuat bukti...</span>';
            bukaDialog(dlgTinjau);

            try {
                var url = urlDetailTpl.replace('__ID__', encodeURIComponent(id));
                var res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                var json = await res.json();

                if (!res.ok || json.status !== 'success' || !json.data) {
                    notifPeringatan('Gagal Memuat', json.message || 'Detail komplain tidak ditemukan.');
                    tutupDialog(dlgTinjau);
                    return;
                }

                var d = json.data;
                komplainAktif = d;

                if (judulTinjau) judulTinjau.textContent = 'TINJAU KOMPLAIN (' + d.no_tiket + ')';
                if (tjNoPesanan) tjNoPesanan.textContent = d.no_pesanan + ' — ' + d.nama_proyek;
                if (tjNamaKlien) tjNamaKlien.textContent = d.klien;
                if (tjNamaDesainer) tjNamaDesainer.textContent = d.desainer;
                if (tjStatusSaatIni) tjStatusSaatIni.textContent = '[ ' + String(d.status_komplain || 'DITERIMA').toUpperCase() + ' ]';
                if (tjKeluhanKlien) tjKeluhanKlien.textContent = d.deskripsi || '-';

                if (tjBuktiWadah) {
                    if (d.ada_bukti) {
                        var imgPreview = d.bukti_tipe === 'image'
                            ? '<div style="margin-bottom:.55rem;"><img src="' + escapeHtml(d.bukti_url) + '" alt="Bukti Klien" style="max-width:100%;max-height:190px;border-radius:8px;border:1px solid #e2e8f0;object-fit:contain;background:#fff;"></div>'
                            : '';
                        tjBuktiWadah.innerHTML = imgPreview +
                            '<div style="display:flex;align-items:center;justify-content:space-between;gap:.6rem;flex-wrap:wrap;">' +
                            '<span style="font-weight:600;color:#0f172a;">' + escapeHtml(d.bukti_nama) + '</span>' +
                            '<a href="' + escapeHtml(d.bukti_unduh_url) + '" class="ad-btn garis kecil" title="Unduh Bukti Klien">' +
                            '<i class="fa-solid fa-download"></i> <span>Unduh Bukti</span></a>' +
                            '</div>';
                    } else {
                        tjBuktiWadah.innerHTML = '<span style="color:#64748b;">Klien tidak melampirkan file bukti pendukung.</span>';
                    }
                }

                if (formStatus) {
                    formStatus.action = urlStatusTpl.replace('__ID__', encodeURIComponent(d.id));
                }
                if (selectStatus) {
                    selectStatus.value = (d.status_komplain === 'Ditolak' || d.status_komplain === 'Selesai')
                        ? d.status_komplain
                        : 'Diproses';
                    perbaruiBlokTindakan();
                }
                if (inputTanggapan) {
                    inputTanggapan.value = d.tanggapan_admin || '';
                }
            } catch (err) {
                notifPeringatan('Koneksi Gagal', 'Gagal mengambil rincian komplain dari server.');
                tutupDialog(dlgTinjau);
            }
        }

        document.querySelectorAll('[data-tinjau-komplain]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.getAttribute('data-tinjau-komplain');
                if (id) bukaModalTinjau(id);
            });
        });

        /* ---------------- 4. Alur Konfirmasi Penanganan (S2-5-b, S2-5-c, S2-5-d) ---------------- */
        function bukaKonfirmasi(formTarget, pesanKonfirmasi) {
            formTertunda = formTarget;
            if (teksKonf) teksKonf.textContent = pesanKonfirmasi;
            bukaDialog(dlgKonf);
        }

        if (btnSimpanStatus) {
            btnSimpanStatus.addEventListener('click', function () {
                if (!komplainAktif || !formStatus) return;
                var stBaru = selectStatus ? selectStatus.value : 'Diproses';
                var tanggapan = inputTanggapan ? inputTanggapan.value.trim() : '';

                if (stBaru === 'Ditolak' && tanggapan === '') {
                    notifPeringatan('Alasan Penolakan Wajib Diisi', 'Mohon isi alasan penolakan sebelum menolak komplain.');
                    return;
                }

                bukaKonfirmasi(
                    formStatus,
                    'Simpan perubahan status komplain ' + komplainAktif.no_tiket + ' menjadi "' + stBaru + '"? Notifikasi akan dikirim ke klien.'
                );
            });
        }

        if (btnBukaRefund) {
            btnBukaRefund.addEventListener('click', function () {
                if (!komplainAktif || !formRefund) return;
                formRefund.action = urlRefundTpl.replace('__ID__', encodeURIComponent(komplainAktif.id));
                if (judulRefund) judulRefund.textContent = 'PROSES REFUND (' + komplainAktif.no_tiket + ')';
                if (rfNoPesanan) rfNoPesanan.textContent = komplainAktif.no_pesanan;
                if (rfNamaKlien) rfNamaKlien.textContent = komplainAktif.klien;
                if (inputNominalRefund) inputNominalRefund.value = komplainAktif.total_harga || '';
                if (inputCatatanRefund) inputCatatanRefund.value = '';
                bukaDialog(dlgRefund);
            });
        }

        if (btnLanjutRefund) {
            btnLanjutRefund.addEventListener('click', function () {
                if (!komplainAktif || !formRefund) return;
                var nom = Number(inputNominalRefund ? inputNominalRefund.value : 0);
                if (!nom || nom < 1000) {
                    notifPeringatan('Nominal Tidak Valid', 'Masukkan nominal refund minimal Rp 1.000.');
                    return;
                }
                bukaKonfirmasi(
                    formRefund,
                    'Simpan keputusan Proses Refund (Rp ' + nom.toLocaleString('id-ID') + ') untuk komplain ' + komplainAktif.no_tiket + '? Notifikasi akan dikirim ke klien.'
                );
            });
        }

        if (btnBukaReassign) {
            btnBukaReassign.addEventListener('click', function () {
                if (!komplainAktif || !formReassign) return;
                formReassign.action = urlReassignTpl.replace('__ID__', encodeURIComponent(komplainAktif.id));
                if (judulReassign) judulReassign.textContent = 'ALIHKAN PROYEK RE-ASSIGN (' + komplainAktif.no_tiket + ')';
                if (raNoPesanan) raNoPesanan.textContent = komplainAktif.no_pesanan;
                if (raDesainerLama) raDesainerLama.textContent = komplainAktif.desainer;
                if (selectDesainerBaru) selectDesainerBaru.value = '';
                if (inputAlasanReassign) inputAlasanReassign.value = '';
                bukaDialog(dlgReassign);
            });
        }

        if (btnLanjutReassign) {
            btnLanjutReassign.addEventListener('click', function () {
                if (!komplainAktif || !formReassign) return;
                var idBaru = selectDesainerBaru ? selectDesainerBaru.value : '';
                var alasan = inputAlasanReassign ? inputAlasanReassign.value.trim() : '';
                if (!idBaru) {
                    notifPeringatan('Desainer Belum Dipilih', 'Pilih desainer pengganti terlebih dahulu.');
                    return;
                }
                if (alasan.length < 5) {
                    notifPeringatan('Alasan Pengalihan Terlalu Singkat', 'Isi alasan pengalihan proyek minimal 5 karakter.');
                    return;
                }
                bukaKonfirmasi(
                    formReassign,
                    'Simpan keputusan Re-assign Desainer untuk komplain ' + komplainAktif.no_tiket + '? Notifikasi akan dikirim ke klien dan desainer.'
                );
            });
        }

        if (btnYaLanjutkan) {
            btnYaLanjutkan.addEventListener('click', function () {
                if (!formTertunda) return;
                btnYaLanjutkan.disabled = true;
                btnYaLanjutkan.textContent = 'Menyimpan...';
                formTertunda.submit();
            });
        }

        /* ---------------- 5. Tutup Semua Dialog ---------------- */
        document.querySelectorAll('[data-tutup-ad-dlg]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = document.getElementById(btn.getAttribute('data-tutup-ad-dlg'));
                tutupDialog(target);
            });
        });

        [dlgTinjau, dlgRefund, dlgReassign, dlgKonf].forEach(function (dlg) {
            if (!dlg) return;
            dlg.addEventListener('click', function (e) {
                if (e.target === dlg) tutupDialog(dlg);
            });
        });
    });
})();
