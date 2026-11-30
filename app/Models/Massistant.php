<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * Model Modul #3 — Viz3D Assistant (ChatBot & Rekomendasi Paket Layanan)
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class Massistant
{
    private function tabelTersedia(string $namaTabel): bool
    {
        try {
            return Schema::hasTable($namaTabel);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Baca status operasional ChatBot (Aktif / Nonaktif) dari tabel pengaturan_chatbot (Modul #1).
     * Menangani nilai integer 1/0, boolean, maupun string 'Aktif'/'Nonaktif' (case-insensitive).
     */
    public function statusOperasional(): bool
    {
        if (!$this->tabelTersedia('pengaturan_chatbot')) {
            return true;
        }

        try {
            $pengaturan = DB::table('pengaturan_chatbot')->orderBy('id', 'asc')->first();
            if (!$pengaturan) {
                return true;
            }

            $nilai = $pengaturan->is_aktif ?? ($pengaturan->status ?? 1);
            if (is_bool($nilai)) {
                return $nilai;
            }
            if (is_numeric($nilai)) {
                return (int) $nilai === 1;
            }
            $teks = strtolower(trim((string) $nilai));
            return in_array($teks, ['1', 'true', 'aktif', 'active', 'on', 'ya'], true);
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * Ambil seluruh daftar FAQ dari tabel chatbot_faq (Modul #1).
     */
    public function daftarFaq(): Collection
    {
        if (!$this->tabelTersedia('chatbot_faq')) {
            return collect();
        }

        try {
            return DB::table('chatbot_faq')
                ->select('id', 'pertanyaan', 'jawaban', 'updated_at')
                ->orderBy('updated_at', 'desc')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Ambil seluruh layanan aktif dari tabel katalog_layanan (Modul #1).
     */
    public function ambilLayananAktif(): Collection
    {
        if (!$this->tabelTersedia('katalog_layanan')) {
            return collect();
        }

        try {
            return DB::table('katalog_layanan')
                ->select('id', 'id_layanan', 'kategori', 'nama_layanan', 'deskripsi', 'harga', 'estimasi_hari')
                ->where('status_aktif', 1)
                ->orderBy('kategori', 'asc')
                ->orderBy('harga', 'asc')
                ->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }

    /**
     * Baca isi file aturan resmi docs/chatbot-rules.md (fallback ke viz3d-app/docs/chatbot-rule.md).
     */
    private function bacaAturanChatbot(): string
    {
        $kandidat = [
            base_path('docs/chatbot-rules.md'),
            base_path('viz3d-app/docs/chatbot-rule.md'),
        ];

        foreach ($kandidat as $path) {
            if (File::exists($path)) {
                $isi = trim((string) File::get($path));
                if ($isi !== '') {
                    return $isi;
                }
            }
        }

        return 'Kamu adalah Viz3D Assistant. Jawab pertanyaan pengguna HANYA berdasarkan DATA TANYA JAWAB ADMIN dan KATALOG LAYANAN AKTIF di bawah ini.';
    }

    /**
     * Susun system_instruction berbahasa Indonesia berbasis docs/chatbot-rules.md
     * yang digabungkan dengan data FAQ (chatbot_faq) dan Katalog Layanan aktif (katalog_layanan) dari MySQL.
     */
    public function bangunSystemInstruction(string $cakupan = 'Semua Layanan'): string
    {
        $aturanDasar = $this->bacaAturanChatbot();
        $daftarFaq = $this->daftarFaq();
        $daftarLayanan = $this->ambilLayananAktif();

        $blokFaq = $daftarFaq->isEmpty()
            ? "- (Belum ada data tanya jawab di database Admin.)\n"
            : $daftarFaq->map(function ($f, $i) {
                $no = $i + 1;
                $tanya = $f->pertanyaan ?: 'Pertanyaan Umum';
                return "{$no}. Pertanyaan: {$tanya}\n   Jawaban: {$f->jawaban}";
            })->implode("\n");

        $blokLayanan = $daftarLayanan->isEmpty()
            ? "- (Belum ada layanan aktif di database Admin.)\n"
            : $daftarLayanan->map(function ($l, $i) {
                $no = $i + 1;
                $harga = 'Rp ' . number_format((int) $l->harga, 0, ',', '.');
                return "{$no}. [{$l->kategori}] {$l->nama_layanan} | Harga: {$harga} | Estimasi: {$l->estimasi_hari} Hari Kerja | Deskripsi: {$l->deskripsi}";
            })->implode("\n");

        return <<<PROMPT
{$aturanDasar}

Fokus cakupan layanan pilihan pengguna saat ini: {$cakupan}.

=== DATA TANYA JAWAB ADMIN ===
{$blokFaq}

=== KATALOG LAYANAN AKTIF ===
{$blokLayanan}
PROMPT;
    }

    /**
     * Ekstrak angka budget dari pesan pengguna (contoh: "200rb", "350.000", "500 ribu", "1 jt").
     */
    private function deteksiBudget(string $teks): ?int
    {
        $teksKecil = strtolower($teks);

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(jt|juta)\b/', $teksKecil, $m)) {
            return (int) round(((float) str_replace(',', '.', $m[1])) * 1000000);
        }
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(rb|ribu|k)\b/', $teksKecil, $m)) {
            return (int) round(((float) str_replace(',', '.', $m[1])) * 1000);
        }
        if (preg_match('/rp\.?\s*([\d.]+)/', $teksKecil, $m)) {
            $angka = (int) str_replace('.', '', $m[1]);
            if ($angka >= 10000) {
                return $angka;
            }
        }

        return null;
    }

    /**
     * Deteksi kategori layanan yang relevan dari pesan dan pilihan cakupan.
     */
    private function deteksiKategori(string $teks, string $cakupan): ?string
    {
        if ($cakupan === 'Desain Grafis' || $cakupan === '3D Modelling') {
            return $cakupan;
        }

        $q = strtolower($teks);
        $kata3d = ['3d', 'modelling', 'modeling', 'blender', 'glb', 'interior', 'eksterior', 'render', 'maskot', 'karakter', 'obj'];
        $kataGrafis = ['grafis', 'poster', 'banner', 'logo', 'brosur', 'feed', 'instagram', 'spanduk', 'ilustrasi', 'branding'];

        foreach ($kata3d as $k) {
            if (str_contains($q, $k)) {
                return '3D Modelling';
            }
        }
        foreach ($kataGrafis as $k) {
            if (str_contains($q, $k)) {
                return 'Desain Grafis';
            }
        }

        return null;
    }

    /**
     * Deteksi apakah pesan pengguna merupakan sapaan ramah.
     */
    private function adalahSapaan(string $pesan): bool
    {
        $bersih = trim(preg_replace('/[^a-z0-9\s]+/i', ' ', strtolower($pesan)) ?? '');
        if ($bersih === '') {
            return false;
        }

        $token = preg_split('/\s+/', $bersih) ?: [];
        $kataSapaanInti = [
            'halo', 'hallo', 'hello', 'hai', 'hay', 'hi', 'hey',
            'pagi', 'siang', 'sore', 'malam', 'permisi',
            'assalamualaikum', 'tes', 'test', 'ping',
        ];
        $kataSapaanLengkap = array_merge($kataSapaanInti, [
            'selamat', 'assalamu', 'alaikum', 'salam', 'min', 'admin', 'kak', 'bot', 'viz3d',
        ]);

        $adaSapaan = false;
        foreach ($token as $t) {
            if (in_array($t, $kataSapaanInti, true)) {
                $adaSapaan = true;
            }
            if (!in_array($t, $kataSapaanLengkap, true)) {
                return false;
            }
        }

        return $adaSapaan;
    }

    /**
     * Bersihkan tanda baca, buang stop words bahasa Indonesia, dan potong akhiran (-nya, -ku, -mu).
     */
    public function ekstrakKataInti(string $teks): array
    {
        $stopWords = [
            'apa', 'apakah', 'aja', 'saja', 'yang', 'di', 'ke', 'dari', 'dan', 'atau',
            'ini', 'itu', 'bagaimana', 'gimana', 'berapa', 'bisa', 'dapat', 'saya',
            'aku', 'min', 'kak', 'ya', 'dong', 'kah', 'lah', 'untuk', 'ada', 'mau',
            'ingin', 'tolong', 'halo', 'hai', 'selamat', 'nih', 'sih', 'nya',
        ];

        $bersih = preg_replace('/[^a-z0-9\s]+/i', ' ', strtolower($teks)) ?? '';
        $token = preg_split('/\s+/', trim($bersih)) ?: [];
        $hasil = [];

        foreach ($token as $kata) {
            if ($kata === '') {
                continue;
            }

            if (preg_match('/^([a-z0-9]{3,})(nya|ku|mu)$/', $kata, $m)) {
                $kata = $m[1];
            }

            if (strlen($kata) < 2 || in_array($kata, $stopWords, true)) {
                continue;
            }

            $hasil[] = $kata;
        }

        return array_values(array_unique($hasil));
    }

    /**
     * Ambil rekomendasi kartu layanan aktif dari katalog_layanan berdasarkan kategori, budget, & kata kunci inti.
     */
    public function rekomendasiLayananRelevan(string $pesan, string $cakupan = 'Semua Layanan'): array
    {
        if (!$this->tabelTersedia('katalog_layanan')) {
            return [];
        }

        $kataInti = $this->ekstrakKataInti($pesan);
        $kategoriTerdeteksi = $this->deteksiKategori($pesan, $cakupan);
        $budget = $this->deteksiBudget($pesan);

        $kataPemicuLayanan = [
            'paket', 'harga', 'biaya', 'tarif', 'layanan', 'jasa', 'rekomendasi',
            'order', 'pesan', 'estimasi', 'grafis', '3d', 'poster', 'banner',
            'logo', 'interior', 'modelling', 'modeling',
        ];
        $singgungLayanan = $kategoriTerdeteksi !== null
            || $budget !== null
            || !empty(array_intersect($kataInti, $kataPemicuLayanan));

        if (!$singgungLayanan) {
            return [];
        }

        try {
            $queryLayanan = DB::table('katalog_layanan')
                ->select('id', 'id_layanan', 'kategori', 'nama_layanan', 'deskripsi', 'harga', 'estimasi_hari')
                ->where('status_aktif', 1);

            if ($kategoriTerdeteksi !== null) {
                $queryLayanan->where('kategori', $kategoriTerdeteksi);
            }

            if ($budget !== null) {
                $queryLayanan->where('harga', '<=', $budget);
            }

            $hasilLayanan = $queryLayanan->orderBy('harga', 'asc')->limit(3)->get();

            if ($hasilLayanan->isEmpty() && $budget !== null) {
                $fallbackQuery = DB::table('katalog_layanan')
                    ->select('id', 'id_layanan', 'kategori', 'nama_layanan', 'deskripsi', 'harga', 'estimasi_hari')
                    ->where('status_aktif', 1);

                if ($kategoriTerdeteksi !== null) {
                    $fallbackQuery->where('kategori', $kategoriTerdeteksi);
                }

                $hasilLayanan = $fallbackQuery->orderBy('harga', 'asc')->limit(2)->get();
            }

            return $hasilLayanan->map(function ($lay) {
                return [
                    'id'        => $lay->id,
                    'kategori'  => $lay->kategori,
                    'nama'      => $lay->nama_layanan,
                    'deskripsi' => $lay->deskripsi,
                    'harga'     => 'Rp ' . number_format((int) $lay->harga, 0, ',', '.'),
                    'estimasi'  => $lay->estimasi_hari . ' Hari Kerja',
                ];
            })->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Fallback otomatis berbasis sapaan ramah & pencocokan kata kunci inti database bila API offline / gagal.
     */
    public function prosesPertanyaan(string $pesan, string $cakupan = 'Semua Layanan'): array
    {
        $pesanBersih = trim($pesan);

        if ($this->adalahSapaan($pesanBersih)) {
            return [
                'aktif'       => true,
                'jawaban'     => "Halo! Selamat datang di **Viz3D Assistant**.\nAda yang bisa saya bantu hari ini? Anda dapat menanyakan daftar layanan **Desain Grafis** & **3D Modelling**, rekomendasi paket sesuai budget, estimasi pengerjaan, atau cara pemesanan.",
                'rekomendasi' => [],
                'sumber'      => 'fallback_db',
            ];
        }

        $kataInti = $this->ekstrakKataInti($pesanBersih);

        if (empty($kataInti)) {
            return [
                'aktif'       => true,
                'jawaban'     => 'Maaf, informasi tersebut belum tersedia pada data kami saat ini. Silakan ajukan pertanyaan seputar layanan Desain Grafis, 3D Modelling, atau hubungi Admin Viz3D.',
                'rekomendasi' => [],
                'sumber'      => 'fallback_db',
            ];
        }

        // 1. Hitung skor kecocokan kata kunci inti terhadap tabel chatbot_faq
        $faqCocok = null;
        $skorFaqTertinggi = 0;

        foreach ($this->daftarFaq() as $faq) {
            $tanyaFaq = strtolower((string) ($faq->pertanyaan ?? ''));
            $jawabFaq = strtolower((string) ($faq->jawaban ?? ''));
            $skor = 0;

            foreach ($kataInti as $kata) {
                $pola = '/\b' . preg_quote($kata, '/') . '/i';
                if ($tanyaFaq !== '' && preg_match($pola, $tanyaFaq)) {
                    $skor += 5;
                } elseif ($jawabFaq !== '' && preg_match($pola, $jawabFaq)) {
                    $skor += 2;
                }
            }

            if ($skor > $skorFaqTertinggi) {
                $skorFaqTertinggi = $skor;
                $faqCocok = $faq;
            }
        }

        // 2. Hitung skor kecocokan kata kunci inti terhadap katalog_layanan aktif
        $layananAktif = $this->ambilLayananAktif();
        $skorLayananTertinggi = 0;

        foreach ($layananAktif as $lay) {
            $namaLay = strtolower((string) ($lay->nama_layanan ?? ''));
            $katLay = strtolower((string) ($lay->kategori ?? ''));
            $deskLay = strtolower((string) ($lay->deskripsi ?? ''));
            $skor = 0;

            foreach ($kataInti as $kata) {
                $pola = '/\b' . preg_quote($kata, '/') . '/i';
                if (preg_match($pola, $namaLay) || preg_match($pola, $katLay)) {
                    $skor += 4;
                } elseif (preg_match($pola, $deskLay)) {
                    $skor += 1;
                }
            }

            if ($skor > $skorLayananTertinggi) {
                $skorLayananTertinggi = $skor;
            }
        }

        $kategoriTerdeteksi = $this->deteksiKategori($pesanBersih, $cakupan);
        $budget = $this->deteksiBudget($pesanBersih);
        $rekomendasi = $this->rekomendasiLayananRelevan($pesanBersih, $cakupan);

        $kataLayananUmum = ['layanan', 'jasa', 'paket', 'harga', 'tarif', 'biaya'];
        $tanyaLayananUmum = !empty(array_intersect($kataInti, $kataLayananUmum));

        if ($faqCocok !== null && $skorFaqTertinggi >= 5 && $skorFaqTertinggi >= $skorLayananTertinggi) {
            $jawaban = $faqCocok->jawaban;
        } elseif (($tanyaLayananUmum || $skorLayananTertinggi > 0) && !empty($rekomendasi)) {
            $infoKat = $kategoriTerdeteksi ? " kategori **{$kategoriTerdeteksi}**" : '';
            $infoBudget = $budget ? ' dengan budget hingga **Rp ' . number_format($budget, 0, ',', '.') . '**' : '';
            $jawaban = "Berikut daftar layanan aktif Viz3D{$infoKat}{$infoBudget} yang tersedia saat ini:";
        } elseif ($faqCocok !== null && $skorFaqTertinggi > 0) {
            $jawaban = $faqCocok->jawaban;
        } else {
            $jawaban = 'Maaf, informasi tersebut belum tersedia pada data kami saat ini. Silakan ajukan pertanyaan seputar layanan Desain Grafis, 3D Modelling, atau hubungi Admin Viz3D.';
        }

        return [
            'aktif'       => true,
            'jawaban'     => $jawaban,
            'rekomendasi' => $rekomendasi,
            'sumber'      => 'fallback_db',
        ];
    }
}
