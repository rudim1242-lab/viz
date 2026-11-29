/* ==========================================================================
   Viz3D — Halaman Utama Publik (Modul #3, Vanilla JS)
   - S5-1-a / S4-1-a : Melihat Informasi Layanan (Modal Jasa Desain Grafis & 3D)
   - S5-1-b / S4-1-b : Melihat Portofolio (Sorotan 3D WebGL & Modal Galeri Bento)
   - Bilah Virtual Assistant melayang saat scroll
   - Filter Bintang & Pencarian Review Desainer
   - Toggle Selengkapnya Tim Desainer & 3D Artist
   ========================================================================== */
(function () {
    'use strict';

    /* ---------------- 1. Modal Native (<dialog class="dlg-publik">) ---------------- */
    function bukaDialog(dlg) {
        if (!dlg) return;
        if (typeof dlg.showModal === 'function') {
            dlg.showModal();
        } else {
            dlg.setAttribute('open', '');
        }
    }

    function tutupDialog(dlg) {
        if (!dlg) return;
        if (typeof dlg.close === 'function') {
            dlg.close();
        } else {
            dlg.removeAttribute('open');
        }
    }

    document.querySelectorAll('[data-buka-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.bukaModal);
            bukaDialog(target);
        });
    });

    document.querySelectorAll('.dlg-publik').forEach((dlg) => {
        dlg.querySelectorAll('[data-tutup-modal]').forEach((btn) => {
            btn.addEventListener('click', () => tutupDialog(dlg));
        });
        dlg.addEventListener('click', (e) => {
            if (e.target === dlg) tutupDialog(dlg);
        });
    });

    /* ---------------- 2. Galeri Bento Portofolio Kami & Tab Filter ---------------- */
    const modalBento = document.getElementById('modalGaleriBento');
    const tabBento = document.querySelectorAll('#tabFilterBento .filter-tab');
    const itemBento = document.querySelectorAll('#gridBentoPortofolio .gallery-item');

    function saringBento(kategoriFilter) {
        tabBento.forEach((t) => {
            t.classList.toggle('active', t.dataset.filter === kategoriFilter);
        });

        itemBento.forEach((item) => {
            const kat = item.dataset.kategori;
            const sub = item.dataset.sub;
            const cocok =
                kategoriFilter === 'Semua' ||
                kat === kategoriFilter ||
                sub === kategoriFilter;
            item.classList.toggle('sembunyi', !cocok);
        });
    }

    tabBento.forEach((tab) => {
        tab.addEventListener('click', () => saringBento(tab.dataset.filter));
    });

    document.querySelectorAll('[data-buka-galeri]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const filterAwal = btn.dataset.bukaGaleri || 'Semua';
            saringBento(filterAwal);
            bukaDialog(modalBento);
        });
    });

    // Klik kartu karya di dalam Bento -> pratinjau detail karya
    itemBento.forEach((item) => {
        item.addEventListener('click', (e) => {
            // Jika pengguna sedang memutar model-viewer, jangan tutup dengan popup
            if (e.target.tagName && e.target.tagName.toLowerCase() === 'model-viewer') return;

            const judul = item.dataset.judul;
            const desainer = item.dataset.desainer;
            const deskripsi = item.dataset.deskripsi;
            const sub = item.dataset.sub;
            const url = item.dataset.url;
            const is3d = item.dataset.tipe === '3d';

            const mediaHtml = is3d
                ? `<model-viewer src="${url}" camera-controls auto-rotate style="width:100%;height:320px;background:#ececf0;border-radius:10px;"></model-viewer>`
                : `<img src="${url}" alt="${judul}" style="width:100%;max-height:360px;object-fit:contain;border-radius:10px;background:#f4f4f7;">`;

            Swal.fire({
                title: judul,
                html: `
                    <div class="mb-3">${mediaHtml}</div>
                    <p class="mb-2 text-secondary">${deskripsi}</p>
                    <small class="fw-bold">Kategori: ${sub} &bull; Desainer: ${desainer}</small>
                `,
                width: 620,
                confirmButtonText: 'Tutup',
                buttonsStyling: false,
                customClass: { confirmButton: 'btn-utama' }
            });
        });
    });

    // Buka otomatis modal galeri jika diakses melalui route /portofolio (?galeri=1)
    const params = new URLSearchParams(window.location.search);
    if (params.get('galeri') === '1' || window.location.hash === '#galeri-bento') {
        saringBento('Semua');
        bukaDialog(modalBento);
    }

    /* ---------------- 3. Tombol Layar Penuh Pratinjau Portofolio ---------------- */
    document.querySelectorAll('[data-layar-penuh]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const wadah = document.getElementById(btn.dataset.layarPenuh);
            if (!wadah) return;
            if (!document.fullscreenElement && wadah.requestFullscreen) {
                wadah.requestFullscreen().catch(() => {});
            } else if (document.exitFullscreen) {
                document.exitFullscreen().catch(() => {});
            }
        });
    });

    /* ---------------- 4. Bilah Virtual Assistant Melayang saat Scroll ---------------- */
    const slotVa = document.getElementById('slotVirtualAssistant');
    const barVa = document.getElementById('barVirtualAssistant');
    if (slotVa && barVa && 'IntersectionObserver' in window) {
        const pengamatVa = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    barVa.classList.toggle('melayang', !entry.isIntersecting);
                });
            },
            { threshold: 0.15 }
        );
        pengamatVa.observe(slotVa);
    }

    /* ---------------- 5. Pencarian, Filter Bintang & Slider Review ---------------- */
    const inputCariReview = document.getElementById('inputCariReview');
    const tombolBintang = document.querySelectorAll('.rv-filter-btn');
    const trackReview = document.getElementById('trackReview');
    const kartuReview = document.querySelectorAll('#trackReview .rv-kartu');
    const pesanReviewKosong = document.getElementById('reviewKosongMsg');
    let bintangAktif = 0;

    function saringReview() {
        const kata = (inputCariReview?.value || '').trim().toLowerCase();
        let tampil = 0;

        kartuReview.forEach((kartu) => {
            const b = Number(kartu.dataset.bintang) || 0;
            const teks = kartu.dataset.pencarian || '';
            const cocokBintang = bintangAktif === 0 || b === bintangAktif;
            const cocokKata = !kata || teks.includes(kata);
            const cocok = cocokBintang && cocokKata;

            kartu.hidden = !cocok;
            if (cocok) tampil++;
        });

        if (pesanReviewKosong) {
            pesanReviewKosong.hidden = tampil > 0;
        }
    }

    tombolBintang.forEach((btn) => {
        btn.addEventListener('click', () => {
            bintangAktif = Number(btn.dataset.bintang) || 0;
            tombolBintang.forEach((b) => b.classList.toggle('active', b === btn));
            saringReview();
        });
    });

    if (inputCariReview) {
        inputCariReview.addEventListener('input', saringReview);
    }

    const btnPrev = document.getElementById('btnReviewPrev');
    const btnNext = document.getElementById('btnReviewNext');
    if (trackReview && btnPrev && btnNext) {
        btnPrev.addEventListener('click', () => {
            trackReview.scrollBy({ left: -340, behavior: 'smooth' });
        });
        btnNext.addEventListener('click', () => {
            trackReview.scrollBy({ left: 340, behavior: 'smooth' });
        });
    }

    /* ---------------- 6. Toggle Selengkapnya Tim Desainer & 3D Artist ---------------- */
    const btnToggleDesainer = document.getElementById('btnToggleDesainer');
    const kartuEkstra = document.querySelectorAll('.desainer-ekstra');
    let desainerTerbuka = false;

    if (btnToggleDesainer && kartuEkstra.length) {
        btnToggleDesainer.addEventListener('click', () => {
            desainerTerbuka = !desainerTerbuka;
            kartuEkstra.forEach((k) => {
                k.hidden = !desainerTerbuka;
            });
            btnToggleDesainer.innerHTML = desainerTerbuka
                ? '<span>Tampilkan Lebih Sedikit</span> <i class="fa-solid fa-chevron-up"></i>'
                : '<span>Selengkapnya</span> <i class="fa-solid fa-chevron-down"></i>';
        });
    }
})();
