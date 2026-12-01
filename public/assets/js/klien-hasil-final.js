/* Viz3D — Interaksi Halaman Tinjau & Unduh Hasil Final (Terhubung 100% ke MySQL via CklienHasilFinal) */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var halaman = document.getElementById('halamanHasilFinal');
        if (!halaman) return;

        var noPesanan = halaman.dataset.no || '';
        var ratingAwal = Number(halaman.dataset.ratingAwal || 0);
        var tampilModalRatingFlash = halaman.dataset.ratingFlash === '1';

        var kotakPreview = document.getElementById('kotakPreviewFinal');
        var imgUtama = document.getElementById('gambarPreviewFinal');
        var btnLayarPenuh = document.getElementById('btnLayarPenuhFinal');
        var thumbs = Array.from(document.querySelectorAll('[data-ganti-preview-final]'));

        var btnDownloadSemua = document.getElementById('btnDownloadSemua');
        var btnKomplain = document.getElementById('btnAjukanKomplainFinal');
        var itemFiles = Array.from(document.querySelectorAll('.hf-file-item'));

        var formRating = document.getElementById('formRatingDesainer');
        var inputNilaiRating = document.getElementById('inputNilaiRating');
        var bintangBtns = Array.from(document.querySelectorAll('[data-nilai-bintang]'));
        var labelNilaiRating = document.getElementById('labelNilaiRating');
        var inputUlasan = document.getElementById('inputUlasanDesainer');
        var btnBatalRating = document.getElementById('btnBatalRating');
        var dlgKonfirmasiRating = document.getElementById('dlgKonfirmasiRating');

        var nilaiRating = ratingAwal;
        var ratingTerkirim = ratingAwal > 0;
        var labelBintang = [
            'Pilih 1 hingga 5 bintang',
            '1/5 — Sangat Kurang',
            '2/5 — Kurang',
            '3/5 — Cukup Baik',
            '4/5 — Puas',
            '5/5 — Sangat Puas'
        ];

        function notifPeringatan(title, text) {
            if (typeof Swal === 'undefined') return;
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

        /* ---------------- 1. Pratinjau Gambar & Layar Penuh ---------------- */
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

        if (btnLayarPenuh && kotakPreview) {
            btnLayarPenuh.addEventListener('click', function () {
                if (!document.fullscreenElement && kotakPreview.requestFullscreen) {
                    kotakPreview.requestFullscreen().catch(function () {});
                } else if (document.exitFullscreen) {
                    document.exitFullscreen().catch(function () {});
                }
            });
        }

        /* ---------------- 2. Download Semua File Nyata dari CklienHasilFinal@download ---------------- */
        if (btnDownloadSemua) {
            btnDownloadSemua.addEventListener('click', function () {
                var urls = itemFiles
                    .map(function (li) { return li.getAttribute('data-unduh-url'); })
                    .filter(Boolean);

                if (urls.length === 0) {
                    notifPeringatan('File Belum Tersedia', 'Belum ada berkas final yang dapat diunduh.');
                    return;
                }

                urls.forEach(function (url, idx) {
                    setTimeout(function () {
                        var a = document.createElement('a');
                        a.href = url;
                        a.setAttribute('download', '');
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                    }, idx * 450);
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

        /* ---------------- 3. Rating & Ulasan Desainer (Submit Nyata ke MySQL) ---------------- */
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
            if (inputNilaiRating) {
                inputNilaiRating.value = String(nilaiRating);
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
                if (ratingTerkirim) {
                    e.preventDefault();
                    return;
                }
                if (nilaiRating < 1) {
                    e.preventDefault();
                    notifPeringatan(
                        'Rating Belum Dipilih',
                        'Silakan pilih minimal 1 bintang pada Rating Kepuasan Kinerja Desainer sebelum mengirim.'
                    );
                }
            });
        }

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
            if (tampilModalRatingFlash && typeof dlgKonfirmasiRating.showModal === 'function') {
                dlgKonfirmasiRating.showModal();
            }
        }
    });
})();
