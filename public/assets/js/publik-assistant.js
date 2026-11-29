/* ==========================================================================
   Viz3D — Halaman Viz3D Assistant / ChatBot AI (Modul #3, Vanilla JS)
   Proses S5-2-a & S4-4-a : Bertanya ke ChatBot dan Menerima Rekomendasi
   ========================================================================== */
(function () {
    'use strict';

    const root = document.getElementById('halamanAssistant');
    if (!root) return;

    const FAQ = JSON.parse(root.dataset.faq || '[]');
    const tanyaAwal = (root.dataset.tanyaAwal || '').trim();

    const sapaanEl = document.getElementById('tampilanSapaanAwal');
    const logEl = document.getElementById('logPesanChat');
    const panelEl = document.getElementById('panelPercakapan');
    const judulSesiEl = document.getElementById('judulSesiChat');

    const form = document.getElementById('formChatAssistant');
    const inputPesan = document.getElementById('inputPesanAssistant');
    const selectCakupan = document.getElementById('selectCakupanLayanan');
    const galatEl = document.getElementById('galatChatAssistant');

    const inputFile = document.getElementById('inputFileChat');
    const kotakLampiran = document.getElementById('kotakLampiranChat');
    const namaLampiran = document.getElementById('namaLampiranChat');
    const ukuranLampiran = document.getElementById('ukuranLampiranChat');
    const btnHapusLampiran = document.getElementById('btnHapusLampiranChat');

    const daftarRiwayat = document.getElementById('daftarRiwayatChat');
    const inputCariRiwayat = document.getElementById('inputCariRiwayat');
    const sidebar = document.getElementById('sidebarAssistant');
    const backdrop = document.getElementById('backdropAssistant');

    /* ---------------- Utilitas ---------------- */
    function escapeHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

    function formatMarkdownSederhana(teks) {
        return escapeHtml(teks)
            .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
            .replace(/\n/g, '<br>');
    }

    function waktuSekarang() {
        const d = new Date();
        return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
    }

    function gulirKeBawah() {
        panelEl.scrollTo({ top: panelEl.scrollHeight, behavior: 'smooth' });
    }

    /* ---------------- Pencocokan Pertanyaan ke Basis Pengetahuan FAQ ---------------- */
    function cariJawabanFaq(pertanyaan, cakupan) {
        const q = pertanyaan.toLowerCase();
        let kandidatTerbaik = null;
        let skorTertinggi = 0;

        FAQ.forEach((item) => {
            let skor = 0;
            if (cakupan !== 'Semua Layanan' && item.kategori === cakupan) {
                skor += 2;
            }
            (item.kata_kunci || []).forEach((kk) => {
                if (q.includes(kk.toLowerCase())) {
                    skor += 3;
                }
            });
            if (skor > skorTertinggi) {
                skorTertinggi = skor;
                kandidatTerbaik = item;
            }
        });

        if (kandidatTerbaik) return kandidatTerbaik;

        // Fallback cerdas berdasarkan filter cakupan layanan
        if (cakupan === '3D Modelling') {
            return FAQ.find((f) => f.id === '3d_glb') || FAQ[0];
        }
        if (cakupan === 'Desain Grafis') {
            return FAQ.find((f) => f.id === 'grafis_poster') || FAQ[0];
        }
        return {
            judul: 'Rekomendasi Layanan Viz3D',
            jawaban:
                "Terima kasih atas pertanyaan Anda! Untuk kebutuhan **" +
                cakupan +
                "**, tim Viz3D menyarankan **Paket Standard** karena sudah mencakup **3x kuota revisi** dan **file master resolusi tinggi**.\n\nSilakan pilih pintasan **Rekomendasi Paket**, **Kategori Layanan**, atau **Cara Order** di bawah untuk melihat rincian lengkapnya.",
            paket: {
                nama: 'Paket Standard — Rekomendasi Viz3D Assistant',
                harga: 'Rp175.000 (Grafis) / Rp350.000 (3D)',
                estimasi: 'Estimasi 2 – 4 Hari Kerja • 3x Kuota Revisi'
            }
        };
    }

    /* ---------------- Render Gelembung Chat Pengguna & Bot ---------------- */
    function tambahPesanPengguna(teks, infoLampiran, cakupan) {
        sapaanEl.hidden = true;

        const el = document.createElement('div');
        el.className = 'ap-user';
        const tagCakupan = cakupan && cakupan !== 'Semua Layanan' ? `[${cakupan}] ` : '';
        const lampiranHtml = infoLampiran
            ? `<small><i class="fa-regular fa-image"></i> Lampiran: ${escapeHtml(infoLampiran)}</small>`
            : '';

        el.innerHTML = `${escapeHtml(tagCakupan + teks)}${lampiranHtml}<small>${waktuSekarang()}</small>`;
        logEl.appendChild(el);
        gulirKeBawah();
    }

    function tampilkanIndikatorKetik() {
        const el = document.createElement('div');
        el.className = 'ap-bot ap-ketik';
        el.innerHTML = `
            <span class="ap-orb"></span>
            <div class="ap-bot-isi">
                <p><i></i><i></i><i></i></p>
            </div>`;
        logEl.appendChild(el);
        gulirKeBawah();
        return el;
    }

    function tambahPesanBot(itemFaq) {
        const el = document.createElement('div');
        el.className = 'ap-bot';

        let kartuPaketHtml = '';
        if (itemFaq.paket) {
            kartuPaketHtml = `
                <div class="ap-kartu mt-2" style="min-height:auto;">
                    <div>
                        <strong class="d-flex align-items-center gap-2">
                            <i class="fa-solid fa-box-open oranye"></i>
                            <span>${escapeHtml(itemFaq.paket.nama)}</span>
                        </strong>
                        <p class="mt-1 mb-0">
                            <strong class="oranye">${escapeHtml(itemFaq.paket.harga)}</strong>
                            &bull; <small>${escapeHtml(itemFaq.paket.estimasi)}</small>
                        </p>
                    </div>
                </div>`;
        }

        el.innerHTML = `
            <span class="ap-orb"></span>
            <div class="ap-bot-isi">
                <p>${formatMarkdownSederhana(itemFaq.jawaban)}</p>
                ${kartuPaketHtml}
                <div class="ap-aksi-bot">
                    <button type="button" class="ap-pil gelap" data-aksi-bot="order">
                        <i class="fa-solid fa-cart-plus"></i>
                        <span>Order Paket Ini</span>
                    </button>
                    <button type="button" class="ap-pil" data-topik="paket">
                        <i class="fa-solid fa-tags"></i>
                        <span>Bandingkan Paket</span>
                    </button>
                    <button type="button" class="ap-pil" data-topik="cara_order">
                        <i class="fa-solid fa-circle-question"></i>
                        <span>Cara Order</span>
                    </button>
                </div>
            </div>`;

        logEl.appendChild(el);
        gulirKeBawah();
    }

    /* ---------------- Kirim Pertanyaan (Dari Input atau Tombol Topik) ---------------- */
    function jalankanTopik(idTopik) {
        const item = FAQ.find((f) => f.id === idTopik);
        if (!item) return;

        tutupSidebarMobile();
        judulSesiEl.textContent = item.pertanyaan.slice(0, 42) + (item.pertanyaan.length > 42 ? '...' : '');
        tambahPesanPengguna(item.pertanyaan, null, selectCakupan.value);

        const ketikEl = tampilkanIndikatorKetik();
        setTimeout(() => {
            ketikEl.remove();
            tambahPesanBot(item);
        }, 420);
    }

    function kirimPertanyaanManual(teksPertanyaan) {
        const teks = teksPertanyaan.trim();
        if (!teks) {
            galatEl.textContent = 'Ketikkan pertanyaan Anda terlebih dahulu.';
            return;
        }
        galatEl.textContent = '';

        const cakupan = selectCakupan.value;
        const fileLampiran = inputFile.files[0] ? inputFile.files[0].name : null;

        judulSesiEl.textContent = teks.slice(0, 42) + (teks.length > 42 ? '...' : '');
        tambahPesanPengguna(teks, fileLampiran, cakupan);
        tambahKeRiwayatSidebar(teks);

        inputPesan.value = '';
        resetLampiran();

        const jawaban = cariJawabanFaq(teks, cakupan);
        const ketikEl = tampilkanIndikatorKetik();
        setTimeout(() => {
            ketikEl.remove();
            tambahPesanBot(jawaban);
        }, 480);
    }

    function tambahKeRiwayatSidebar(judul) {
        if (!daftarRiwayat) return;
        const li = document.createElement('li');
        li.dataset.judul = judul.toLowerCase();
        const singkat = judul.slice(0, 28) + (judul.length > 28 ? '...' : '');
        li.innerHTML = `
            <button type="button" data-pertanyaan-ulang="${escapeHtml(judul)}">
                <span class="ap-inisial or">AI</span>
                <span class="teks">${escapeHtml(singkat)}</span>
            </button>`;
        daftarRiwayat.prepend(li);
    }

    /* ---------------- Event Listeners ---------------- */
    // Klik tombol dengan atribut [data-topik] atau [data-aksi-bot]
    root.addEventListener('click', (e) => {
        const btnTopik = e.target.closest('[data-topik]');
        if (btnTopik) {
            jalankanTopik(btnTopik.dataset.topik);
            return;
        }

        const btnUlang = e.target.closest('[data-pertanyaan-ulang]');
        if (btnUlang) {
            tutupSidebarMobile();
            kirimPertanyaanManual(btnUlang.dataset.pertanyaanUlang);
            return;
        }

        const btnOrder = e.target.closest('[data-aksi-bot="order"]');
        if (btnOrder) {
            Swal.fire({
                icon: 'success',
                title: 'Lanjut ke Pemesanan',
                text: 'Rekomendasi paket telah dipilih. Anda akan diarahkan ke halaman Buat Pesanan (Modul #4).',
                background: '#9FED72',
                color: '#143601',
                iconColor: '#143601',
                confirmButtonText: 'Oke'
            });
        }
    });

    // Submit form chat
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        kirimPertanyaanManual(inputPesan.value);
    });

    // Tekan Enter di textarea untuk kirim (Shift+Enter untuk baris baru)
    inputPesan.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            kirimPertanyaanManual(inputPesan.value);
        }
    });

    inputPesan.addEventListener('input', () => {
        galatEl.textContent = '';
    });

    // Lampiran gambar referensi
    function resetLampiran() {
        inputFile.value = '';
        kotakLampiran.hidden = true;
    }

    inputFile.addEventListener('change', () => {
        const f = inputFile.files[0];
        if (!f) {
            resetLampiran();
            return;
        }
        namaLampiran.textContent = f.name;
        ukuranLampiran.textContent = (f.size / 1024).toFixed(1) + ' KB';
        kotakLampiran.hidden = false;
    });

    btnHapusLampiran.addEventListener('click', resetLampiran);

    // Contoh prompt otomatis (ikon lampu)
    const contohPrompts = [
        'Berapa harga paket 3D Modelling untuk render interior dapur?',
        'Saya butuh desain poster festival musik, paket mana yang cocok?',
        'Bagaimana cara order dan metode pembayaran yang tersedia?',
        'Berapa kali kuota revisi untuk paket Standard?'
    ];
    let idxPrompt = 0;
    document.getElementById('btnPromptAcak').addEventListener('click', () => {
        inputPesan.value = contohPrompts[idxPrompt % contohPrompts.length];
        idxPrompt++;
        inputPesan.focus();
    });

    // Tombol + Chat Baru
    document.getElementById('btnChatBaru').addEventListener('click', () => {
        logEl.innerHTML = '';
        sapaanEl.hidden = false;
        judulSesiEl.textContent = 'Konsultasi Layanan Viz3D';
        inputPesan.value = '';
        galatEl.textContent = '';
        resetLampiran();
        tutupSidebarMobile();
    });

    // Pencarian Riwayat Chat di Sidebar
    if (inputCariRiwayat && daftarRiwayat) {
        inputCariRiwayat.addEventListener('input', () => {
            const kata = inputCariRiwayat.value.trim().toLowerCase();
            daftarRiwayat.querySelectorAll('li').forEach((li) => {
                const judul = li.dataset.judul || '';
                li.hidden = Boolean(kata && !judul.includes(kata));
            });
        });
    }

    // Toggle Mode Gelap
    const btnModeGelap = document.getElementById('btnToggleModeGelap');
    if (btnModeGelap) {
        btnModeGelap.addEventListener('click', () => {
            const aktif = document.body.classList.toggle('mode-gelap');
            btnModeGelap.innerHTML = aktif
                ? '<i class="fa-solid fa-sun oranye"></i><span>Mode Terang</span>'
                : '<i class="fa-solid fa-moon"></i><span>Mode Gelap</span>';
        });
    }

    // Sidebar Mobile
    function tutupSidebarMobile() {
        sidebar?.classList.remove('buka');
        backdrop?.classList.remove('tampil');
    }

    document.getElementById('btnBukaSidebarAp')?.addEventListener('click', () => {
        sidebar?.classList.add('buka');
        backdrop?.classList.add('tampil');
    });
    document.getElementById('btnTutupSidebarAp')?.addEventListener('click', tutupSidebarMobile);
    backdrop?.addEventListener('click', tutupSidebarMobile);

    // Jika ada parameter ?tanya=... dari Beranda, langsung jalankan!
    if (tanyaAwal) {
        kirimPertanyaanManual(tanyaAwal);
    }
})();
