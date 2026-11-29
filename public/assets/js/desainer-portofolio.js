/* ==========================================================================
   Viz3D — Panel Desainer: Portofolio Saya (UI-First, Vanilla JS)
   S3-7-a Menambah Karya Portofolio
   S3-7-b Mengubah dan Menghapus Karya Portofolio
   S3-8-a Mengatur Spesialisasi dan Status Ketersediaan
   Mendukung unggah Gambar (PNG/JPG/WEBP/SVG) maupun Model 3D (.GLB).
   ========================================================================== */
(function () {
    'use strict';

    const halaman = document.getElementById('halamanPortofolio');
    if (!halaman) return;

    const MAKS_UKURAN = 25 * 1024 * 1024; // 25 MB untuk gambar / model 3D .glb

    const galeri = document.getElementById('galeriKarya');
    const kosong = document.getElementById('galeriKosong');
    const totalEl = document.getElementById('totalKarya');
    const inputCari = document.getElementById('inputCari');
    const filterKategori = document.getElementById('filterKategori');

    const modalTambah = document.getElementById('modal-tambah');
    const modalUbah = document.getElementById('modal-ubah');
    const modalStatus = document.getElementById('modal-ketersediaan');
    const formTambah = document.getElementById('form-tambah');
    const formUbah = document.getElementById('form-ubah');
    const formStatus = document.getElementById('form-ketersediaan');

    let kartuDiubah = null;
    let idBerikutnya = Math.max(0, ...[...galeri.children].map((k) => Number(k.dataset.id) || 0)) + 1;

    /* ---------------- Notifikasi SweetAlert2 (Standar Warna AGENTS.md) ---------------- */
    function notifSukses(judul) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            timer: 2600,
            timerProgressBar: true,
            showConfirmButton: false,
            icon: 'success',
            title: judul,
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

    /* ---------------- Utilitas ---------------- */
    function formatWaktu(tanggal) {
        const bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const dua = (n) => String(n).padStart(2, '0');
        return `${dua(tanggal.getDate())} ${bulan[tanggal.getMonth()]} ${tanggal.getFullYear()}, ${dua(tanggal.getHours())}:${dua(tanggal.getMinutes())}`;
    }

    function formatUkuran(bytes) {
        if (!bytes) return '';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    function escapeHtml(teks) {
        const div = document.createElement('div');
        div.textContent = teks ?? '';
        return div.innerHTML;
    }

    function apakahFile3d(fileAtauNama) {
        const nama = (typeof fileAtauNama === 'string' ? fileAtauNama : (fileAtauNama?.name || '')).toLowerCase();
        return nama.endsWith('.glb') || nama.endsWith('.gltf');
    }

    function semuaKartu() {
        return [...galeri.querySelectorAll('.ad-karya')];
    }

    /* ---------------- Modal (<dialog class="ad-dlg">) ---------------- */
    function bukaModal(dialog) {
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else {
            dialog.setAttribute('open', '');
        }
    }

    function tutupModal(dialog) {
        if (typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    }

    document.querySelectorAll('.ad-dlg').forEach((dialog) => {
        dialog.querySelectorAll('[data-tutup]').forEach((btn) => {
            btn.addEventListener('click', () => tutupModal(dialog));
        });
        dialog.addEventListener('click', (e) => {
            if (e.target === dialog) tutupModal(dialog);
        });
    });

    /* ---------------- Penanganan Galat Field (.ad-galat & aria-invalid) ---------------- */
    function bersihkanGalat(form) {
        form.querySelectorAll('[aria-invalid="true"]').forEach((el) => el.removeAttribute('aria-invalid'));
        form.querySelectorAll('.ad-field.galat').forEach((el) => el.classList.remove('galat'));
        form.querySelectorAll('.ad-galat').forEach((el) => { el.textContent = ''; });
    }

    function setGalat(form, namaField, pesan, elemenInput) {
        const p = form.querySelector(`[data-galat="${namaField}"]`);
        if (p) p.textContent = pesan;
        const fieldset = form.querySelector(`[data-field="${namaField}"]`);
        if (fieldset) fieldset.classList.add('galat');
        if (elemenInput) elemenInput.setAttribute('aria-invalid', 'true');
    }

    /* ---------------- Zona Unggah Gambar / 3D (.ad-unggah & .ad-pratinjau) ---------------- */
    function siapkanUnggah(form) {
        const zona = form.querySelector('[data-zona-unggah]');
        const input = zona.querySelector('input[type="file"]');
        const tombolHapus = form.querySelector('[data-hapus-file]');

        input.addEventListener('change', () => tampilkanPratinjauBaru(form));

        ['dragenter', 'dragover'].forEach((ev) => {
            zona.addEventListener(ev, (e) => {
                e.preventDefault();
                zona.classList.add('seret');
            });
        });
        ['dragleave', 'drop'].forEach((ev) => {
            zona.addEventListener(ev, (e) => {
                e.preventDefault();
                zona.classList.remove('seret');
            });
        });
        zona.addEventListener('drop', (e) => {
            if (e.dataTransfer?.files?.length) {
                input.files = e.dataTransfer.files;
                tampilkanPratinjauBaru(form);
            }
        });

        if (tombolHapus) {
            tombolHapus.addEventListener('click', () => resetUnggah(form));
        }

        form.querySelectorAll('input, textarea, select').forEach((el) => {
            el.addEventListener('input', () => {
                el.removeAttribute('aria-invalid');
                const p = el.closest('.ad-field')?.querySelector('.ad-galat');
                if (p) p.textContent = '';
            });
            el.addEventListener('change', () => {
                el.closest('.ad-field')?.classList.remove('galat');
                const p = el.closest('.ad-field')?.querySelector('.ad-galat');
                if (p) p.textContent = '';
            });
        });
    }

    function tampilkanPratinjauBaru(form) {
        const zona = form.querySelector('[data-zona-unggah]');
        const input = zona.querySelector('input[type="file"]');
        const file = input.files[0];
        const kotakPratinjau = form.querySelector('[data-pratinjau-baru]');
        const wadahMedia = form.querySelector('[data-media-baru]');
        const namaEl = form.querySelector('[data-nama-baru]');
        const ukuranEl = form.querySelector('[data-ukuran-baru]');
        const galatGambar = form.querySelector('[data-galat="gambar"]');

        zona.removeAttribute('aria-invalid');
        if (galatGambar) galatGambar.textContent = '';

        if (!file) {
            resetUnggah(form);
            return;
        }

        const is3d = apakahFile3d(file);
        const isImg = file.type.startsWith('image/');

        if (!isImg && !is3d) {
            resetUnggah(form);
            notifPeringatan('Format Tidak Didukung', 'Unggah file gambar (JPG, PNG, WEBP, SVG) atau model 3D (<b>.glb</b>).');
            return;
        }
        if (file.size > MAKS_UKURAN) {
            resetUnggah(form);
            notifPeringatan('Ukuran File Terlalu Besar', 'Ukuran file maksimal 25 MB.');
            return;
        }

        const urlBlob = URL.createObjectURL(file);
        if (is3d) {
            wadahMedia.innerHTML = `<model-viewer src="${urlBlob}" camera-controls auto-rotate></model-viewer>`;
            // Otomatis pilih kategori 3D Modelling saat mengunggah .glb
            const radio3d = form.querySelector('input[name="kategori"][value="3D Modelling"]');
            if (radio3d) radio3d.checked = true;
        } else {
            wadahMedia.innerHTML = `<img src="${urlBlob}" alt="Pratinjau unggahan">`;
        }

        namaEl.textContent = file.name;
        ukuranEl.textContent = `${is3d ? 'Model 3D (.GLB)' : 'Gambar'} • ${formatUkuran(file.size)}`;
        kotakPratinjau.hidden = false;
    }

    function resetUnggah(form) {
        const zona = form.querySelector('[data-zona-unggah]');
        const input = zona.querySelector('input[type="file"]');
        const kotakPratinjau = form.querySelector('[data-pratinjau-baru]');
        const wadahMedia = form.querySelector('[data-media-baru]');

        input.value = '';
        wadahMedia.innerHTML = '';
        kotakPratinjau.hidden = true;
        zona.classList.remove('seret');
        zona.removeAttribute('aria-invalid');
    }

    function resetForm(form) {
        form.reset();
        resetUnggah(form);
        bersihkanGalat(form);
    }

    [formTambah, formUbah].forEach(siapkanUnggah);

    /* ---------------- Validasi Form Karya ---------------- */
    function validasiKarya(form, gambarWajib) {
        bersihkanGalat(form);
        const kurang = [];

        const kategori = form.querySelector('input[name="kategori"]:checked');
        const nama = form.elements.nama;
        const deskripsi = form.elements.deskripsi;
        const zona = form.querySelector('[data-zona-unggah]');
        const gambar = zona.querySelector('input[type="file"]');

        if (!kategori) {
            setGalat(form, 'kategori', 'Pilih salah satu kategori karya.');
            kurang.push('Kategori');
        }
        if (!nama.value.trim()) {
            setGalat(form, 'nama', 'Nama karya wajib diisi.', nama);
            kurang.push('Nama Karya');
        }
        if (!deskripsi.value.trim()) {
            setGalat(form, 'deskripsi', 'Deskripsi karya wajib diisi.', deskripsi);
            kurang.push('Deskripsi');
        }
        if (gambarWajib && !gambar.files.length) {
            setGalat(form, 'gambar', 'Unggah gambar atau hasil render terlebih dahulu.', zona);
            kurang.push('Gambar Atau Hasil render');
        }

        if (kurang.length) {
            notifPeringatan('Data Belum Lengkap', 'Mohon lengkapi kolom berikut: <b>' + kurang.join(', ') + '</b>.');
            return false;
        }
        return true;
    }

    /* ---------------- Render Kartu Karya (.ad-karya) ---------------- */
    function buatKartu(data) {
        const kartu = document.createElement('article');
        kartu.className = 'ad-karya masuk';
        isiKartu(kartu, data);
        return kartu;
    }

    function isiKartu(kartu, data) {
        const is3d = data.tipe === '3d';
        const lencanaKelas = data.kategori === '3D Modelling' ? 'd3' : 'grafis';
        const ikonKelas = data.kategori === '3D Modelling' ? 'fa-cube' : 'fa-palette';

        Object.assign(kartu.dataset, {
            id: data.id,
            kategori: data.kategori,
            nama: data.nama,
            deskripsi: data.deskripsi,
            gambar: data.gambar,
            file: data.file,
            tipe: is3d ? '3d' : 'image'
        });

        const mediaHtml = is3d
            ? `<model-viewer src="${data.gambar}" alt="${escapeHtml(data.nama)}" camera-controls auto-rotate shadow-intensity="1"></model-viewer>`
            : `<img src="${data.gambar}" alt="${escapeHtml(data.nama)}">`;

        kartu.innerHTML = `
            <div class="ad-kotak-gambar">
                ${mediaHtml}
                <span class="ad-lencana ${lencanaKelas}">
                    <i class="fa-solid ${ikonKelas}"></i>
                    ${escapeHtml(data.kategori)}
                </span>
            </div>
            <div class="ad-karya-isi">
                <strong title="${escapeHtml(data.nama)}">${escapeHtml(data.nama)}</strong>
                <small class="ad-karya-waktu">${formatWaktu(new Date())}</small>
            </div>
            <div class="ad-karya-aksi">
                <button type="button" class="ad-btn garis kecil" data-aksi="ubah">
                    <i class="fa-regular fa-pen-to-square"></i>
                    <span>Ubah</span>
                </button>
                <button type="button" class="ad-btn garis kecil" data-aksi="hapus">
                    <i class="fa-regular fa-trash-can"></i>
                    <span>Hapus</span>
                </button>
            </div>`;
    }

    /* ---------------- Pencarian, Filter Kategori & Total Karya ---------------- */
    function terapkanFilter() {
        const kata = inputCari.value.trim().toLowerCase();
        const kat = filterKategori.value;
        let tampil = 0;

        semuaKartu().forEach((kartu) => {
            const teks = `${kartu.dataset.nama} ${kartu.dataset.deskripsi} ${kartu.dataset.kategori}`.toLowerCase();
            const cocokKata = !kata || teks.includes(kata);
            const cocokKat = !kat || kartu.dataset.kategori === kat;
            const cocok = cocokKata && cocokKat;

            kartu.hidden = !cocok;
            if (cocok) tampil++;
        });

        totalEl.textContent = tampil;
        kosong.hidden = tampil > 0;
    }

    inputCari.addEventListener('input', terapkanFilter);
    filterKategori.addEventListener('change', terapkanFilter);

    /* ---------------- S3-7-a: Menambah Karya Portofolio ---------------- */
    document.getElementById('tombolTambahKarya').addEventListener('click', () => {
        resetForm(formTambah);
        bukaModal(modalTambah);
    });

    formTambah.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!validasiKarya(formTambah, true)) return;

        const file = formTambah.querySelector('input[type="file"]').files[0];
        const kategori = formTambah.querySelector('input[name="kategori"]:checked').value;
        const is3d = apakahFile3d(file);

        const kartu = buatKartu({
            id: idBerikutnya++,
            kategori: kategori,
            nama: formTambah.elements.nama.value.trim(),
            deskripsi: formTambah.elements.deskripsi.value.trim(),
            gambar: URL.createObjectURL(file),
            file: file.name,
            tipe: is3d ? '3d' : 'image'
        });

        galeri.prepend(kartu);
        tutupModal(modalTambah);
        terapkanFilter();
        notifSukses('Karya portofolio baru berhasil ditambahkan.');
    });

    /* ---------------- S3-7-b: Mengubah dan Menghapus Karya Portofolio ---------------- */
    galeri.addEventListener('click', (e) => {
        const tombol = e.target.closest('[data-aksi]');
        if (!tombol) return;
        const kartu = tombol.closest('.ad-karya');
        if (!kartu) return;

        if (tombol.dataset.aksi === 'ubah') bukaModalUbah(kartu);
        if (tombol.dataset.aksi === 'hapus') konfirmasiHapusKarya(kartu);
    });

    function bukaModalUbah(kartu) {
        kartuDiubah = kartu;
        resetForm(formUbah);
        const d = kartu.dataset;

        formUbah.elements.id_karya.value = d.id;
        formUbah.querySelectorAll('input[name="kategori"]').forEach((r) => {
            r.checked = r.value === d.kategori;
        });
        formUbah.elements.nama.value = d.nama;
        formUbah.elements.deskripsi.value = d.deskripsi;

        // Pratinjau Gambar Saat Ini (mendukung gambar biasa & model 3D .glb)
        const wadahMediaSaatIni = document.getElementById('mediaGambarSaatIni');
        if (d.tipe === '3d') {
            wadahMediaSaatIni.innerHTML = `<model-viewer src="${d.gambar}" camera-controls auto-rotate></model-viewer>`;
        } else {
            wadahMediaSaatIni.innerHTML = `<img src="${d.gambar}" alt="Gambar Saat Ini" id="gambarSaatIni">`;
        }
        document.getElementById('namaGambarSaatIni').textContent = d.file || 'Berkas karya saat ini';

        bukaModal(modalUbah);
    }

    formUbah.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!kartuDiubah || !validasiKarya(formUbah, false)) return;

        const fileBaru = formUbah.querySelector('input[type="file"]').files[0];
        const kategori = formUbah.querySelector('input[name="kategori"]:checked').value;
        const tipeBaru = fileBaru ? (apakahFile3d(fileBaru) ? '3d' : 'image') : kartuDiubah.dataset.tipe;

        isiKartu(kartuDiubah, {
            id: kartuDiubah.dataset.id,
            kategori: kategori,
            nama: formUbah.elements.nama.value.trim(),
            deskripsi: formUbah.elements.deskripsi.value.trim(),
            gambar: fileBaru ? URL.createObjectURL(fileBaru) : kartuDiubah.dataset.gambar,
            file: fileBaru ? fileBaru.name : kartuDiubah.dataset.file,
            tipe: tipeBaru
        });

        kartuDiubah.classList.remove('masuk');
        void kartuDiubah.offsetWidth;
        kartuDiubah.classList.add('masuk');

        tutupModal(modalUbah);
        kartuDiubah = null;
        terapkanFilter();
        notifSukses('Perubahan karya portofolio berhasil disimpan.');
    });

    function konfirmasiHapusKarya(kartu) {
        Swal.fire({
            title: 'Hapus karya Ini ?',
            text: '"' + kartu.dataset.nama + '" akan dihapus dari galeri Portofolio Saya.',
            icon: 'question',
            iconHtml: '<i class="fa-regular fa-trash-can"></i>',
            showCloseButton: true,
            showCancelButton: true,
            confirmButtonText: 'ya Hapus',
            cancelButtonText: 'Tidak',
            reverseButtons: true,
            focusCancel: true,
            buttonsStyling: false,
            customClass: {
                popup: 'ad-swal-hapus',
                confirmButton: 'ad-btn bahaya',
                cancelButton: 'ad-btn garis'
            }
        }).then((hasil) => {
            if (!hasil.isConfirmed) return;

            kartu.classList.add('keluar');
            setTimeout(() => {
                kartu.remove();
                terapkanFilter();
            }, 240);

            Swal.fire({
                toast: true,
                position: 'top-end',
                timer: 2600,
                timerProgressBar: true,
                showConfirmButton: false,
                icon: 'success',
                title: 'Karya portofolio telah dihapus.',
                background: '#E00000',
                color: '#FFFFFF',
                iconColor: '#FFFFFF'
            });
        });
    }

    /* ---------------- S3-8-a: Mengatur Spesialisasi dan Status Ketersediaan ---------------- */
    const profilStatus = document.getElementById('profilStatus');
    const profilSpesialisasi = document.getElementById('profilSpesialisasi');
    const statusNav = document.getElementById('statusNav');

    document.getElementById('tombolUbahStatus').addEventListener('click', () => {
        bersihkanGalat(formStatus);
        const statusKini = profilStatus.dataset.status;
        const spesKini = JSON.parse(profilSpesialisasi.dataset.spesialisasi || '[]');

        formStatus.querySelectorAll('input[name="status"]').forEach((r) => {
            r.checked = r.value === statusKini;
        });
        formStatus.querySelectorAll('input[name="spesialisasi[]"]').forEach((c) => {
            c.checked = spesKini.includes(c.value);
        });

        bukaModal(modalStatus);
    });

    formStatus.addEventListener('change', (e) => {
        const fs = e.target.closest('.ad-field');
        if (fs) {
            fs.classList.remove('galat');
            const p = fs.querySelector('.ad-galat');
            if (p) p.textContent = '';
        }
    });

    formStatus.addEventListener('submit', (e) => {
        e.preventDefault();
        bersihkanGalat(formStatus);

        const statusTerpilih = formStatus.querySelector('input[name="status"]:checked');
        const spesTerpilih = [...formStatus.querySelectorAll('input[name="spesialisasi[]"]:checked')].map((c) => c.value);

        const kurang = [];
        if (!statusTerpilih) {
            setGalat(formStatus, 'status', 'Pilih status ketersediaan.');
            kurang.push('Status Ketersediaan');
        }
        if (!spesTerpilih.length) {
            setGalat(formStatus, 'spesialisasi', 'Pilih minimal satu bidang spesialisasi.');
            kurang.push('Spesialisasi');
        }
        if (kurang.length) {
            notifPeringatan('Pengaturan Belum Lengkap', 'Mohon pilih: <b>' + kurang.join(', ') + '</b>.');
            return;
        }

        const nilaiStatus = statusTerpilih.value;
        const kelasTitik = nilaiStatus.toLowerCase() === 'tersedia' ? 'aktif' : 'mati';

        profilStatus.dataset.status = nilaiStatus;
        profilStatus.textContent = nilaiStatus;
        profilStatus.className = 'ad-titik ' + kelasTitik;

        if (statusNav) {
            statusNav.textContent = nilaiStatus;
            statusNav.className = 'ad-titik ' + kelasTitik;
        }

        profilSpesialisasi.dataset.spesialisasi = JSON.stringify(spesTerpilih);
        profilSpesialisasi.innerHTML = spesTerpilih.map((sp) => {
            const kelas = sp === '3D Modelling' ? 'd3' : 'grafis';
            const ikon = sp === '3D Modelling' ? 'fa-cube' : 'fa-palette';
            return `<span class="ad-lencana ${kelas}"><i class="fa-solid ${ikon}"></i> ${escapeHtml(sp)}</span>`;
        }).join('');

        tutupModal(modalStatus);
        notifSukses('Spesialisasi & status ketersediaan berhasil diperbarui.');
    });

    terapkanFilter();
})();
