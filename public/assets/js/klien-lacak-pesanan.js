/* Viz3D — Interaksi Halaman Lacak Progres Pesanan (Klien — S4-3-b) */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var halaman = document.getElementById('halamanLacakPesanan');
        if (!halaman) return;

        var dataEl = document.getElementById('dataPesananLacak');
        var daftarPesanan = [];
        try {
            daftarPesanan = JSON.parse(dataEl ? dataEl.textContent : '[]');
        } catch (err) {
            daftarPesanan = [];
        }

        var urlTinjau = halaman.dataset.urlTinjau || '/pesanan/tinjau-hasil';
        var urlFinal = halaman.dataset.urlFinal || '/pesanan/hasil-final';

        var formCari = document.getElementById('formCariPesanan');
        var inputCari = document.getElementById('inputCariNoPesanan');
        var bannerNotif = document.getElementById('bannerPerubahanStatus');
        var btnTutupNotif = document.getElementById('btnTutupNotifStatus');
        var selectUrut = document.getElementById('selectUrutRiwayat');
        var daftarRiwayatWrap = document.getElementById('daftarRiwayatPesanan');

        // Elemen hasil pelacakan
        var elNo = document.getElementById('lacakNoPesanan');
        var elBadge = document.getElementById('lacakBadgeStatus');
        var elLayanan = document.getElementById('lacakLayanan');
        var elProyek = document.getElementById('lacakNamaProyek');
        var elDesainer = document.getElementById('lacakDesainer');
        var elDesainerIn = document.getElementById('lacakDesainerIn');
        var elDeadline = document.getElementById('lacakDeadline');
        var elBayar = document.getElementById('lacakBayar');
        var stepperEl = document.getElementById('stepperProgres');
        var riwayatListEl = document.getElementById('daftarRiwayatStatus');
        var wadahAksi = document.getElementById('wadahAksiLanjutan');

        // ==================== Utilitas ====================
        function toast(icon, title) {
            if (typeof Swal === 'undefined') return;
            Swal.fire({
                toast: true,
                position: 'top-end',
                timer: 2600,
                timerProgressBar: true,
                showConfirmButton: false,
                icon: icon,
                title: title
            });
        }

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function kelasBadgeStatus(status) {
            var s = (status || '').toLowerCase();
            if (s === 'selesai') return 'selesai';
            if (s === 'revisi') return 'revisi';
            if (s === 'dikerjakan') return 'dikerjakan';
            return 'menunggu';
        }

        // ==================== Tutup Banner Notifikasi ====================
        if (btnTutupNotif && bannerNotif) {
            btnTutupNotif.addEventListener('click', function () {
                bannerNotif.style.opacity = '0';
                bannerNotif.style.transform = 'translateY(-6px)';
                setTimeout(function () {
                    bannerNotif.hidden = true;
                }, 180);
            });
        }

        // ==================== Render Aksi Lanjutan Sesuai Status ====================
        function renderAksiLanjutan(pesanan) {
            if (!wadahAksi || !pesanan) return;
            var status = (pesanan.status || '').toLowerCase();
            var html = '';

            if (status === 'selesai') {
                html =
                    '<a href="' + escapeHtml(urlFinal) + '" class="lp-btn-utama">' +
                        '<i class="fa-solid fa-box-open"></i>' +
                        '<span>Lihat Hasil Final</span>' +
                    '</a>';
            } else if (status === 'dikerjakan' || status === 'revisi') {
                html =
                    '<a href="' + escapeHtml(urlTinjau) + '" class="lp-btn-utama">' +
                        '<i class="fa-regular fa-eye"></i>' +
                        '<span>Tinjau Hasil Awal</span>' +
                    '</a>' +
                    '<button type="button" class="lp-btn-garis" data-aksi-lacak="komplain">' +
                        '<i class="fa-solid fa-circle-exclamation"></i>' +
                        '<span>Ajukan Komplain</span>' +
                    '</button>';
            } else {
                html =
                    '<button type="button" class="lp-btn-garis" data-aksi-lacak="info-antrean">' +
                        '<i class="fa-regular fa-clock"></i>' +
                        '<span>Info Penugasan Desainer</span>' +
                    '</button>' +
                    '<button type="button" class="lp-btn-garis" data-aksi-lacak="komplain">' +
                        '<i class="fa-solid fa-circle-exclamation"></i>' +
                        '<span>Ajukan Komplain</span>' +
                    '</button>';
            }

            wadahAksi.innerHTML = html;

            wadahAksi.querySelectorAll('[data-aksi-lacak]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var aksi = btn.getAttribute('data-aksi-lacak');
                    if (aksi === 'unduh-final') {
                        toast('success', 'Mengunduh paket file final ' + pesanan.no_pesanan + '...');
                    } else if (aksi === 'beri-rating') {
                        Swal.fire({
                            icon: 'info',
                            title: 'Tinjau Final & Rating Desainer',
                            text: 'Halaman Tinjau Hasil Final & Rating Desainer akan tersedia pada modul #13.',
                            confirmButtonText: 'Oke',
                            buttonsStyling: false,
                            customClass: { confirmButton: 'lp-btn-utama' }
                        });
                    } else if (aksi === 'komplain') {
                        Swal.fire({
                            icon: 'info',
                            title: 'Ajukan Komplain',
                            text: 'Halaman pengajuan komplain untuk ' + pesanan.no_pesanan + ' akan tersedia pada modul #10.',
                            confirmButtonText: 'Oke',
                            buttonsStyling: false,
                            customClass: { confirmButton: 'lp-btn-utama' }
                        });
                    } else if (aksi === 'info-antrean') {
                        toast('info', 'Pembayaran sudah lunas. Admin sedang memilih desainer yang sesuai.');
                    }
                });
            });
        }

        // ==================== Render Hasil Pelacakan ====================
        function tampilkanPesanan(pesanan, beriNotif) {
            if (!pesanan) return;

            if (elNo) elNo.textContent = pesanan.no_pesanan;
            if (elBadge) {
                elBadge.textContent = pesanan.status;
                elBadge.className = 'lp-pill-status ' + kelasBadgeStatus(pesanan.status);
            }
            if (elLayanan) elLayanan.textContent = pesanan.layanan;
            if (elProyek) elProyek.textContent = pesanan.nama_proyek;
            if (elDesainer) elDesainer.textContent = pesanan.desainer;
            if (elDesainerIn) elDesainerIn.textContent = pesanan.desainer_in || 'V';
            if (elDeadline) elDeadline.textContent = pesanan.deadline;
            if (elBayar) elBayar.textContent = pesanan.bayar;

            // Perbarui Stepper Progres
            if (stepperEl) {
                var tahapAktif = Number(pesanan.tahap_idx || 0);
                stepperEl.querySelectorAll('.lp-step').forEach(function (li) {
                    var idx = Number(li.getAttribute('data-step-idx'));
                    var dot = li.querySelector('.lp-step-dot');
                    li.classList.remove('selesai', 'aktif');

                    if (idx < tahapAktif) {
                        li.classList.add('selesai');
                        if (dot) dot.innerHTML = '<i class="fa-solid fa-check"></i>';
                    } else if (idx === tahapAktif) {
                        li.classList.add('aktif');
                        if (dot) {
                            dot.innerHTML = idx === 3
                                ? '<i class="fa-solid fa-check"></i>'
                                : String(idx + 1);
                        }
                    } else {
                        if (dot) dot.textContent = String(idx + 1);
                    }
                });
            }

            // Perbarui Riwayat Perubahan Status
            if (riwayatListEl) {
                var daftarRw = Array.isArray(pesanan.riwayat) ? pesanan.riwayat : [];
                riwayatListEl.innerHTML = daftarRw.map(function (rw) {
                    return '<li><time>' + escapeHtml(rw.waktu) + '</time><span>' + escapeHtml(rw.ket) + '</span></li>';
                }).join('');
            }

            // Perbarui Tombol Aksi Lanjutan
            renderAksiLanjutan(pesanan);

            // Tandai kartu terpilih di Riwayat Pesanan & chip contoh
            document.querySelectorAll('[data-item-no]').forEach(function (card) {
                card.classList.toggle('terpilih', card.getAttribute('data-item-no') === pesanan.no_pesanan);
            });
            document.querySelectorAll('[data-pilih-no]').forEach(function (chip) {
                chip.classList.toggle('aktif', chip.getAttribute('data-pilih-no') === pesanan.no_pesanan);
            });

            if (beriNotif) {
                toast('success', 'Menampilkan progres pesanan ' + pesanan.no_pesanan + ' (' + pesanan.status + ').');
            }
        }

        // ==================== Pencarian Nomor Pesanan ====================
        function cariPesanan(nomorInput) {
            var kueri = (nomorInput || '').trim().toUpperCase();

            if (!kueri) {
                Swal.fire({
                    icon: 'error',
                    title: 'PESANAN TIDAK DITEMUKAN',
                    text: 'Nomor pesanan kosong, tidak ditemukan, atau bukan milik akun Anda. Silakan periksa kembali nomor pesanan.',
                    confirmButtonText: 'Tutup',
                    buttonsStyling: false,
                    customClass: { confirmButton: 'lp-btn-garis' }
                });
                return;
            }

            var cocok = daftarPesanan.find(function (p) {
                return (p.no_pesanan || '').toUpperCase() === kueri;
            });

            if (!cocok) {
                Swal.fire({
                    icon: 'error',
                    title: 'PESANAN TIDAK DITEMUKAN',
                    text: 'Nomor pesanan "' + nomorInput.trim() + '" tidak ditemukan atau bukan milik akun Anda. Silakan periksa kembali nomor pesanan.',
                    confirmButtonText: 'Tutup',
                    buttonsStyling: false,
                    customClass: { confirmButton: 'lp-btn-garis' }
                });
                return;
            }

            tampilkanPesanan(cocok, true);
        }

        if (formCari) {
            formCari.addEventListener('submit', function (e) {
                e.preventDefault();
                cariPesanan(inputCari ? inputCari.value : '');
            });
        }

        // Klik contoh nomor pesanan dummy
        document.querySelectorAll('[data-pilih-no]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                var no = chip.getAttribute('data-pilih-no');
                if (inputCari) inputCari.value = no;
                cariPesanan(no);
            });
        });

        // Klik tombol Lihat > di panel Riwayat Pesanan
        document.querySelectorAll('[data-lihat-no]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var no = btn.getAttribute('data-lihat-no');
                if (inputCari) inputCari.value = no;
                var cocok = daftarPesanan.find(function (p) { return p.no_pesanan === no; });
                if (cocok) {
                    tampilkanPesanan(cocok, true);
                }
            });
        });

        // ==================== Urutkan Riwayat Pesanan ====================
        if (selectUrut && daftarRiwayatWrap) {
            selectUrut.addEventListener('change', function () {
                var arah = selectUrut.value;
                var kartu = Array.from(daftarRiwayatWrap.querySelectorAll('.lp-item-riwayat'));
                kartu.sort(function (a, b) {
                    var ta = Number(a.getAttribute('data-urutan') || 0);
                    var tb = Number(b.getAttribute('data-urutan') || 0);
                    return arah === 'terlama' ? ta - tb : tb - ta;
                });
                kartu.forEach(function (el) {
                    daftarRiwayatWrap.appendChild(el);
                });
            });
        }

        // Render awal aksi lanjutan untuk pesanan default
        if (daftarPesanan.length > 0) {
            var defaultPesanan = daftarPesanan[3] || daftarPesanan[0];
            tampilkanPesanan(defaultPesanan, false);
        }
    });
})();
