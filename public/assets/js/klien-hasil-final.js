/* Viz3D — Interaksi Halaman Tinjau & Unduh Hasil Final (Klien — S4-6-a) */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var halaman = document.getElementById('halamanHasilFinal');
        if (!halaman) return;

        var noPesanan = halaman.dataset.no || 'VIZ-20261118-072';
        var namaDesainer = halaman.dataset.desainer || 'Raka Pratama';

        // Pratinjau gambar
        var imgUtama = document.getElementById('gambarPreviewFinal');
        var btnLayarPenuh = document.getElementById('btnLayarPenuhFinal');
        var thumbs = Array.from(document.querySelectorAll('[data-ganti-preview-final]'));

        // Simulasi kondisi S4-6-a
        var tombolSimulasi = Array.from(document.querySelectorAll('[data-simulasi-mode]'));
        var bannerKunci = document.getElementById('bannerKondisiBelumTerpenuhi');
        var badgeBayar = document.getElementById('badgeStatusBayarFinal');
        var badgeStatus = document.getElementById('badgeStatusPesananFinal');

        // Unduh file final
        var btnDownloadSemua = document.getElementById('btnDownloadSemua');
        var btnKomplain = document.getElementById('btnAjukanKomplainFinal');
        var itemFiles = Array.from(document.querySelectorAll('.hf-file-item'));
        var ringkasUnduhan = document.getElementById('ringkasUnduhan');

        // Rating & ulasan
        var formRating = document.getElementById('formRatingDesainer');
        var bintangBtns = Array.from(document.querySelectorAll('[data-nilai-bintang]'));
        var labelNilaiRating = document.getElementById('labelNilaiRating');
        var inputUlasan = document.getElementById('inputUlasanDesainer');
        var btnBatalRating = document.getElementById('btnBatalRating');
        var btnKirimRating = document.getElementById('btnKirimRating');
        var dlgKonfirmasiRating = document.getElementById('dlgKonfirmasiRating');
        var ringkasRating = document.getElementById('ringkasRatingTersimpan');

        var kondisiTerpenuhi = true;
        var nilaiRating = 0;
        var ratingTerkirim = false;
        var labelBintang = [
            'Pilih 1 hingga 5 bintang',
            '1/5 — Sangat Kurang',
            '2/5 — Kurang',
            '3/5 — Cukup Baik',
            '4/5 — Puas',
            '5/5 — Sangat Puas'
        ];

        // ==================== Notifikasi SweetAlert2 (#9FED72 sukses, #FFCB56 peringatan) ====================
        function notifSukses(title) {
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

        function notifPeringatan(title, text) {
            if (typeof Swal === 'undefined') return;
            if (text) {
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
                return;
            }
            Swal.fire({
                toast: true,
                position: 'top-end',
                timer: 3000,
                timerProgressBar: true,
                showConfirmButton: false,
                icon: 'warning',
                title: title,
                background: '#FFCB56',
                color: '#3D2800',
                iconColor: '#3D2800'
            });
        }

        function waktuSekarang() {
            var now = new Date();
            var hh = String(now.getHours()).padStart(2, '0');
            var mm = String(now.getMinutes()).padStart(2, '0');
            return hh + ':' + mm;
        }

        // ==================== Pratinjau Gambar & Layar Penuh ====================
        thumbs.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var url = btn.getAttribute('data-ganti-preview-final');
                var judul = btn.getAttribute('data-judul-preview-final') || 'Pratinjau Hasil Final';
                if (imgUtama && url) {
                    imgUtama.src = url;
                    imgUtama.alt = judul;
                }
                thumbs.forEach(function (t) {
                    t.classList.toggle('aktif', t === btn);
                });
            });
        });

        if (btnLayarPenuh && imgUtama) {
            btnLayarPenuh.addEventListener('click', function () {
                if (typeof Swal === 'undefined') return;
                Swal.fire({
                    title: imgUtama.alt || 'Pratinjau Hasil Final',
                    imageUrl: imgUtama.src,
                    imageAlt: imgUtama.alt,
                    width: 720,
                    confirmButtonText: 'Tutup Pratinjau',
                    buttonsStyling: false,
                    customClass: { confirmButton: 'btn-batal' }
                });
            });
        }

        // ==================== Kontrol Simulasi Kondisi S4-6-a ====================
        function terapkanKondisi(terpenuhi, tampilkanNotif) {
            kondisiTerpenuhi = terpenuhi;

            tombolSimulasi.forEach(function (btn) {
                var aktif = (btn.getAttribute('data-simulasi-mode') === (terpenuhi ? 'terpenuhi' : 'belum'));
                btn.classList.toggle('aktif', aktif);
                btn.setAttribute('aria-pressed', aktif ? 'true' : 'false');
            });

            if (bannerKunci) {
                bannerKunci.hidden = terpenuhi;
            }
            if (btnDownloadSemua) {
                btnDownloadSemua.disabled = !terpenuhi;
            }

            itemFiles.forEach(function (li) {
                var btnUnduh = li.querySelector('[data-unduh-file]');
                if (btnUnduh) {
                    btnUnduh.disabled = !terpenuhi;
                }
            });

            if (badgeBayar) {
                badgeBayar.textContent = terpenuhi ? 'Lunas (QRIS)' : 'Belum Lunas';
                badgeBayar.className = 'hf-pay-badge ' + (terpenuhi ? 'lunas' : 'belum');
            }
            if (badgeStatus) {
                badgeStatus.textContent = terpenuhi ? 'SELESAI' : 'MENUNGGU FINAL';
                badgeStatus.className = 'hf-status-badge ' + (terpenuhi ? 'selesai' : 'belum');
            }

            if (tampilkanNotif) {
                if (terpenuhi) {
                    notifSukses('Mode Terpenuhi aktif — seluruh tombol unduh file final dibuka.');
                } else {
                    notifPeringatan('Mode Belum Terpenuhi aktif — tombol unduh dinonaktifkan.');
                }
            }
        }

        tombolSimulasi.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var mode = btn.getAttribute('data-simulasi-mode');
                terapkanKondisi(mode === 'terpenuhi', true);
            });
        });

        // ==================== Simulasi Progres Unduh File (0% -> 100%) ====================
        function perbaruiRingkasanUnduh() {
            var total = itemFiles.length;
            var selesai = itemFiles.filter(function (li) {
                return li.getAttribute('data-status-unduh') === 'sudah';
            }).length;

            if (ringkasUnduhan) {
                ringkasUnduhan.textContent = selesai + ' / ' + total + ' Diunduh';
                ringkasUnduhan.classList.toggle('selesai', selesai === total && total > 0);
            }
        }

        function mulaiUnduhItem(li, callbackSelesai) {
            if (!li || !kondisiTerpenuhi) return;
            if (li.getAttribute('data-status-unduh') === 'proses') return;

            var nama = li.getAttribute('data-file-nama') || 'file-final';
            var bar = li.querySelector('[data-prog-bar]');
            var pct = li.querySelector('[data-prog-pct]');
            var lbl = li.querySelector('[data-status-label]');
            var btn = li.querySelector('[data-unduh-file]');

            li.setAttribute('data-status-unduh', 'proses');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Mengunduh...</span>';
            }
            if (lbl) {
                lbl.textContent = 'Mengunduh...';
                lbl.className = 'hf-status-unduh proses';
            }

            var progres = 0;
            if (bar) {
                bar.value = 0;
                bar.classList.remove('selesai');
            }
            if (pct) pct.textContent = '0%';

            var interval = setInterval(function () {
                progres = Math.min(100, progres + 20);
                if (bar) bar.value = progres;
                if (pct) pct.textContent = progres + '%';

                if (progres >= 100) {
                    clearInterval(interval);
                    li.setAttribute('data-status-unduh', 'sudah');
                    if (bar) bar.classList.add('selesai');
                    if (lbl) {
                        lbl.textContent = 'Sudah diunduh (' + waktuSekarang() + ')';
                        lbl.className = 'hf-status-unduh sudah';
                    }
                    if (btn) {
                        btn.disabled = !kondisiTerpenuhi;
                        btn.innerHTML = '<i class="fa-solid fa-rotate-right"></i><span>Unduh Ulang</span>';
                    }
                    perbaruiRingkasanUnduh();
                    if (typeof callbackSelesai === 'function') {
                        callbackSelesai(nama);
                    }
                }
            }, 130);
        }

        itemFiles.forEach(function (li) {
            var btn = li.querySelector('[data-unduh-file]');
            if (!btn) return;
            btn.addEventListener('click', function () {
                if (!kondisiTerpenuhi) {
                    notifPeringatan('Unduhan Belum Tersedia', 'Pastikan pembayaran sudah lunas dan status pesanan SELESAI.');
                    return;
                }
                mulaiUnduhItem(li, function (nama) {
                    notifSukses('Berhasil mengunduh ' + nama);
                });
            });
        });

        if (btnDownloadSemua) {
            btnDownloadSemua.addEventListener('click', function () {
                if (!kondisiTerpenuhi) {
                    notifPeringatan('Unduhan Belum Tersedia', 'Pastikan pembayaran sudah lunas dan status pesanan SELESAI.');
                    return;
                }

                var antrean = itemFiles.filter(function (li) {
                    return li.getAttribute('data-status-unduh') !== 'proses';
                });
                if (antrean.length === 0) return;

                btnDownloadSemua.disabled = true;
                var selesaiHitung = 0;

                antrean.forEach(function (li, idx) {
                    setTimeout(function () {
                        mulaiUnduhItem(li, function () {
                            selesaiHitung++;
                            if (selesaiHitung === antrean.length) {
                                btnDownloadSemua.disabled = !kondisiTerpenuhi;
                                notifSukses('Seluruh file final ' + noPesanan + ' selesai diunduh!');
                            }
                        });
                    }, idx * 240);
                });
            });
        }

        if (btnKomplain) {
            btnKomplain.addEventListener('click', function () {
                notifPeringatan(
                    'Ajukan Komplain (' + noPesanan + ')',
                    'Form pengajuan komplain untuk pesanan ini akan tersedia pada modul #10 (Komplain Saya).'
                );
            });
        }

        // ==================== Rating & Ulasan Desainer ====================
        function gambarBintang(jumlah) {
            bintangBtns.forEach(function (btn) {
                var val = Number(btn.getAttribute('data-nilai-bintang'));
                var aktif = val <= jumlah;
                btn.classList.toggle('aktif', aktif);
                btn.setAttribute('aria-pressed', val === nilaiRating ? 'true' : 'false');
                var ikon = btn.querySelector('i');
                if (ikon) {
                    ikon.className = aktif ? 'fa-solid fa-star' : 'fa-regular fa-star';
                }
            });
            if (labelNilaiRating) {
                labelNilaiRating.textContent = labelBintang[jumlah] || labelBintang[0];
            }
        }

        bintangBtns.forEach(function (btn) {
            var val = Number(btn.getAttribute('data-nilai-bintang'));
            btn.addEventListener('mouseenter', function () {
                if (ratingTerkirim) return;
                gambarBintang(val);
            });
            btn.addEventListener('mouseleave', function () {
                if (ratingTerkirim) return;
                gambarBintang(nilaiRating);
            });
            btn.addEventListener('click', function () {
                if (ratingTerkirim) return;
                nilaiRating = val;
                gambarBintang(nilaiRating);
            });
        });

        if (btnBatalRating) {
            btnBatalRating.addEventListener('click', function () {
                if (ratingTerkirim) return;
                nilaiRating = 0;
                gambarBintang(0);
                if (inputUlasan) inputUlasan.value = '';
            });
        }

        if (formRating) {
            formRating.addEventListener('submit', function (e) {
                e.preventDefault();
                if (ratingTerkirim) {
                    notifPeringatan('Ulasan untuk pesanan ini sudah tersimpan.');
                    return;
                }
                if (nilaiRating < 1) {
                    notifPeringatan(
                        'Rating Belum Dipilih',
                        'Silakan pilih minimal 1 bintang pada Rating Kepuasan Kinerja Desainer sebelum mengirim.'
                    );
                    return;
                }

                ratingTerkirim = true;
                var teksUlasan = (inputUlasan ? inputUlasan.value : '').trim();

                if (ringkasRating) {
                    ringkasRating.innerHTML =
                        '<strong>' + namaDesainer + '</strong> — ' + nilaiRating + '/5 Bintang' +
                        (teksUlasan ? '<br><small>"' + teksUlasan.replace(/</g, '&lt;') + '"</small>' : '');
                }

                if (inputUlasan) inputUlasan.readOnly = true;
                if (btnKirimRating) {
                    btnKirimRating.disabled = true;
                    btnKirimRating.textContent = 'Rating Tersimpan';
                }
                if (btnBatalRating) btnBatalRating.disabled = true;

                if (dlgKonfirmasiRating && typeof dlgKonfirmasiRating.showModal === 'function') {
                    dlgKonfirmasiRating.showModal();
                }
                notifSukses('Terima kasih! Ulasan dan rating berhasil disimpan.');
            });
        }

        // Tutup modal KONFIRMASI Kirim Rating
        document.querySelectorAll('[data-tutup-dlg-final]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (dlgKonfirmasiRating && dlgKonfirmasiRating.open) {
                    dlgKonfirmasiRating.close();
                }
            });
        });
        if (dlgKonfirmasiRating) {
            dlgKonfirmasiRating.addEventListener('click', function (e) {
                if (e.target === dlgKonfirmasiRating) {
                    dlgKonfirmasiRating.close();
                }
            });
        }

        // Inisialisasi awal
        terapkanKondisi(true, false);
        perbaruiRingkasanUnduh();
    });
})();
