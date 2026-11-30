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
        const formHapus = document.getElementById('formHapusLayananAdmin');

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

        function validasiFormLayanan(formEl) {
            const nama = formEl.elements.nama.value.trim();
            const deskripsi = formEl.elements.deskripsi.value.trim();
            const harga = Number(formEl.elements.harga.value);
            const estimasi = Number(formEl.elements.estimasi.value);

            if (!nama || !deskripsi || !harga || harga < 1000 || !estimasi || estimasi < 1) {
                return false;
            }
            return true;
        }

        inputCari.addEventListener('input', saringLayanan);
        selectKat.addEventListener('change', saringLayanan);

        document.getElementById('btnBukaTambahLayanan').addEventListener('click', () => {
            formTambah.reset();
            bukaDialog(modalTambah);
        });

        // Submit nyata POST ke CadminLayanan@store (hanya cegah jika input kosong/tidak valid)
        formTambah.addEventListener('submit', (e) => {
            if (!validasiFormLayanan(formTambah)) {
                e.preventDefault();
                tutupDialog(modalTambah);
                notifPeringatan('Data Belum Lengkap', 'Mohon isi Nama Layanan, Deskripsi, Harga (minimal Rp 1.000), dan Estimasi (minimal 1 hari).');
            }
        });

        tbody.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-aksi-layanan]');
            if (!btn) return;
            const tr = btn.closest('tr');
            if (!tr) return;

            if (btn.dataset.aksiLayanan === 'ubah') {
                const d = tr.dataset;
                formUbah.action = d.urlUpdate || `/admin/layanan/${d.id}/update`;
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
                    text: `"${tr.dataset.nama}" akan dihapus permanen dari katalog layanan di database.`,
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
                    if (!res.isConfirmed || !formHapus) return;
                    formHapus.action = tr.dataset.urlHapus || `/admin/layanan/${tr.dataset.id}/hapus`;
                    formHapus.submit();
                });
            }
        });

        // Submit nyata PUT ke CadminLayanan@update
        formUbah.addEventListener('submit', (e) => {
            if (!validasiFormLayanan(formUbah)) {
                e.preventDefault();
                tutupDialog(modalUbah);
                notifPeringatan('Data Belum Lengkap', 'Mohon lengkapi seluruh kolom layanan dengan benar.');
            }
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

            formHapus.action = kartuDihapus.dataset.urlHapus || `/admin/portofolio/${kartuDihapus.dataset.id}/hapus`;
            subHapus.textContent = `"${kartuDihapus.dataset.nama}" oleh ${kartuDihapus.dataset.desainer}`;
            inputAlasan.value = '';
            bukaDialog(modalHapus);
        });

        // Submit nyata DELETE ke CadminPorto@destroy
        formHapus.addEventListener('submit', (e) => {
            if (!kartuDihapus) {
                e.preventDefault();
                return;
            }
            if (!inputAlasan.value.trim()) {
                inputAlasan.value = 'Melanggar ketentuan konten portofolio Viz3D';
            }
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
        const formToggleStatus = document.getElementById('formToggleStatusChatbot');

        const tbody = document.getElementById('tbodyFaqAdmin');
        const inputCari = document.getElementById('cariFaqAdmin');
        const totalEl = document.getElementById('totalFaqAdmin');
        const kosongEl = document.getElementById('kosongFaqAdmin');

        const modalTambah = document.getElementById('modal-chatbot-tambah');
        const modalUbah = document.getElementById('modal-chatbot-ubah');
        const formTambah = document.getElementById('form-chatbot-tambah');
        const formUbah = document.getElementById('form-chatbot-ubah');
        const formHapusFaq = document.getElementById('formHapusFaqAdmin');

        // S2-3-b: Toggle Status Aktif / Nonaktif Chatbot -> submit nyata PUT ke CadminBot@toggleStatus
        btnToggleStatus.addEventListener('click', () => {
            const sedangAktif = badgeStatus.dataset.aktif === '1';
            const aksiTeks = sedangAktif ? 'Nonaktifkan' : 'Aktifkan';

            Swal.fire({
                title: 'Nonaktifkan/Aktifkan Chatbot',
                text: `Apakah Anda yakin ingin ${aksiTeks.toLowerCase()} layanan Viz3D Assistant? Perubahan langsung berlaku pada halaman Klien & Publik.`,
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
                if (!res.isConfirmed || !formToggleStatus) return;
                formToggleStatus.submit();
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

        inputCari.addEventListener('input', saringFaq);

        document.getElementById('btnBukaTambahChatbot').addEventListener('click', () => {
            formTambah.reset();
            bukaDialog(modalTambah);
        });

        // Submit nyata POST ke CadminBot@store
        formTambah.addEventListener('submit', (e) => {
            const jawaban = formTambah.elements.jawaban.value.trim();
            if (!jawaban) {
                e.preventDefault();
                tutupDialog(modalTambah);
                notifPeringatan('Jawaban Wajib Diisi', 'Mohon isi Jawaban yang diinginkan untuk ChatBot.');
            }
        });

        tbody.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-aksi-faq]');
            if (!btn) return;
            const tr = btn.closest('tr');
            if (!tr) return;

            if (btn.dataset.aksiFaq === 'ubah') {
                formUbah.action = tr.dataset.urlUpdate || `/admin/chatbot/${tr.dataset.id}/update`;
                formUbah.elements.id_faq.value = tr.dataset.id;
                formUbah.elements.pertanyaan.value = tr.dataset.pertanyaan;
                formUbah.elements.jawaban.value = tr.dataset.jawaban;
                bukaDialog(modalUbah);
            }

            if (btn.dataset.aksiFaq === 'hapus') {
                Swal.fire({
                    title: 'Hapus Data Chatbot Ini ?',
                    text: `"${tr.dataset.pertanyaan}" akan dihapus permanen dari database ChatBot.`,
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
                    if (!res.isConfirmed || !formHapusFaq) return;
                    formHapusFaq.action = tr.dataset.urlHapus || `/admin/chatbot/${tr.dataset.id}/hapus`;
                    formHapusFaq.submit();
                });
            }
        });

        // Submit nyata PUT ke CadminBot@update
        formUbah.addEventListener('submit', (e) => {
            const jawaban = formUbah.elements.jawaban.value.trim();
            if (!jawaban) {
                e.preventDefault();
                tutupDialog(modalUbah);
                notifPeringatan('Jawaban Wajib Diisi', 'Mohon isi Jawaban yang diinginkan.');
            }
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
        const formTolak = document.getElementById('formTolakDesainerAdmin');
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

            formTinjau.action = d.urlSetujui || `/admin/verifikasi-desainer/${d.id}/setujui`;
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

            if (sampel.length === 0) {
                wadahSampel.innerHTML = '<div style="grid-column:1/-1;font-size:.84rem;color:#6b7280;">Tidak ada berkas sampel portofolio terlampir.</div>';
            } else {
                wadahSampel.innerHTML = sampel.map((s) => {
                    const isGambar = /\.(jpe?g|png|webp|gif)$/i.test(s.url || '');
                    const isiPratinjau = isGambar
                        ? `<img src="${s.url}" alt="${escapeHtml(s.judul)}" style="width:100%;height:100%;object-fit:cover;">`
                        : `<div style="width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:.5rem;text-align:center;color:#374151;gap:.25rem;">
                               <i class="fa-regular fa-file-lines" style="font-size:1.35rem;color:#6b7280;"></i>
                               <span style="font-size:.72rem;word-break:break-word;line-height:1.25;">${escapeHtml(s.judul)}</span>
                           </div>`;

                    return `
                        <div style="position:relative;aspect-ratio:4/3;border-radius:10px;overflow:hidden;border:1px solid #e6e6ea;background:#f9fafb;">
                            ${isiPratinjau}
                            <a href="${s.url}" download="${escapeHtml(s.judul)}" target="_blank" rel="noopener"
                               title="Unduh / Lihat ${escapeHtml(s.judul)}"
                               style="position:absolute;top:6px;right:6px;width:28px;height:28px;border-radius:50%;background:rgba(17,24,39,.82);color:#fff;display:grid;place-items:center;text-decoration:none;font-size:.76rem;">
                                <i class="fa-solid fa-arrow-down"></i>
                            </a>
                        </div>
                    `;
                }).join('');
            }

            bukaDialog(modalTinjau);
        });

        // Setujui Akun Desainer Freelance -> submit nyata PUT ke CadminVerifikasi@setujui
        formTinjau.addEventListener('submit', (e) => {
            const komisi = Number(document.getElementById('tinjauKomisi').value);
            if (!komisi || komisi < 10 || komisi > 95) {
                e.preventDefault();
                tutupDialog(modalTinjau);
                notifPeringatan('Komisi Tidak Valid', 'Masukkan persentase bagi hasil/komisi antara 10% hingga 95%.');
            }
        });

        // Tolak Pendaftaran Desainer Freelance -> submit nyata PUT ke CadminVerifikasi@tolak
        document.getElementById('btnTolakDesainer').addEventListener('click', () => {
            if (!barisDitinjau || !formTolak) return;
            const nama = barisDitinjau.dataset.nama;
            const urlTolak = barisDitinjau.dataset.urlTolak || `/admin/verifikasi-desainer/${barisDitinjau.dataset.id}/tolak`;

            tutupDialog(modalTinjau);
            Swal.fire({
                title: 'Tolak Pendaftaran Desainer?',
                text: `Pengajuan akun Desainer Freelance "${nama}" akan ditolak dan status akun diperbarui di database.`,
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
                if (!res.isConfirmed) {
                    bukaDialog(modalTinjau);
                    return;
                }
                formTolak.action = urlTolak;
                formTolak.submit();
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
