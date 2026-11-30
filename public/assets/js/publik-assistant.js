/* ==========================================================================
   Viz3D — Halaman Viz3D Assistant (Terhubung 100% ke Cassistant@kirimPesan)
   Proses S5-2-a & S4-4-a : Bertanya ke ChatBot dan Menerima Rekomendasi DB
   ========================================================================== */
(function () {
    'use strict';

    const root = document.getElementById('halamanAssistant');
    if (!root) return;

    const urlTanya = root.dataset.urlTanya || '/assistant/tanya';
    const urlOrder = root.dataset.urlOrder || '/pesanan/buat';
    const chatbotAktif = root.dataset.aktif === '1';
    const tanyaAwal = (root.dataset.tanyaAwal || '').trim();
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const sapaanEl = document.getElementById('tampilanSapaanAwal');
    const logEl = document.getElementById('logPesanChat');
    const panelEl = document.getElementById('panelPercakapan');
    const judulSesiEl = document.getElementById('judulSesiChat');

    const form = document.getElementById('formChatAssistant');
    const inputPesan = document.getElementById('inputPesanAssistant');
    const selectCakupan = document.getElementById('selectCakupanLayanan');
    const btnKirim = document.getElementById('btnKirimPesan');
    const galatEl = document.getElementById('galatChatAssistant');

    const inputFile = document.getElementById('inputFileChat');
    const kotakLampiran = document.getElementById('kotakLampiranChat');
    const namaLampiran = document.getElementById('namaLampiranChat');
    const ukuranLampiran = document.getElementById('ukuranLampiranChat');
    const btnHapusLampiran = document.getElementById('btnHapusLampiranChat');

    const daftarFaqSidebar = document.getElementById('daftarFaqSidebar');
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
        if (panelEl) {
            panelEl.scrollTo({ top: panelEl.scrollHeight, behavior: 'smooth' });
        }
    }

    function tambahPesanUser(teks, fileNama, cakupan) {
        if (sapaanEl) sapaanEl.hidden = true;
        const el = document.createElement('div');
        el.className = 'ap-simple-msg-user';
        const prefix = cakupan && cakupan !== 'Semua Layanan' ? `[${cakupan}] ` : '';
        const lampiran = fileNama ? `<small>Lampiran: ${escapeHtml(fileNama)}</small>` : '';
        el.innerHTML = `${escapeHtml(prefix + teks)}${lampiran}<small>${waktuSekarang()}</small>`;
        logEl.appendChild(el);
        gulirKeBawah();
    }

    function tambahIndikatorKetik() {
        const el = document.createElement('div');
        el.className = 'ap-simple-msg-bot';
        el.innerHTML = '<div class="text-secondary small"><i class="fa-solid fa-spinner fa-spin me-1"></i> Mencari informasi &amp; rekomendasi layanan...</div>';
        logEl.appendChild(el);
        gulirKeBawah();
        return el;
    }

    function renderBalasanBot(elTarget, data) {
        const daftarRekomendasi = Array.isArray(data.rekomendasi) ? data.rekomendasi : [];
        const paketHtml = daftarRekomendasi.map((p) => {
            const urlPesan = `${urlOrder}?kategori=${encodeURIComponent(p.kategori || '')}`;
            return `
                <div class="ap-simple-paket mt-2">
                    <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                        <strong>${escapeHtml(p.nama)}</strong>
                        <span class="oranye fw-bold">${escapeHtml(p.harga)}</span>
                    </div>
                    <small class="text-secondary d-block">${escapeHtml(p.deskripsi)}</small>
                    <small class="text-muted">${escapeHtml(p.kategori)} &bull; ${escapeHtml(p.estimasi)}</small>
                    <div class="mt-2">
                        <a href="${escapeHtml(urlPesan)}" class="btn btn-sm btn-dark">Order Sekarang</a>
                    </div>
                </div>
            `;
        }).join('');

        elTarget.innerHTML = `
            <div>${formatMarkdown(data.jawaban || 'Tidak ada jawaban ditemukan.')}</div>
            ${paketHtml}
        `;
        gulirKeBawah();
    }

    function tambahRiwayat(judul) {
        if (!daftarRiwayat) return;
        const li = document.createElement('li');
        li.dataset.judul = judul.toLowerCase();
        li.innerHTML = `<button type="button" data-tanya-faq="${escapeHtml(judul)}">${escapeHtml(judul)}</button>`;
        daftarRiwayat.prepend(li);
    }

    async function kirimKeServer(teksMentah) {
        if (!chatbotAktif) {
            if (galatEl) galatEl.textContent = 'Layanan Viz3D Assistant sedang dinonaktifkan sementara oleh Admin.';
            return;
        }

        const teks = (teksMentah || '').trim();
        if (!teks) {
            if (galatEl) galatEl.textContent = 'Ketikkan pertanyaan Anda terlebih dahulu.';
            return;
        }
        if (galatEl) galatEl.textContent = '';

        const cakupan = selectCakupan ? selectCakupan.value : 'Semua Layanan';
        const fileNama = inputFile && inputFile.files[0] ? inputFile.files[0].name : null;

        if (judulSesiEl) {
            judulSesiEl.textContent = teks.slice(0, 42) + (teks.length > 42 ? '...' : '');
        }

        tambahPesanUser(teks, fileNama, cakupan);
        tambahRiwayat(teks);

        if (inputPesan) inputPesan.value = '';
        resetLampiran();

        const loaderEl = tambahIndikatorKetik();
        if (btnKirim) btnKirim.disabled = true;

        try {
            const resp = await fetch(urlTanya, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ pesan: teks, cakupan: cakupan })
            });

            const data = await resp.json();
            if (!resp.ok) {
                renderBalasanBot(loaderEl, {
                    jawaban: data.message || 'Gagal memproses pertanyaan. Silakan coba lagi.',
                    rekomendasi: []
                });
            } else {
                renderBalasanBot(loaderEl, data);
            }
        } catch (err) {
            renderBalasanBot(loaderEl, {
                jawaban: 'Terjadi gangguan koneksi ke server saat menghubungi Viz3D Assistant.',
                rekomendasi: []
            });
        } finally {
            if (btnKirim && chatbotAktif) btnKirim.disabled = false;
        }
    }

    root.addEventListener('click', (e) => {
        const btnFaq = e.target.closest('[data-tanya-faq]');
        if (btnFaq) {
            tutupSidebarMobile();
            kirimKeServer(btnFaq.getAttribute('data-tanya-faq'));
        }
    });

    if (form) {
        form.addEventListener('submit', (e) => {
            e.preventDefault();
            kirimKeServer(inputPesan ? inputPesan.value : '');
        });
    }

    if (inputPesan) {
        inputPesan.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                kirimKeServer(inputPesan.value);
            }
        });
        inputPesan.addEventListener('input', () => {
            if (galatEl) galatEl.textContent = '';
        });
    }

    function resetLampiran() {
        if (inputFile) inputFile.value = '';
        if (kotakLampiran) kotakLampiran.hidden = true;
    }

    if (inputFile) {
        inputFile.addEventListener('change', () => {
            const f = inputFile.files[0];
            if (!f) return resetLampiran();
            if (namaLampiran) namaLampiran.textContent = f.name;
            if (ukuranLampiran) ukuranLampiran.textContent = (f.size / 1024).toFixed(1) + ' KB';
            if (kotakLampiran) kotakLampiran.hidden = false;
        });
    }

    if (btnHapusLampiran) btnHapusLampiran.addEventListener('click', resetLampiran);

    document.getElementById('btnChatBaru')?.addEventListener('click', () => {
        if (logEl) logEl.innerHTML = '';
        if (sapaanEl) sapaanEl.hidden = false;
        if (judulSesiEl) judulSesiEl.textContent = 'Chat Baru';
        if (inputPesan) inputPesan.value = '';
        if (galatEl) galatEl.textContent = '';
        resetLampiran();
        tutupSidebarMobile();
    });

    if (inputCariRiwayat) {
        inputCariRiwayat.addEventListener('input', () => {
            const kata = inputCariRiwayat.value.trim().toLowerCase();
            [daftarFaqSidebar, daftarRiwayat].forEach((ul) => {
                if (!ul) return;
                ul.querySelectorAll('li[data-judul]').forEach((li) => {
                    li.hidden = Boolean(kata && !(li.dataset.judul || '').includes(kata));
                });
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

    if (tanyaAwal && chatbotAktif) {
        kirimKeServer(tanyaAwal);
    }
})();
