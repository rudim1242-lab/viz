/* ==========================================================================
   Viz3D — Panel Admin (Wireframe 1, Vanilla JS)
   1. S2-2-a & S2-2-b : Kelola Katalog Layanan (Tambah, Ubah, Hapus, Cari, Filter)
   2. S2-2-c & S2-2-d : Kelola Portofolio (Cari, Filter Desainer/Kategori/Urutan, Hapus + Alasan)
   3. S2-3-a & S2-3-b : Kelola Chatbot (Toggle Aktif/Nonaktif + CRUD Data Tanya Jawab)
   4. S2-7-b          : Verifikasi Pendaftaran Desainer Freelance (Tinjau, Komisi, Setujui/Tolak)
   5. S2-7-d          : Kelola Akun Desainer (Nonaktifkan/Aktifkan dengan cek Pesanan Aktif)
   ========================================================================== */
(function () {
    'use strict';

    /* ---------------- Utilitas Umum ---------------- */
    function escapeHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

    function formatRupiah(angka) {
        return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
    }

    function waktuSekarang() {
        const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const d = new Date();
        const dua = (n) => String(n).padStart(2, '0');
        return `${dua(d.getDate())} ${bulan[d.getMonth()]} ${d.getFullYear()}, ${dua(d.getHours())}:${dua(d.getMinutes())}`;
    }

    function toastSukses(judul, subTeks) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            timer: 2600,
            timerProgressBar: true,
            showConfirmButton: false,
            icon: 'success',
            title: judul,
            text: subTeks || '',
            background: '#9FED72',
            color: '#143601',
            iconColor: '#143601'
        });
    }

    function notifPeringatan(judul, pesanHtml) {
        Swal.fire({
            icon: 'warning',
            title: judul,
            html: pesanHtml,
            background: '#FFCB56',
            color: '#3D2800',
            iconColor: '#3D2800',
            confirmButtonText: 'Mengerti',
            buttonsStyling: false,
            customClass: { confirmButton: 'ad-btn gelap' }
        });
    }

    function bukaDialog(dlg) {
        if (!dlg) return;
        if (typeof dlg.showModal === 'function') dlg.showModal();
        else dlg.setAttribute('open', '');
    }

    function tutupDialog(dlg) {
        if (!dlg) return;
        if (typeof dlg.close === 'function') dlg.close();
        else dlg.removeAttribute('open');
    }

    document.querySelectorAll('.ad-dlg').forEach((dlg) => {
        dlg.querySelectorAll('[data-tutup-dlg]').forEach((btn) => {
            btn.addEventListener('click', () => tutupDialog(dlg));
        });
        dlg.addEventListener('click', (e) => {
            if (e.target === dlg) tutupDialog(dlg);
        });
    });

    /* ==========================================================================
       1. KELOLA KATALOG LAYANAN (S2-2-a & S2-2-b)
       ========================================================================== */
    const halLayanan = document.getElementById('halamanAdminLayanan');
    if (halLayanan) {
        const tbody = document.getElementById('tbodyLayananAdmin');
        const inputCari = document.getElementById('cariLayananAdmin');
        const selectKat = document.getElementById('filterKategoriLayanan');
        const totalEl = document.getElementById('totalLayananAdmin');
        const kosongEl = document.getElementById('kosongLayananAdmin');

        const modalTambah = document.getElementById('modal-layanan-tambah');
        const modalUbah = document.getElementById('modal-layanan-ubah');
        const formTambah = document.getElementById('form-layanan-tambah');
        const formUbah = document.getElementById('form-layanan-ubah');

        let barisDiubah = null;
        let idLayananBerikutnya = 20;

        function saringLayanan() {
            const kata = inputCari.value.trim().toLowerCase();
            const kat = selectKat.value;
            let tampil = 0;

            [...tbody.querySelectorAll('tr')].forEach((tr) => {
                const teks = `${tr.dataset.nama} ${tr.dataset.deskripsi} ${tr.dataset.kategori}`.toLowerCase();
                const cocok = (!kata || teks.includes(kata)) && (!kat || tr.dataset.kategori === kat);
                tr.hidden = !cocok;
                if (cocok) tampil++;
            });

            totalEl.textContent = tampil;
            kosongEl.hidden = tampil > 0;
        }

        function isiBarisLayanan(tr, data) {
            const kelasKat = data.kategori === '3D Modelling' ? 'd3' : 'grafis';
            const ikonKat = data.kategori === '3D Modelling' ? 'fa-cube' : 'fa-palette';

            Object.assign(tr.dataset, {
                id: data.id,
                nama: data.nama,
                deskripsi: data.deskripsi,
                kategori: data.kategori,
                harga: data.harga,
                estimasi: data.estimasi
            });

            tr.innerHTML = `
                <td class="nama" data-label="Layanan">
                    <strong>${escapeHtml(data.nama)}</strong>
                    <small>${escapeHtml(data.deskripsi)}</small>
                </td>
                <td data-label="Kategori">
                    <span class="ad-lencana ${kelasKat}">
                        <i class="fa-solid ${ikonKat}"></i>
                        ${escapeHtml(data.kategori)}
                    </span>
                </td>
                <td class="angka" data-label="Harga">
                    <strong>${formatRupiah(data.harga)}</strong>
                </td>
                <td class="angka" data-label="Estimasi">
                    ${escapeHtml(data.estimasi)} Hari
                </td>
                <td class="aksi" data-label="Aksi">
                    <button type="button" class="ad-btn garis kecil" data-aksi-layanan="ubah">Ubah</button>
                    <button type="button" class="ad-btn garis kecil" data-aksi-layanan="hapus">Hapus</button>
                </td>`;
        }

        inputCari.addEventListener('input', saringLayanan);
        selectKat.addEventListener('change', saringLayanan);

        document.getElementById('btnBukaTambahLayanan').addEventListener('click', () => {
            formTambah.reset();
            bukaDialog(modalTambah);
        });

        formTambah.addEventListener('submit', (e) => {
            e.preventDefault();
            const nama = formTambah.elements.nama.value.trim();
            const deskripsi = formTambah.elements.deskripsi.value.trim();
            const harga = Number(formTambah.elements.harga.value);
            const estimasi = Number(formTambah.elements.estimasi.value);
            const kategori = formTambah.querySelector('input[name="kategori"]:checked')?.value || 'Desain Grafis';

            if (!nama || !deskripsi || !harga || !estimasi) {
                notifPeringatan('Data Belum Lengkap', 'Mohon isi Nama Layanan, Deskripsi, Harga, dan Estimasi.');
                return;
            }

            const tr = document.createElement('tr');
            tr.className = 'baru';
            isiBarisLayanan(tr, {
                id: idLayananBerikutnya++,
                nama,
                deskripsi,
                kategori,
                harga,
                estimasi
            });

            tbody.prepend(tr);
            tutupDialog(modalTambah);
            saringLayanan();

            // Popup Layanan Berhasil disimpan (Keluar / Tambah Lagi) sesuai Wireframe 1
            Swal.fire({
                icon: 'success',
                title: 'Layanan Berhasil disimpan',
                text: `"${nama}" telah ditambahkan ke katalog layanan.`,
                showCancelButton: true,
                confirmButtonText: 'Tambah Lagi',
                cancelButtonText: 'Keluar',
                reverseButtons: true,
                buttonsStyling: false,
                customClass: {
                    popup: 'ad-swal-hapus',
                    confirmButton: 'ad-btn utama',
                    cancelButton: 'ad-btn garis'
                }
            }).then((res) => {
                if (res.isConfirmed) {
                    formTambah.reset();
                    bukaDialog(modalTambah);
                } else {
                    toastSukses('Data Layanan Berhasil Disimpan', nama);
                }
            });
        });

        tbody.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-aksi-layanan]');
            if (!btn) return;
            const tr = btn.closest('tr');
            if (!tr) return;

            if (btn.dataset.aksiLayanan === 'ubah') {
                barisDiubah = tr;
                const d = tr.dataset;
                formUbah.elements.id_layanan.value = d.id;
                formUbah.elements.nama.value = d.nama;
                formUbah.elements.deskripsi.value = d.deskripsi;
                formUbah.elements.harga.value = d.harga;
                formUbah.elements.estimasi.value = d.estimasi;
                formUbah.querySelectorAll('input[name="kategori"]').forEach((r) => {
                    r.checked = r.value === d.kategori;
                });
                bukaDialog(modalUbah);
            }

            if (btn.dataset.aksiLayanan === 'hapus') {
                Swal.fire({
                    title: 'Hapus Layanan Ini ?',
                    text: `"${tr.dataset.nama}" akan dihapus dari katalog layanan.`,
                    icon: 'question',
                    iconHtml: '<i class="fa-regular fa-trash-can"></i>',
                    showCloseButton: true,
                    showCancelButton: true,
                    confirmButtonText: 'ya Hapus',
                    cancelButtonText: 'Tidak',
                    reverseButtons: true,
                    buttonsStyling: false,
                    customClass: {
                        popup: 'ad-swal-hapus',
                        confirmButton: 'ad-btn bahaya',
                        cancelButton: 'ad-btn garis'
                    }
                }).then((res) => {
                    if (!res.isConfirmed) return;
                    const namaHapus = tr.dataset.nama;
                    tr.remove();
                    saringLayanan();
                    toastSukses('Data Layanan Berhasil Dihapus', namaHapus);
                });
            }
        });

        formUbah.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!barisDiubah) return;

            const nama = formUbah.elements.nama.value.trim();
            const deskripsi = formUbah.elements.deskripsi.value.trim();
            const harga = Number(formUbah.elements.harga.value);
            const estimasi = Number(formUbah.elements.estimasi.value);
            const kategori = formUbah.querySelector('input[name="kategori"]:checked')?.value || 'Desain Grafis';

            if (!nama || !deskripsi || !harga || !estimasi) {
                notifPeringatan('Data Belum Lengkap', 'Mohon lengkapi seluruh kolom layanan.');
                return;
            }

            isiBarisLayanan(barisDiubah, {
                id: barisDiubah.dataset.id,
                nama,
                deskripsi,
                kategori,
                harga,
                estimasi
            });
            barisDiubah.classList.add('baru');

            tutupDialog(modalUbah);
            barisDiubah = null;
            saringLayanan();
            toastSukses('Data Layanan Berhasil Disimpan', nama);
        });
    }

    /* ==========================================================================
       2. KELOLA PORTOFOLIO (S2-2-c & S2-2-d)
       ========================================================================== */
    const halPorto = document.getElementById('halamanAdminPortofolio');
    if (halPorto) {
        const galeri = document.getElementById('galeriPortoAdmin');
        const inputCari = document.getElementById('cariPortoAdmin');
        const selectDesainer = document.getElementById('filterDesainerPortoAdmin');
        const selectKat = document.getElementById('filterKategoriPortoAdmin');
        const selectUrut = document.getElementById('urutPortoAdmin');
        const totalEl = document.getElementById('totalPortoAdmin');
        const kosongEl = document.getElementById('kosongPortoAdmin');

        const modalHapus = document.getElementById('modalHapusPortoAdmin');
        const formHapus = document.getElementById('formHapusPortoAdmin');
        const subHapus = document.getElementById('subHapusPortoAdmin');
        const inputAlasan = document.getElementById('alasanHapusPorto');
        let kartuDihapus = null;

        function saringDanUrutPorto() {
            const kata = inputCari.value.trim().toLowerCase();
            const des = selectDesainer.value;
            const kat = selectKat.value;
            const urut = selectUrut.value;

            const kartuList = [...galeri.querySelectorAll('.ad-karya')];
            kartuList.sort((a, b) => {
                const wa = a.dataset.waktu || '';
                const wb = b.dataset.waktu || '';
                return urut === 'terlama' ? wa.localeCompare(wb) : wb.localeCompare(wa);
            });

            let tampil = 0;
            kartuList.forEach((kartu) => {
                galeri.appendChild(kartu);
                const teks = `${kartu.dataset.nama} ${kartu.dataset.desainer} ${kartu.dataset.kategori}`.toLowerCase();
                const cocok =
                    (!kata || teks.includes(kata)) &&
                    (!des || kartu.dataset.desainer === des) &&
                    (!kat || kartu.dataset.kategori === kat);

                kartu.hidden = !cocok;
                if (cocok) tampil++;
            });

            totalEl.textContent = tampil;
            kosongEl.hidden = tampil > 0;
        }

        [inputCari, selectDesainer, selectKat, selectUrut].forEach((el) => {
            el.addEventListener('input', saringDanUrutPorto);
            el.addEventListener('change', saringDanUrutPorto);
        });

        galeri.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-hapus-porto]');
            if (!btn) return;
            kartuDihapus = btn.closest('.ad-karya');
            if (!kartuDihapus) return;

            subHapus.textContent = `"${kartuDihapus.dataset.nama}" oleh ${kartuDihapus.dataset.desainer}`;
            inputAlasan.value = '';
            bukaDialog(modalHapus);
        });

        formHapus.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!kartuDihapus) return;
            const alasan = inputAlasan.value.trim() || 'Melanggar ketentuan konten portofolio Viz3D';
            const namaKarya = kartuDihapus.dataset.nama;
            const namaDesainer = kartuDihapus.dataset.desainer;

            kartuDihapus.classList.add('keluar');
            const target = kartuDihapus;
            kartuDihapus = null;
            tutupDialog(modalHapus);

            setTimeout(() => {
                target.remove();
                saringDanUrutPorto();
            }, 220);

            toastSukses(
                'Karya Portofolio Dihapus',
                `Notifikasi alasan ("${alasan}") dikirim ke ${namaDesainer}.`
            );
        });
    }

    /* ==========================================================================
       3. KELOLA CHATBOT (S2-3-a & S2-3-b)
       ========================================================================== */
    const halChatbot = document.getElementById('halamanAdminChatbot');
    if (halChatbot) {
        const badgeStatus = document.getElementById('badgeStatusChatbot');
        const ketStatus = document.getElementById('ketStatusChatbot');
        const waktuStatus = document.getElementById('waktuStatusChatbot');
        const btnToggleStatus = document.getElementById('btnToggleStatusChatbot');

        const tbody = document.getElementById('tbodyFaqAdmin');
        const inputCari = document.getElementById('cariFaqAdmin');
        const totalEl = document.getElementById('totalFaqAdmin');
        const kosongEl = document.getElementById('kosongFaqAdmin');

        const modalTambah = document.getElementById('modal-chatbot-tambah');
        const modalUbah = document.getElementById('modal-chatbot-ubah');
        const formTambah = document.getElementById('form-chatbot-tambah');
        const formUbah = document.getElementById('form-chatbot-ubah');

        let barisFaqDiubah = null;
        let idFaqBerikutnya = 20;

        // S2-3-b: Toggle Status Aktif / Nonaktif Chatbot sesuai Wireframe 1
        btnToggleStatus.addEventListener('click', () => {
            const sedangAktif = badgeStatus.dataset.aktif === '1';
            const aksiTeks = sedangAktif ? 'Nonaktifkan' : 'Aktifkan';

            Swal.fire({
                title: 'Nonaktifkan/Aktifkan Chatbot',
                text: `Apakah Anda yakin ingin ${aksiTeks.toLowerCase()} layanan Viz3D Assistant?`,
                icon: 'question',
                iconHtml: '<i class="fa-solid fa-power-off"></i>',
                showCloseButton: true,
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak',
                reverseButtons: true,
                buttonsStyling: false,
                customClass: {
                    popup: 'ad-swal-hapus',
                    confirmButton: 'ad-btn utama',
                    cancelButton: 'ad-btn garis'
                }
            }).then((res) => {
                if (!res.isConfirmed) return;
                const statusBaru = !sedangAktif;
                badgeStatus.dataset.aktif = statusBaru ? '1' : '0';
                badgeStatus.textContent = statusBaru ? 'Aktif' : 'Nonaktif';
                badgeStatus.className = 'ad-titik ' + (statusBaru ? 'aktif' : 'mati');
                ketStatus.textContent = statusBaru
                    ? 'Viz3D Assistant saat ini dapat diakses oleh Pengunjung & Klien untuk konsultasi paket layanan.'
                    : 'Viz3D Assistant sedang dinonaktifkan sementara untuk pemeliharaan basis pengetahuan.';
                waktuStatus.textContent = waktuSekarang();

                toastSukses(
                    'Status Chatbot Diperbarui',
                    `Viz3D Assistant sekarang berstatus ${statusBaru ? 'Aktif' : 'Nonaktif'}.`
                );
            });
        });

        function saringFaq() {
            const kata = inputCari.value.trim().toLowerCase();
            let tampil = 0;

            [...tbody.querySelectorAll('tr')].forEach((tr) => {
                const teks = `${tr.dataset.pertanyaan} ${tr.dataset.jawaban}`.toLowerCase();
                const cocok = !kata || teks.includes(kata);
                tr.hidden = !cocok;
                if (cocok) tampil++;
            });

            totalEl.textContent = tampil;
            kosongEl.hidden = tampil > 0;
        }

        function isiBarisFaq(tr, data) {
            Object.assign(tr.dataset, {
                id: data.id,
                pertanyaan: data.pertanyaan,
                jawaban: data.jawaban
            });

            tr.innerHTML = `
                <td class="tanya" data-label="Pertanyaan">
                    <strong>${escapeHtml(data.pertanyaan || '(Tanpa pertanyaan spesifik)')}</strong>
                </td>
                <td class="jawab" data-label="Jawaban">
                    <span>${escapeHtml(data.jawaban)}</span>
                </td>
                <td class="angka" data-label="Diperbarui">
                    ${waktuSekarang()}
                </td>
                <td class="aksi" data-label="Aksi">
                    <button type="button" class="ad-btn garis kecil" data-aksi-faq="ubah">Ubah</button>
                    <button type="button" class="ad-btn garis kecil" data-aksi-faq="hapus">Hapus</button>
                </td>`;
        }

        inputCari.addEventListener('input', saringFaq);

        document.getElementById('btnBukaTambahChatbot').addEventListener('click', () => {
            formTambah.reset();
            bukaDialog(modalTambah);
        });

        formTambah.addEventListener('submit', (e) => {
            e.preventDefault();
            const pertanyaan = formTambah.elements.pertanyaan.value.trim();
            const jawaban = formTambah.elements.jawaban.value.trim();

            if (!jawaban) {
                notifPeringatan('Jawaban Wajib Diisi', 'Mohon isi Jawaban yang diinginkan untuk ChatBot.');
                return;
            }

            const tr = document.createElement('tr');
            tr.className = 'baru';
            isiBarisFaq(tr, {
                id: idFaqBerikutnya++,
                pertanyaan: pertanyaan || 'Pertanyaan Umum Layanan Viz3D',
                jawaban
            });

            tbody.prepend(tr);
            tutupDialog(modalTambah);
            saringFaq();
            toastSukses('Data Chatbot Berhasil Disimpan', 'Pertanyaan, Jawaban');
        });

        tbody.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-aksi-faq]');
            if (!btn) return;
            const tr = btn.closest('tr');
            if (!tr) return;

            if (btn.dataset.aksiFaq === 'ubah') {
                barisFaqDiubah = tr;
                formUbah.elements.id_faq.value = tr.dataset.id;
                formUbah.elements.pertanyaan.value = tr.dataset.pertanyaan;
                formUbah.elements.jawaban.value = tr.dataset.jawaban;
                bukaDialog(modalUbah);
            }

            if (btn.dataset.aksiFaq === 'hapus') {
                Swal.fire({
                    title: 'Hapus Data Chatbot Ini ?',
                    text: `"${tr.dataset.pertanyaan}" akan dihapus dari basis pengetahuan ChatBot.`,
                    icon: 'question',
                    iconHtml: '<i class="fa-regular fa-trash-can"></i>',
                    showCloseButton: true,
                    showCancelButton: true,
                    confirmButtonText: 'ya Hapus',
                    cancelButtonText: 'Tidak',
                    reverseButtons: true,
                    buttonsStyling: false,
                    customClass: {
                        popup: 'ad-swal-hapus',
                        confirmButton: 'ad-btn bahaya',
                        cancelButton: 'ad-btn garis'
                    }
                }).then((res) => {
                    if (!res.isConfirmed) return;
                    tr.remove();
                    saringFaq();
                    toastSukses('Data Chatbot Berhasil Dihapus', '');
                });
            }
        });

        formUbah.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!barisFaqDiubah) return;

            const pertanyaan = formUbah.elements.pertanyaan.value.trim();
            const jawaban = formUbah.elements.jawaban.value.trim();

            if (!jawaban) {
                notifPeringatan('Jawaban Wajib Diisi', 'Mohon isi Jawaban yang diinginkan.');
                return;
            }

            isiBarisFaq(barisFaqDiubah, {
                id: barisFaqDiubah.dataset.id,
                pertanyaan: pertanyaan || 'Pertanyaan Umum Layanan Viz3D',
                jawaban
            });
            barisFaqDiubah.classList.add('baru');

            tutupDialog(modalUbah);
            barisFaqDiubah = null;
            saringFaq();
            toastSukses('Data Chatbot Berhasil Disimpan', 'Pertanyaan, Jawaban');
        });
    }

    /* ==========================================================================
       4. VERIFIKASI PENDAFTARAN DESAINER FREELANCE (S2-7-b)
       ========================================================================== */
    const halVerif = document.getElementById('halamanAdminVerifikasi');
    if (halVerif) {
        const tbody = document.getElementById('tbodyVerifikasiAdmin');
        const inputCari = document.getElementById('cariVerifikasiAdmin');
        const totalEl = document.getElementById('totalVerifikasiAdmin');
        const kosongEl = document.getElementById('kosongVerifikasiAdmin');

        const modalTinjau = document.getElementById('modalTinjauDesainer');
        const formTinjau = document.getElementById('formTinjauDesainer');
        const wadahSampel = document.getElementById('wadahSampelTinjau');
        let barisDitinjau = null;

        function saringVerifikasi() {
            const kata = inputCari.value.trim().toLowerCase();
            let tampil = 0;

            [...tbody.querySelectorAll('tr')].forEach((tr) => {
                const teks = `${tr.dataset.nama} ${tr.dataset.email} ${tr.dataset.spesialisasi}`.toLowerCase();
                const cocok = !kata || teks.includes(kata);
                tr.hidden = !cocok;
                if (cocok) tampil++;
            });

            totalEl.textContent = tampil;
            kosongEl.hidden = tampil > 0;
        }

        inputCari.addEventListener('input', saringVerifikasi);

        tbody.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-tinjau-desainer]');
            if (!btn) return;
            barisDitinjau = btn.closest('tr');
            if (!barisDitinjau) return;

            const d = barisDitinjau.dataset;
            const spes = JSON.parse(d.spesialisasi || '[]');
            const sampel = JSON.parse(d.sampel || '[]');

            document.getElementById('tinjauNama').value = d.nama;
            document.getElementById('tinjauWa').value = d.whatsapp;
            document.getElementById('tinjauEmail').value = d.email;
            document.getElementById('tinjauKomisi').value = d.komisi || 75;

            document.querySelectorAll('[data-kotak-spes]').forEach((kotak) => {
                const aktif = spes.includes(kotak.dataset.kotakSpes);
                kotak.style.borderColor = aktif ? '#FF9100' : '#e6e6ea';
                kotak.style.background = aktif ? 'rgba(255,145,0,.12)' : '#f4f4f7';
                kotak.style.opacity = aktif ? '1' : '.45';
            });

            wadahSampel.innerHTML = sampel.map((s) => `
                <div style="position:relative;aspect-ratio:4/3;border-radius:10px;overflow:hidden;border:1px solid #e6e6ea;background:#ececef;">
                    <img src="${s.url}" alt="${escapeHtml(s.judul)}" style="width:100%;height:100%;object-fit:cover;">
                    <a href="${s.url}" download="${escapeHtml(s.judul)}" target="_blank"
                       title="Unduh / Lihat ${escapeHtml(s.judul)}"
                       style="position:absolute;top:6px;right:6px;width:28px;height:28px;border-radius:50%;background:rgba(0,0,0,.78);color:#fff;display:grid;place-items:center;text-decoration:none;font-size:.78rem;">
                        <i class="fa-solid fa-arrow-down"></i>
                    </a>
                </div>
            `).join('');

            bukaDialog(modalTinjau);
        });

        // Setujui Akun Desainer Freelance
        formTinjau.addEventListener('submit', (e) => {
            e.preventDefault();
            if (!barisDitinjau) return;

            const komisi = Number(document.getElementById('tinjauKomisi').value);
            if (!komisi || komisi < 1 || komisi > 100) {
                notifPeringatan('Komisi Tidak Valid', 'Masukkan persentase bagi hasil/komisi antara 1% hingga 100%.');
                return;
            }

            const nama = barisDitinjau.dataset.nama;
            barisDitinjau.remove();
            barisDitinjau = null;
            tutupDialog(modalTinjau);
            saringVerifikasi();

            toastSukses(
                'Akun Desainer Disetujui',
                `${nama} aktif sebagai Desainer Freelance (Komisi ${komisi}%). Notifikasi Website & WhatsApp terkirim.`
            );
        });

        // Tolak Pendaftaran Desainer Freelance
        document.getElementById('btnTolakDesainer').addEventListener('click', () => {
            if (!barisDitinjau) return;
            const nama = barisDitinjau.dataset.nama;

            Swal.fire({
                title: 'Tolak Pendaftaran Desainer?',
                text: `Pengajuan akun Desainer Freelance "${nama}" akan ditolak dan diberitahukan via Website & WhatsApp.`,
                icon: 'warning',
                background: '#FFCB56',
                color: '#3D2800',
                iconColor: '#3D2800',
                showCancelButton: true,
                confirmButtonText: 'Ya, Tolak',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                buttonsStyling: false,
                customClass: { confirmButton: 'ad-btn bahaya', cancelButton: 'ad-btn garis' }
            }).then((res) => {
                if (!res.isConfirmed) return;
                barisDitinjau.remove();
                barisDitinjau = null;
                tutupDialog(modalTinjau);
                saringVerifikasi();

                toastSukses('Pengajuan Desainer Ditolak', `Notifikasi penolakan dikirim ke ${nama}.`);
            });
        });
    }

    /* ==========================================================================
       5. KELOLA AKUN DESAINER (S2-7-d)
       ========================================================================== */
    const halAkun = document.getElementById('halamanAdminAkunDesainer');
    if (halAkun) {
        const tbody = document.getElementById('tbodyAkunDesainerAdmin');
        const inputCari = document.getElementById('cariAkunDesainerAdmin');
        const totalEl = document.getElementById('totalAkunDesainerAdmin');
        const kosongEl = document.getElementById('kosongAkunDesainerAdmin');

        function saringAkun() {
            const kata = inputCari.value.trim().toLowerCase();
            let tampil = 0;

            [...tbody.querySelectorAll('tr')].forEach((tr) => {
                const teks = `${tr.dataset.nama} ${tr.dataset.tipe} ${tr.textContent}`.toLowerCase();
                const cocok = !kata || teks.includes(kata);
                tr.hidden = !cocok;
                if (cocok) tampil++;
            });

            totalEl.textContent = tampil;
            kosongEl.hidden = tampil > 0;
        }

        inputCari.addEventListener('input', saringAkun);

        tbody.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-toggle-akun-desainer]');
            if (!btn) return;
            const tr = btn.closest('tr');
            if (!tr) return;

            const nama = tr.dataset.nama;
            const pesananAktif = Number(tr.dataset.pesanan) || 0;
            const sedangAktif = tr.dataset.aktif === '1';

            // Aturan S2-7.7d: Tolak penonaktifan jika desainer masih memiliki pesanan aktif
            if (sedangAktif && pesananAktif > 0) {
                notifPeringatan(
                    'Tidak Dapat Dinonaktifkan',
                    `Desainer <b>${escapeHtml(nama)}</b> masih memiliki <b>${pesananAktif} pesanan aktif</b> yang sedang dikerjakan. Alihkan (Re-assign) atau selesaikan pesanan terlebih dahulu.`
                );
                return;
            }

            // Popup Konfirmasi Nonaktifkan Akun Desainer sesuai Wireframe 1 Bawah Kiri
            Swal.fire({
                title: sedangAktif ? 'Nonaktifkan Akun Desainer' : 'Aktifkan Kembali Akun Desainer',
                text: sedangAktif
                    ? `Akun desainer "${nama}" akan dinonaktifkan dari penugasan proyek baru.`
                    : `Akun desainer "${nama}" akan diaktifkan kembali.`,
                icon: 'question',
                iconHtml: '<i class="fa-solid fa-power-off"></i>',
                showCloseButton: true,
                showCancelButton: true,
                confirmButtonText: 'Ya',
                cancelButtonText: 'Tidak',
                reverseButtons: true,
                buttonsStyling: false,
                customClass: {
                    popup: 'ad-swal-hapus',
                    confirmButton: sedangAktif ? 'ad-btn bahaya' : 'ad-btn utama',
                    cancelButton: 'ad-btn garis'
                }
            }).then((res) => {
                if (!res.isConfirmed) return;
                const statusBaru = !sedangAktif;
                tr.dataset.aktif = statusBaru ? '1' : '0';
                btn.textContent = statusBaru ? 'Nonaktifkan' : 'Aktifkan';
                tr.style.opacity = statusBaru ? '1' : '.58';

                toastSukses(
                    statusBaru ? 'Akun Desainer Diaktifkan' : 'Akun Desainer Dinonaktifkan',
                    nama
                );
            });
        });
    }
})();
