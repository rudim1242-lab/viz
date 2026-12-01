/* Viz3D — Interaksi Halaman Revisi Dari Klien (Desainer — S3-4-a & S3-4-b) */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var halaman = document.getElementById('halamanRevisiDesainer');
        if (!halaman) return;

        var inputCari = document.getElementById('cariRevisiDesainer');
        var selectStatus = document.getElementById('filterStatusRevisi');
        var labelTotal = document.getElementById('labelTotalRevisi');
        var tabel = document.getElementById('tabelRevisiDesainer');
        var kotakKosong = document.getElementById('kosongRevisiDesainer');
        var btnFilterTerlambat = document.getElementById('btnFilterTerlambatRevisi');

        var urlKirimTemplate = halaman.dataset.urlKirim || '';
        var urlLampiranTemplate = halaman.dataset.urlLampiran || '';
        var urlBriefTemplate = halaman.dataset.urlBrief || '';

        var barisTabel = tabel ? Array.from(tabel.querySelectorAll('tbody tr')) : [];

        // Modal 1: CATATAN REVISI
        var dlgCatatan = document.getElementById('dlgCatatanRevisi');
        var btnUnduhLampiran = document.getElementById('btnUnduhLampiranKlien');
        var btnLihatBriefAwal = document.getElementById('btnLihatBriefAwal');
        var btnLihatHasilAwal = document.getElementById('btnLihatHasilAwal');

        // Modal 2: UNGGAH HASIL REVISI
        var dlgUnggah = document.getElementById('dlgUnggahRevisi');
        var formUnggah = document.getElementById('formUnggahRevisi');
        var zonaUnggah = document.getElementById('zonaUnggahRevisi');
        var inputFile = document.getElementById('inputFileRevisi');
        var labelFile = document.getElementById('labelFileRevisi');
        var btnPreview = document.getElementById('btnPreviewRevisi');
        var barProgres = document.getElementById('barProgresRevisi');
        var teksProgres = document.getElementById('teksProgresRevisi');
        var inputCatatanDesainer = document.getElementById('catatanDesainerRevisi');

        // State aktif
        var barisAktifDetail = null;
        var barisAktifUnggah = null;
        var fileTerpilih = null;
        var previewObjectUrl = null;
        var progresUnggah = 0;
        var timerUnggah = null;

        // ==================== Utilitas Toast & Dialog ====================
        function toast(icon, title) {
            if (typeof Swal === 'undefined') return;
            Swal.fire({
                toast: true,
                position: 'top-end',
                timer: 2800,
                timerProgressBar: true,
                showConfirmButton: false,
                icon: icon,
                title: title
            });
        }

        function tutupDialog(dlg) {
            if (dlg && dlg.open) {
                dlg.close();
            }
        }

        document.querySelectorAll('[data-tutup-dialog]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = btn.getAttribute('data-tutup-dialog');
                tutupDialog(document.getElementById(targetId));
            });
        });

        [dlgCatatan, dlgUnggah].forEach(function (dlg) {
            if (!dlg) return;
            dlg.addEventListener('click', function (e) {
                if (e.target === dlg) {
                    tutupDialog(dlg);
                }
            });
        });

        // ==================== Tutup Banner Notifikasi Pojok Kanan Atas ====================
        document.querySelectorAll('[data-tutup-notif]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var card = btn.closest('.ad-notif-float');
                if (!card) return;
                card.style.opacity = '0';
                card.style.transform = 'translateY(-6px)';
                setTimeout(function () {
                    card.remove();
                }, 180);
            });
        });

        // ==================== Filter & Pencarian Tabel Revisi ====================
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

            if (labelTotal) {
                labelTotal.innerHTML = 'Total Tugas: <strong>' + tampil + '</strong>';
            }
            if (kotakKosong) {
                kotakKosong.hidden = tampil > 0;
            }
        }

        if (inputCari) {
            inputCari.addEventListener('input', terapkanFilter);
        }
        if (selectStatus) {
            selectStatus.addEventListener('change', terapkanFilter);
        }
        if (btnFilterTerlambat && selectStatus) {
            btnFilterTerlambat.addEventListener('click', function () {
                selectStatus.value = 'Terlambat';
                terapkanFilter();
                toast('info', 'Menampilkan pesanan revisi yang melewati batas waktu.');
            });
        }

        // ==================== Modal 1: CATATAN REVISI (S3-4-a) ====================
        function bukaModalCatatan(tr) {
            if (!dlgCatatan || !tr) return;
            barisAktifDetail = tr;

            document.getElementById('revDetNo').textContent = tr.dataset.no || '-';
            document.getElementById('revDetKe').textContent = tr.dataset.revisiKe || '1';
            document.getElementById('revDetKuota').textContent = tr.dataset.sisaKuota || '0';
            document.getElementById('revDetLayanan').textContent = tr.dataset.layanan || '-';
            document.getElementById('revDetKlien').textContent = tr.dataset.klien || '-';
            document.getElementById('revDetDeadline').textContent = tr.dataset.deadline || '-';
            document.getElementById('revDetProyek').textContent = tr.dataset.proyek || '-';
            document.getElementById('revDetCatatan').textContent = tr.dataset.catatan || '-';
            document.getElementById('revDetLampiran').textContent = tr.dataset.lampiran || 'Tidak ada lampiran';

            if (btnUnduhLampiran) {
                if (tr.dataset.lampiran && urlLampiranTemplate && tr.dataset.id) {
                    btnUnduhLampiran.href = urlLampiranTemplate.replace('__ID__', encodeURIComponent(tr.dataset.id));
                    btnUnduhLampiran.hidden = false;
                } else {
                    btnUnduhLampiran.href = '#';
                    btnUnduhLampiran.hidden = true;
                }
            }

            if (btnLihatBriefAwal && urlBriefTemplate && tr.dataset.id) {
                btnLihatBriefAwal.href = urlBriefTemplate.replace('__ID__', encodeURIComponent(tr.dataset.id));
            }

            dlgCatatan.showModal();
        }

        if (btnLihatHasilAwal) {
            btnLihatHasilAwal.addEventListener('click', function () {
                if (!barisAktifDetail || typeof Swal === 'undefined') return;
                var imgUrl = barisAktifDetail.dataset.hasilImg || '';
                var ket = barisAktifDetail.dataset.hasilKet || 'Hasil Awal Desainer';
                var noPesanan = barisAktifDetail.dataset.no || '';

                tutupDialog(dlgCatatan);
                if (!imgUrl) {
                    Swal.fire({
                        icon: 'info',
                        title: 'Hasil Awal (' + noPesanan + ')',
                        text: 'Belum ada file hasil awal yang diunggah untuk pesanan ini.',
                        confirmButtonText: 'Kembali ke Catatan',
                        buttonsStyling: false,
                        customClass: { confirmButton: 'ad-btn gelap' }
                    }).then(function () {
                        if (dlgCatatan && barisAktifDetail) dlgCatatan.showModal();
                    });
                    return;
                }

                var isImg = /\.(png|jpe?g|webp|gif)$/i.test(imgUrl);
                if (isImg) {
                    Swal.fire({
                        title: 'Hasil Awal (' + noPesanan + ')',
                        text: ket,
                        imageUrl: imgUrl,
                        imageAlt: ket,
                        imageWidth: 420,
                        confirmButtonText: 'Kembali ke Catatan',
                        buttonsStyling: false,
                        customClass: { confirmButton: 'ad-btn gelap' }
                    }).then(function () {
                        if (dlgCatatan && barisAktifDetail) dlgCatatan.showModal();
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Hasil Awal (' + noPesanan + ')',
                        html: '<p style="margin-bottom:.75rem;">' + ket + '</p><a href="' + imgUrl + '" target="_blank" rel="noopener" class="ad-btn utama kecil">Buka / Unduh File</a>',
                        confirmButtonText: 'Kembali ke Catatan',
                        buttonsStyling: false,
                        customClass: { confirmButton: 'ad-btn gelap' }
                    }).then(function () {
                        if (dlgCatatan && barisAktifDetail) dlgCatatan.showModal();
                    });
                }
            });
        }

        // ==================== Modal 2: UNGGAH HASIL REVISI (S3-4-b) ====================
        function resetFormUnggah() {
            if (timerUnggah) {
                clearInterval(timerUnggah);
                timerUnggah = null;
            }
            if (previewObjectUrl) {
                URL.revokeObjectURL(previewObjectUrl);
                previewObjectUrl = null;
            }
            fileTerpilih = null;
            progresUnggah = 0;

            if (inputFile) inputFile.value = '';
            if (labelFile) labelFile.textContent = 'Klik atau seret file hasil revisi ke sini';
            if (barProgres) {
                barProgres.value = 0;
                barProgres.classList.remove('selesai');
            }
            if (teksProgres) teksProgres.textContent = '0 %';
            if (btnPreview) btnPreview.disabled = true;
            if (inputCatatanDesainer) inputCatatanDesainer.value = '';
        }

        function bukaModalUnggah(tr) {
            if (!dlgUnggah || !tr) return;
            barisAktifUnggah = tr;
            resetFormUnggah();

            if (formUnggah && urlKirimTemplate && tr.dataset.id) {
                formUnggah.action = urlKirimTemplate.replace('__ID__', encodeURIComponent(tr.dataset.id));
            }

            document.getElementById('revUpNo').textContent = tr.dataset.no || '-';
            document.getElementById('revUpKe').textContent = tr.dataset.revisiKe || '1';
            document.getElementById('revUpKuota').textContent = tr.dataset.sisaKuota || '0';
            document.getElementById('revUpLayanan').textContent = tr.dataset.layanan || '-';
            document.getElementById('revUpKlien').textContent = tr.dataset.klien || '-';
            document.getElementById('revUpDeadline').textContent = tr.dataset.deadline || '-';
            document.getElementById('revUpProyek').textContent = tr.dataset.proyek || '-';

            dlgUnggah.showModal();
        }

        function prosesFileDipilih(file) {
            if (!file) return;

            var ekstensiValid = /\.(png|jpe?g|webp|pdf|glb|gltf|zip|rar)$/i;
            if (!ekstensiValid.test(file.name)) {
                tutupDialog(dlgUnggah);
                Swal.fire({
                    icon: 'error',
                    title: 'Format File Tidak Didukung',
                    text: 'Unggah file hasil revisi berformat PNG, JPG, WEBP, PDF, GLB, GLTF, ZIP, atau RAR.',
                    confirmButtonText: 'Mengerti',
                    buttonsStyling: false,
                    customClass: { confirmButton: 'ad-btn gelap' }
                }).then(function () {
                    if (dlgUnggah) dlgUnggah.showModal();
                });
                return;
            }

            if (timerUnggah) {
                clearInterval(timerUnggah);
                timerUnggah = null;
            }
            if (previewObjectUrl) {
                URL.revokeObjectURL(previewObjectUrl);
                previewObjectUrl = null;
            }

            fileTerpilih = file;
            if (typeof DataTransfer !== 'undefined' && inputFile) {
                var dt = new DataTransfer();
                dt.items.add(file);
                inputFile.files = dt.files;
            }
            previewObjectUrl = URL.createObjectURL(file);
            progresUnggah = 0;

            if (labelFile) {
                var ukuranMb = (file.size / (1024 * 1024)).toFixed(2);
                labelFile.textContent = file.name + ' (' + ukuranMb + ' MB)';
            }
            if (btnPreview) btnPreview.disabled = true;
            if (barProgres) {
                barProgres.value = 0;
                barProgres.classList.remove('selesai');
            }
            if (teksProgres) teksProgres.textContent = '0 %';

            // Simulasi progres unggah bertahap 0% -> 100%
            timerUnggah = setInterval(function () {
                progresUnggah = Math.min(100, progresUnggah + 20);
                if (barProgres) barProgres.value = progresUnggah;
                if (teksProgres) teksProgres.textContent = progresUnggah + ' %';

                if (progresUnggah >= 100) {
                    clearInterval(timerUnggah);
                    timerUnggah = null;
                    if (barProgres) barProgres.classList.add('selesai');
                    if (btnPreview) btnPreview.disabled = false;
                }
            }, 130);
        }

        if (inputFile) {
            inputFile.addEventListener('change', function () {
                if (inputFile.files && inputFile.files[0]) {
                    prosesFileDipilih(inputFile.files[0]);
                }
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
                var files = e.dataTransfer && e.dataTransfer.files;
                if (files && files[0]) {
                    prosesFileDipilih(files[0]);
                }
            });
        }

        if (btnPreview) {
            btnPreview.addEventListener('click', function () {
                if (!fileTerpilih || typeof Swal === 'undefined') return;
                var isGambar = /\.(png|jpe?g|webp)$/i.test(fileTerpilih.name);

                tutupDialog(dlgUnggah);
                if (isGambar && previewObjectUrl) {
                    Swal.fire({
                        title: 'Preview Hasil Revisi',
                        text: fileTerpilih.name,
                        imageUrl: previewObjectUrl,
                        imageAlt: fileTerpilih.name,
                        imageWidth: 420,
                        confirmButtonText: 'Tutup Preview',
                        buttonsStyling: false,
                        customClass: { confirmButton: 'ad-btn gelap' }
                    }).then(function () {
                        if (dlgUnggah) dlgUnggah.showModal();
                    });
                } else {
                    Swal.fire({
                        icon: 'info',
                        title: 'Preview File Revisi',
                        text: 'File "' + fileTerpilih.name + '" siap dikirim ke klien (Progres 100%).',
                        confirmButtonText: 'Tutup Preview',
                        buttonsStyling: false,
                        customClass: { confirmButton: 'ad-btn gelap' }
                    }).then(function () {
                        if (dlgUnggah) dlgUnggah.showModal();
                    });
                }
            });
        }

        if (formUnggah) {
            formUnggah.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!barisAktifUnggah) return;

                if (!fileTerpilih || progresUnggah < 100) {
                    tutupDialog(dlgUnggah);
                    Swal.fire({
                        icon: 'warning',
                        title: 'File Hasil Revisi Belum Siap',
                        text: 'Silakan pilih file hasil revisi dan tunggu progres unggah mencapai 100%.',
                        confirmButtonText: 'Oke',
                        buttonsStyling: false,
                        customClass: { confirmButton: 'ad-btn gelap' }
                    }).then(function () {
                        if (dlgUnggah) dlgUnggah.showModal();
                    });
                    return;
                }

                var noPesanan = barisAktifUnggah.dataset.no || '';
                tutupDialog(dlgUnggah);

                Swal.fire({
                    icon: 'warning',
                    title: 'KONFIRMASI KIRIM HASIL REVISI',
                    text: 'Kirim file hasil revisi ini kepada klien untuk ditinjau kembali?',
                    showCancelButton: true,
                    confirmButtonText: 'Ya Kirim',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    buttonsStyling: false,
                    customClass: {
                        confirmButton: 'ad-btn utama',
                        cancelButton: 'ad-btn garis'
                    }
                }).then(function (hasil) {
                    if (!hasil.isConfirmed) {
                        if (dlgUnggah) dlgUnggah.showModal();
                        return;
                    }

                    formUnggah.submit();
                });
            });
        }

        // ==================== Binding Tombol Aksi di Tabel ====================
        barisTabel.forEach(function (tr) {
            var btnDet = tr.querySelector('[data-buka-detail-revisi]');
            var btnUp = tr.querySelector('[data-buka-unggah-revisi]');

            if (btnDet) {
                btnDet.addEventListener('click', function () {
                    bukaModalCatatan(tr);
                });
            }
            if (btnUp) {
                btnUp.addEventListener('click', function () {
                    bukaModalUnggah(tr);
                });
            }
        });

        // Inisialisasi hitungan awal
        terapkanFilter();
    });
})();
