/* ==========================================================================
   Viz3D — Halaman Viz3D Assistant (Versi Sederhana, Vanilla JS)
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

    function escapeHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

    function formatMarkdown(teks) {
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

    function cariJawabanFaq(pertanyaan, cakupan) {
        const q = pertanyaan.toLowerCase();
        let kandidat = null;
        let skorTertinggi = 0;

        FAQ.forEach((item) => {
            let skor = 0;
            if (cakupan !== 'Semua Layanan' && item.kategori === cakupan) skor += 2;
            (item.kata_kunci || []).forEach((kk) => {
                if (q.includes(kk.toLowerCase())) skor += 3;
            });
            if (skor > skorTertinggi) {
                skorTertinggi = skor;
                kandidat = item;
            }
        });

        if (kandidat) return kandidat;
        if (cakupan === '3D Modelling') return FAQ.find((f) => f.id === '3d_glb') || FAQ[0];
        if (cakupan === 'Desain Grafis') return FAQ.find((f) => f.id === 'grafis_poster') || FAQ[0];

        return {
            jawaban:
                'Untuk kebutuhan **' + cakupan + '**, kami menyarankan **Paket Standard** (3x revisi & file master HD). Pilih pintasan di samping untuk informasi paket atau cara order.',
            paket: {
                nama: 'Paket Standard — Rekomendasi Viz3D',
                harga: 'Rp175.000 (Grafis) / Rp350.000 (3D)',
                estimasi: '2 – 4 Hari Kerja • 3x Kuota Revisi'
            }
        };
    }

    function tambahPesanUser(teks, fileNama, cakupan) {
        sapaanEl.hidden = true;
        const el = document.createElement('div');
        el.className = 'ap-simple-msg-user';
        const prefix = cakupan && cakupan !== 'Semua Layanan' ? `[${cakupan}] ` : '';
        const lampiran = fileNama ? `<small>Lampiran: ${escapeHtml(fileNama)}</small>` : '';
        el.innerHTML = `${escapeHtml(prefix + teks)}${lampiran}<small>${waktuSekarang()}</small>`;
        logEl.appendChild(el);
        gulirKeBawah();
    }

    function tambahPesanBot(item) {
        const el = document.createElement('div');
        el.className = 'ap-simple-msg-bot';

        const paketHtml = item.paket
            ? `<div class="ap-simple-paket">
                   <strong>${escapeHtml(item.paket.nama)}</strong><br>
                   <span class="oranye fw-bold">${escapeHtml(item.paket.harga)}</span>
                   <small class="text-secondary"> &bull; ${escapeHtml(item.paket.estimasi)}</small>
               </div>`
            : '';

        el.innerHTML = `
            <div>${formatMarkdown(item.jawaban)}</div>
            ${paketHtml}
            <div class="ap-simple-actions">
                <button type="button" class="utama" data-aksi-bot="order">Buat Pesanan</button>
                <button type="button" data-topik="paket">Lihat Paket</button>
                <button type="button" data-topik="cara_order">Cara Order</button>
            </div>`;
        logEl.appendChild(el);
        gulirKeBawah();
    }

    function jalankanTopik(idTopik) {
        const item = FAQ.find((f) => f.id === idTopik);
        if (!item) return;
        tutupSidebarMobile();
        judulSesiEl.textContent = item.pertanyaan.slice(0, 42) + (item.pertanyaan.length > 42 ? '...' : '');
        tambahPesanUser(item.pertanyaan, null, selectCakupan.value);
        setTimeout(() => tambahPesanBot(item), 250);
    }

    function kirimManual(teksMentah) {
        const teks = teksMentah.trim();
        if (!teks) {
            galatEl.textContent = 'Ketikkan pertanyaan Anda terlebih dahulu.';
            return;
        }
        galatEl.textContent = '';

        const cakupan = selectCakupan.value;
        const fileNama = inputFile.files[0] ? inputFile.files[0].name : null;

        judulSesiEl.textContent = teks.slice(0, 42) + (teks.length > 42 ? '...' : '');
        tambahPesanUser(teks, fileNama, cakupan);
        tambahRiwayat(teks);

        inputPesan.value = '';
        resetLampiran();

        const jawaban = cariJawabanFaq(teks, cakupan);
        setTimeout(() => tambahPesanBot(jawaban), 300);
    }

    function tambahRiwayat(judul) {
        if (!daftarRiwayat) return;
        const li = document.createElement('li');
        li.dataset.judul = judul.toLowerCase();
        li.innerHTML = `<button type="button" data-pertanyaan-ulang="${escapeHtml(judul)}">${escapeHtml(judul)}</button>`;
        daftarRiwayat.prepend(li);
    }

    root.addEventListener('click', (e) => {
        const btnTopik = e.target.closest('[data-topik]');
        if (btnTopik) {
            jalankanTopik(btnTopik.dataset.topik);
            return;
        }
        const btnUlang = e.target.closest('[data-pertanyaan-ulang]');
        if (btnUlang) {
            tutupSidebarMobile();
            kirimManual(btnUlang.dataset.pertanyaanUlang);
            return;
        }
        if (e.target.closest('[data-aksi-bot="order"]')) {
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

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        kirimManual(inputPesan.value);
    });

    inputPesan.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            kirimManual(inputPesan.value);
        }
    });

    inputPesan.addEventListener('input', () => {
        galatEl.textContent = '';
    });

    function resetLampiran() {
        inputFile.value = '';
        kotakLampiran.hidden = true;
    }

    inputFile.addEventListener('change', () => {
        const f = inputFile.files[0];
        if (!f) return resetLampiran();
        namaLampiran.textContent = f.name;
        ukuranLampiran.textContent = (f.size / 1024).toFixed(1) + ' KB';
        kotakLampiran.hidden = false;
    });

    btnHapusLampiran.addEventListener('click', resetLampiran);

    document.getElementById('btnChatBaru')?.addEventListener('click', () => {
        logEl.innerHTML = '';
        sapaanEl.hidden = false;
        judulSesiEl.textContent = 'Chat Baru';
        inputPesan.value = '';
        galatEl.textContent = '';
        resetLampiran();
        tutupSidebarMobile();
    });

    if (inputCariRiwayat && daftarRiwayat) {
        inputCariRiwayat.addEventListener('input', () => {
            const kata = inputCariRiwayat.value.trim().toLowerCase();
            daftarRiwayat.querySelectorAll('li').forEach((li) => {
                li.hidden = Boolean(kata && !(li.dataset.judul || '').includes(kata));
            });
        });
    }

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

    if (tanyaAwal) kirimManual(tanyaAwal);
})();
