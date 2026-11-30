<?php

namespace App\Models;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Model Kelola Chatbot & Status Aktif/Nonaktif (Admin — S2-3-a & S2-3-b).
 * Menggunakan Query Builder (DB::table) sepenuhnya tanpa Eloquent ORM.
 */
class MadminBot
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
     * Normalisasi nilai status aktif/nonaktif (integer 1/0, boolean, atau string 'Aktif'/'Nonaktif').
     */
    public static function cekNilaiAktif($nilai): bool
    {
        if (is_bool($nilai)) {
            return $nilai;
        }
        if (is_numeric($nilai)) {
            return (int) $nilai === 1;
        }
        $teks = strtolower(trim((string) $nilai));
        return in_array($teks, ['1', 'true', 'aktif', 'active', 'on', 'ya'], true);
    }

    public function ambilPengaturan(): ?object
    {
        if (!$this->tabelTersedia('pengaturan_chatbot')) {
            return null;
        }

        return DB::table('pengaturan_chatbot')->orderBy('id', 'asc')->first();
    }

    /**
     * S2-3-b: Simpan perubahan status aktif/nonaktif ChatBot secara konsisten menggunakan updateOrInsert.
     */
    public function toggleStatus(): bool
    {
        if (!$this->tabelTersedia('pengaturan_chatbot')) {
            return true;
        }

        $pengaturan = $this->ambilPengaturan();
        $statusSaatIni = $pengaturan ? self::cekNilaiAktif($pengaturan->is_aktif) : true;
        $statusBaru = !$statusSaatIni;
        $targetId = $pengaturan ? (int) $pengaturan->id : 1;

        DB::table('pengaturan_chatbot')->updateOrInsert(
            ['id' => $targetId],
            [
                'is_aktif'   => $statusBaru ? 1 : 0,
                'updated_at' => now(),
                'created_at' => $pengaturan->created_at ?? now(),
            ]
        );

        return $statusBaru;
    }

    public function ambilSemuaFaq(?string $cari = null): Collection
    {
        if (!$this->tabelTersedia('chatbot_faq')) {
            return collect();
        }

        $query = DB::table('chatbot_faq');

        if (!empty($cari)) {
            $query->where(function ($q) use ($cari) {
                $q->where('pertanyaan', 'like', '%' . $cari . '%')
                  ->orWhere('jawaban', 'like', '%' . $cari . '%');
            });
        }

        return $query->orderBy('updated_at', 'desc')->get();
    }

    public function simpanFaq(array $data): int
    {
        return (int) DB::table('chatbot_faq')->insertGetId([
            'pertanyaan' => !empty($data['pertanyaan']) ? $data['pertanyaan'] : 'Pertanyaan Umum Layanan Viz3D',
            'jawaban'    => $data['jawaban'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function ubahFaq(int $id, array $data): int
    {
        return DB::table('chatbot_faq')
            ->where('id', $id)
            ->update([
                'pertanyaan' => !empty($data['pertanyaan']) ? $data['pertanyaan'] : 'Pertanyaan Umum Layanan Viz3D',
                'jawaban'    => $data['jawaban'],
                'updated_at' => now(),
            ]);
    }

    public function hapusFaq(int $id): int
    {
        return DB::table('chatbot_faq')
            ->where('id', $id)
            ->delete();
    }
}
