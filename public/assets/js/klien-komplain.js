/* ==========================================================================
   Viz3D — Modul #10: Komplain Saya & Pengajuan Komplain (100% Data MySQL)
   - S4-7-a : Form Pengajuan Komplain + Preview Bukti + Konfirmasi Kirim
   - S4-7-c : Pencarian, Filter Status, & Modal Detail Tanggapan Admin
   ========================================================================== */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var root = document.getElementById('halamanKomplainSaya');
        if (!root) return;

        var urlDetailTpl = root.dataset.urlDetail || '/komplain/__ID__/detail';
        var praPilihId = (root.dataset.praPilih || '').trim();
        var bukaModalError = root.dataset.bukaModalError === '1';

        var inputCari = document.getElementById('cariKomplainKlien');
        var selectStatus = document.getElementById('filterStatusKomplain');
        var barisKomplain = Array.from(document.querySelectorAll('#tbodyKomplainKlien tr.km-row'));
        var kosongFilter = document.getElementById('komplainKosongFilter');

        var bannerSukses = document.getElementById('bannerKomplainDikirim');
        var btnTutupBanner = document.getElementById('btnTutupBannerKomplain');

        var btnBukaAjukan = document.getElementById('btnBukaAjukanKomplain');
        var dlgAjukan = document.getElementById('dlgAjukanKomplain');
        var dlgKonfirmasi = document.getElementById('dlgKonfirmasiKomplain');
        var dlgPreview = document.getElementById('dlgPreviewBukti');
        var dlgDetail = document.getElementById('dlgDetailKomplain');

        var formAjukan = document.getElementById('formAjukanKomplain');
        var selectPesanan = document.getElementById('pilihPesananKomplain');
        var labelNoModal = document.getElementById('labelNoPesananModal');
        var inputDeskripsi = document.getElementById('deskripsiKomplain');
        var zonaDrop = document.getElementById('zonaBuktiKomplain');
        var inputBukti = document.getElementById('inputBuktiKomplain');
        var infoFileBukti = document.getElementById('infoFileBukti');
        var btnPreviewBukti = document.getElementById('btnPreviewBukti');
        var btnHapusBukti = document.getElementById('btnHapusBukti');
        var isiPreviewBukti = document.getElementById('isiPreviewBukti');

        var btnLanjutKonf = document.getElementById('btnLanjutKonfirmasiKomplain');
        var konfNoPesanan = document.getElementById('konfNoPesananKomplain');
        var btnKonfKirim = document.getElementById('btnKonfirmasiKirimKomplain');

        var judulDetail = document.getElementById('judulDlgDetailKomplain');
        var isiDetail = document.getElementById('isiDetailKomplain');

        var fileTerpilih = null;
        var previewObjectUrl = null;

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
                background: '#FFCB56',
                color: '#3D2800',
                iconColor: '#3D2800',
                confirmButtonText: 'Mengerti',
                buttonsStyling: false,
                customClass: { confirmButton: 'btn-utama' }
            });
        }

        /* ---------------- 1. Tutup Banner Sukses ---------------- */
        if (btnTutupBanner && bannerSukses) {
            btnTutupBanner.addEventListener('click', function () {
                bannerSukses.hidden = true;
            });
        }

        /* ---------------- 2. Pencarian & Filter Status (S4-7-c) ---------------- */
        function saringKomplain() {
            if (barisKomplain.length === 0) return;
            var kata = (inputCari ? inputCari.value : '').trim().toLowerCase();
            var stFilter = (selectStatus ? selectStatus.value : '').trim();
            var tampil = 0;

            barisKomplain.forEach(function (tr) {
                var st = tr.dataset.status || '';
                var teks = tr.dataset.pencarian || '';
                var cocokSt = !stFilter || st === stFilter;
                var cocokKata = !kata || teks.indexOf(kata) !== -1;
                var cocok = cocokSt && cocokKata;

                tr.hidden = !cocok;
                if (cocok) tampil++;
            });

            if (kosongFilter) {
                kosongFilter.hidden = tampil > 0;
            }
        }

        if (inputCari) inputCari.addEventListener('input', saringKomplain);
        if (selectStatus) selectStatus.addEventListener('change', saringKomplain);

        /* ---------------- 3. Modal Pengajuan Komplain & Sinkron No. Pesanan ---------------- */
        function perbaruiJudulPesananModal() {
            if (!selectPesanan || !labelNoModal) return;
            var opt = selectPesanan.options[selectPesanan.selectedIndex];
            var noPsn = opt && opt.dataset ? (opt.dataset.noPesanan || '') : '';
            labelNoModal.textContent = noPsn || 'NO. PESANAN';
        }

        if (selectPesanan) {
            selectPesanan.addEventListener('change', perbaruiJudulPesananModal);
            perbaruiJudulPesananModal();
        }

        if (btnBukaAjukan) {
            btnBukaAjukan.addEventListener('click', function () {
                perbaruiJudulPesananModal();
                bukaDialog(dlgAjukan);
            });
        }

        /* ---------------- 4. Unggah Bukti File Pendukung + Preview ---------------- */
        function bersihkanFileBukti() {
            fileTerpilih = null;
            if (previewObjectUrl) {
                URL.revokeObjectURL(previewObjectUrl);
                previewObjectUrl = null;
            }
            if (inputBukti) inputBukti.value = '';
            if (infoFileBukti) infoFileBukti.textContent = 'Belum ada file dipilih';
            if (btnPreviewBukti) btnPreviewBukti.disabled = true;
            if (btnHapusBukti) btnHapusBukti.hidden = true;
        }

        function setFileBukti(file) {
            if (!file) return;
            var ekstensiValid = /\.(jpe?g|png|webp|pdf|zip)$/i;
            if (!ekstensiValid.test(file.name)) {
                notifPeringatan('Format Tidak Didukung', 'Bukti pendukung harus berformat JPG, PNG, WEBP, PDF, atau ZIP.');
                bersihkanFileBukti();
                return;
            }
            if (file.size > 10 * 1024 * 1024) {
                notifPeringatan('Ukuran Terlalu Besar', 'Ukuran file bukti maksimal 10 MB.');
                bersihkanFileBukti();
                return;
            }

            fileTerpilih = file;
            if (typeof DataTransfer !== 'undefined' && inputBukti) {
                var dt = new DataTransfer();
                dt.items.add(file);
                inputBukti.files = dt.files;
            }

            var ukuranKb = (file.size / 1024).toFixed(1) + ' KB';
            if (file.size >= 1024 * 1024) {
                ukuranKb = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
            }

            if (infoFileBukti) infoFileBukti.textContent = file.name + ' (' + ukuranKb + ')';
            if (btnPreviewBukti) btnPreviewBukti.disabled = false;
            if (btnHapusBukti) btnHapusBukti.hidden = false;
        }

        if (inputBukti) {
            inputBukti.addEventListener('change', function () {
                if (inputBukti.files && inputBukti.files[0]) {
                    setFileBukti(inputBukti.files[0]);
                }
            });
        }

        if (zonaDrop) {
            ['dragenter', 'dragover'].forEach(function (ev) {
                zonaDrop.addEventListener(ev, function (e) {
                    e.preventDefault();
                    zonaDrop.classList.add('seret');
                });
            });
            ['dragleave', 'drop'].forEach(function (ev) {
                zonaDrop.addEventListener(ev, function (e) {
                    e.preventDefault();
                    zonaDrop.classList.remove('seret');
                });
            });
            zonaDrop.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                    setFileBukti(e.dataTransfer.files[0]);
                }
            });
        }

        if (btnHapusBukti) {
            btnHapusBukti.addEventListener('click', bersihkanFileBukti);
        }

        if (btnPreviewBukti && isiPreviewBukti) {
            btnPreviewBukti.addEventListener('click', function () {
                if (!fileTerpilih) return;
                if (previewObjectUrl) URL.revokeObjectURL(previewObjectUrl);
                previewObjectUrl = URL.createObjectURL(fileTerpilih);

                if (/\.(jpe?g|png|webp)$/i.test(fileTerpilih.name)) {
                    isiPreviewBukti.innerHTML =
                        '<img src="' + previewObjectUrl + '" alt="Pratinjau Bukti" style="max-width:100%;max-height:420px;border-radius:10px;object-fit:contain;background:#f8fafc;">' +
                        '<p class="small text-secondary mt-2 mb-0">' + escapeHtml(fileTerpilih.name) + '</p>';
                } else if (/\.pdf$/i.test(fileTerpilih.name)) {
                    isiPreviewBukti.innerHTML =
                        '<iframe src="' + previewObjectUrl + '" style="width:100%;height:420px;border:1px solid #e2e8f0;border-radius:10px;"></iframe>';
                } else {
                    isiPreviewBukti.innerHTML =
                        '<div class="py-4">' +
                        '<i class="fa-solid fa-file-zipper fs-1 mb-2" style="color:var(--oranye);"></i>' +
                        '<p class="fw-semibold mb-1">' + escapeHtml(fileTerpilih.name) + '</p>' +
                        '<small class="text-secondary">File arsip siap dikirim sebagai bukti pendukung komplain.</small>' +
                        '</div>';
                }

                bukaDialog(dlgPreview);
            });
        }

        /* ---------------- 5. Validasi Awal -> Konfirmasi Kirim Komplain (Wireframe 10) ---------------- */
        if (btnLanjutKonf) {
            btnLanjutKonf.addEventListener('click', function () {
                var idPsn = selectPesanan ? selectPesanan.value : '';
                var desk = inputDeskripsi ? inputDeskripsi.value.trim() : '';

                if (!idPsn) {
                    notifPeringatan('Pesanan Belum Dipilih', 'Silakan pilih pesanan yang ingin dikomplain terlebih dahulu.');
                    return;
                }
                if (desk.length < 10) {
                    notifPeringatan('Detail Masalah Terlalu Singkat', 'Mohon jelaskan detail masalah minimal 10 karakter agar Admin dapat meninjaunya.');
                    return;
                }

                var opt = selectPesanan.options[selectPesanan.selectedIndex];
                var noPsn = (opt && opt.dataset && opt.dataset.noPesanan) ? opt.dataset.noPesanan : 'Pesanan Terpilih';
                if (konfNoPesanan) konfNoPesanan.textContent = noPsn;

                bukaDialog(dlgKonfirmasi);
            });
        }

        if (btnKonfKirim && formAjukan) {
            btnKonfKirim.addEventListener('click', function () {
                btnKonfKirim.disabled = true;
                btnKonfKirim.textContent = 'Mengirim...';
                formAjukan.submit();
            });
        }

        /* ---------------- 6. Modal Detail Komplain & Tanggapan Admin (AJAX MySQL) ---------------- */
        async function bukaDetailKomplain(id) {
            if (!dlgDetail || !isiDetail) return;
            if (judulDetail) judulDetail.textContent = 'Detail Komplain';
            isiDetail.innerHTML = '<p class="text-secondary small text-center py-3 mb-0"><i class="fa-solid fa-spinner fa-spin me-1"></i> Memuat data komplain...</p>';
            bukaDialog(dlgDetail);

            try {
                var url = urlDetailTpl.replace('__ID__', encodeURIComponent(id));
                var res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                var json = await res.json();

                if (!res.ok || json.status !== 'success' || !json.data) {
                    isiDetail.innerHTML = '<p class="text-danger small text-center py-3 mb-0">' + escapeHtml(json.message || 'Gagal memuat detail komplain.') + '</p>';
                    return;
                }

                var d = json.data;
                if (judulDetail) judulDetail.textContent = 'DETAIL KOMPLAIN (' + d.no_tiket + ')';

                var buktiHtml = '<span class="text-secondary small">Tidak ada file bukti dilampirkan.</span>';
                if (d.ada_bukti) {
                    var pratinjauMedia = '';
                    if (d.bukti_tipe === 'image') {
                        pratinjauMedia = '<div class="mb-2"><img src="' + escapeHtml(d.bukti_url) + '" alt="Bukti Komplain" style="max-width:100%;max-height:220px;border-radius:10px;border:1px solid #e2e8f0;object-fit:contain;background:#f8fafc;"></div>';
                    }
                    buktiHtml = pratinjauMedia +
                        '<a href="' + escapeHtml(d.bukti_unduh_url) + '" class="btn-batal" style="min-height:34px;font-size:.82rem;">' +
                        '<i class="fa-solid fa-download"></i> <span>Unduh Bukti (' + escapeHtml(d.bukti_nama) + ')</span></a>';
                }

                var tanggapanHtml = '<p class="text-secondary small mb-0">Belum ada tanggapan resmi dari Admin. Laporan Anda sedang dalam antrean peninjauan.</p>';
                if (d.tanggapan_admin || d.tindakan_admin) {
                    var blokTindakan = d.tindakan_admin
                        ? '<div class="small fw-semibold mb-1" style="color:var(--oranye);">Tindakan Admin: ' + escapeHtml(d.tindakan_admin) + (d.nominal_refund ? ' (' + escapeHtml(d.nominal_refund) + ')' : '') + '</div>'
                        : '';
                    tanggapanHtml = blokTindakan +
                        '<p class="mb-0 small" style="white-space:pre-line;color:#1e293b;">' + escapeHtml(d.tanggapan_admin || '-') + '</p>';
                }

                isiDetail.innerHTML =
                    '<dl class="km-detail-grid">' +
                        '<dt>No. Tiket</dt><dd><strong>' + escapeHtml(d.no_tiket) + '</strong></dd>' +
                        '<dt>No. Pesanan</dt><dd><strong>' + escapeHtml(d.no_pesanan) + '</strong> — ' + escapeHtml(d.nama_proyek) + '</dd>' +
                        '<dt>Layanan &amp; Desainer</dt><dd>' + escapeHtml(d.layanan) + ' &bull; ' + escapeHtml(d.desainer) + '</dd>' +
                        '<dt>Tanggal Pengajuan</dt><dd>' + escapeHtml(d.tanggal) + '</dd>' +
                        '<dt>Status Komplain</dt><dd><span class="km-status-btn ' + escapeHtml(d.status_komplain.toLowerCase()) + '" style="pointer-events:none;">' + escapeHtml(d.status_komplain) + '</span></dd>' +
                        '<dt>Kategori Masalah</dt><dd>' + escapeHtml(d.kategori_komplain) + '</dd>' +
                    '</dl>' +
                    '<div class="km-detail-blok">' +
                        '<div class="km-detail-lbl">Detail Masalah</div>' +
                        '<p class="mb-0 small" style="white-space:pre-line;color:#1e293b;">' + escapeHtml(d.deskripsi) + '</p>' +
                    '</div>' +
                    '<div class="km-detail-blok">' +
                        '<div class="km-detail-lbl">Bukti File Pendukung</div>' +
                        buktiHtml +
                    '</div>' +
                    '<div class="km-detail-blok km-detail-admin">' +
                        '<div class="km-detail-lbl">Tanggapan &amp; Tindak Lanjut Admin</div>' +
                        tanggapanHtml +
                    '</div>';
            } catch (err) {
                isiDetail.innerHTML = '<p class="text-danger small text-center py-3 mb-0">Terjadi kesalahan koneksi saat memuat detail komplain.</p>';
            }
        }

        barisKomplain.forEach(function (tr) {
            tr.addEventListener('click', function () {
                var id = tr.dataset.id;
                if (id) bukaDetailKomplain(id);
            });
        });

        /* ---------------- 7. Tutup Semua Dialog ---------------- */
        document.querySelectorAll('[data-tutup-km-dlg]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = document.getElementById(btn.getAttribute('data-tutup-km-dlg'));
                tutupDialog(target);
            });
        });

        [dlgAjukan, dlgKonfirmasi, dlgPreview, dlgDetail].forEach(function (dlg) {
            if (!dlg) return;
            dlg.addEventListener('click', function (e) {
                if (e.target === dlg) tutupDialog(dlg);
            });
        });

        /* ---------------- 8. Buka Otomatis Modal jika ada ?pesanan_id atau Error Validasi ---------------- */
        if (bukaModalError || (praPilihId !== '' && selectPesanan && selectPesanan.value !== '')) {
            perbaruiJudulPesananModal();
            bukaDialog(dlgAjukan);
        }
    });
})();
