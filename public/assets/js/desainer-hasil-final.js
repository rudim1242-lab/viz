/* Viz3D — Interaksi Halaman Hasil Final Desainer (S3-3-b) */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var halaman = document.getElementById('halamanHasilFinalDesainer');
        if (!halaman) return;

        var inputCari = document.getElementById('cariHasilFinal');
        var selectStatus = document.getElementById('filterStatusFinal');
        var labelTotal = document.getElementById('labelTotalFinal');
        var tabel = document.getElementById('tabelHasilFinal');
        var kotakKosong = document.getElementById('kosongHasilFinal');
        var btnFilterTerlambat = document.getElementById('btnFilterTerlambatFinal');
        var bannerTerkirim = document.getElementById('bannerFileFinalTerkirim');
        var teksBannerTerkirim = document.getElementById('teksBannerFinalTerkirim');
        var btnTutupBanner = document.getElementById('btnTutupBannerFinal');
        var bannerDeadline = document.getElementById('bannerPeringatanDeadlineFinal');
        var btnTutupDeadline = document.getElementById('btnTutupPeringatanDeadline');

        var barisTabel = tabel ? Array.from(tabel.querySelectorAll('tbody tr')) : [];

        // Modal Upload FILE FINAL
        var dlgUpload = document.getElementById('dlgUploadFinal');
        var formUpload = document.getElementById('formUploadFinal');
        var zonaUnggah = document.getElementById('zonaUnggahFinal');
        var inputFile = document.getElementById('inputFileFinal');
        var labelZona = document.getElementById('labelZonaFinal');
        var btnSimulasiBesar = document.getElementById('btnSimulasiFileBesar');
        var daftarBerkasEl = document.getElementById('daftarBerkasFinal');
        var cekSimulasiPutus = document.getElementById('cekSimulasiPutus');
        var kotakTerputus = document.getElementById('kotakKoneksiTerputus');
        var btnLanjutkan = document.getElementById('btnLanjutkanUnggahan');
        var btnPreview = document.getElementById('btnPreviewFinal');
        var barProgres = document.getElementById('barProgresFinal');
        var teksProgres = document.getElementById('teksProgresFinal');
        var inputCatatan = document.getElementById('catatanFinalKlien');

        // State unggah
        var barisAktif = null;
        var berkasDipilih = []; // [{ nama, ext, ukuranTeks, urlGambar }]
        var progres = 0;
        var timerUnggah = null;
        var sedangTerputus = false;

        var regexFormatValid = /\.(obj|blend|psd|ai|zip|rar|glb|png|jpe?g)$/i;

        // ==================== Notifikasi SweetAlert2 (#9FED72, #FFCB56, #E00000) ====================
        function toastSukses(title) {
            if (typeof Swal === 'undefined') return;
            Swal.fire({
                toast: true,
                position: 'top-end',
                timer: 2800,
                timerProgressBar: true,
                showConfirmButton: false,
                icon: 'success',
                title: title,
                background: '#9FED72',
                color: '#143601',
                iconColor: '#143601'
            });
        }

        function toastPeringatan(title) {
            if (typeof Swal === 'undefined') return;
            Swal.fire({
                toast: true,
                position: 'top-end',
                timer: 3200,
                timerProgressBar: true,
                showConfirmButton: false,
                icon: 'warning',
                title: title,
                background: '#FFCB56',
                color: '#3D2800',
                iconColor: '#3D2800'
            });
        }

        function popupError(title, text, setelahTutup) {
            if (typeof Swal === 'undefined') return;
            Swal.fire({
                icon: 'error',
                title: title,
                text: text,
                background: '#E00000',
                color: '#FFFFFF',
                iconColor: '#FFFFFF',
                confirmButtonText: 'Mengerti',
                buttonsStyling: false,
                customClass: { confirmButton: 'ad-btn garis' }
            }).then(function () {
                if (typeof setelahTutup === 'function') setelahTutup();
            });
        }

        function tutupDialog(dlg) {
            if (dlg && dlg.open) dlg.close();
        }

        function formatUkuran(bytes) {
            if (bytes >= 1024 * 1024 * 1024) return (bytes / (1024 * 1024 * 1024)).toFixed(2) + ' GB';
            if (bytes >= 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
            return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        }

        function ambilEkstensi(nama) {
            var parts = String(nama || '').split('.');
            return parts.length > 1 ? '.' + parts.pop().toUpperCase() : 'FILE';
        }

        // ==================== Tutup Banner & Dialog ====================
        if (btnTutupBanner && bannerTerkirim) {
            btnTutupBanner.addEventListener('click', function () {
                bannerTerkirim.hidden = true;
            });
        }
        if (btnTutupDeadline && bannerDeadline) {
            btnTutupDeadline.addEventListener('click', function () {
                bannerDeadline.hidden = true;
            });
        }

        document.querySelectorAll('[data-tutup-dlg-final]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                tutupDialog(document.getElementById(btn.getAttribute('data-tutup-dlg-final')));
            });
        });

        if (dlgUpload) {
            dlgUpload.addEventListener('click', function (e) {
                if (e.target === dlgUpload) tutupDialog(dlgUpload);
            });
        }

        // ==================== Filter & Pencarian Tabel ====================
        function terapkanFilter() {
            var kueri = (inputCari ? inputCari.value : '').trim().toLowerCase();
            var status = selectStatus ? selectStatus.value : 'Semua';
            var tampil = 0;

            barisTabel.forEach(function (tr) {
                var teks = [
                    tr.dataset.no || '',
                    tr.dataset.layanan || '',
                    tr.dataset.proyek || '',
                    tr.dataset.klien || '',
                    tr.dataset.status || ''
                ].join(' ').toLowerCase();

                var cocokCari = !kueri || teks.indexOf(kueri) !== -1;
                var cocokStatus = true;

                if (status === 'Terlambat') {
                    cocokStatus = tr.dataset.terlambat === '1';
                } else if (status !== 'Semua') {
                    cocokStatus = (tr.dataset.status || '') === status;
                }

                var terlihat = cocokCari && cocokStatus;
                tr.hidden = !terlihat;
                if (terlihat) tampil++;
            });

            if (labelTotal) labelTotal.innerHTML = 'Total Tugas: <strong>' + tampil + '</strong>';
            if (kotakKosong) kotakKosong.hidden = tampil > 0;
        }

        if (inputCari) inputCari.addEventListener('input', terapkanFilter);
        if (selectStatus) selectStatus.addEventListener('change', terapkanFilter);
        if (btnFilterTerlambat && selectStatus) {
            btnFilterTerlambat.addEventListener('click', function () {
                selectStatus.value = 'Terlambat';
                terapkanFilter();
                toastPeringatan('Menampilkan pesanan siap final yang melewati deadline.');
            });
        }

        // ==================== Reset & Render Daftar Berkas Modal ====================
        function hentikanTimer() {
            if (timerUnggah) {
                clearInterval(timerUnggah);
                timerUnggah = null;
            }
        }

        function resetModalUpload() {
            hentikanTimer();
            berkasDipilih.forEach(function (b) {
                if (b.urlGambar) URL.revokeObjectURL(b.urlGambar);
            });
            berkasDipilih = [];
            progres = 0;
            sedangTerputus = false;

            if (inputFile) inputFile.value = '';
            if (labelZona) labelZona.textContent = 'Klik atau seret file final tanpa kompresi ke sini';
            if (daftarBerkasEl) {
                daftarBerkasEl.innerHTML = '';
                daftarBerkasEl.hidden = true;
            }
            if (kotakTerputus) kotakTerputus.hidden = true;
            if (barProgres) {
                barProgres.value = 0;
                barProgres.classList.remove('selesai');
            }
            if (teksProgres) teksProgres.textContent = '0 %';
            if (btnPreview) btnPreview.disabled = true;
            if (inputCatatan) inputCatatan.value = '';
        }

        function renderDaftarBerkas() {
            if (!daftarBerkasEl) return;
            if (berkasDipilih.length === 0) {
                daftarBerkasEl.innerHTML = '';
                daftarBerkasEl.hidden = true;
                if (labelZona) labelZona.textContent = 'Klik atau seret file final tanpa kompresi ke sini';
                if (btnPreview) btnPreview.disabled = true;
                if (barProgres) {
                    barProgres.value = 0;
                    barProgres.classList.remove('selesai');
                }
                if (teksProgres) teksProgres.textContent = '0 %';
                progres = 0;
                return;
            }

            daftarBerkasEl.hidden = false;
            if (labelZona) labelZona.textContent = berkasDipilih.length + ' file final dipilih — klik untuk menambah berkas lain';

            daftarBerkasEl.innerHTML = berkasDipilih.map(function (b, idx) {
                return (
                    '<li>' +
                        '<span class="ext">' + b.ext + '</span>' +
                        '<span class="nm">' + b.nama.replace(/</g, '&lt;') + '</span>' +
                        '<small class="uk">' + b.ukuranTeks + '</small>' +
                        '<button type="button" class="ad-ikon" data-hapus-berkas="' + idx + '" title="Hapus file">' +
                            '<i class="fa-solid fa-xmark"></i>' +
                        '</button>' +
                    '</li>'
                );
            }).join('');

            daftarBerkasEl.querySelectorAll('[data-hapus-berkas]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var idx = Number(btn.getAttribute('data-hapus-berkas'));
                    var removed = berkasDipilih.splice(idx, 1)[0];
                    if (removed && removed.urlGambar) URL.revokeObjectURL(removed.urlGambar);
                    hentikanTimer();
                    sedangTerputus = false;
                    if (kotakTerputus) kotakTerputus.hidden = true;
                    renderDaftarBerkas();
                });
            });
        }

        // ==================== Animasi Progres Unggah + Simulasi Putus & Resume ====================
        function jalankanProgres(mulaiDari, izinkanPutus) {
            hentikanTimer();
            sedangTerputus = false;
            if (kotakTerputus) kotakTerputus.hidden = true;
            if (btnPreview) btnPreview.disabled = true;

            progres = mulaiDari;
            if (barProgres) {
                barProgres.value = progres;
                barProgres.classList.remove('selesai');
            }
            if (teksProgres) teksProgres.textContent = progres + ' %';

            var harusPutus = izinkanPutus && cekSimulasiPutus && cekSimulasiPutus.checked;

            timerUnggah = setInterval(function () {
                progres = Math.min(100, progres + 10);
                if (barProgres) barProgres.value = progres;
                if (teksProgres) teksProgres.textContent = progres + ' %';

                if (harusPutus && progres === 60) {
                    hentikanTimer();
                    sedangTerputus = true;
                    if (kotakTerputus) kotakTerputus.hidden = false;
                    toastPeringatan('Koneksi terputus di 60%! Klik "Lanjutkan Unggahan" untuk meneruskan.');
                    return;
                }

                if (progres >= 100) {
                    hentikanTimer();
                    if (barProgres) barProgres.classList.add('selesai');
                    if (btnPreview) btnPreview.disabled = false;
                    toastSukses('Seluruh file final berhasil diunggah (100%).');
                }
            }, 130);
        }

        function tambahFileNyata(fileList) {
            var arr = Array.from(fileList || []);
            if (arr.length === 0) return;

            var tidakValid = arr.find(function (f) {
                return !regexFormatValid.test(f.name);
            });

            if (tidakValid) {
                tutupDialog(dlgUpload);
                popupError(
                    'FORMAT FILE TIDAK DIDUKUNG',
                    'File "' + tidakValid.name + '" tidak didukung. Gunakan format file final tanpa kompresi: .OBJ, .BLEND, .PSD, .AI, .ZIP, .RAR, .GLB, atau .PNG.',
                    function () {
                        if (dlgUpload) dlgUpload.showModal();
                    }
                );
                return;
            }

            arr.forEach(function (f) {
                var isImg = /\.(png|jpe?g)$/i.test(f.name);
                berkasDipilih.push({
                    nama: f.name,
                    ext: ambilEkstensi(f.name),
                    ukuranTeks: formatUkuran(f.size),
                    urlGambar: isImg ? URL.createObjectURL(f) : null
                });
            });

            renderDaftarBerkas();
            jalankanProgres(0, true);
        }

        if (inputFile) {
            inputFile.addEventListener('change', function () {
                tambahFileNyata(inputFile.files);
            });
        }

        if (zonaUnggah) {
            ['dragenter', 'dragover'].forEach(function (ev) {
                zonaUnggah.addEventListener(ev, function (e) {
                    e.preventDefault();
                    zonaUnggah.style.borderColor = '#FF8C00';
                    zonaUnggah.style.background = '#fffaf0';
                });
            });
            ['dragleave', 'drop'].forEach(function (ev) {
                zonaUnggah.addEventListener(ev, function (e) {
                    e.preventDefault();
                    zonaUnggah.style.borderColor = '';
                    zonaUnggah.style.background = '';
                });
            });
            zonaUnggah.addEventListener('drop', function (e) {
                if (e.dataTransfer && e.dataTransfer.files) {
                    tambahFileNyata(e.dataTransfer.files);
                }
            });
        }

        // Tombol cepat simulasi file besar tanpa kompresi (.blend + .obj)
        if (btnSimulasiBesar) {
            btnSimulasiBesar.addEventListener('click', function () {
                berkasDipilih = [
                    { nama: 'Viz3D_MasterScene_Lossless.blend', ext: '.BLEND', ukuranTeks: '865 MB', urlGambar: null },
                    { nama: 'Viz3D_HighPoly_Mesh.obj', ext: '.OBJ', ukuranTeks: '420 MB', urlGambar: null },
                    { nama: 'Viz3D_FinalLayer.psd', ext: '.PSD', ukuranTeks: '310 MB', urlGambar: null }
                ];
                renderDaftarBerkas();
                jalankanProgres(0, true);
            });
        }

        if (btnLanjutkan) {
            btnLanjutkan.addEventListener('click', function () {
                if (!sedangTerputus) return;
                jalankanProgres(progres, false);
            });
        }

        // ==================== Preview File Final ====================
        if (btnPreview) {
            btnPreview.addEventListener('click', function () {
                if (berkasDipilih.length === 0 || typeof Swal === 'undefined') return;
                var fileImg = berkasDipilih.find(function (b) { return !!b.urlGambar; });

                tutupDialog(dlgUpload);
                if (fileImg) {
                    Swal.fire({
                        title: 'Preview File Final',
                        text: fileImg.nama + ' (' + fileImg.ukuranTeks + ')',
                        imageUrl: fileImg.urlGambar,
                        imageAlt: fileImg.nama,
                        imageWidth: 420,
                        confirmButtonText: 'Tutup Preview',
                        buttonsStyling: false,
                        customClass: { confirmButton: 'ad-btn gelap' }
                    }).then(function () {
                        if (dlgUpload) dlgUpload.showModal();
                    });
                } else {
                    var daftarHtml = berkasDipilih.map(function (b) {
                        return '• ' + b.nama + ' (' + b.ukuranTeks + ')';
                    }).join('<br>');
                    Swal.fire({
                        icon: 'info',
                        title: 'Preview Berkas Master Final',
                        html: '<div style="text-align:left;font-size:.9rem;line-height:1.6;">' + daftarHtml + '</div>',
                        confirmButtonText: 'Tutup Preview',
                        buttonsStyling: false,
                        customClass: { confirmButton: 'ad-btn gelap' }
                    }).then(function () {
                        if (dlgUpload) dlgUpload.showModal();
                    });
                }
            });
        }

        // ==================== Buka Modal Upload Hasil Final (Validasi Persetujuan & Lunas) ====================
        barisTabel.forEach(function (tr) {
            var btn = tr.querySelector('[data-buka-upload-final]');
            if (!btn) return;

            btn.addEventListener('click', function () {
                var disetujui = tr.dataset.disetujui === '1';
                var lunas = tr.dataset.lunas === '1';

                if (!disetujui || !lunas) {
                    popupError(
                        'UNGGAH HASIL FINAL DITOLAK',
                        'Pesanan ' + tr.dataset.no + ' belum dapat diunggah hasil finalnya karena hasil awal/revisi belum disetujui klien atau pembayaran belum terverifikasi lunas.'
                    );
                    return;
                }

                barisAktif = tr;
                resetModalUpload();

                document.getElementById('fnNo').textContent = tr.dataset.no || '-';
                document.getElementById('fnLayanan').textContent = tr.dataset.layanan || '-';
                document.getElementById('fnKlien').textContent = tr.dataset.klien || '-';
                document.getElementById('fnProyek').textContent = tr.dataset.proyek || '-';
                document.getElementById('fnDeadline').textContent = tr.dataset.deadline || '-';

                if (dlgUpload) dlgUpload.showModal();
            });
        });

        // ==================== Submit Kirim File Final + Konfirmasi ====================
        if (formUpload) {
            formUpload.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!barisAktif) return;

                if (berkasDipilih.length === 0) {
                    tutupDialog(dlgUpload);
                    popupError(
                        'FILE FINAL BELUM DIPILIH',
                        'Anda belum mengupload file final atau format file tidak didukung. Silakan Upload file final (ZIP/RAR/AI/PSD/OBJ/BLEND/GLB/PNG) terlebih dahulu.',
                        function () {
                            if (dlgUpload) dlgUpload.showModal();
                        }
                    );
                    return;
                }

                if (progres < 100) {
                    tutupDialog(dlgUpload);
                    Swal.fire({
                        icon: 'warning',
                        title: 'Unggahan Belum Selesai (100%)',
                        text: sedangTerputus
                            ? 'Koneksi sempat terputus di ' + progres + '%. Klik "Lanjutkan Unggahan" terlebih dahulu.'
                            : 'Tunggu progres unggah file final mencapai 100% sebelum mengirim.',
                        background: '#FFCB56',
                        color: '#3D2800',
                        iconColor: '#3D2800',
                        confirmButtonText: 'Oke',
                        buttonsStyling: false,
                        customClass: { confirmButton: 'ad-btn gelap' }
                    }).then(function () {
                        if (dlgUpload) dlgUpload.showModal();
                    });
                    return;
                }

                var noPesanan = barisAktif.dataset.no || '';
                tutupDialog(dlgUpload);

                Swal.fire({
                    icon: 'warning',
                    title: 'KONFIRMASI PENGIRIMAN FILE FINAL',
                    text: 'Kirim file final ini ke klien? Status pesanan ' + noPesanan + ' akan berubah menjadi SELESAI.',
                    background: '#FFCB56',
                    color: '#3D2800',
                    iconColor: '#3D2800',
                    showCancelButton: true,
                    confirmButtonText: 'Ya Kirim',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    buttonsStyling: false,
                    customClass: {
                        confirmButton: 'ad-btn gelap',
                        cancelButton: 'ad-btn garis'
                    }
                }).then(function (hasil) {
                    if (!hasil.isConfirmed) {
                        if (dlgUpload) dlgUpload.showModal();
                        return;
                    }

                    // Perbarui status pesanan menjadi SELESAI
                    barisAktif.dataset.status = 'SELESAI';
                    barisAktif.dataset.terlambat = '0';
                    barisAktif.classList.remove('lewat');

                    var selStatus = barisAktif.querySelector('[data-sel-status-final]');
                    if (selStatus) {
                        selStatus.innerHTML = '<span class="ad-lencana selesai">SELESAI</span>';
                    }
                    var badgeTelat = barisAktif.querySelector('.ad-badge-telat');
                    if (badgeTelat && badgeTelat.parentElement) {
                        badgeTelat.parentElement.remove();
                    }
                    var btnAksi = barisAktif.querySelector('[data-buka-upload-final]');
                    if (btnAksi) {
                        btnAksi.className = 'ad-btn garis kecil';
                        btnAksi.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i><span>Upload Ulang Final</span>';
                    }

                    if (bannerTerkirim) {
                        if (teksBannerTerkirim) {
                            teksBannerTerkirim.textContent = 'File final ' + noPesanan + ' terupload & notifikasi unduh dikirim ke klien.';
                        }
                        bannerTerkirim.hidden = false;
                    }

                    terapkanFilter();
                    resetModalUpload();
                    toastSukses('File final ' + noPesanan + ' terkirim! Status berubah menjadi SELESAI.');
                });
            });
        }

        terapkanFilter();
    });
})();
