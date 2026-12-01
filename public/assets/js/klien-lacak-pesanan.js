/* Viz3D — Interaksi Halaman Lacak Progres Pesanan (Terhubung 100% ke MySQL via CklienLacak) */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var halaman = document.getElementById('halamanLacakPesanan');
        if (!halaman) return;

        var dataEl = document.getElementById('dataPesananLacak');
        var dataAwalEl = document.getElementById('dataPesananAwal');
        var daftarPesanan = [];
        var pesananAwal = null;

        try {
            daftarPesanan = JSON.parse(dataEl ? dataEl.textContent : '[]');
            pesananAwal = JSON.parse(dataAwalEl ? dataAwalEl.textContent : 'null');
        } catch (err) {
            daftarPesanan = [];
            pesananAwal = null;
        }

        var csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        var urlCari = halaman.dataset.urlCari || '/pesanan/lacak/cari';
        var urlDetailTpl = halaman.dataset.urlDetail || '/pesanan/lacak/__ID__/detail';
        var urlTinjauTpl = halaman.dataset.urlTinjau || '/pesanan/tinjau-hasil/__ID__';
        var urlFinal = halaman.dataset.urlFinal || '/pesanan/hasil-final';

        var formCari = document.getElementById('formCariPesanan');
        var inputCari = document.getElementById('inputCariNoPesanan');
        var btnCari = document.getElementById('btnCariPesanan');
        var bannerNotif = document.getElementById('bannerPerubahanStatus');
        var btnTutupNotif = document.getElementById('btnTutupNotifStatus');
        var selectUrut = document.getElementById('selectUrutRiwayat');
        var daftarRiwayatWrap = document.getElementById('daftarRiwayatPesanan');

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
            if (s === 'dikerjakan' || s.indexOf('tinjau') !== -1) return 'dikerjakan';
            return 'menunggu';
        }

        if (btnTutupNotif && bannerNotif) {
            btnTutupNotif.addEventListener('click', function () {
                bannerNotif.style.opacity = '0';
                bannerNotif.style.transform = 'translateY(-6px)';
                setTimeout(function () {
                    bannerNotif.hidden = true;
                }, 180);
            });
        }

        /* ---------------- 1. Render Aksi Lanjutan Sesuai Status & Ketersediaan Hasil ---------------- */
        function renderAksiLanjutan(pesanan) {
            if (!wadahAksi || !pesanan) return;
            var status = (pesanan.status || '').toLowerCase();
            var urlTinjauPesanan = urlTinjauTpl.replace('__ID__', encodeURIComponent(String(pesanan.id || '')));
            var html = '';

            var urlFinalPesanan = urlFinal.indexOf('__ID__') !== -1
                ? urlFinal.replace('__ID__', encodeURIComponent(String(pesanan.id || '')))
                : urlFinal;

            if (status === 'selesai') {
                html =
                    '<a href="' + escapeHtml(urlFinalPesanan) + '" class="lp-btn-utama">' +
                        '<i class="fa-solid fa-box-open"></i>' +
                        '<span>Lihat Hasil Final</span>' +
                    '</a>';
            } else if (pesanan.ada_hasil || status === 'dikerjakan' || status === 'revisi' || status.indexOf('tinjau') !== -1) {
                html =
                    '<a href="' + escapeHtml(urlTinjauPesanan) + '" class="lp-btn-utama">' +
                        '<i class="fa-regular fa-eye"></i>' +
                        '<span>Tinjau Hasil &amp; Revisi</span>' +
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
                    if (aksi === 'komplain') {
                        Swal.fire({
                            icon: 'info',
                            title: 'Ajukan Komplain',
                            text: 'Halaman pengajuan komplain untuk ' + pesanan.no_pesanan + ' akan tersedia pada modul #10.',
                            confirmButtonText: 'Oke',
                            buttonsStyling: false,
                            customClass: { confirmButton: 'lp-btn-utama' }
                        });
                    } else if (aksi === 'info-antrean') {
                        toast('info', 'Pesanan ' + pesanan.no_pesanan + ' sedang menunggu penugasan desainer oleh Admin.');
                    }
                });
            });
        }

        /* ---------------- 2. Render Hasil Pelacakan, Stepper, & Kronologi Riwayat ---------------- */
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
            if (elDesainerIn) elDesainerIn.textContent = pesanan.desainer_in || '?';
            if (elDeadline) elDeadline.textContent = pesanan.deadline;
            if (elBayar) elBayar.textContent = pesanan.bayar;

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

            if (riwayatListEl) {
                var daftarRw = Array.isArray(pesanan.riwayat) ? pesanan.riwayat : [];
                if (daftarRw.length === 0) {
                    riwayatListEl.innerHTML = '<li><time>-</time><span>Belum ada catatan perubahan status.</span></li>';
                } else {
                    riwayatListEl.innerHTML = daftarRw.map(function (rw) {
                        return '<li><time>' + escapeHtml(rw.waktu) + '</time><span>' + escapeHtml(rw.ket) + '</span></li>';
                    }).join('');
                }
            }

            renderAksiLanjutan(pesanan);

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

        function popupTidakDitemukan(pesan) {
            if (typeof Swal === 'undefined') return;
            Swal.fire({
                icon: 'error',
                title: 'PESANAN TIDAK DITEMUKAN',
                text: pesan || 'Nomor pesanan kosong, tidak ditemukan, atau bukan milik akun Anda. Silakan periksa kembali nomor pesanan.',
                confirmButtonText: 'Tutup',
                buttonsStyling: false,
                customClass: { confirmButton: 'lp-btn-garis' }
            });
        }

        /* ---------------- 3. Pencarian Real-Time ke Server (POST /pesanan/lacak/cari) ---------------- */
        async function cariPesananServer(nomorInput) {
            var kueri = (nomorInput || '').trim();
            if (!kueri) {
                popupTidakDitemukan('Nomor pesanan kosong. Silakan ketik nomor pesanan Anda terlebih dahulu.');
                return;
            }

            if (btnCari) {
                btnCari.disabled = true;
                btnCari.textContent = 'Mencari...';
            }

            try {
                var res = await fetch(urlCari, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ no_pesanan: kueri })
                });

                var payload = await res.json().catch(function () { return {}; });
                if (!res.ok || !payload.ditemukan || !payload.data) {
                    popupTidakDitemukan(payload.pesan);
                    return;
                }

                tampilkanPesanan(payload.data, true);
            } catch (err) {
                popupTidakDitemukan('Gagal menghubungi server untuk mencari nomor pesanan.');
            } finally {
                if (btnCari) {
                    btnCari.disabled = false;
                    btnCari.textContent = 'Cari';
                }
            }
        }

        /* ---------------- 4. Muat Detail Real-Time dari Server (GET /pesanan/lacak/{id}/detail) ---------------- */
        async function muatDetailPesanan(idPesanan, noFallback) {
            if (!idPesanan) return;
            var url = urlDetailTpl.replace('__ID__', encodeURIComponent(String(idPesanan)));

            try {
                var res = await fetch(url, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' }
                });
                var payload = await res.json().catch(function () { return {}; });
                if (res.ok && payload.ditemukan && payload.data) {
                    tampilkanPesanan(payload.data, true);
                    return;
                }
            } catch (err) {
                // Fallback ke data yang sudah dimuat dari DB saat initial render
            }

            var lokal = daftarPesanan.find(function (p) {
                return String(p.id) === String(idPesanan) || p.no_pesanan === noFallback;
            });
            if (lokal) {
                tampilkanPesanan(lokal, true);
            }
        }

        if (formCari) {
            formCari.addEventListener('submit', function (e) {
                e.preventDefault();
                cariPesananServer(inputCari ? inputCari.value : '');
            });
        }

        document.querySelectorAll('[data-pilih-no]').forEach(function (chip) {
            chip.addEventListener('click', function () {
                var no = chip.getAttribute('data-pilih-no');
                var id = chip.getAttribute('data-pilih-id');
                if (inputCari) inputCari.value = no;
                muatDetailPesanan(id, no);
            });
        });

        document.querySelectorAll('[data-lihat-no]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var no = btn.getAttribute('data-lihat-no');
                var id = btn.getAttribute('data-lihat-id');
                if (inputCari) inputCari.value = no;
                muatDetailPesanan(id, no);
            });
        });

        /* ---------------- 5. Urutkan Riwayat Pesanan ---------------- */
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

        // Inisialisasi awal aksi lanjutan
        if (pesananAwal) {
            tampilkanPesanan(pesananAwal, false);
        } else if (daftarPesanan.length > 0) {
            tampilkanPesanan(daftarPesanan[0], false);
        }
    });
})();
